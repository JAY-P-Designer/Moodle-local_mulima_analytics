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
 * Teacher activity report.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
\local_mulima_analytics\local\access::require_report('teachers');
\local_mulima_analytics\local\page::setup('docentes.php', get_string('title_docentes', 'local_mulima_analytics'));

$sk  = sesskey();
$xls = (new moodle_url('/local/mulima_analytics/docentes_export.php'))->out(false);
$courseview = (new moodle_url('/course/view.php'))->out(false);
$forumview = (new moodle_url('/mod/forum/view.php'))->out(false);
$scoring = \local_mulima_analytics\local\teacher_scoring::settings();
$scoreconfig = (new moodle_url('/local/mulima_analytics/presenca_config.php'))->out(false) . '#teacher-scoring';

$rootcats = $DB->get_records_select('course_categories', 'depth = 1', [], 'sortorder', 'id,name');

$PAGE->requires->js_call_amd(
    'local_mulima_analytics/teachers_report',
    'init',
    [['sesskey' => $sk, 'exporturl' => $xls, 'courseurl' => $courseview, 'forumurl' => $forumview, 'scoring' => $scoring]],
);
echo $OUTPUT->header();
echo \local_mulima_analytics\output\layout::start('docentes', get_string('title_docentes', 'local_mulima_analytics'), get_string('subtitle_docentes', 'local_mulima_analytics'));
echo $OUTPUT->render_from_template('local_mulima_analytics/docentes', [
'actividades' => get_string('actividades', 'local_mulima_analytics'),
'com_actividade' => get_string('com_actividade', 'local_mulima_analytics'),
'copiar_emails' => get_string('copiar_emails', 'local_mulima_analytics'),
'course_access_source_help' => get_string('course_access_source_help', 'local_mulima_analytics'),
'criadas' => get_string('criadas', 'local_mulima_analytics'),
'disciplinas_s' => get_string('disciplinas_s', 'local_mulima_analytics'),
'doc_assign_corrected' => get_string('doc_assign_corrected', 'local_mulima_analytics'),
'doc_assign_groups_help' => get_string('doc_assign_groups_help', 'local_mulima_analytics'),
'doc_assign_help' => get_string('doc_assign_help', 'local_mulima_analytics'),
'doc_assign_progress' => get_string('doc_assign_progress', 'local_mulima_analytics'),
'doc_assign_title' => get_string('doc_assign_title', 'local_mulima_analytics'),
'doc_forum_help' => get_string('doc_forum_help', 'local_mulima_analytics'),
'doc_forum_messages' => get_string('doc_forum_messages', 'local_mulima_analytics'),
'doc_forum_title' => get_string('doc_forum_title', 'local_mulima_analytics'),
'docente' => get_string('docente', 'local_mulima_analytics'),
'docentes_lbl' => get_string('docentes_lbl', 'local_mulima_analytics'),
'exportar_xlsx' => get_string('exportar_xlsx', 'local_mulima_analytics'),
'filtros' => get_string('filtros', 'local_mulima_analytics'),
'high_activity' => get_string('high_activity', 'local_mulima_analytics'),
'loading_teachers' => get_string('loading_teachers', 'local_mulima_analytics'),
'low_activity' => get_string('low_activity', 'local_mulima_analytics'),
'moderate_activity' => get_string('moderate_activity', 'local_mulima_analytics'),
'no_teachers_scope' => get_string('no_teachers_scope', 'local_mulima_analytics'),
'period_days' => get_string('period_days', 'local_mulima_analytics'),
'periodo_execucao' => get_string('periodo_execucao', 'local_mulima_analytics'),
'pontuacao' => get_string('pontuacao', 'local_mulima_analytics'),
'publicados' => get_string('publicados', 'local_mulima_analytics'),
'recursos' => get_string('recursos', 'local_mulima_analytics'),
'score_close' => get_string('score_close', 'local_mulima_analytics'),
'score_configure' => get_string('score_configure', 'local_mulima_analytics'),
'score_dialog_title' => get_string('score_dialog_title', 'local_mulima_analytics'),
'score_logs_help' => get_string('score_logs_help', 'local_mulima_analytics'),
'score_progress' => get_string('score_progress', 'local_mulima_analytics'),
'score_rules_help' => get_string('score_rules_help', 'local_mulima_analytics'),
'score_section' => get_string('score_section', 'local_mulima_analytics'),
'search_teacher_course' => get_string('search_teacher_course', 'local_mulima_analytics'),
'sem_actividade' => get_string('sem_actividade', 'local_mulima_analytics'),
'subcategoria' => get_string('subcategoria', 'local_mulima_analytics'),
'todos' => get_string('todos', 'local_mulima_analytics'),
'trabalhos' => get_string('trabalhos', 'local_mulima_analytics'),
'ultimo_acesso' => get_string('ultimo_acesso', 'local_mulima_analytics'),
'ultimos_x_dias_7' => get_string('ultimos_x_dias', 'local_mulima_analytics', 7),
'ultimos_x_dias_30' => get_string('ultimos_x_dias', 'local_mulima_analytics', 30),
'ultimos_x_dias_90' => get_string('ultimos_x_dias', 'local_mulima_analytics', 90),
'ultimos_x_dias_365' => get_string('ultimos_x_dias', 'local_mulima_analytics', 365),
'categories' => array_values(array_map(static function ($category) {
    return ['id' => (int)$category->id, 'name' => $category->name];
}, $rootcats)),
'canconfigure' => has_capability('moodle/site:config', context_system::instance()),
'scoreconfig' => $scoreconfig,
]);
echo \local_mulima_analytics\output\layout::end();
echo $OUTPUT->footer();
