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
 * Assessment readiness report for academic and platform managers.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
\local_mulima_analytics\local\access::require_report('assessments');
\local_mulima_analytics\local\page::setup('avaliacoes.php', get_string('assessment_title', 'local_mulima_analytics'));
$sk = sesskey();
$xls = (new moodle_url('/local/mulima_analytics/avaliacoes_export.php'))->out(false);
$canexport = has_capability('local/mulima_analytics:exportdata', context_system::instance());
$rootcats = $DB->get_records_select('course_categories', 'depth = 1', [], 'sortorder', 'id,name');
$PAGE->requires->js_call_amd('local_mulima_analytics/assessments_report', 'init', [[
    'sesskey' => $sk, 'exporturl' => $xls,
]]);
echo $OUTPUT->header();
echo \local_mulima_analytics\output\layout::start(
    'avaliacoes',
    get_string('assessment_title', 'local_mulima_analytics'),
    get_string('assessment_subtitle', 'local_mulima_analytics'),
);
echo $OUTPUT->render_from_template('local_mulima_analytics/assessments', [
'a_carregar' => get_string('a_carregar', 'local_mulima_analytics'),
'assessment_all' => get_string('assessment_all', 'local_mulima_analytics'),
'assessment_all_types' => get_string('assessment_all_types', 'local_mulima_analytics'),
'assessment_attention' => get_string('assessment_attention', 'local_mulima_analytics'),
'assessment_choose_scope' => get_string('assessment_choose_scope', 'local_mulima_analytics'),
'assessment_content' => get_string('assessment_content', 'local_mulima_analytics'),
'assessment_dates' => get_string('assessment_dates', 'local_mulima_analytics'),
'assessment_empty_count' => get_string('assessment_empty_count', 'local_mulima_analytics'),
'assessment_findings' => get_string('assessment_findings', 'local_mulima_analytics'),
'assessment_grading' => get_string('assessment_grading', 'local_mulima_analytics'),
'assessment_grading_complete' => get_string('assessment_grading_complete', 'local_mulima_analytics'),
'assessment_grading_help' => get_string('assessment_grading_help', 'local_mulima_analytics'),
'assessment_grading_in_progress' => get_string('assessment_grading_in_progress', 'local_mulima_analytics'),
'assessment_grading_no_submissions' => get_string('assessment_grading_no_submissions', 'local_mulima_analytics'),
'assessment_grading_not_started' => get_string('assessment_grading_not_started', 'local_mulima_analytics'),
'assessment_help' => get_string('assessment_help', 'local_mulima_analytics'),
'assessment_hidden_count' => get_string('assessment_hidden_count', 'local_mulima_analytics'),
'assessment_name' => get_string('assessment_name', 'local_mulima_analytics'),
'assessment_next' => get_string('assessment_next', 'local_mulima_analytics'),
'assessment_no_assessments_count' => get_string('assessment_no_assessments_count', 'local_mulima_analytics'),
'assessment_notice_copy_all' => get_string('assessment_notice_copy_all', 'local_mulima_analytics'),
'assessment_notice_help' => get_string('assessment_notice_help', 'local_mulima_analytics'),
'assessment_notice_preview' => get_string('assessment_notice_preview', 'local_mulima_analytics'),
'assessment_notice_recipient' => get_string('assessment_notice_recipient', 'local_mulima_analytics'),
'assessment_notices' => get_string('assessment_notices', 'local_mulima_analytics'),
'assessment_open_grading' => get_string('assessment_open_grading', 'local_mulima_analytics'),
'assessment_pending_close' => get_string('assessment_pending_close', 'local_mulima_analytics'),
'assessment_pending_count' => get_string('assessment_pending_count', 'local_mulima_analytics'),
'assessment_pending_help' => get_string('assessment_pending_help', 'local_mulima_analytics'),
'assessment_pending_reason' => get_string('assessment_pending_reason', 'local_mulima_analytics'),
'assessment_pending_retry' => get_string('assessment_pending_retry', 'local_mulima_analytics'),
'assessment_pending_search' => get_string('assessment_pending_search', 'local_mulima_analytics'),
'assessment_pending_student' => get_string('assessment_pending_student', 'local_mulima_analytics'),
'assessment_pending_submission' => get_string('assessment_pending_submission', 'local_mulima_analytics'),
'assessment_pending_title' => get_string('assessment_pending_title', 'local_mulima_analytics'),
'assessment_prepare_email' => get_string('assessment_prepare_email', 'local_mulima_analytics'),
'assessment_previous' => get_string('assessment_previous', 'local_mulima_analytics'),
'assessment_reading' => get_string('assessment_reading', 'local_mulima_analytics'),
'assessment_refresh' => get_string('assessment_refresh', 'local_mulima_analytics'),
'assessment_restricted' => get_string('assessment_restricted', 'local_mulima_analytics'),
'assessment_scope_totals' => get_string('assessment_scope_totals', 'local_mulima_analytics'),
'assessment_score_filter' => get_string('assessment_score_filter', 'local_mulima_analytics'),
'assessment_search' => get_string('assessment_search', 'local_mulima_analytics'),
'assessment_stealth' => get_string('assessment_stealth', 'local_mulima_analytics'),
'assessment_teacher_help' => get_string('assessment_teacher_help', 'local_mulima_analytics'),
'assessment_teachers' => get_string('assessment_teachers', 'local_mulima_analytics'),
'assessment_title' => get_string('assessment_title', 'local_mulima_analytics'),
'assessment_total' => get_string('assessment_total', 'local_mulima_analytics'),
'assessment_type_assign' => get_string('assessment_type_assign', 'local_mulima_analytics'),
'assessment_type_quiz' => get_string('assessment_type_quiz', 'local_mulima_analytics'),
'copiar_emails' => get_string('copiar_emails', 'local_mulima_analytics'),
'disciplina' => get_string('disciplina', 'local_mulima_analytics'),
'estado' => get_string('estado', 'local_mulima_analytics'),
'assessment_export_full' => get_string('assessment_export_full', 'local_mulima_analytics'),
'assessment_export_simple' => get_string('assessment_export_simple', 'local_mulima_analytics'),
'filtros' => get_string('filtros', 'local_mulima_analytics'),
'periodo_execucao' => get_string('periodo_execucao', 'local_mulima_analytics'),
'subcategoria' => get_string('subcategoria', 'local_mulima_analytics'),
'tipo' => get_string('tipo', 'local_mulima_analytics'),
'canexport' => (bool)$canexport,
'categories' => array_values(array_map(static function ($category) {
    return ['id' => (int)$category->id, 'name' => $category->name];
}, $rootcats)),
]);
echo \local_mulima_analytics\output\layout::end();
echo $OUTPUT->footer();
