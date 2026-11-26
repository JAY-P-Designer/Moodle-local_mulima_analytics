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
 * Teacher activity report queries.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Teacher activity and forum participation, shared by the screen and export.
 */
final class teachers_report {
    /**
     * Builds the teacher activity report for the selected scope.
     *
     * @param int $period
     * @param int $category
     * @param int $course
     * @param int $range
     * @param ?int $now
     * @param bool $recursive
     * @param ?array $scoring
     * @return array
     */
    public static function get(
        int $period,
        int $category = 0,
        int $course = 0,
        int $range = 30,
        ?int $now = null,
        bool $recursive = true,
        ?array $scoring = null
    ): array {
        global $DB;
        $now = $now ?? time();
        $scoring = $scoring ?? teacher_scoring::settings();
        $since = $now - max(1, min(365, $range)) * DAYSECS;
        $courseids = access_filters::course_ids($period, $category, $course, $recursive);
        if (!$courseids) {
            return [];
        }
        // ── Teacher roles ──────────────────────────────────────────
        $teacherroleids = [];
        foreach (['editingteacher', 'teacher', 'manager'] as $shortname) {
            $rid = $DB->get_field('role', 'id', ['shortname' => $shortname]);
            if ($rid) {
                $teacherroleids[] = (int)$rid;
            }
        }
        if (empty($teacherroleids)) {
            $teacherroleids = [3, 4];
        }

        // ── 1. All (teacher, course) pairs in ONE query ────────────
        [$cinsql, $cinparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'co');
        [$rinsql, $rinparams] = $DB->get_in_or_equal($teacherroleids, SQL_PARAMS_NAMED, 'rr');
        $pairs = $DB->get_records_sql(
            "SELECT DISTINCT " . $DB->sql_concat('u.id', "'_'", 'ctx.instanceid') . " AS rk,
                    u.id AS userid, u.firstname, u.lastname, u.email,
                    ctx.instanceid AS courseid, c.fullname AS coursename, ula.timeaccess AS courseaccess
             FROM {role_assignments} ra
             JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = 50
             JOIN {user} u ON u.id = ra.userid AND u.deleted = 0
             JOIN {course} c ON c.id = ctx.instanceid
          LEFT JOIN {user_lastaccess} ula ON ula.userid = u.id AND ula.courseid = c.id
             WHERE ctx.instanceid $cinsql AND ra.roleid $rinsql",
            array_merge($cinparams, $rinparams)
        );

        if (empty($pairs)) {
            return [];
        }

        $teacherids = array_unique(array_map(function ($p) {
            return (int)$p->userid;
        }, $pairs));

        $mrows = teacher_creation_log::counts($courseids, $pairs, $since, $now);

        $assignments = assignment_progress::get($courseids, $since, $now);

        // Inventory includes every existing forum in the selected teaching courses,
        // including forums created by other teachers, administrators or imports.
        // Exclude activities waiting for asynchronous deletion, but include hidden ones
        // because this is a management report, not a student's availability list.
        [$fcsql, $fcparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'fc');
        $forumjoins = "FROM {forum} f
                       JOIN {course_modules} cm ON cm.instance = f.id AND cm.course = f.course
                       JOIN {modules} md ON md.id = cm.module AND md.name = 'forum'";
        // A LEFT JOIN is essential: an activity with no discussions is still a
        // forum. Inventory and existing topic counts are independent of dates/authors.
        $forums = $DB->get_records_sql(
            "SELECT f.id, f.course AS courseid, f.name, cm.id AS cmid, cm.visible,
                    COUNT(DISTINCT d.id) AS topics
               $forumjoins
          LEFT JOIN {forum_discussions} d ON d.forum = f.id
              WHERE f.course $fcsql AND cm.deletioninprogress = 0
           GROUP BY f.id, f.course, f.name, cm.id, cm.visible
           ORDER BY f.course, f.name, f.id",
            $fcparams
        );
        $forumsbycourse = [];
        foreach ($forums as $forum) {
            $forumsbycourse[(int)$forum->courseid][] = $forum;
        }

        $participation = [];
        if ($forums) {
            [$fisql, $fiparams] = $DB->get_in_or_equal(array_keys($forums), SQL_PARAMS_NAMED, 'fi');
            [$fusql, $fuparams] = $DB->get_in_or_equal($teacherids, SQL_PARAMS_NAMED, 'fu');
            $participation = $DB->get_records_sql(
                "SELECT " . $DB->sql_concat('p.userid', "'_'", 'd.forum') . " AS rk,
                        COUNT(p.id) AS posts,
                        SUM(CASE WHEN p.parent = 0 THEN 1 ELSE 0 END) AS discussions,
                        SUM(CASE WHEN p.parent <> 0 THEN 1 ELSE 0 END) AS replies,
                        MAX(p.created) AS lastpost
                   FROM {forum_discussions} d
                   JOIN {forum_posts} p ON p.discussion = d.id
                  WHERE d.forum $fisql AND p.userid $fusql AND p.deleted = 0
                    AND p.created >= :since AND p.created <= :until
               GROUP BY p.userid, d.forum",
                array_merge($fiparams, $fuparams, ['since' => $since, 'until' => $now])
            );
        }

        // ── 3. Merge ───────────────────────────────────────────────
        $teacherdata = [];
        foreach ($pairs as $p) {
            $uid = (int)$p->userid;
            if (!isset($teacherdata[$uid])) {
                $teacherdata[$uid] = [
                    'userid' => $uid, 'fullname' => trim($p->firstname . ' ' . $p->lastname),
                    'email' => $p->email, 'courses' => [], 'course_details' => [], 'activities' => 0, 'resources' => 0,
                    'graded' => 0, 'forum_posts' => 0, 'forums' => [], 'forums_total' => 0, 'forums_participated' => 0,
                    'forum_discussions' => 0, 'forum_replies' => 0, 'forum_last_ts' => 0,
                    'forum_last_post' => null, '_last_ts' => 0, 'last_access' => null,
                    'assignments' => [], 'assignments_total' => 0, 'submissions_total' => 0,
                    'submissions_graded' => 0, 'submissions_pending' => 0,
                    'submissions_partial' => 0, 'course_scores' => [],
                ];
            }
            $teacherdata[$uid]['courses'][] = $p->coursename;
            // Keep course IDs independently of names: different courses may share a name.
            $teacherdata[$uid]['course_details'][(int)$p->courseid] = [
                'id' => (int)$p->courseid, 'name' => $p->coursename,
            ];
            $m = $mrows[$p->rk] ?? null;
            $coursecounts = ['activities' => (int)($m->acts ?? 0), 'resources' => (int)($m->res ?? 0),
                'graded' => (int)($assignments['graders'][$p->rk] ?? 0), 'forum_posts' => 0];
            if ($m) {
                $teacherdata[$uid]['activities']  += (int)$m->acts;
                $teacherdata[$uid]['resources']   += (int)$m->res;
            }
            // Course access comes from Moodle's dedicated record, independently of log retention.
            $lastaccess = (int)($p->courseaccess ?? 0);
            if ($lastaccess > $teacherdata[$uid]['_last_ts']) {
                $teacherdata[$uid]['_last_ts'] = $lastaccess;
                $teacherdata[$uid]['last_access'] = userdate($lastaccess, '%d/%m/%Y %H:%M');
            }
            $teacherdata[$uid]['graded'] += $assignments['graders'][$p->rk] ?? 0;
            foreach ($assignments['courses'][(int)$p->courseid] ?? [] as $assignment) {
                $assignment['coursename'] = $p->coursename;
                $teacherdata[$uid]['assignments'][] = $assignment;
                $teacherdata[$uid]['assignments_total']++;
                $teacherdata[$uid]['submissions_total'] += $assignment['submitted'];
                $teacherdata[$uid]['submissions_graded'] += $assignment['corrected'];
                $teacherdata[$uid]['submissions_pending'] += $assignment['pending'];
                $teacherdata[$uid]['submissions_partial'] += $assignment['partial'];
            }
            // Only merge a course where this user is a teacher; authorship in a
            // different selected course must not be attributed to their teaching role.
            foreach ($forumsbycourse[(int)$p->courseid] ?? [] as $forum) {
                $f = $participation[$uid . '_' . $forum->id] ?? null;
                $posts = (int)($f->posts ?? 0);
                $discussions = (int)($f->discussions ?? 0);
                $replies = (int)($f->replies ?? 0);
                $lastpost = (int)($f->lastpost ?? 0);
                $teacherdata[$uid]['forums'][] = [
                    'id' => (int)$forum->id, 'cmid' => (int)$forum->cmid,
                    'courseid' => (int)$p->courseid, 'coursename' => $p->coursename,
                    'name' => $forum->name, 'visible' => (bool)$forum->visible,
                    'topics' => (int)$forum->topics, 'participated' => $posts > 0,
                    'posts' => $posts, 'discussions' => $discussions, 'replies' => $replies,
                    'last_ts' => $lastpost,
                    'last_post' => $lastpost ? userdate($lastpost, '%d/%m/%Y %H:%M') : null,
                ];
                $teacherdata[$uid]['forums_total']++;
                $teacherdata[$uid]['forums_participated'] += $posts > 0 ? 1 : 0;
                $teacherdata[$uid]['forum_posts'] += $posts;
                $coursecounts['forum_posts'] += $posts;
                $teacherdata[$uid]['forum_discussions'] += $discussions;
                $teacherdata[$uid]['forum_replies'] += $replies;
                $teacherdata[$uid]['forum_last_ts'] = max($teacherdata[$uid]['forum_last_ts'], $lastpost);
            }
            $teacherdata[$uid]['course_scores'][] = array_merge(
                ['courseid' => (int)$p->courseid, 'coursename' => $p->coursename],
                teacher_scoring::calculate($coursecounts, $scoring)
            );
        }

        $out = [];
        foreach ($teacherdata as $t) {
            $t['courses'] = array_values(array_unique($t['courses']));
            $t['course_details'] = array_values($t['course_details']);
            $t['grading_percent'] = assignment_progress::percent($t['submissions_total'], $t['submissions_graded']);
            $t['grading_level'] = $t['assignments_total'] ?
                assignment_progress::level($t['submissions_total'], $t['submissions_graded'], $t['submissions_partial']) : 'no_assignments';
            // Apply the overall cap once, after summing the raw course contributions.
            $t = array_merge($t, teacher_scoring::calculate($t, $scoring));
            $t['last_ts'] = (int)$t['_last_ts'];
            if ($t['forum_last_ts']) {
                $t['forum_last_post'] = userdate($t['forum_last_ts'], '%d/%m/%Y %H:%M');
            }
            unset($t['_last_ts']);
            $out[] = $t;
        }
        usort($out, function ($a, $b) {
            return $b['score'] - $a['score'];
        });
        return array_values($out);
    }
}
