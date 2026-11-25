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
 * Student inactivity report.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
\local_mulima_analytics\local\access::require_report('risk');
\local_mulima_analytics\local\page::setup('risco.php', get_string('title_risco', 'local_mulima_analytics'));

$sk  = sesskey();
$xls = (new moodle_url('/local/mulima_analytics/risco_export.php'))->out(false);
$msg = (new moodle_url('/message/index.php'))->out(false);

$rootcats = $DB->get_records_select('course_categories', 'depth = 1', [], 'sortorder', 'id,name');

$PAGE->requires->js_call_amd('local_mulima_analytics/risk_report', 'init', [['sesskey' => $sk, 'exporturl' => $xls, 'messageurl' => $msg]]);
echo $OUTPUT->header();
echo \local_mulima_analytics\output\layout::start('risco', get_string('title_risco', 'local_mulima_analytics'), get_string('subtitle_risco', 'local_mulima_analytics'));
echo $OUTPUT->render_from_template('local_mulima_analytics/risco', [
'accao' => get_string('accao', 'local_mulima_analytics'),
'alerta' => get_string('alerta', 'local_mulima_analytics'),
'all_students_recent' => get_string('all_students_recent', 'local_mulima_analytics'),
'aviso' => get_string('aviso', 'local_mulima_analytics'),
'categoria' => get_string('categoria', 'local_mulima_analytics'),
'contactar_todos' => get_string('contactar_todos', 'local_mulima_analytics'),
'contacto' => get_string('contacto', 'local_mulima_analytics'),
'copiar_emails' => get_string('copiar_emails', 'local_mulima_analytics'),
'course_access_source_help' => get_string('course_access_source_help', 'local_mulima_analytics'),
'critico' => get_string('critico', 'local_mulima_analytics'),
'days' => get_string('days', 'local_mulima_analytics'),
'disciplina' => get_string('disciplina', 'local_mulima_analytics'),
'distribuicao_nivel_risco' => get_string('distribuicao_nivel_risco', 'local_mulima_analytics'),
'estudante' => get_string('estudante', 'local_mulima_analytics'),
'estudantes_sem_acesso' => get_string('estudantes_sem_acesso', 'local_mulima_analytics'),
'exportar_xlsx' => get_string('exportar_xlsx', 'local_mulima_analytics'),
'filtros' => get_string('filtros', 'local_mulima_analytics'),
'loading_risk' => get_string('loading_risk', 'local_mulima_analytics'),
'no_access_more_than' => get_string('no_access_more_than', 'local_mulima_analytics'),
'periodo_execucao' => get_string('periodo_execucao', 'local_mulima_analytics'),
'risk_alert_label' => get_string('risk_alert_label', 'local_mulima_analytics'),
'risk_alert_range' => get_string('risk_alert_range', 'local_mulima_analytics'),
'risk_critical_label' => get_string('risk_critical_label', 'local_mulima_analytics'),
'risk_critical_range' => get_string('risk_critical_range', 'local_mulima_analytics'),
'risk_level' => get_string('risk_level', 'local_mulima_analytics'),
'risk_management_help' => get_string('risk_management_help', 'local_mulima_analytics'),
'risk_management_title' => get_string('risk_management_title', 'local_mulima_analytics'),
'risk_total_label' => get_string('risk_total_label', 'local_mulima_analytics'),
'risk_warn_label' => get_string('risk_warn_label', 'local_mulima_analytics'),
'risk_warn_range' => get_string('risk_warn_range', 'local_mulima_analytics'),
'scope_access_label' => get_string('scope_access_label', 'local_mulima_analytics'),
'scope_courses_label' => get_string('scope_courses_label', 'local_mulima_analytics'),
'scope_platform_label' => get_string('scope_platform_label', 'local_mulima_analytics'),
'search_student_course' => get_string('search_student_course', 'local_mulima_analytics'),
'sem_acesso' => get_string('sem_acesso', 'local_mulima_analytics'),
'subcategoria' => get_string('subcategoria', 'local_mulima_analytics'),
'todos' => get_string('todos', 'local_mulima_analytics'),
'ultimo_acesso' => get_string('ultimo_acesso', 'local_mulima_analytics'),
'categories' => array_values(array_map(static function ($category) {
    return ['id' => (int)$category->id, 'name' => $category->name];
}, $rootcats)),
]);
echo \local_mulima_analytics\output\layout::end();
echo $OUTPUT->footer();
