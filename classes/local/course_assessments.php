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
 * Assessment items of a course used by the course detail page.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();
/**
 * Course detail data, preserving existing grade and forum counting rules.
 */
final class course_assessments {
    /**
     * Returns the assessments of a course with their grading totals.
     *
     * @param int $courseid
     * @param int $students
     * @return array
     */
    public static function get(int $courseid, int $students): array {
        global $DB;
        if ($courseid < 1 || $students < 0) {
            throw new \invalid_parameter_exception('Invalid course detail scope');
        }
        $items = $DB->get_records_select(
            'grade_items',
            "courseid = :cid AND itemtype = 'mod'",
            ['cid' => $courseid],
            'sortorder',
            'id,itemname,itemmodule,grademax'
        );
        $counts = $DB->get_records_sql("SELECT gg.itemid,COUNT(DISTINCT gg.userid) AS graded
   FROM {grade_grades} gg JOIN {grade_items} gi ON gi.id=gg.itemid
   WHERE gi.courseid=:courseid AND gi.itemtype='mod' AND gg.finalgrade IS NOT NULL GROUP BY gg.itemid", ['courseid' => $courseid]);
        $details = [];
        $sum = 0;
        foreach ($items as $gi) {
            $graded = (int)($counts[$gi->id]->graded ?? 0);
            if ($gi->itemmodule === 'forum' && !$graded) {
                continue;
            }
            $sum += (float)$gi->grademax;
            $details[] = ['id' => $gi->id, 'name' => $gi->itemname ?: get_string('sem_nome', 'local_mulima_analytics'),
            'type' => $gi->itemmodule, 'max' => (float)$gi->grademax, 'graded' => $graded, 'pending' => max(0, $students - $graded)];
        }
        return ['details' => $details, 'sum' => $sum];
    }
}
