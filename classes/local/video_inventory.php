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
 * Automatic discovery of Streamable Pages in the selected access-report scope.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Discovery of Pages with Streamable videos in the selected access-report scope.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class video_inventory {
    /**
     * Read Moodle content and existing Page-view logs; never contact the video provider.
     */
    public static function report(int $period, int $category = 0, int $course = 0, bool $descendants = false): array {
        global $DB;
        $generation = access_index::require_generation();
        $courses = access_filters::courses($period, $category, $course, $descendants);
        $rows = [];
        // Bound SQL parameters and loaded HTML. No query per video, and no remote request.
        foreach (array_chunk(array_keys($courses), 100) as $courseids) {
            [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'vc');
            $sql = "SELECT cm.id AS cmid, cm.course AS courseid, p.name, p.content,
                           cs.name AS sectionname, cs.section AS sectionnum
                      FROM {course_modules} cm
                      JOIN {modules} m ON m.id = cm.module AND m.name = 'page'
                      JOIN {page} p ON p.id = cm.instance AND p.course = cm.course
                      JOIN {course_sections} cs ON cs.id = cm.section AND cs.course = cm.course
                     WHERE cm.course $insql AND cm.visible = 1 AND cm.deletioninprogress = 0
                  ORDER BY cm.id";
            $offset = 0;
            do {
                $pages = $DB->get_records_sql($sql, $params, $offset, 200);
                foreach ($pages as $page) {
                    if (stripos($page->content, 'streamable.com') === false) {
                        continue;
                    }
                    $videos = video_probe::iframes($page->content);
                    if (!$videos) {
                        continue;
                    }
                    $id = (int)$page->cmid;
                    $rows[$id] = [
                        'cmid' => $id, 'courseid' => (int)$page->courseid,
                        'coursename' => $courses[$page->courseid]->fullname, 'name' => $page->name,
                        'section' => $page->sectionname ?: get_string('section_n', 'local_mulima_analytics', $page->sectionnum),
                        'videoid' => count($videos) === 1 ? $videos[0]['id'] : '',
                        'videocount' => count($videos), 'views' => 0, 'users' => 0,
                        // An unknown playback time is never encoded as zero.
                        'playbackseconds' => null,
                        'pageurl' => (new \moodle_url('/mod/page/view.php', ['id' => $id]))->out(false),
                        'diagnosticurl' => count($videos) === 1 ? (new \moodle_url(
                            '/local/mulima_analytics/video_diagnostic.php',
                            ['page' => $id]
                        ))->out(false) : '',
                    ];
                }
                $offset += 200;
            } while (count($pages) === 200);
        }
        foreach (array_chunk(array_keys($rows), 500) as $cmids) {
            [$insql, $params] = $DB->get_in_or_equal($cmids, SQL_PARAMS_NAMED, 'vm');
            $logs = $DB->get_records_sql(
                "SELECT l.cmid AS cmid, SUM(l.views) AS views, COUNT(DISTINCT l.userid) AS users
                   FROM {local_mulima_analytics_views} l
                   JOIN {course_modules} cm ON cm.id = l.cmid AND cm.course = l.courseid
                  WHERE l.generation = {$generation} AND l.cmid $insql
               GROUP BY l.cmid",
                $params
            );
            $times = $DB->get_records_sql("SELECT cmid, SUM(seconds) AS seconds FROM {local_mulima_analytics_video}
                WHERE cmid $insql GROUP BY cmid", $params);
            foreach ($times as $time) {
                $rows[(int)$time->cmid]['playbackseconds'] = (int)$time->seconds;
            }
            foreach ($logs as $log) {
                $id = (int)$log->cmid;
                $rows[$id]['views'] = (int)$log->views;
                $rows[$id]['users'] = (int)$log->users;
            }
        }
        $rows = array_values($rows);
        usort($rows, static function (array $a, array $b): int {
            return ($b['views'] <=> $a['views']) ?: ($a['cmid'] <=> $b['cmid']);
        });
        return $rows;
    }

    /**
     * Same search semantics for table and spreadsheet.
     */
    public static function select(array $rows, string $query): array {
        $query = \core_text::strtolower(trim($query));
        if ($query === '') {
            return $rows;
        }
        return array_values(array_filter($rows, static function (array $row) use ($query): bool {
            $text = $row['coursename'] . ' ' . $row['name'] . ' ' . $row['section'] . ' ' . $row['videoid'];
            return strpos(\core_text::strtolower($text), $query) !== false;
        }));
    }
}
