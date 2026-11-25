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
 * Dashboard report export.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/excellib.class.php');
\local_mulima_analytics\local\access::require_export('dashboard');
$PAGE->set_context(context_system::instance());
require_sesskey();
\local_mulima_analytics\local\audit::export('dashboard', 'export.php');

$catfilter = optional_param('categories', '', PARAM_TEXT);
$search = optional_param('search', '', PARAM_TEXT);
$maxpoints = (int)(get_config('local_mulima_analytics', 'maxpoints') ?: 800);

$studentrole = $DB->get_record('role', ['shortname' => 'student'], 'id');
$teacherrole = $DB->get_record('role', ['shortname' => 'editingteacher'], 'id');
$studentrid = $studentrole ? (int)$studentrole->id : 5;
$teacherrid = $teacherrole ? (int)$teacherrole->id : 3;

$where = 'id <> :siteid';
$params = ['siteid' => SITEID];

if (!empty($catfilter)) {
    $catids = array_map('intval', explode(',', $catfilter));
    $expanded = $catids;
    // Resolve every selected category's descendants in a single query.
    $likes = [];
    $likeparams = [];
    foreach (array_values(array_unique($catids)) as $i => $cid) {
        $likes[] = $DB->sql_like('path', ':p' . $i);
        $likeparams['p' . $i] = '%/' . $cid . '/%';
    }
    if ($likes) {
        $subs = $DB->get_fieldset_select('course_categories', 'id', implode(' OR ', $likes), $likeparams);
        $expanded = array_merge($expanded, $subs);
    }
    $expanded = array_unique(array_map('intval', $expanded));
    if (!empty($expanded)) {
        [$insql, $inparams] = $DB->get_in_or_equal($expanded, SQL_PARAMS_NAMED, 'xc');
        $where .= " AND category $insql";
        $params = array_merge($params, $inparams);
    }
}

if (!empty($search)) {
    $where .= " AND " . $DB->sql_like('fullname', ':search', false);
    $params['search'] = '%' . $DB->sql_like_escape($search) . '%';
}

$courses = $DB->get_records_select('course', $where, $params, 'fullname', 'id,fullname,shortname,category');

// Create Excel workbook.
$filename = 'Learning_Analytics_' . date('Y-m-d_H-i');
$workbook = new MoodleExcelWorkbook($filename);
$sheet = $workbook->add_worksheet(get_string('pluginname', 'local_mulima_analytics'));

// Header formats.
$fh = $workbook->add_format(['bold' => 1, 'bg_color' => '#0f2b46', 'color' => 'white', 'size' => 10, 'text_wrap' => true]);
$fn = $workbook->add_format(['size' => 10]);
$fb = $workbook->add_format(['bold' => 1, 'size' => 10]);
$fg = $workbook->add_format(['bold' => 1, 'size' => 10, 'color' => 'green']);
$fr = $workbook->add_format(['bold' => 1, 'size' => 10, 'color' => 'red']);
$fa = $workbook->add_format(['bold' => 1, 'size' => 10, 'color' => '#b45309']);
$fs = $workbook->add_format(['size' => 9, 'color' => '#666666', 'italic' => true]);

// Column widths.
$sheet->set_column(0, 0, 35); // Disciplina
$sheet->set_column(1, 1, 12); // Código
$sheet->set_column(2, 2, 20); // Categoria
$sheet->set_column(3, 3, 30); // Docentes
$sheet->set_column(4, 4, 12); // Estudantes
$sheet->set_column(5, 5, 14); // Participativos
$sheet->set_column(6, 6, 12); // Avaliações
$sheet->set_column(7, 7, 14); // Soma Max
$sheet->set_column(8, 8, 12); // Esperado
$sheet->set_column(9, 9, 12); // Diferenca
$sheet->set_column(10, 10, 12); // Corrigidas
$sheet->set_column(11, 11, 12); // Sem nota
$sheet->set_column(12, 12, 20); // Submetidos sem correcção
$sheet->set_column(13, 13, 50); // Nomes

