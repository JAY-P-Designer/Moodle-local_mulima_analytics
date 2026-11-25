<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Counts activities and resources created by teachers from the standard log.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Counts surviving modules created by teachers through Moodle's log reader.
 */
final class teacher_creation_log {
    /**
     * Counts the activities and resources created by teachers in the period.
     *
     * @param int[] $courseids Selected courses.
     * @param array $pairs Teacher/course records keyed by user ID and course ID.
     * @param int $since Inclusive start timestamp.
     * @param int $until Inclusive end timestamp.
     * @return array Activity and resource counts keyed like the teacher/course pairs.
     */
    public static function counts(array $courseids, array $pairs, int $since, int $until): array {
        global $DB;
        $reader = null;
        // Preserve the report's existing standard-log source and avoid counting the same
        // event again when the site writes to multiple stores.
        foreach (get_log_manager()->get_readers() as $candidate) {
            if ($candidate instanceof \logstore_standard\log\store) {
                $reader = $candidate;
                break;
            }
        }
        if (!$reader) {
            return [];
        }
        $resources = ['resource', 'url', 'page', 'folder', 'scorm', 'imscp', 'book'];
        $counts = [];
        foreach (array_chunk($courseids, 200) as $batch) {
            [$coursesql, $params] = $DB->get_in_or_equal($batch, SQL_PARAMS_NAMED, 'creationcourse');
            $modules = $DB->get_records_sql(
                "SELECT cm.id, cm.course, m.name
                   FROM {course_modules} cm
                   JOIN {modules} m ON m.id = cm.module
                  WHERE cm.course $coursesql AND cm.deletioninprogress = 0",
                $params
            );
            if (!$modules) {
                continue;
            }
            $params += ['since' => $since, 'until' => $until,
                'eventname' => '\core\event\course_module_created', 'objecttable' => 'course_modules'];
            $cursor = 0;
            $seen = [];
            do {
                $events = $reader->get_events_select(
                    "courseid $coursesql AND timecreated >= :since AND timecreated <= :until
                       AND eventname = :eventname AND objecttable = :objecttable AND id > :cursor",
                    $params + ['cursor' => $cursor],
                    'id ASC',
                    0,
                    500
                );
                foreach ($events as $id => $event) {
                    $cursor = (int)$id;
                    $data = $event->get_data();
                    $key = (int)$data['userid'] . '_' . (int)$data['courseid'];
                    $cmid = (int)$data['objectid'];
                    $module = $modules[$cmid] ?? null;
                    if (
                        !isset($pairs[$key]) || !$module || (int)$module->course !== (int)$data['courseid']
                            || isset($seen[$key][$cmid])
                    ) {
                        continue;
                    }
                    $seen[$key][$cmid] = true;
                    $counts[$key] = $counts[$key] ?? (object)['acts' => 0, 'res' => 0];
                    $field = in_array($module->name, $resources, true) ? 'res' : 'acts';
                    $counts[$key]->$field++;
                }
            } while (count($events) === 500);
        }
        return $counts;
    }
}
