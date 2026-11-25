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
 * Assessment coverage report export.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/excellib.class.php');
\local_mulima_analytics\local\access::require_export('coverage');
$PAGE->set_context(context_system::instance());
require_sesskey();
\local_mulima_analytics\local\audit::export('coverage', 'cobertura_export.php');
\core\session\manager::write_close();

$period = required_param('period', PARAM_INT);
$catid  = optional_param('catid', 0, PARAM_INT);
$target = max(1, optional_param('target', 800, PARAM_INT));

$data = \local_mulima_analytics\local\coverage_report::read('overview', [
    'period' => $period, 'catid' => $catid, 'descendants' => optional_param('descendants', false, PARAM_BOOL),
]);
$courses = $data['courses'];

$workbook = new MoodleExcelWorkbook('Assessment_Scores_' . date('Ymd'));
$sh = $workbook->add_worksheet(get_string('nav_cobertura_l', 'local_mulima_analytics'));
$ft = $workbook->add_format(['bold' => 1, 'size' => 13]);
$fs = $workbook->add_format(['size' => 10, 'color' => '#64748b']);
$fh = $workbook->add_format(['bold' => 1, 'size' => 9, 'bg_color' => '#0a1628', 'color' => 'white', 'border' => 1, 'align' => 'center', 'v_align' => 'center']);
$fc = $workbook->add_format(['size' => 10, 'border' => 1, 'v_align' => 'center', 'text_wrap' => true]);
$fn = $workbook->add_format(['size' => 10, 'border' => 1, 'align' => 'center', 'v_align' => 'center']);
$fok  = $workbook->add_format(['size' => 10, 'border' => 1, 'align' => 'center', 'bold' => 1, 'color' => '#15803d', 'v_align' => 'center']);
$fbad = $workbook->add_format(['size' => 10, 'border' => 1, 'align' => 'center', 'bold' => 1, 'color' => '#b91c1c', 'v_align' => 'center']);
$fwarn = $workbook->add_format(['size' => 10, 'border' => 1, 'align' => 'center', 'bold' => 1, 'color' => '#b45309', 'v_align' => 'center']);

$sh->set_column(0, 0, 5);
$sh->set_column(1, 2, 38);
$sh->set_column(3, 3, 16);
$sh->set_column(4, 4, 26);
$sh->set_column(5, 10, 14);
$sh->set_column(11, 11, 18);
$sh->set_column(12, 12, 20);
$sh->set_column(13, 14, 40);

$r = 0;
$sh->write_string($r, 0, get_string('cobertura_avaliacao_disciplinas', 'local_mulima_analytics'), $ft);
$r++;
$sh->write_string($r, 0, get_string('meta_gerado_via', 'local_mulima_analytics', (object)['target' => $target, 'date' => date('d/m/Y H:i')]), $fs);
$r += 2;

$columns = [
    '#',
    get_string('disciplina', 'local_mulima_analytics'),
    get_string('coverage_teachers', 'local_mulima_analytics'),
    get_string('codigo', 'local_mulima_analytics'),
    get_string('categoria', 'local_mulima_analytics'),
    get_string('avaliaveis', 'local_mulima_analytics'),
    get_string('pontuacao', 'local_mulima_analytics'),
    get_string('meta', 'local_mulima_analytics'),
    get_string('submetidos', 'local_mulima_analytics'),
    get_string('avaliados', 'local_mulima_analytics'),
    get_string('por_corrigir', 'local_mulima_analytics'),
    get_string('estado', 'local_mulima_analytics'),
    get_string('coverage_plan_outside', 'local_mulima_analytics'),
    get_string('coverage_plan_found', 'local_mulima_analytics'),
    get_string('coverage_plan_outside_names', 'local_mulima_analytics'),
];
foreach ($columns as $i => $h) {
    $sh->write_string($r, $i, $h, $fh);
}
$sh->set_row($r, 20);
$r++;

$n = 0;
foreach ($courses as $co) {
    $n++;
    $sub = $co['submitted'];
    $pen = $co['pending'];
    $ontarget = ((float)$co['points']) === (float)$target;
    $estado = $ontarget ? ($pen ? get_string('meta_ok_corrigir', 'local_mulima_analytics') : get_string('conforme', 'local_mulima_analytics'))
                        : ($co['points'] > $target ? get_string('acima_meta', 'local_mulima_analytics') : get_string('abaixo_meta', 'local_mulima_analytics'));
    $fmt = $ontarget ? ($pen ? $fwarn : $fok) : $fbad;
    $sh->write_number($r, 0, $n, $fn);
    $sh->write_string($r, 1, $co['name'], $fc);
    $sh->write_string($r, 2, $co['teachers'] ?: get_string('coverage_no_teacher', 'local_mulima_analytics'), $fc);
    $sh->write_string($r, 3, $co['short'], $fn);
    $sh->write_string($r, 4, $co['catname'], $fc);
    $sh->write_number($r, 5, $co['n_items'], $fn);
    $sh->write_number($r, 6, $co['points'], $ontarget ? $fok : $fbad);
    $sh->write_number($r, 7, $target, $fn);
    $sh->write_number($r, 8, $sub, $fn);
    $sh->write_number($r, 9, $co['graded'], $fn);
    $sh->write_number($r, 10, $pen, $pen ? $fbad : $fn);
    $sh->write_string($r, 11, $estado, $fmt);
    $sh->write_number($r, 12, $co['outside_plan'], $co['outside_plan'] ? $fbad : $fn);
    $sh->write_string($r, 13, get_string($co['plan_found'] ? 'coverage_plan_found' : 'coverage_plan_unknown', 'local_mulima_analytics'), $fc);
    $sh->write_string($r, 14, $co['outside_plan_names'], $fc);
    $r++;
}
$workbook->close();
exit;
