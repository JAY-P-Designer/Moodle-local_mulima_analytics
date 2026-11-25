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
 * Activity access report queries.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Queries of the activity access report.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access_report {
    /**
     * Internal read model. Callers must enforce report capability and validate parameters.
     */
    public static function read(string $op, array $params): array {
        global $DB;
        if ($op === 'indexstatus') {
            return ['ok' => true, 'index' => access_index::status()];
        }
        $generation = in_array($op, ['cats', 'courses'], true) ? 0 : access_index::require_generation();
        switch ($op) {
            // ── Sub-categories of a period ────────────────────────────────────
            case 'cats':
                $period = $params['period'];
                $parent = $params['parent'];
                $out = \local_mulima_analytics\local\access_filters::children($period, $parent);
                return ['ok' => true, 'cats' => $out];

            // ── Courses in period/category ────────────────────────────────────
            case 'courses':
                $period = $params['period'];
                $catid  = $params['catid'];
                $courses = \local_mulima_analytics\local\access_filters::courses($period, $catid, 0, $params['descendants']);
                $out = [];
                foreach ($courses as $c) {
                    $out[] = ['id' => (int)$c->id, 'name' => $c->fullname, 'short' => $c->shortname];
                }
                return ['ok' => true, 'courses' => $out];

            // ── Panoramic: all courses summary ───────────────────────────────
            case 'videos':
                $rows = \local_mulima_analytics\local\video_inventory::report(
                    $params['period'],
                    $params['catid'],
                    $params['courseid'],
                    $params['descendants']
                );
                return ['ok' => true, 'videos' => $rows];

            case 'panoramic':
                $period = $params['period'];
                $catid  = $params['catid'];
                $all = \local_mulima_analytics\local\access_filters::courses($period, $catid, 0, $params['descendants']);
                if (empty($all)) {
                    return ['ok' => true, 'courses' => []];
                }
                $cids = array_keys($all);
                [$cidsql, $cidp] = $DB->get_in_or_equal($cids, SQL_PARAMS_NAMED, 'ci');
                $vrows = $DB->get_records_sql(
                    "SELECT courseid, SUM(views) AS v, COUNT(DISTINCT userid) AS s
             FROM {local_mulima_analytics_views}
             WHERE courseid $cidsql AND generation = {$generation}
             GROUP BY courseid",
                    $cidp
                );
                $vmap = [];
                foreach ($vrows as $r) {
                    $vmap[(int)$r->courseid] = [(int)$r->v, (int)$r->s];
                }
                $erows = $DB->get_records_sql(
                    "SELECT e.courseid, COUNT(DISTINCT ue.userid) AS cnt
             FROM {user_enrolments} ue JOIN {enrol} e ON e.id=ue.enrolid
             JOIN {user} u ON u.id=ue.userid
             WHERE e.courseid $cidsql AND ue.status=0 AND u.deleted=0
             GROUP BY e.courseid",
                    $cidp
                );
                $emap = [];
                foreach ($erows as $r) {
                    $emap[(int)$r->courseid] = (int)$r->cnt;
                }
                $catids = array_unique(array_map(function ($co) {
                    return (int)$co->category;
                }, $all));
                [$cnsql, $cnp] = $DB->get_in_or_equal($catids, SQL_PARAMS_NAMED, 'cn');
                $catrecs = $DB->get_records_select('course_categories', "id $cnsql", $cnp, '', 'id,name');
                $cnames = [];
                foreach ($catrecs as $cr) {
                    $cnames[$cr->id] = $cr->name;
                }
                $out = [];
                foreach ($all as $co) {
                    $cid = (int)$co->id;
                    $st = $vmap[$cid] ?? [0, 0];
                    $out[] = ['id' => $cid, 'name' => $co->fullname, 'short' => $co->shortname,
                    'cat' => $cnames[(int)$co->category] ?? '', 'views' => $st[0], 'students' => $st[1], 'enrolled' => $emap[$cid] ?? 0];
                }
                usort($out, function ($a, $b) {
                    return $b['views'] - $a['views'];
                });
                return ['ok' => true, 'courses' => $out];

            // ── Activities + access stats for a course ────────────────────────
            case 'activities':
                $courseid = $params['courseid'];
                $course   = $DB->get_record('course', ['id' => $courseid], 'id,fullname,shortname');
                if (!$course) {
                    throw new \invalid_parameter_exception('Unknown course.');
                }

                // ── 1. Enrolled student count (single query) ──────────────────
                $totalenrolled = (int)$DB->get_field_sql(
                    "SELECT COUNT(DISTINCT ue.userid)
             FROM {user_enrolments} ue
             JOIN {enrol} e ON e.id = ue.enrolid
             JOIN {user} u ON u.id = ue.userid
             WHERE e.courseid = :cid AND ue.status = 0 AND u.deleted = 0",
                    ['cid' => $courseid]
                );

                // ── 2. ALL log stats for this course in ONE query (replaces N queries) ──
                // Instead of querying logstore per-activity in a loop,
                // we fetch total_views + unique_users for ALL cmids at once.
                $logstats = [];
                // recordset (not get_records_sql) so NULL/duplicate first columns can never
                // corrupt or abort the result - and no silent catch masking real errors.
                $rs = $DB->get_recordset_sql(
                    "SELECT l.cmid AS cmid,
                    SUM(l.views) AS total_views,
                    COUNT(DISTINCT l.userid) AS unique_users
             FROM {local_mulima_analytics_views} l
             WHERE l.courseid = :cid AND l.generation = {$generation} AND l.cmid IS NOT NULL
             GROUP BY l.cmid",
                    ['cid' => $courseid]
                );
                foreach ($rs as $r) {
                    $logstats[(int)$r->cmid] = [
                    'total_views'  => (int)$r->total_views,
                    'unique_users' => (int)$r->unique_users,
                    ];
                }
                $rs->close();

                // ── 3. Course modules list (single query) ─────────────────────
                $cms = $DB->get_records_sql(
                    "SELECT cm.id AS cmid, m.name AS modname, cm.instance,
                    cs.section AS section_num, cs.name AS section_name_raw
             FROM {course_modules} cm
             JOIN {modules} m ON m.id = cm.module
             JOIN {course_sections} cs ON cs.id = cm.section
             WHERE cm.course = :cid AND cm.visible = 1 AND cm.deletioninprogress = 0
             ORDER BY cs.section, cm.id",
                    ['cid' => $courseid]
                );

                // ── 4. Activity names - one query per module type (batch) ─────
                // Groups all instances of the same type (e.g., all assigns) and
                // fetches their names in a single IN() query per type.
                $bytype = [];
                foreach ($cms as $cm) {
                    $bytype[$cm->modname][(int)$cm->instance] = true;
                }
                $names = []; // $names[$modname][$instance_id] = 'Name'
                foreach ($bytype as $modname => $instances) {
                    try {
                        $ids = array_keys($instances);
                        [$insql, $inparams] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'i');
                        $recs = $DB->get_records_select($modname, "id $insql", $inparams, '', 'id,name');
                        foreach ($recs as $r) {
                            $names[$modname][(int)$r->id] = $r->name;
                        }
                    } catch (\Throwable $e) {
                        // The module table may not exist (uninstalled plugin); its names are skipped.
                        $names[$modname] = $names[$modname] ?? [];
                    }
                }

                // ── 5. Build result array ─────────────────────────────────────
                $activities  = [];
                $totalviews = 0;
                foreach ($cms as $cm) {
                    $name = $names[$cm->modname][(int)$cm->instance] ?? null;
                    if (empty($name)) {
                        continue;
                    }

                    $stats  = $logstats[(int)$cm->cmid] ?? null;
                    $views  = $stats ? $stats['total_views'] : 0;
                    $unique = $stats ? $stats['unique_users'] : 0;
                    $totalviews += $views;

                    $sectionlabel = !empty($cm->section_name_raw)
                    ? $cm->section_name_raw
                    : get_string('section_n', 'local_mulima_analytics', $cm->section_num);

                    $activities[] = [
                    'cmid'            => (int)$cm->cmid,
                    'name'            => $name,
                    'modname'         => $cm->modname,
                    'section_name'    => $sectionlabel,
                    'total_views'     => $views,
                    'unique_students' => $unique,
                    'enrolled'        => $totalenrolled,
                    ];
                }

                // Sort by views descending (done in PHP, no extra query)
                usort($activities, function ($a, $b) {
                    return $b['total_views'] - $a['total_views'];
                });

                // Match the exact returned activity set; a viewer of multiple activities counts once.
                $totaluserswithaccess = \local_mulima_analytics\local\access_metrics::unique_users(
                    $courseid,
                    $generation,
                    array_column($activities, 'cmid')
                );

                return [
            'ok'          => true,
            'course_name' => $course->fullname,
            'activities'  => $activities,
            'stats'       => [
                'total_views' => $totalviews,
                'students'    => $totaluserswithaccess,
                'enrolled'    => $totalenrolled,
            ],
            ];

            // ── Per-user detail for one activity ─────────────────────────────
            case 'detail':
                $cmid     = $params['cmid'];
                $courseid = $params['courseid'];

                // All events at this module context, grouped by user (single JOIN query)
                $rows = $DB->get_records_sql(
                    "SELECT l.userid, u.firstname, u.lastname, u.email,
                    SUM(l.views) AS views,
                    MIN(l.firstaccess) AS first_access,
                    MAX(l.lastaccess) AS last_access
             FROM {local_mulima_analytics_views} l
             JOIN {user} u ON u.id = l.userid AND u.deleted = 0
             WHERE l.cmid = :cmid
               AND l.generation = {$generation}
             GROUP BY l.userid, u.firstname, u.lastname, u.email
             ORDER BY views DESC",
                    ['cmid' => $cmid]
                );

                $playback = \local_mulima_analytics\local\playback::totals($cmid);
                $students    = [];
                $totalviews = 0;
                $firstts    = 0;
                foreach ($rows as $r) {
                    $totalviews += (int)$r->views;
                    if (!$firstts || $r->first_access < $firstts) {
                        $firstts = (int)$r->first_access;
                    }
                    $students[] = [
                    'fullname'     => trim($r->firstname . ' ' . $r->lastname),
                    'email'        => $r->email,
                    'playback' => \local_mulima_analytics\local\playback::display(isset($playback[$r->userid]) ? $playback[$r->userid]->seconds : null),
                    'views'        => (int)$r->views,
                    'first_access' => userdate($r->first_access, '%d/%m/%Y %H:%M'),
                    'last_access'  => userdate($r->last_access, '%d/%m/%Y %H:%M'),
                    ];
                }

                return ['ok' => true, 'students' => $students, 'total_views' => $totalviews,
            'first_overall' => $firstts ? userdate($firstts, '%d/%m/%Y') : '-'];

            default:
                throw new \invalid_parameter_exception('Unknown report operation.');
        }
    }
}
