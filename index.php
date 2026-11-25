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
 * Learning Analytics dashboard.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
\local_mulima_analytics\local\access::require_report('dashboard');

// Prevent browser caching - always fetch fresh data.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

\local_mulima_analytics\local\page::setup('index.php', get_string('pagetitle', 'local_mulima_analytics'));

$maxpoints = (int)(get_config('local_mulima_analytics', 'maxpoints') ?: 800);
$exporturl = (new moodle_url('/local/mulima_analytics/export.php'))->out(false);
$settingsurl = (new moodle_url('/local/mulima_analytics/presenca_config.php'))->out(false);
$detailurlvalue = (new moodle_url('/local/mulima_analytics/detail.php'))->out(false);

// ── Load all courses ──
$where = 'id <> :siteid';
$params = ['siteid' => SITEID];

$courses = $DB->get_records_select('course', $where, $params, 'fullname', 'id,fullname,shortname,category');
$courseids = array_keys($courses);

// ── Pre-load all data in batch ──
$catnames = [];
$allitems = [];
$gradedids = [];
$teachers = [];
$catpaths = [];

if (!empty($courseids)) {
    // Categories.
    $catids = array_unique(array_map(function ($c) {
        return (int)$c->category;
    }, $courses));
    if (!empty($catids)) {
        [$s, $p] = $DB->get_in_or_equal($catids, SQL_PARAMS_NAMED, 'cn');
        foreach ($DB->get_records_select('course_categories', "id $s", $p, '', 'id,name,path') as $r) {
            $catnames[(int)$r->id] = $r->name;
            $catpaths[(int)$r->id] = $r->path;
        }
    }

    // Grade items.
    [$ci1, $cp1] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'a1');
    $recs = $DB->get_records_select(
        'grade_items',
        "courseid $ci1 AND itemtype = 'mod' AND grademax > 0",
        $cp1,
        'courseid,sortorder',
        'id,courseid,itemname,itemmodule,grademax,categoryid',
    );
    // Load PA categories and their configured totals.
    $pacategories = [];
    $patotals = [];
    if (!empty($courseids)) {
        $parecs = $DB->get_records_select(
            'grade_categories',
            "fullname = 'Plano de Avaliação' AND courseid $ci1",
            $cp1,
            '',
            'id,courseid'
        );
        foreach ($parecs as $pr) {
            $pacategories[(int)$pr->courseid] = (int)$pr->id;
        }

        // Get the configured grademax from the PA category grade_item (Frequência total).
        if (!empty($pacategories)) {
            $pacatids = array_values($pacategories);
            [$pasql, $paparams] = $DB->get_in_or_equal($pacatids, SQL_PARAMS_NAMED, 'pt');
            $pagirecs = $DB->get_records_select(
                'grade_items',
                "itemtype = 'category' AND iteminstance $pasql",
                $paparams,
                '',
                'id,courseid,grademax'
            );
            foreach ($pagirecs as $pgi) {
                $patotals[(int)$pgi->courseid] = (int)$pgi->grademax;
            }
        }
    }

    // Reuse one graded-item lookup for the dashboard totals and forum inclusion.
    $sql = "SELECT gi.id
              FROM {grade_items} gi
             WHERE gi.courseid $ci1 AND gi.itemtype = 'mod' AND gi.grademax > 0
               AND EXISTS (SELECT 1 FROM {grade_grades} gg
                            WHERE gg.itemid = gi.id AND gg.finalgrade IS NOT NULL)";
    foreach ($DB->get_records_sql($sql, $cp1) as $item) {
        $gradedids[(int)$item->id] = true;
    }

    foreach ($recs as $gi) {
        // Forums only count as assessments if they have a final grade.
        if ($gi->itemmodule === 'forum' && !isset($gradedids[(int)$gi->id])) {
            continue;
        }
        $allitems[(int)$gi->courseid][] = $gi;
    }

    // Teachers.
    [$ci3, $cp3] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'a3');
    $teacherroleids = \local_mulima_analytics\local\roles::teachers() ?: [0];
    [$trsql, $trparams] = $DB->get_in_or_equal($teacherroleids, SQL_PARAMS_NAMED, 'tr');
    $sql = "SELECT ra.id as raid, ctx.instanceid as cid, u.firstname, u.lastname
              FROM {role_assignments} ra
              JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = 50
              JOIN {user} u ON u.id = ra.userid AND u.deleted = 0
             WHERE ra.roleid $trsql AND ctx.instanceid $ci3
          ORDER BY u.lastname";
    foreach ($DB->get_records_sql($sql, array_merge($trparams, $cp3)) as $t) {
        $k = (int)$t->cid;
        $n = $t->firstname . ' ' . $t->lastname;
        if (!isset($teachers[$k])) {
            $teachers[$k] = [];
        }
        if (!in_array($n, $teachers[$k])) {
            $teachers[$k][] = $n;
        }
    }
}

