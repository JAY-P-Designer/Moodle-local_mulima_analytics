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
 * Assessment coverage report queries.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

use moodle_url;

defined('MOODLE_INTERNAL') || die();

/**
 * Queries of the assessment coverage report.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class coverage_report {
    /**
     * Internal read model; callers must validate parameters and enforce coverage capability.
     */
    public static function read(string $op, array $params): array {
        global $DB;
        switch ($op) {
            case 'cats':
                $period = $params['period'];
                $parent = $params['parent'];
                $out = \local_mulima_analytics\local\access_filters::children($period, $parent);
                return ['ok' => true, 'cats' => $out];

            case 'courses':
                $period = $params['period'];
                $catid = $params['catid'];
                $courses = \local_mulima_analytics\local\access_filters::courses(
                    $period,
                    $catid,
                    0,
                    $params['descendants']
                );
                $out = [];
                foreach ($courses as $c) {
                    $out[] = ['id' => (int)$c->id, 'name' => $c->fullname];
                }
                return ['ok' => true, 'courses' => $out];

            // ── Per-discipline assessment overview (batch queries) ────────
            case 'overview':
                $data = $params;
                $period = (int)($data['period'] ?? 0);
                $catid  = (int)($data['catid'] ?? 0);

                $courses = \local_mulima_analytics\local\access_filters::courses($period, $catid, 0, !empty($data['descendants']));
                if (empty($courses)) {
                    return ['ok' => true, 'courses' => []];
                }

                $catnames = [];
                foreach (
                    $DB->get_records_list(
                        'course_categories',
                        'id',
                        array_unique(array_map(static function ($c) {
                            return (int)$c->category;
                        }, $courses)),
                        '',
                        'id,name'
                    ) as $cc
                ) {
                    $catnames[(int)$cc->id] = $cc->name;
                }
                $teachers = self::teachers(array_keys($courses));
                $data = self::activity_data(array_keys($courses));
                $out = [];
                foreach ($courses as $co) {
                    $cid = (int)$co->id;
                    $out[] = [
                        'id' => $cid,
                        'name' => $co->fullname,
                        'short' => $co->shortname,
                        'teachers' => implode(', ', $teachers[$cid] ?? []),
                        'catname' => $catnames[(int)$co->category] ?? '',
                        'course_url' => (new moodle_url('/course/view.php', ['id' => $cid]))->out(false),
                    ] + $data[$cid]['summary'];
                }
                return ['ok' => true, 'courses' => $out];

            case 'acts':
                $cid = (int)$params['courseid'];
                $data = self::activity_data([$cid], true);
                $context = \context_course::instance($cid);
                $setupurl = has_capability('moodle/grade:manage', $context)
                    ? (new moodle_url('/grade/edit/tree/index.php', ['id' => $cid]))->out(false)
                    : '';
                return ['ok' => true, 'grade_setup_url' => $setupurl] + $data[$cid];

            // ── Submissions of one gradable activity ──────────────────────
            case 'detail':
                $itemid = $params['itemid'];
                $it = $DB->get_record('grade_items', ['id' => $itemid], '*', MUST_EXIST);
                $mod = $it->itemmodule;
                $inst = (int)$it->iteminstance;
                $now = time();

                $rows = [];
                if ($mod === 'assign') {
                    $rows = $DB->get_records_sql(
                        "SELECT s.id AS sid, u.id AS userid, u.firstname, u.lastname, u.email,
                        s.timemodified AS ts, g.finalgrade, 1 AS submitted,
                        CASE WHEN g.finalgrade IS NULL THEN 1 ELSE 0 END AS pending
                 FROM {assign_submission} s
                 JOIN {user} u ON u.id = s.userid AND u.deleted = 0
                 LEFT JOIN {grade_grades} g ON g.itemid = :it AND g.userid = s.userid
                 WHERE s.assignment = :a AND s.latest = 1 AND s.status = 'submitted'
                 ORDER BY g.finalgrade IS NULL DESC, s.timemodified ASC",
                        ['it' => $itemid, 'a' => $inst]
                    );
                } else if ($mod === 'quiz') {
                    $rows = $DB->get_records_sql(
                        "SELECT u.id AS sid, u.id AS userid, u.firstname, u.lastname, u.email,
                        MAX(qa.timefinish) AS ts, g.finalgrade, 1 AS submitted,
                        MAX(CASE WHEN qa.sumgrades IS NULL THEN 1 ELSE 0 END) AS pending
                 FROM {quiz_attempts} qa
                 JOIN {user} u ON u.id = qa.userid AND u.deleted = 0
                 LEFT JOIN {grade_grades} g ON g.itemid = :it AND g.userid = qa.userid
                 WHERE qa.quiz = :q AND qa.state = 'finished' AND qa.preview = 0
                 GROUP BY u.id, u.firstname, u.lastname, u.email, g.finalgrade
                 ORDER BY ts ASC",
                        ['it' => $itemid, 'q' => $inst]
                    );
                } else {
                    $rows = $DB->get_records_sql(
                        "SELECT g.id AS sid, u.id AS userid, u.firstname, u.lastname, u.email,
                        g.timemodified AS ts, g.finalgrade, 1 AS submitted, 0 AS pending
                 FROM {grade_grades} g
                 JOIN {user} u ON u.id = g.userid AND u.deleted = 0
                 WHERE g.itemid = :it AND g.finalgrade IS NOT NULL
                 ORDER BY g.finalgrade DESC",
                        ['it' => $itemid]
                    );
                }

                if ($mod === 'assign') {
                    foreach (self::team_submissions('= :teamcourse', ['teamcourse' => (int)$it->courseid], $itemid) as $team) {
                        $rows[] = (object)[
                            'userid' => 0, 'firstname' => $team->groupname ?: get_string('lp_sem_turma', 'local_mulima_analytics'),
                            'lastname' => '', 'email' => '', 'ts' => $team->ts, 'finalgrade' => null,
                            'submitted' => 1, 'pending' => $team->pending, 'team' => true,
                        ];
                    }
                }
                if ($mod === 'assign' || $mod === 'quiz') {
                    $represented = array_fill_keys(array_column($rows, 'userid'), true);
                    // Include gradebook-only grades in the evaluated count without inventing submissions.
                    foreach (
                        $DB->get_records_sql(
                            "SELECT g.id AS sid, u.id AS userid, u.firstname, u.lastname, u.email,
                        0 AS ts, g.finalgrade, 0 AS submitted, 0 AS pending
                   FROM {grade_grades} g JOIN {user} u ON u.id = g.userid AND u.deleted = 0
                  WHERE g.itemid = :itemid AND g.finalgrade IS NOT NULL",
                            ['itemid' => $itemid]
                        ) as $grade
                    ) {
                        if (!isset($represented[$grade->userid])) {
                            $rows[] = $grade;
                        }
                    }
                }

                $out = [];
                foreach ($rows as $r) {
                    $gradedflag = $r->finalgrade !== null;
                    $days = $r->ts ? (int)floor(($now - (int)$r->ts) / 86400) : 0;
                    $out[] = [
                        'fullname'    => trim($r->firstname . ' ' . $r->lastname),
                        'email'       => $r->email,
                        'submitted_at' => $r->ts ? userdate((int)$r->ts, '%d/%m/%Y %H:%M') : null,
                        'days_wait'   => $r->pending ? max(0, $days) : 0,
                        'submitted'   => (bool)$r->submitted,
                        'pending'     => (bool)$r->pending,
                        'team'        => !empty($r->team),
                        'grade'       => $gradedflag ? round((float)$r->finalgrade, 1) : null,
                        'graded'      => $gradedflag,
                    ];
                }
                return ['ok' => true, 'students' => $out,
            'grademax' => round((float)$it->grademax, 5), 'name' => $it->itemname];

            default:
                throw new \invalid_parameter_exception('Unknown coverage operation.');
        }
    }

    /**
     * Load directly assigned teaching staff once per batch, deduplicated by user ID.
     */
    private static function teachers(array $courseids): array {
        global $DB;
        $roleids = roles::teachers();
        if (!$courseids || !$roleids) {
            return [];
        }
        $result = [];
        foreach (array_chunk($courseids, 200) as $batch) {
            [$coursesql, $params] = $DB->get_in_or_equal($batch, SQL_PARAMS_NAMED, 'covcourse');
            [$rolesql, $roleparams] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED, 'covrole');
            $records = $DB->get_records_sql(
                "SELECT ra.id, ctx.instanceid AS courseid, u.id AS userid, u.firstname, u.lastname
                   FROM {role_assignments} ra
                   JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = 50
                   JOIN {user} u ON u.id = ra.userid AND u.deleted = 0
                  WHERE ctx.instanceid $coursesql AND ra.roleid $rolesql
               ORDER BY ctx.instanceid, u.lastname, u.firstname, u.id",
                array_merge($params, $roleparams)
            );
            foreach ($records as $teacher) {
                $result[(int)$teacher->courseid][(int)$teacher->userid] =
                    trim($teacher->firstname . ' ' . $teacher->lastname);
            }
        }
        return $result;
    }

    /**
     * Current team submissions, counted once per group submission. Grades remain per student.
     *
     * @param string $courseclause DML predicate for the course IDs.
     * @param array $params Bound parameters for that predicate.
     * @param int $itemid Restrict the query to an activity when opening a detail.
     * @return array Group submissions with a pending flag.
     */
    private static function team_submissions(string $courseclause, array $params, int $itemid = 0): array {
        global $DB;
        $itemfilter = '';
        if ($itemid) {
            $itemfilter = ' AND i.id = :teamitem';
            $params['teamitem'] = $itemid;
        }
        $rowkey = $DB->sql_concat('i.id', "'_'", 's.id');
        return $DB->get_records_sql(
            "SELECT $rowkey AS rowkey, i.id AS itemid, gr.name AS groupname, s.timemodified AS ts,
                    CASE WHEN COUNT(u.id) > 0 AND COUNT(u.id) = COUNT(g.id) THEN 0 ELSE 1 END AS pending
               FROM {grade_items} i
               JOIN {assign_submission} s ON s.assignment = i.iteminstance AND s.userid = 0
                    AND s.latest = 1 AND s.status = 'submitted'
          LEFT JOIN {groups} gr ON gr.id = s.groupid AND gr.courseid = i.courseid
          LEFT JOIN {groups_members} gm ON gm.groupid = gr.id
          LEFT JOIN {user} u ON u.id = gm.userid AND u.deleted = 0
          LEFT JOIN {grade_grades} g ON g.itemid = i.id AND g.userid = u.id AND g.finalgrade IS NOT NULL
              WHERE i.courseid $courseclause AND i.itemtype = 'mod' AND i.grademax > 0
                    AND i.itemmodule = 'assign' $itemfilter
           GROUP BY i.id, s.id, gr.name, s.timemodified",
            $params
        );
    }

    /**
     * Shared grade-item scope, metrics and coverage points for overview, drill-down and export.
     *
     * @param int[] $courseids Courses already resolved by the caller.
     * @param bool $includerows Include activity rows and links for drill-down.
     * @return array Indexed by course ID.
     */
    private static function activity_data(array $courseids, bool $includerows = false): array {
        global $DB;
        [$courseclause, $courseparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'covc');
        // Only numeric or scale grade items from existing activities contribute to coverage.
        $items = $DB->get_records_sql(
            "SELECT i.id, i.courseid, i.itemname, i.itemmodule, i.iteminstance, i.grademax, i.categoryid, cm.id AS cmid
               FROM {grade_items} i
               JOIN {modules} m ON m.name = i.itemmodule
               JOIN {course_modules} cm ON cm.module = m.id AND cm.course = i.courseid
                    AND cm.instance = i.iteminstance AND cm.deletioninprogress = 0
              WHERE i.courseid $courseclause AND i.itemtype = 'mod' AND i.gradetype IN (1, 2) AND i.grademax > 0
           ORDER BY i.courseid, i.sortorder, i.id",
            $courseparams
        );

        $categories = [];
        $plans = [];
        foreach (
            $DB->get_records_sql(
                "SELECT id, courseid, parent, fullname FROM {grade_categories} WHERE courseid $courseclause",
                $courseparams
            ) as $category
        ) {
            $cid = (int)$category->courseid;
            $categories[$cid][(int)$category->id] = $category;
            $name = \core_text::strtolower(trim(preg_replace('/\s+/u', ' ', $category->fullname)));
            if (in_array($name, ['plano de avaliação', 'plano de avaliacao', 'assessment plan'], true)) {
                $plans[$cid][] = (int)$category->id;
            }
        }

        $graded = $assign = $quiz = [];
        if ($items) {
            // Use the same grade-item scope in all queries; do not count activities that the report does not display.
            $graded = $DB->get_records_sql(
                "SELECT i.id, COUNT(g.id) AS n
                   FROM {grade_items} i
                   JOIN {grade_grades} g ON g.itemid = i.id AND g.finalgrade IS NOT NULL
                   JOIN {user} u ON u.id = g.userid AND u.deleted = 0
                  WHERE i.courseid $courseclause AND i.itemtype = 'mod' AND i.grademax > 0
               GROUP BY i.id",
                $courseparams
            );
            $assign = $DB->get_records_sql(
                "SELECT i.id, COUNT(s.id) AS submitted,
                        SUM(CASE WHEN g.id IS NULL THEN 1 ELSE 0 END) AS pending
                   FROM {grade_items} i
                   JOIN {assign_submission} s ON s.assignment = i.iteminstance
                        AND s.latest = 1 AND s.status = 'submitted'
                   JOIN {user} u ON u.id = s.userid AND u.deleted = 0
              LEFT JOIN {grade_grades} g ON g.itemid = i.id AND g.userid = s.userid AND g.finalgrade IS NOT NULL
                  WHERE i.courseid $courseclause AND i.itemtype = 'mod' AND i.grademax > 0
                        AND i.itemmodule = 'assign'
               GROUP BY i.id",
                $courseparams
            );
            foreach (self::team_submissions($courseclause, $courseparams) as $team) {
                $id = (int)$team->itemid;
                $assign[$id] = $assign[$id] ?? (object)['submitted' => 0, 'pending' => 0];
                $assign[$id]->submitted++;
                $assign[$id]->pending += (int)$team->pending;
            }
            $quiz = $DB->get_records_sql(
                "SELECT i.id, COUNT(DISTINCT qa.userid) AS submitted,
                        COUNT(DISTINCT CASE WHEN qa.sumgrades IS NULL THEN qa.userid ELSE NULL END) AS pending
                   FROM {grade_items} i
                   JOIN {quiz_attempts} qa ON qa.quiz = i.iteminstance AND qa.state = 'finished' AND qa.preview = 0
                   JOIN {user} u ON u.id = qa.userid AND u.deleted = 0
                  WHERE i.courseid $courseclause AND i.itemtype = 'mod' AND i.grademax > 0
                        AND i.itemmodule = 'quiz'
               GROUP BY i.id",
                $courseparams
            );
        }

        $data = [];
        foreach ($courseids as $cid) {
            $data[$cid] = [
                'summary' => ['n_items' => 0, 'points' => 0.0, 'graded' => 0, 'submitted' => 0, 'pending' => 0,
                    'plan_found' => count($plans[$cid] ?? []) === 1, 'outside_plan' => 0,
                    'plan_unverified' => 0, 'outside_plan_names' => ''],
                'acts' => [],
            ];
        }
        foreach ($items as $item) {
            $id = (int)$item->id;
            $cid = (int)$item->courseid;
            $module = $item->itemmodule;
            $plan = count($plans[$cid] ?? []) === 1 ? $plans[$cid][0] : 0;
            $parent = (int)$item->categoryid;
            $seen = [];
            $planstatus = 'unknown';
            if ($plan) {
                while ($parent && isset($categories[$cid][$parent]) && !isset($seen[$parent])) {
                    if ($parent === $plan) {
                        $planstatus = 'inside';
                        break;
                    }
                    $seen[$parent] = true;
                    $parent = (int)$categories[$cid][$parent]->parent;
                }
                if ($parent === 0 && $seen) {
                    $planstatus = 'outside';
                }
            }
            $marked = (int)($graded[$id]->n ?? 0);
            $counts = $module === 'assign' ? ($assign[$id] ?? null) : ($quiz[$id] ?? null);
            $submitted = in_array($module, ['assign', 'quiz'], true) ? (int)($counts->submitted ?? 0) : $marked;
            $pending = (int)($counts->pending ?? 0);
            $max = (float)$item->grademax;
            $summary = &$data[$cid]['summary'];
            $summary['n_items']++;
            $summary['points'] += $max;
            $summary['graded'] += $marked;
            $summary['submitted'] += $submitted;
            $summary['pending'] += $pending;
            if ($planstatus === 'outside') {
                $summary['outside_plan']++;
                $summary['outside_plan_names'] .= ($summary['outside_plan_names'] !== '' ? '; ' : '') . $item->itemname;
            } else if ($planstatus === 'unknown') {
                $summary['plan_unverified']++;
            }
            unset($summary);
            if ($includerows) {
                $cmid = (int)$item->cmid;
                $linkparams = $module === 'assign' ? ['id' => $cmid, 'action' => 'grading'] : ['id' => $cmid];
                $data[$cid]['acts'][] = [
                    'itemid' => $id,
                    'name' => $item->itemname ?: get_string('sem_nome', 'local_mulima_analytics'),
                    'module' => $module,
                    'plan_status' => $planstatus,
                    'grade_category' => $categories[$cid][(int)$item->categoryid]->fullname ?? '',
                    'grademax' => round($max, 5),
                    'submitted' => $submitted,
                    'graded' => $marked,
                    'pending' => $pending,
                    'grade_url' => $cmid ? (new moodle_url('/mod/' . $module . '/view.php', $linkparams))->out(false) : '',
                ];
            }
        }
        foreach ($data as &$course) {
            $course['summary']['points'] = round($course['summary']['points'], 5);
        }
        unset($course);
        return $data;
    }
}
