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
 * Bulk data loader for the dashboard spreadsheet export.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

/**
 * Bulk data loader for the dashboard spreadsheet export.
 *
 * Every query is grouped by course or grade item and runs once per batch of
 * courses, so the number of queries does not grow with the number of courses,
 * assessments or students.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class dashboard_export {
    /** @var int Number of courses read per batch. */
    private const BATCH = 200;

    /**
     * Loads assessment totals for the given courses.
     *
     * @param int[] $courseids Course IDs.
     * @param int $studentroleid Role counted as student.
     * @return array<int, array> Keyed by course ID: students, active, pacategoryid and items.
     *     Each item has gradedusers (int) and pendingnames (string[]) added.
     */
    public static function load(array $courseids, int $studentroleid): array {
        $result = [];
        foreach (array_chunk(array_map('intval', $courseids), self::BATCH) as $batch) {
            $result += self::load_batch($batch, $studentroleid);
        }
        return $result;
    }

    /**
     * Loads one batch of courses.
     *
     * @param int[] $courseids
     * @param int $studentroleid
     * @return array
     */
    private static function load_batch(array $courseids, int $studentroleid): array {
        global $DB;

        $result = [];
        foreach ($courseids as $courseid) {
            $result[$courseid] = ['students' => 0, 'active' => 0, 'pacategoryid' => 0, 'items' => []];
        }
        [$csql, $cparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'dc');

        // Students per course.
        $rows = $DB->get_records_sql(
            "SELECT ctx.instanceid AS courseid, COUNT(DISTINCT ra.userid) AS total
               FROM {role_assignments} ra
               JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :ctxlevel
              WHERE ctx.instanceid $csql AND ra.roleid = :rid
           GROUP BY ctx.instanceid",
            $cparams + ['ctxlevel' => CONTEXT_COURSE, 'rid' => $studentroleid]
        );
        foreach ($rows as $row) {
            $result[(int)$row->courseid]['students'] = (int)$row->total;
        }

        // Assessment plan categories.
        $rows = $DB->get_records_select(
            'grade_categories',
            "courseid $csql AND fullname = :pafullname",
            $cparams + ['pafullname' => 'Plano de Avaliação'],
            'id DESC',
            'id, courseid'
        );
        foreach ($rows as $row) {
            $result[(int)$row->courseid]['pacategoryid'] = (int)$row->id;
        }

        // Grade items together with the number of users holding a final grade.
        $items = $DB->get_records_sql(
            "SELECT gi.id, gi.courseid, gi.itemname, gi.itemmodule, gi.iteminstance, gi.grademax,
                    gi.categoryid, gi.sortorder, COALESCE(g.total, 0) AS gradedusers
               FROM {grade_items} gi
          LEFT JOIN (SELECT gg.itemid, COUNT(DISTINCT gg.userid) AS total
                       FROM {grade_grades} gg
                      WHERE gg.finalgrade IS NOT NULL
                   GROUP BY gg.itemid) g ON g.itemid = gi.id
              WHERE gi.courseid $csql AND gi.itemtype = 'mod' AND gi.grademax > 0
           ORDER BY gi.courseid, gi.sortorder",
            $cparams
        );
        foreach ($items as $item) {
            $item->gradedusers = (int)$item->gradedusers;
            // Forums only count as assessments once they have a final grade.
            if ($item->itemmodule === 'forum' && $item->gradedusers === 0) {
                continue;
            }
            $item->pendingnames = [];
            $result[(int)$item->courseid]['items'][(int)$item->id] = $item;
        }

        // Distinct students with at least one final grade per course.
        $rows = $DB->get_records_sql(
            "SELECT gi.courseid, COUNT(DISTINCT gg.userid) AS total
               FROM {grade_grades} gg
               JOIN {grade_items} gi ON gi.id = gg.itemid
               JOIN {context} ctx ON ctx.instanceid = gi.courseid AND ctx.contextlevel = :ctxlevel
               JOIN {role_assignments} ra ON ra.userid = gg.userid AND ra.contextid = ctx.id AND ra.roleid = :rid
              WHERE gi.courseid $csql AND gi.itemtype = 'mod' AND gi.grademax > 0
                AND gg.finalgrade IS NOT NULL
           GROUP BY gi.courseid",
            $cparams + ['ctxlevel' => CONTEXT_COURSE, 'rid' => $studentroleid]
        );
        foreach ($rows as $row) {
            $result[(int)$row->courseid]['active'] = (int)$row->total;
        }

        // Submitted assignments without a final grade.
        $rows = $DB->get_recordset_sql(
            "SELECT asub.id, gi.id AS itemid, gi.courseid, u.firstname, u.lastname
               FROM {grade_items} gi
               JOIN {modules} m ON m.name = 'assign'
               JOIN {course_modules} cm ON cm.module = m.id AND cm.course = gi.courseid AND cm.instance = gi.iteminstance
               JOIN {assign_submission} asub ON asub.assignment = gi.iteminstance
               JOIN {user} u ON u.id = asub.userid AND u.deleted = 0
          LEFT JOIN {grade_grades} gg ON gg.userid = asub.userid AND gg.itemid = gi.id
              WHERE gi.courseid $csql AND gi.itemtype = 'mod' AND gi.itemmodule = 'assign' AND gi.grademax > 0
                AND asub.latest = 1 AND asub.status = 'submitted' AND asub.userid > 0
                AND gg.finalgrade IS NULL
           ORDER BY u.lastname, u.firstname, asub.id",
            $cparams
        );
        self::add_pending_names($result, $rows);

        // Finished quiz attempts without a final grade (one entry per user).
        $rows = $DB->get_recordset_sql(
            "SELECT DISTINCT " . $DB->sql_concat('gi.id', "'_'", 'u.id') . " AS rowkey,
                    gi.id AS itemid, gi.courseid, u.id AS userid, u.firstname, u.lastname
               FROM {grade_items} gi
               JOIN {quiz_attempts} qa ON qa.quiz = gi.iteminstance AND qa.state = 'finished'
               JOIN {user} u ON u.id = qa.userid AND u.deleted = 0
          LEFT JOIN {grade_grades} gg ON gg.userid = qa.userid AND gg.itemid = gi.id
              WHERE gi.courseid $csql AND gi.itemtype = 'mod' AND gi.itemmodule = 'quiz' AND gi.grademax > 0
                AND gg.finalgrade IS NULL
           ORDER BY u.lastname, u.firstname, u.id",
            $cparams
        );
        self::add_pending_names($result, $rows);

        foreach ($result as &$course) {
            $course['items'] = array_values($course['items']);
        }
        unset($course);
        return $result;
    }

    /**
     * Appends learner names to the matching grade item.
     *
     * @param array $result Course data being built.
     * @param \moodle_recordset $rows Rows with courseid, itemid, firstname and lastname.
     */
    private static function add_pending_names(array &$result, \moodle_recordset $rows): void {
        foreach ($rows as $row) {
            $item = $result[(int)$row->courseid]['items'][(int)$row->itemid] ?? null;
            if ($item) {
                $item->pendingnames[] = $row->firstname . ' ' . $row->lastname;
            }
        }
        $rows->close();
    }
}