// ── Unique students count ──
$uniquestudents = 0;
if (!empty($courseids)) {
    $studentroleids = \local_mulima_analytics\local\roles::students() ?: [0];
    [$srsql, $srparams] = $DB->get_in_or_equal($studentroleids, SQL_PARAMS_NAMED, 'sr');
    [$ci6, $cp6] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'a6');
    $uniquestudents = (int)$DB->count_records_sql(
        "SELECT COUNT(DISTINCT ra.userid)
           FROM {role_assignments} ra
           JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = 50
           JOIN {user} u ON u.id = ra.userid AND u.deleted = 0 AND u.suspended = 0
          WHERE ra.roleid $srsql AND ctx.instanceid $ci6
            AND EXISTS (SELECT 1
                          FROM {enrol} e
                          JOIN {user_enrolments} ue ON ue.enrolid = e.id
                         WHERE e.courseid = ctx.instanceid AND e.status = 0
                           AND ue.userid = ra.userid AND ue.status = 0)",
        array_merge($srparams, $cp6)
    );
}

// ── Build rows ──
$rows = [];
$totals = ['courses' => 0, 'eval' => 0, 'graded' => 0, 'ungraded' => 0];
foreach ($courses as $co) {
    $cid = (int)$co->id;
    $items = $allitems[$cid] ?? [];
    $sum = 0;
    $quiz = false;
    $gr = 0;
    $ugr = 0;
    $pacatid = $pacategories[$cid] ?? 0;
    $sumpa = 0;
    foreach ($items as $gi) {
        $inpa = ($pacatid > 0) ? ((int)$gi->categoryid === $pacatid) : true;
        if ($inpa) {
            $sumpa += (float)$gi->grademax;
        }
        isset($gradedids[(int)$gi->id]) ? $gr++ : $ugr++;
    }
    // Use the configured PA total if available, otherwise use sum of items.
    $sum = isset($patotals[$cid]) ? (int)$patotals[$cid] : (int)$sumpa;
    $rows[] = [
        'id' => $cid, 'name' => $co->fullname, 'short' => $co->shortname,
        'cat' => $catnames[(int)$co->category] ?? '', 'catid' => (int)$co->category, 'catpath' => $catpaths[(int)$co->category] ?? '',
        'teachers' => $teachers[$cid] ?? [],
        'eval' => count($items),
        'sum' => (int)$sum, 'gr' => $gr, 'ugr' => $ugr, 'quiz' => $quiz,
    ];
    $totals['courses']++;
    $totals['eval'] += count($items);
    $totals['graded'] += $gr;
    $totals['ungraded'] += $ugr;
}

// Category tree for filter.
$allcats = $DB->get_records('course_categories', null, 'name', 'id,name,parent,path,depth');
$cattree = [];
foreach ($allcats as $c) {
    $bc = '';
    if ($c->depth > 1) {
        $parts = explode('/', trim($c->path, '/'));
        array_pop($parts);
        $names = [];
        foreach ($parts as $pid) {
            if (isset($allcats[(int)$pid])) {
                $names[] = $allcats[(int)$pid]->name;
            }
        }
        $bc = implode(' > ', $names);
    }
    $cattree[] = ['id' => $c->id, 'name' => $c->name, 'd' => $c->depth - 1, 'bc' => $bc];
}

$pageurl = new moodle_url('/local/mulima_analytics/index.php');
echo $OUTPUT->header();
echo \local_mulima_analytics\output\layout::start('index', get_string('title_index', 'local_mulima_analytics'), get_string('subtitle_index', 'local_mulima_analytics'));
// ── Chart data ──────────────────────────────────────────────────────
$gradedpct  = \local_mulima_analytics\local\math::percentage($totals['graded'], $totals['eval']);
$pendingpct = \local_mulima_analytics\local\math::percentage($totals['ungraded'], $totals['eval']);

$sortedtop = $rows;
usort($sortedtop, function ($a, $b) {
    return $b['eval'] - $a['eval'];
});
$chartcourses  = array_slice($sortedtop, 0, 8);
$chartmaxeval = max(array_map(function ($r) {
    return $r['eval'];
}, $rows) ?: [1]);

$cateval = [];
foreach ($rows as $r) {
    $cat = $r['cat'] ?: get_string('sem_categoria_abr', 'local_mulima_analytics');
    $cateval[$cat] = ($cateval[$cat] ?? 0) + $r['eval'];
}
arsort($cateval);
$cateval = array_slice($cateval, 0, 5, true);
$catmax = max($cateval ?: [1]);

