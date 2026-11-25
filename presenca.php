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
 * Attendance list report.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
\local_mulima_analytics\local\access::require_report('attendance');

\local_mulima_analytics\local\page::setup('presenca.php', get_string('title_presenca', 'local_mulima_analytics'));

$sk  = sesskey();
$exp = (new moodle_url('/local/mulima_analytics/presenca_export.php'))->out(false);
$cfgurl = (new moodle_url('/local/mulima_analytics/presenca_config.php'))->out(false);

$cfgenableespecial = (int)(\local_mulima_analytics\local\attendance_config::get('enable_especial') ?: 0);
$sysctx = context_system::instance();
$ismanager = has_capability('moodle/site:config', $sysctx) || has_capability('moodle/course:update', $sysctx);

// Root categories represent execution periods, as in the other reports.
$rootcats = $DB->get_records_select('course_categories', 'depth = 1', [], 'sortorder', 'id,name');

$PAGE->requires->js_call_amd('local_mulima_analytics/attendance_report', 'init', [[ 'sesskey' => $sk, 'exporturl' => $exp ]]);
echo $OUTPUT->header();

echo \local_mulima_analytics\output\layout::start('presenca', get_string('title_presenca', 'local_mulima_analytics'), get_string('subtitle_presenca', 'local_mulima_analytics'));
echo $OUTPUT->render_from_template('local_mulima_analytics/attendance', [
'attendance_hint_start' => get_string('attendance_hint_start', 'local_mulima_analytics'),
'attendance_print_layout' => get_string('attendance_print_layout', 'local_mulima_analytics'),
'attendance_preview_pdf' => get_string('attendance_preview_pdf', 'local_mulima_analytics'),
'exam_period' => get_string('exam_period', 'local_mulima_analytics'),
'exame_especial' => get_string('exame_especial', 'local_mulima_analytics'),
'exame_normal' => get_string('exame_normal', 'local_mulima_analytics'),
'exame_recorrencia' => get_string('exame_recorrencia', 'local_mulima_analytics'),
'export_excel' => get_string('export_excel', 'local_mulima_analytics'),
'nav_settings' => get_string('nav_settings', 'local_mulima_analytics'),
'normal_all_admitted' => get_string('normal_all_admitted', 'local_mulima_analytics'),
'periodo_execucao' => get_string('periodo_execucao', 'local_mulima_analytics'),
'recurrence_failed_average' => get_string('recurrence_failed_average', 'local_mulima_analytics'),
'scope_and_export' => get_string('scope_and_export', 'local_mulima_analytics'),
'single_list' => get_string('single_list', 'local_mulima_analytics'),
'special_failed_both' => get_string('special_failed_both', 'local_mulima_analytics'),
'subcategoria' => get_string('subcategoria', 'local_mulima_analytics'),
'configurl' => $cfgurl,
'is_manager' => (bool)$ismanager,
'enable_special' => (bool)$cfgenableespecial,
'categories' => array_values(array_map(static function ($category) {
    return ['id' => (int)$category->id, 'name' => $category->name];
}, $rootcats)),
]);
echo \local_mulima_analytics\output\layout::end();
echo $OUTPUT->footer();
