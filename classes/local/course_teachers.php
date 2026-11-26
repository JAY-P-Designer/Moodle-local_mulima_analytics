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
 * Teachers of a course, as shown in the course participants.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

/**
 * Resolves the teachers of courses.
 *
 * A teacher is a user who holds a teaching role (editing or non-editing teacher, or a custom role
 * based on them) assigned in the course itself and who has an active enrolment in that course.
 * Roles assigned at system or category level are ignored, so site staff that are not
 * participants of a course are never reported as its teachers.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_teachers {
    /** @var int Number of courses per query. */
    private const BATCH = 200;

    /**
     * SQL condition requiring an active enrolment of a user in a course.
     *
     * @param string $userid SQL expression of the user ID.
     * @param string $courseid SQL expression of the course ID.
     * @param string $prefix Unique prefix for the named parameters.
     * @return array [sql, params]
     */
    public static function enrolled_sql(string $userid, string $courseid, string $prefix = 'cten'): array {
        $now = round(time(), -2);
        $sql = "EXISTS (SELECT 1
                          FROM {enrol} {$prefix}e
                          JOIN {user_enrolments} {$prefix}ue ON {$prefix}ue.enrolid = {$prefix}e.id
                         WHERE {$prefix}e.courseid = {$courseid} AND {$prefix}ue.userid = {$userid}
                           AND {$prefix}e.status = :{$prefix}estatus AND {$prefix}ue.status = :{$prefix}uestatus
                           AND {$prefix}ue.timestart <= :{$prefix}now1
                           AND ({$prefix}ue.timeend = 0 OR {$prefix}ue.timeend > :{$prefix}now2))";
        return [$sql, [
            "{$prefix}estatus" => ENROL_INSTANCE_ENABLED,
            "{$prefix}uestatus" => ENROL_USER_ACTIVE,
            "{$prefix}now1" => $now,
            "{$prefix}now2" => $now,
        ]];
    }

    /**
     * Teachers of the given courses.
     *
     * @param int[] $courseids Course IDs.
     * @param int[]|null $roleids Teaching role IDs; defaults to all teacher-based roles.
     * @return array Teacher records (id, name fields, email) keyed by course ID and user ID,
     *               ordered by last name, first name and ID.
     */
    public static function for_courses(array $courseids, ?array $roleids = null): array {
        global $DB;
        $roleids = $roleids ?? roles::teachers();
        $courseids = array_values(array_unique(array_map('intval', $courseids)));
        if (!$courseids || !$roleids) {
            return [];
        }
        $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        [$enrolsql, $enrolparams] = self::enrolled_sql('ra.userid', 'ctx.instanceid');
        $result = [];
        foreach (array_chunk($courseids, self::BATCH) as $batch) {
            [$coursesql, $params] = $DB->get_in_or_equal($batch, SQL_PARAMS_NAMED, 'ctc');
            [$rolesql, $roleparams] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED, 'ctr');
            $rs = $DB->get_recordset_sql(
                "SELECT DISTINCT " . $DB->sql_concat('ctx.instanceid', "'_'", 'u.id') . " AS rowkey,
                        ctx.instanceid AS courseid, u.id, u.email, $namefields
                   FROM {role_assignments} ra
                   JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :ctxlevel
                   JOIN {user} u ON u.id = ra.userid AND u.deleted = 0 AND u.suspended = 0
                  WHERE ctx.instanceid $coursesql AND ra.roleid $rolesql AND $enrolsql
               ORDER BY u.lastname, u.firstname, u.id",
                $params + $roleparams + $enrolparams + ['ctxlevel' => CONTEXT_COURSE]
            );
            foreach ($rs as $row) {
                $courseid = (int)$row->courseid;
                unset($row->rowkey, $row->courseid);
                $result[$courseid][(int)$row->id] = $row;
            }
            $rs->close();
        }
        return $result;
    }
}