// ── Attention table: courses with sum≠MP or pending ungraded ────────
$attention = array_filter($rows, function ($r) use ($maxpoints) {
    return $r['ugr'] > 0 || ($r['sum'] > 0 && $r['sum'] !== $maxpoints);
});
usort($attention, function ($a, $b) {
    return $b['ugr'] - $a['ugr'];
});
$attentiontotal = count($attention);
$attention = array_slice($attention, 0, 20);
$dashboardnumber = static function ($value): string {
    return format_float((float)$value, 0);
};
$dashboardquick = [
    ['accesses', 'acessos', 'qa_acessos_sub', 'sky'],
    ['coverage', 'cobertura', 'dashboard_coverage_sub', 'amber'],
    ['assessments', 'avaliacoes', 'dashboard_assessments_sub', 'indigo'],
    ['risk', 'risco', 'qa_risco_sub', 'red'],
    ['teachers', 'docentes', 'qa_docentes_sub', 'blue'],
    ['attendance', 'presenca', 'dashboard_attendance_sub', 'violet'],
];
$dashboardquick = array_filter($dashboardquick, static function ($item): bool {
    return \local_mulima_analytics\local\access::can_view($item[0]);
});
$dashboardcourseurl = static function (int $id): string {
    return (new moodle_url('/course/view.php', ['id' => $id]))->out(false);
};

