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
 * Batched metadata for management exports and attendance lists.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Batched course metadata for management exports and attendance lists.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_metadata {
    /**
     * Load metadata for already authorised courses, with bounded parameter lists.
     */
    public static function get(array $courses, int $teacherrole): array {
        global $DB;
        $result = [];
        $categories = [];
        $courseids = array_values(array_unique(array_map(static function ($course) {
            return (int)$course->id;
        }, $courses)));
        foreach (array_chunk($courseids, 200) as $batch) {
            [$insql, $params] = $DB->get_in_or_equal($batch, SQL_PARAMS_NAMED, 'mc');
            $rows = $DB->get_records_sql("SELECT c.id, ctx.id AS contextid, cc.name AS categoryname, cc.path
                FROM {course} c
                JOIN {context} ctx ON ctx.instanceid = c.id AND ctx.contextlevel = 50
                LEFT JOIN {course_categories} cc ON cc.id = c.category
                WHERE c.id $insql", $params);
            foreach ($rows as $row) {
                $pathids = array_values(array_filter(array_map('intval', explode('/', (string)$row->path))));
                foreach ($pathids as $id) {
                    $categories[$id] = $id;
                }
                $result[(int)$row->id] = ['contextid' => (int)$row->contextid,
                    'categoryname' => $row->categoryname ?? '', 'pathids' => $pathids,
                    'pathnames' => [], 'teachers' => []];
            }
            $params['teacherrole'] = $teacherrole;
            $teachers = $DB->get_records_sql("SELECT DISTINCT " . $DB->sql_concat('ctx.instanceid', "'_'", 'u.id') . " AS rk,
                    ctx.instanceid AS courseid, u.id, u.firstname, u.lastname
                FROM {role_assignments} ra
                JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = 50
                JOIN {user} u ON u.id = ra.userid AND u.deleted = 0
                WHERE ctx.instanceid $insql AND ra.roleid = :teacherrole
                ORDER BY ctx.instanceid, u.lastname, u.firstname, u.id", $params);
            foreach ($teachers as $teacher) {
                if (isset($result[$teacher->courseid])) {
                    $result[$teacher->courseid]['teachers'][] = $teacher->firstname . ' ' . $teacher->lastname;
                }
            }
        }
        $names = [];
        foreach (array_chunk(array_values($categories), 200) as $batch) {
            [$insql, $params] = $DB->get_in_or_equal($batch, SQL_PARAMS_NAMED, 'ma');
            foreach ($DB->get_records_sql("SELECT id, name FROM {course_categories} WHERE id $insql", $params) as $row) {
                $names[(int)$row->id] = $row->name;
            }
        }
        foreach ($result as &$course) {
            foreach ($course['pathids'] as $id) {
                if (isset($names[$id])) {
                    $course['pathnames'][] = $names[$id];
                }
            }
            unset($course['pathids']);
        }
        unset($course);
        return $result;
    }
}
