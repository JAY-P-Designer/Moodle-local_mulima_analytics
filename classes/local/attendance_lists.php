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
 * Builds the attendance lists shared by the preview and the export.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

/**
 * Builds the attendance lists shared by the printable preview and the XLSX/PDF export.
 *
 * All course, student, group, teacher and grade data is preloaded in grouped
 * queries before the lists are assembled, so the number of queries does not
 * grow with the number of courses in the selected category.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class attendance_lists {
    /**
     * Builds one list per course, or per class when classes are split.
     *
     * @param \stdClass[] $courses Courses with id, fullname, shortname and category.
     * @param string $scope course, group or category.
     * @param int $groupid Selected group, or zero.
     * @param string $groupname Selected group name.
     * @param string $epoch Exam session.
     * @param bool $splitclasses Whether category lists are split by class.
     * @param bool $showteacher Whether group teachers are needed.
     * @param int $teacherrole Default teacher role ID.
     * @return array[] Lists with course, catname, ano, curso, periodo, teachers, students, group and fr.
     */
    public static function build(
        array $courses,
        string $scope,
        int $groupid,
        string $groupname,
        string $epoch,
        bool $splitclasses,
        bool $showteacher,
        int $teacherrole
    ): array {
        global $DB;

        $metadata = course_metadata::get($courses, $teacherrole);
        $contexts = [];
        foreach ($courses as $course) {
            if (isset($metadata[(int)$course->id])) {
                $contexts[(int)$course->id] = (int)$metadata[(int)$course->id]['contextid'];
            }
        }
        if (!$contexts) {
            return [];
        }

        $memberships = attendance_membership::for_attendance_courses($contexts);
        $eligibility = attendance_eligibility::for_courses($contexts, $scope === 'group' ? $groupid : 0, $epoch, $memberships);

        $groups = [];
        [$insql, $params] = $DB->get_in_or_equal(array_keys($contexts), SQL_PARAMS_NAMED, 'lgc');
        foreach ($DB->get_records_select('groups', "courseid $insql", $params, 'name, id', 'id, courseid, name') as $group) {
            $groups[(int)$group->courseid][(int)$group->id] = $group;
        }

        $withstudents = array_keys(array_filter($eligibility, function ($entry) {
            return !empty($entry[0]);
        }));
        $groupteachers = [];
        if ($showteacher && $withstudents) {
            $groupteachers = attendance_membership::teachers_by_group_courses($withstudents, $teacherrole);
        }

        $lists = [];
        foreach ($courses as $course) {
            $courseid = (int)$course->id;
            if (!isset($contexts[$courseid])) {
                continue;
            }
            [$students, $fraud] = $eligibility[$courseid];
            if (!$students) {
                continue;
            }
            $names = $metadata[$courseid]['pathnames'];
            $base = [
                'course' => $course,
                'catname' => implode(' > ', $names),
                'ano' => $names[0] ?? '',
                'curso' => $names[1] ?? '',
                'periodo' => $names[2] ?? '',
                'fr' => $fraud,
            ];
            $teachers = $metadata[$courseid]['teachers'];
            $coursegroups = $groups[$courseid] ?? [];
            $split = $coursegroups && (($scope === 'category' && $splitclasses) || ($scope === 'group' && $groupid == 0));

            if (!$split) {
                $listteachers = $scope === 'group' && $groupid > 0 ? ($groupteachers[$courseid][$groupid] ?? []) : $teachers;
                $lists[] = $base + [
                    'teachers' => $listteachers,
                    'students' => $students,
                    'group' => $scope === 'group' ? $groupname : '',
                ];
                continue;
            }

            [$bygroup, $grouped] = $memberships[$courseid];
            foreach ($coursegroups as $group) {
                $groupstudents = array_intersect_key($students, $bygroup[(int)$group->id] ?? []);
                if ($groupstudents) {
                    $lists[] = $base + [
                        'teachers' => $groupteachers[$courseid][(int)$group->id] ?? [],
                        'students' => $groupstudents,
                        'group' => $group->name,
                    ];
                }
            }
            $ungrouped = array_diff_key($students, $grouped);
            if ($ungrouped) {
                $lists[] = $base + [
                    'teachers' => $teachers,
                    'students' => $ungrouped,
                    'group' => get_string('lp_sem_turma', 'local_mulima_analytics'),
                ];
            }
        }
        return $lists;
    }
}