$circumference = 213.6;
$gradedlength = $totals['eval'] ? round($totals['graded'] / $totals['eval'] * $circumference, 1) : 0;
$ungradedlength = $totals['eval'] ? round($totals['ungraded'] / $totals['eval'] * $circumference, 1) : 0;
$dashboardcontext = [
    'dashboard_overview' => get_string('dashboard_overview', 'local_mulima_analytics'),
    'dashboard_scope' => get_string('dashboard_scope', 'local_mulima_analytics'),
    'targetlabel' => get_string('dashboard_target', 'local_mulima_analytics', $dashboardnumber($maxpoints)),
    'refreshurl' => (new moodle_url('/local/mulima_analytics/index.php'))->out(false),
    'refresh' => get_string('refresh', 'local_mulima_analytics'),
    'coursecount' => $dashboardnumber($totals['courses']),
    'disciplinas' => get_string('disciplinas', 'local_mulima_analytics'),
    'dashboard_courses_hint' => get_string('dashboard_courses_hint', 'local_mulima_analytics'),
    'studentcount' => $dashboardnumber($uniquestudents),
    'estudantes' => get_string('estudantes', 'local_mulima_analytics'),
    'dashboard_students_hint' => get_string('dashboard_students_hint', 'local_mulima_analytics'),
    'gradedcount' => $dashboardnumber($totals['graded']),
    'dashboard_with_grades' => get_string('dashboard_with_grades', 'local_mulima_analytics'),
    'gradedshare' => get_string('dashboard_assessment_share', 'local_mulima_analytics', (object)[
            'percent' => $gradedpct, 'total' => $dashboardnumber($totals['eval']),
        ]),
    'ungradedcount' => $dashboardnumber($totals['ungraded']),
    'dashboard_without_grades' => get_string('dashboard_without_grades', 'local_mulima_analytics'),
    'ungradedshare' => get_string('dashboard_assessment_share', 'local_mulima_analytics', (object)[
            'percent' => $pendingpct, 'total' => $dashboardnumber($totals['eval']),
        ]),
    'dashboard_empty_title' => get_string('dashboard_empty_title', 'local_mulima_analytics'),
    'dashboard_empty_description' => get_string('dashboard_empty_description', 'local_mulima_analytics'),
    'top_disciplinas_avaliacoes' => get_string('top_disciplinas_avaliacoes', 'local_mulima_analytics'),
    'dashboard_top_hint' => get_string('dashboard_top_hint', 'local_mulima_analytics'),
    'estado_avaliacoes' => get_string('estado_avaliacoes', 'local_mulima_analytics'),
    'dashboard_status_hint' => get_string('dashboard_status_hint', 'local_mulima_analytics'),
    'gradeddash' => $gradedlength . ' ' . ($circumference - $gradedlength),
    'ungradeddash' => $ungradedlength . ' ' . ($circumference - $ungradedlength),
    'gradedlength' => $gradedlength,
    'evaluationcount' => $dashboardnumber($totals['eval']),
    'avaliacoes' => get_string('avaliacoes', 'local_mulima_analytics'),
    'gradedpercent' => $gradedpct,
    'pendingpercent' => $pendingpct,
    'dashboard_grades_help' => get_string('dashboard_grades_help', 'local_mulima_analytics'),
    'avaliacoes_por_categoria' => get_string('avaliacoes_por_categoria', 'local_mulima_analytics'),
    'dashboard_categories_hint' => get_string('dashboard_categories_hint', 'local_mulima_analytics'),
    'dashboard_review_title' => get_string('dashboard_review_title', 'local_mulima_analytics'),
    'attentioncount' => $dashboardnumber($attentiontotal),
    'dashboard_review_hint' => get_string('dashboard_review_hint', 'local_mulima_analytics'),
    'showinglabel' => get_string('dashboard_showing', 'local_mulima_analytics', (object)[
          'shown' => $dashboardnumber(count($attention)), 'total' => $dashboardnumber($attentiontotal),
      ]),
    'dashboard_no_review' => get_string('dashboard_no_review', 'local_mulima_analytics'),
    'disciplina' => get_string('disciplina', 'local_mulima_analytics'),
    'docente' => get_string('docente', 'local_mulima_analytics'),
    'soma_pa' => get_string('soma_pa', 'local_mulima_analytics'),
    'estado' => get_string('estado', 'local_mulima_analytics'),
    'detail' => get_string('detail', 'local_mulima_analytics'),
    'dashboard_reports_title' => get_string('dashboard_reports_title', 'local_mulima_analytics'),
    'emptycourses' => empty($rows),
    'hascourses' => !empty($rows),
    'hascategories' => !empty($cateval),
    'truncatedattention' => $attentiontotal > count($attention),
    'emptyattention' => empty($attention),
    'hasattention' => !empty($attention),
    'hasreports' => !empty($dashboardquick),
    'hasgradedarc' => $gradedlength > 0,
    'hasungradedarc' => $ungradedlength > 0,
];
$dashboardcontext['coursebars'] = [];
foreach ($chartcourses as $r) {
    $barwidth = \local_mulima_analytics\local\math::percentage($r['eval'], $chartmaxeval);
    $dashboardcontext['coursebars'][] = [
        'courseurl' => $dashboardcourseurl((int)$r['id']),
        'coursename' => $r['name'],
        'countslabel' => get_string('dashboard_chart_counts', 'local_mulima_analytics', (object)[
                'assessments' => $dashboardnumber($r['eval']), 'graded' => $dashboardnumber($r['gr']),
            ]),
        'barwidth' => $barwidth,
    ];
}
$dashboardcontext['categorybars'] = [];
foreach ($cateval as $categoryname => $evaluationcount) {
    $dashboardcontext['categorybars'][] = [
        'categoryname' => $categoryname,
        'evaluationcount' => $dashboardnumber($evaluationcount),
        'avaliacoes' => get_string('avaliacoes', 'local_mulima_analytics'),
        'barwidth' => \local_mulima_analytics\local\math::percentage($evaluationcount, $catmax),
    ];
}
$dashboardcontext['attentionrows'] = [];
foreach ($attention as $r) {
    $scoreok = $r['sum'] === $maxpoints || $r['sum'] === 0;
    $gradesok = $r['ugr'] === 0;
    $detailurl = new moodle_url('/local/mulima_analytics/detail.php', ['id' => (int)$r['id'], 'sesskey' => sesskey()]);
    $dashboardcontext['attentionrows'][] = [
        'courseurl' => $dashboardcourseurl((int)$r['id']),
        'coursename' => $r['name'],
        'categoryname' => $r['cat'],
        'teacherslabel' => implode(', ', $r['teachers']) ?: get_string('dashboard_no_teacher', 'local_mulima_analytics'),
        'scoretone' => $scoreok ? '' : 'la-dash-text-amber',
        'score' => $dashboardnumber($r['sum']),
        'target' => $dashboardnumber($maxpoints),
        'graded' => $dashboardnumber($r['gr']),
        'pendingtone' => $gradesok ? ' is-zero' : '',
        'pending' => $dashboardnumber($r['ugr']),
        'statelabel' => get_string(!$scoreok && !$gradesok ? 'dashboard_state_both' : (!$scoreok ? 'dashboard_state_score' : 'dashboard_without_grades'), 'local_mulima_analytics'),
        'detailurl' => $detailurl->out(false),
        'detail' => get_string('detail', 'local_mulima_analytics'),
    ];
}
$dashboardcontext['quickreports'] = [];
foreach ($dashboardquick as [$report, $key, $description, $colour]) {
    $dashboardcontext['quickreports'][] = [
        'url' => (new moodle_url('/local/mulima_analytics/' . $key . '.php'))->out(false),
        'colour' => $colour,
        'paths' => \local_mulima_analytics\output\layout::page_info($key)['paths'],
        'reportname' => \local_mulima_analytics\output\layout::page_info($key)['label'],
        'description' => get_string($description, 'local_mulima_analytics'),
    ];
}
echo $OUTPUT->render_from_template('local_mulima_analytics/dashboard', $dashboardcontext);
echo \local_mulima_analytics\output\layout::end();
echo $OUTPUT->footer();
