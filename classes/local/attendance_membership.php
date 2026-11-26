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
 * Group membership used by the attendance lists.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

/**
 * Loads group membership for attendance lists.
 *
 * The *_courses() methods read several courses with a fixed number of grouped
 * queries; the single-course methods are thin wrappers around them.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class attendance_membership {
    /** @var int Number of courses read per query. */
    private const BATCH = 200;

    /**
     * Return membership sets by group and across the course.
     *
     * @param int $courseid Course identifier.
     * @return array [user IDs keyed by group ID, user IDs in any group]
     */
    public static function for_course(int $courseid): array {
        return self::for_courses([$courseid])[$courseid];
    }

    /**
     * Return membership sets for several courses.
     *
     * @param int[] $courseids Course identifiers.
     * @return array For each course ID: [user IDs keyed by group ID, user IDs in any group]
     */
    public static function for_courses(array $courseids): array {
        global $DB;
        $result = [];
        foreach ($courseids as $courseid) {
            $result[(int)$courseid] = [[], []];
        }
        foreach (array_chunk(array_keys($result), self::BATCH) as $batch) {
            [$insql, $params] = $DB->get_in_or_equal($batch, SQL_PARAMS_NAMED, 'mgc');
            $records = $DB->get_recordset_sql(
                "SELECT gm.id, g.courseid, gm.groupid, gm.userid
                   FROM {groups_members} gm
                   JOIN {groups} g ON g.id = gm.groupid
                  WHERE g.courseid $insql",
                $params
            );
            foreach ($records as $record) {
                $courseid = (int)$record->courseid;
                $userid = (int)$record->userid;
                $result[$courseid][0][(int)$record->groupid][$userid] = true;
                $result[$courseid][1][$userid] = true;
            }
            $records->close();
        }
        return $result;
    }

    /**
     * Resolve virtual attendance classes without changing Moodle memberships.
     *
     * A profile course value is evidence only when real student memberships in
     * this discipline identify exactly one matching group. Empty, unmatched and
     * ambiguous values remain ungrouped. Actual group memberships always win.
     *
     * @param int $courseid Course identifier.
     * @param int $contextid Course context identifier.
     * @return array [user IDs keyed by group ID, user IDs in any group]
     */
    public static function for_attendance(int $courseid, int $contextid): array {
        return self::for_attendance_courses([$courseid => $contextid])[$courseid];
    }

    /**
     * Resolve virtual attendance classes for several courses.
     *
     * @param array $contexts Course context IDs keyed by course ID.
     * @return array For each course ID: [user IDs keyed by group ID, user IDs in any group]
     */
    public static function for_attendance_courses(array $contexts): array {
        global $DB;
        $result = self::for_courses(array_keys($contexts));
        $withgroups = array_filter($result, function ($membership) {
            return !empty($membership[0]);
        });
        if (!$withgroups) {
            return $result;
        }

        $fields = [];
        foreach ($DB->get_records('user_info_field', [], '', 'id,shortname,name') as $field) {
            $shortname = strtolower(trim($field->shortname ?? ''));
            $name = strtolower(trim($field->name ?? ''));
            if (in_array($shortname, ['curso', 'course'], true) || in_array($name, ['curso', 'course'], true)) {
                $fields[(int)$field->id] = $field;
            }
        }
        if (count($fields) !== 1) {
            return $result;
        }
        $fieldid = (int)array_key_first($fields);
        $studentrole = (int)($DB->get_field('role', 'id', ['shortname' => 'student']) ?: 5);

        // Profile values of the students of every course that has groups.
        $values = [];
        $contextids = array_intersect_key($contexts, $withgroups);
        foreach (array_chunk(array_map('intval', array_values($contextids)), self::BATCH) as $batch) {
            [$insql, $params] = $DB->get_in_or_equal($batch, SQL_PARAMS_NAMED, 'mpc');
            $params += ['studentrole' => $studentrole, 'fieldid' => $fieldid, 'ctxlevel' => CONTEXT_COURSE];
            $profiles = $DB->get_recordset_sql(
                "SELECT DISTINCT " . $DB->sql_concat('ctx.instanceid', "'_'", 'u.id') . " AS rowkey,
                        ctx.instanceid AS courseid, u.id, d.data
                   FROM {user} u
                   JOIN {role_assignments} ra ON ra.userid = u.id
                   JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :ctxlevel
                   JOIN {user_info_data} d ON d.userid = u.id
                  WHERE ra.contextid $insql AND ra.roleid = :studentrole
                    AND u.deleted = 0 AND d.fieldid = :fieldid",
                $params
            );
            foreach ($profiles as $profile) {
                $value = trim(preg_replace('/\s+/u', ' ', (string)$profile->data));
                if ($value !== '') {
                    $values[(int)$profile->courseid][(int)$profile->id] = \core_text::strtolower($value);
                }
            }
            $profiles->close();
        }

        foreach ($withgroups as $courseid => [$bygroup, $grouped]) {
            $coursevalues = $values[$courseid] ?? [];
            $matches = [];
            foreach ($bygroup as $groupid => $members) {
                foreach ($members as $userid => $unused) {
                    if (isset($coursevalues[$userid])) {
                        $matches[$coursevalues[$userid]][$groupid] = true;
                    }
                }
            }
            foreach ($coursevalues as $userid => $value) {
                if (isset($grouped[$userid]) || count($matches[$value] ?? []) !== 1) {
                    continue;
                }
                $groupid = (int)array_key_first($matches[$value]);
                $bygroup[$groupid][$userid] = true;
                $grouped[$userid] = true;
            }
            $result[$courseid] = [$bygroup, $grouped];
        }
        return $result;
    }

    /**
     * List course teachers who are explicitly members of each group.
     *
     * @param int $courseid Course identifier.
     * @param int $contextid Course context identifier.
     * @param int $defaultrole Existing attendance teacher role.
     * @return array Teacher names keyed by group ID.
     */
    public static function teachers_by_group(int $courseid, int $contextid, int $defaultrole): array {
        return self::teachers_by_group_courses([$courseid], $defaultrole)[$courseid];
    }

    /**
     * List group teachers for several courses.
     *
     * @param int[] $courseids Course identifiers.
     * @param int $defaultrole Existing attendance teacher role.
     * @return array For each course ID, teacher names keyed by group ID.
     */
    public static function teachers_by_group_courses(array $courseids, int $defaultrole): array {
        global $DB;
        $result = [];
        foreach ($courseids as $courseid) {
            $result[(int)$courseid] = [];
        }
        $roles = array_unique(array_merge([$defaultrole], roles::teachers()));
        [$enrolsql, $enrolparams] = course_teachers::enrolled_sql('gm.userid', 'g.courseid');
        foreach (array_chunk(array_keys($result), self::BATCH) as $batch) {
            [$rolesql, $params] = $DB->get_in_or_equal($roles, SQL_PARAMS_NAMED, 'teacher');
            [$coursesql, $courseparams] = $DB->get_in_or_equal($batch, SQL_PARAMS_NAMED, 'mtc');
            $params += $courseparams + $enrolparams + ['ctxlevel' => CONTEXT_COURSE];
            $records = $DB->get_recordset_sql(
                "SELECT gm.id, g.courseid, gm.groupid, u.firstname, u.lastname
                   FROM {groups_members} gm
                   JOIN {groups} g ON g.id = gm.groupid
                   JOIN {context} ctx ON ctx.instanceid = g.courseid AND ctx.contextlevel = :ctxlevel
                   JOIN {user} u ON u.id = gm.userid AND u.deleted = 0
                  WHERE g.courseid $coursesql
                    AND EXISTS (
                        SELECT 1 FROM {role_assignments} ra
                         WHERE ra.userid = gm.userid AND ra.contextid = ctx.id
                           AND ra.roleid $rolesql
                    )
                    AND u.suspended = 0 AND $enrolsql
               ORDER BY u.lastname, u.firstname, gm.id",
                $params
            );
            foreach ($records as $record) {
                $result[(int)$record->courseid][(int)$record->groupid][] = $record->firstname . ' ' . $record->lastname;
            }
            $records->close();
        }
        return $result;
    }
}