// Headers.
$headers = [];
$headerkeys = [
    'disciplina', 'codigo', 'categoria', 'docentes_lbl', 'estudantes',
    'participating_students', 'avaliacoes', 'soma_maximos', 'maximo_esperado', 'diferenca',
    'corrigidas', 'sem_nota', 'submeteram_sem_nota', 'nome_estudante',
];
foreach ($headerkeys as $key) {
    $headers[] = get_string($key, 'local_mulima_analytics');
}
for ($i = 0; $i < count($headers); $i++) {
    $sheet->write_string(0, $i, $headers[$i], $fh);
}

$row = 1;
$coursemetadata = \local_mulima_analytics\local\course_metadata::get($courses, $teacherrid);
$coursedata = \local_mulima_analytics\local\dashboard_export::load(array_keys($courses), $studentrid);
foreach ($courses as $co) {
    $cid = (int)$co->id;
    $meta = $coursemetadata[$cid] ?? null;
    if (!$meta) {
        continue;
    }
    $data = $coursedata[$cid];
    $teachers = $meta['teachers'];
    $catname = $meta['categoryname'];
    $totalstudents = $data['students'];
    $items = $data['items'];
    $pacatid = $data['pacategoryid'];

    $totalitems = count($items);
    $summax = 0;
    $graded = 0;
    $ungraded = 0;
    foreach ($items as $gi) {
        $inpa = ($pacatid > 0) ? ((int)$gi->categoryid === $pacatid) : true;
        if ($inpa) {
            $summax += (float)$gi->grademax;
        }
        $gi->gradedusers > 0 ? $graded++ : $ungraded++;
    }
    $active = ($totalstudents > 0 && !empty($items)) ? $data['active'] : 0;
    $diff = (int)$summax - $maxpoints;

    // Course row.
    $sheet->write_string($row, 0, $co->fullname, $fb);
    $sheet->write_string($row, 1, $co->shortname, $fn);
    $sheet->write_string($row, 2, $catname, $fn);
    $sheet->write_string($row, 3, implode(', ', $teachers), $fn);
    $sheet->write_number($row, 4, $totalstudents, $fn);
    $sheet->write_number($row, 5, $active, $fn);
    $sheet->write_number($row, 6, $totalitems, $fn);
    $sheet->write_number($row, 7, (int)$summax, $fb);
    $sheet->write_number($row, 8, $maxpoints, $fn);
    $df = $diff === 0 ? $fg : ($diff < 0 ? $fa : $fr);
    $sheet->write_number($row, 9, $diff, $df);
    $sheet->write_number($row, 10, $graded, $fg);
    $sheet->write_number($row, 11, $ungraded, $ungraded > 0 ? $fr : $fg);
    $sheet->write_string($row, 12, '', $fn);
    $sheet->write_string($row, 13, '', $fn);
    $row++;

    // Detail rows per assessment.
    foreach ($items as $gi) {
        $gc = (int)$gi->gradedusers;
        $pend = $totalstudents - $gc;
        $subnames = $gi->pendingnames;

        $sheet->write_string($row, 0, '   > ' . ($gi->itemname ?: get_string('sem_nome', 'local_mulima_analytics')), $fs);
        $sheet->write_string($row, 1, '', $fs);
        $sheet->write_string($row, 2, '', $fs);
        $sheet->write_string($row, 3, $gi->itemmodule, $fs);
        $sheet->write_string($row, 4, '', $fs);
        $sheet->write_string($row, 5, '', $fs);
        $sheet->write_string($row, 6, '', $fs);
        $sheet->write_number($row, 7, (float)$gi->grademax, $fs);
        $sheet->write_string($row, 8, '', $fs);
        $sheet->write_string($row, 9, '', $fs);
        $sheet->write_number($row, 10, $gc, $fs);
        $sheet->write_number($row, 11, $pend, $fs);
        $sheet->write_number($row, 12, count($subnames), count($subnames) > 0 ? $fr : $fs);
        $sheet->write_string($row, 13, implode(', ', $subnames), $fs);
        $row++;
    }
}

$workbook->close();
exit;
