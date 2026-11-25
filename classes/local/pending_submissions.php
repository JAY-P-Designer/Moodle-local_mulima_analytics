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
 * On-demand pending assessment student list.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Read-only, activity-scoped student details; never included in the inventory.
 */
final class pending_submissions {
    /** @var int Number of students returned per page. */
    const PAGE_SIZE = 50;

    /**
     * Lists the students whose work awaits grading for one assessment.
     *
     * @param int $period
     * @param int $category
     * @param int $courseid
     * @param bool $recursive
     * @param int $cmid
     * @param int $page
     * @param string $query
     * @return array
     */
    public static function get(
        int $period,
        int $category,
        int $courseid,
        bool $recursive,
        int $cmid,
        int $page = 0,
        string $query = ''
    ): array {
        global $DB;
        access::require_report('assessments');
        if ($period <= 0 || $cmid <= 0 || $page < 0 || $page > 100000) {
            throw new \invalid_parameter_exception('Invalid pending submission scope');
        }
        $records = $DB->get_records_sql("SELECT cm.id, cm.course, cm.instance, md.name AS modname
            FROM {course_modules} cm JOIN {modules} md ON md.id = cm.module
            WHERE cm.id = :cmid AND cm.deletioninprogress = 0 AND md.name IN ('assign','quiz')", ['cmid' => $cmid]);
        $module = reset($records);
        if (!$module || ($courseid && $courseid !== (int)$module->course)) {
            throw new \invalid_parameter_exception('Invalid assessment');
        }
        access_filters::courses($period, $category, (int)$module->course, $recursive);
        $context = \context_module::instance($cmid);
        $isassign = $module->modname === 'assign';
        $activity = $DB->get_record($module->modname, ['id' => $module->instance], '*', MUST_EXIST);
        $cm = get_coursemodule_from_id($module->modname, $cmid, (int)$module->course, false, MUST_EXIST);
        $result = ['rows' => [], 'total' => 0, 'students' => 0, 'units' => 0,
            'page' => 0, 'pagesize' => self::PAGE_SIZE, 'query' => $query,
            'unit' => $isassign ? (!empty($activity->teamsubmission) ? 'groups' : 'submissions') : 'attempts',
            'restricted' => '', 'name' => $activity->name,
            'gradingurl' => (new \moodle_url(
                $isassign ? '/mod/assign/view.php' : '/mod/quiz/report.php',
                $isassign ? ['id' => $cmid, 'action' => 'grading'] : ['id' => $cmid, 'mode' => 'grading']
            ))->out(false)];
        $allowed = $isassign ? (has_capability('mod/assign:grade', $context) ||
            has_capability('mod/assign:viewgrades', $context)) : has_capability('mod/quiz:viewreports', $context);
        if (!$allowed) {
            $result['restricted'] = 'permission';
            return $result;
        }
        if (
            $isassign && !empty($activity->blindmarking) && empty($activity->revealidentities) &&
                !has_capability('mod/assign:viewblinddetails', $context)
        ) {
            $result['restricted'] = 'anonymous';
            return $result;
        }
        // A course-wide identity list must not bypass separate-group restrictions.
        if (
            groups_get_activity_groupmode($cm) == SEPARATEGROUPS &&
                !has_capability('moodle/site:accessallgroups', $context)
        ) {
            $result['restricted'] = 'groups';
            return $result;
        }
        if ($isassign && !empty($activity->nosubmissions)) {
            return $result;
        }
        [$sql, $params] = $isassign ? self::assignment_sql($activity) : self::quiz_sql((int)$activity->id);
        $from = "FROM ($sql) pending LEFT JOIN {user} u ON u.id = pending.userid";
        $totals = $DB->get_records_sql("SELECT COUNT(*) AS total, COUNT(DISTINCT pending.unitid) AS units,
            COUNT(DISTINCT CASE WHEN pending.userid > 0 THEN pending.userid ELSE NULL END) AS students $from", $params);
        $total = reset($totals);
        $result['total'] = (int)$total->total;
        $result['units'] = (int)$total->units;
        $result['students'] = (int)$total->students;
        $query = trim(\core_text::substr($query, 0, 100));
        $result['query'] = $query;
        if ($query !== '') {
            $name = $DB->sql_concat('u.firstname', "' '", 'u.lastname');
            $from .= ' WHERE ' . $DB->sql_like($name, ':studentquery', false);
            $params['studentquery'] = '%' . $DB->sql_like_escape($query) . '%';
            $filtered = $DB->get_records_sql("SELECT COUNT(*) AS total $from", $params);
            $result['total'] = (int)reset($filtered)->total;
        }
        $page = min($page, max(0, (int)ceil($result['total'] / self::PAGE_SIZE) - 1));
        $result['page'] = $page;
        $records = $DB->get_records_sql("SELECT pending.rk, pending.userid, pending.unitid, pending.groupid,
            pending.groupname, pending.attempt, pending.modified, pending.reason,
            u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
            $from ORDER BY pending.modified, pending.unitid, pending.userid", $params, $page * self::PAGE_SIZE, self::PAGE_SIZE);
        $now = time();
        foreach ($records as $row) {
            $url = $result['gradingurl'];
            if ($isassign && $row->userid > 0) {
                $url = (new \moodle_url('/mod/assign/view.php', [
                    'id' => $cmid, 'action' => 'grader', 'userid' => (int)$row->userid]))->out(false);
            } else if (!$isassign) {
                $url = (new \moodle_url('/mod/quiz/review.php', ['attempt' => (int)$row->unitid]))->out(false);
            }
            $result['rows'][] = [
                'name' => $row->userid ? fullname($row, has_capability('moodle/site:viewfullnames', $context)) :
                    get_string('assessment_pending_no_members', 'local_mulima_analytics'),
                'group' => $result['unit'] === 'groups' ? ($row->groupname ?: get_string(
                    'assessment_pending_default_group',
                    'local_mulima_analytics'
                )) : '',
                'attempt' => (int)$row->attempt, 'submitted' => userdate(
                    (int)$row->modified,
                    get_string('strftimedatetimeshort', 'langconfig')
                ),
                'days' => (int)floor(max(0, $now - (int)$row->modified) / DAYSECS),
                'reason' => $row->reason, 'url' => $url,
            ];
        }
        return $result;
    }

    /**
     * Same predicates as assignment_progress, including NULL-safe pending logic.
     */
    private static function assignment_sql(\stdClass $assignment): array {
        global $DB;
        $params = ['assignmentid' => $assignment->id];
        $corrected = assignment_progress::corrected_sql();
        if (!empty($assignment->teamsubmission)) {
            [$members, $memberparams] = assignment_progress::members_sql([(int)$assignment->id]);
            $params = array_merge($params, $memberparams);
            $users = "LEFT JOIN ($members) members ON members.assignment = s.assignment AND members.groupid = s.groupid
                LEFT JOIN {groups} gr ON gr.id = s.groupid AND gr.courseid = a.course";
            $userid = 'members.userid';
            $groupname = 'gr.name';
            $where = 's.userid = 0';
        } else {
            $users = 'JOIN {user} student ON student.id = s.userid AND student.deleted = 0';
            $userid = 's.userid';
            $groupname = "''";
            $where = 's.userid > 0';
        }
        $key = $DB->sql_concat('s.id', "'_'", "COALESCE($userid, 0)");
        $sql = "SELECT $key AS rk, COALESCE($userid, 0) AS userid, s.id AS unitid, s.groupid,
                $groupname AS groupname, s.attemptnumber + 1 AS attempt, s.timemodified AS modified,
                CASE WHEN $userid IS NULL THEN 'no_members'
                     WHEN g.id IS NULL OR ((g.grade IS NULL OR g.grade < 0) AND NOT (a.grade = 0 AND g.grader > 0))
                          THEN 'ungraded'
                     WHEN g.timemodified < s.timemodified THEN 'resubmitted'
                     ELSE 'workflow' END AS reason
            FROM {assign_submission} s JOIN {assign} a ON a.id = s.assignment $users
            LEFT JOIN {assign_grades} g ON g.assignment = s.assignment AND g.userid = $userid
                AND g.attemptnumber = s.attemptnumber
            LEFT JOIN {assign_user_flags} uf ON uf.assignment = a.id AND uf.userid = $userid
            WHERE s.assignment = :assignmentid AND a.nosubmissions = 0 AND s.latest = 1
                AND s.status = 'submitted' AND $where
                AND CASE WHEN $corrected THEN 1 ELSE 0 END = 0";
        return [$sql, $params];
    }

    /**
     * One evaluation per finished attempt. Answer states only determine whether it is pending.
     */
    private static function quiz_sql(int $quizid): array {
        $pendinganswer = quiz_progress::pending_answer_sql();
        $sql = "SELECT q.id AS rk, q.userid, q.id AS unitid, 0 AS groupid, '' AS groupname,
                q.attempt, q.timefinish AS modified,
                CASE WHEN q.pendinganswers > 0 THEN 'evaluation' ELSE 'attempt_total' END AS reason
            FROM (SELECT att.id, att.userid, att.attempt, att.timefinish, att.sumgrades,
                    SUM(CASE WHEN $pendinganswer THEN 1 ELSE 0 END) AS pendinganswers
                FROM {quiz_attempts} att JOIN {user} student ON student.id = att.userid AND student.deleted = 0
                LEFT JOIN {question_attempts} qa ON qa.questionusageid = att.uniqueid
                LEFT JOIN {question_attempt_steps} st ON st.questionattemptid = qa.id
                    AND NOT EXISTS (SELECT 1 FROM {question_attempt_steps} newer
                        WHERE newer.questionattemptid = qa.id AND newer.sequencenumber > st.sequencenumber)
                WHERE att.quiz = :quizid AND att.state = 'finished' AND att.preview = 0
                GROUP BY att.id, att.userid, att.attempt, att.timefinish, att.sumgrades) q
            WHERE q.pendinganswers > 0 OR q.sumgrades IS NULL";
        return [$sql, ['quizid' => $quizid]];
    }
}
