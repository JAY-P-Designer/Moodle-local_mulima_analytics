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
 * Activity access report.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
\local_mulima_analytics\local\access::require_report('accesses');
\local_mulima_analytics\local\page::setup('acessos.php', get_string('title_acessos', 'local_mulima_analytics'));

$sk  = sesskey();
$xls = (new moodle_url('/local/mulima_analytics/acessos_export.php'))->out(false);

$rootcats = $DB->get_records_select('course_categories', 'depth = 1', [], 'sortorder', 'id,name');

$PAGE->requires->js_call_amd('local_mulima_analytics/access_report', 'init', [[
    'sesskey' => $sk, 'exporturl' => $xls, 'userid' => (int)$USER->id]]);
$PAGE->requires->js_call_amd('local_mulima_analytics/index_status', 'init', [
    get_string('index_error', 'local_mulima_analytics')]);
echo $OUTPUT->header();
echo \local_mulima_analytics\output\layout::start('acessos', get_string('title_acessos', 'local_mulima_analytics'), get_string('subtitle_acessos', 'local_mulima_analytics'));
echo $OUTPUT->render_from_template('local_mulima_analytics/acessos', [
'a_carregar' => get_string('a_carregar', 'local_mulima_analytics'),
'access_enrolled' => get_string('access_enrolled', 'local_mulima_analytics'),
'actividade' => get_string('actividade', 'local_mulima_analytics'),
'actividades' => get_string('actividades', 'local_mulima_analytics'),
'activity_files' => get_string('activity_files', 'local_mulima_analytics'),
'activity_forums' => get_string('activity_forums', 'local_mulima_analytics'),
'activity_pages' => get_string('activity_pages', 'local_mulima_analytics'),
'activity_questionnaires' => get_string('activity_questionnaires', 'local_mulima_analytics'),
'all_types' => get_string('all_types', 'local_mulima_analytics'),
'assessment_next' => get_string('assessment_next', 'local_mulima_analytics'),
'assessment_previous' => get_string('assessment_previous', 'local_mulima_analytics'),
'average_per_student' => get_string('average_per_student', 'local_mulima_analytics'),
'bar' => get_string('bar', 'local_mulima_analytics'),
'categoria' => get_string('categoria', 'local_mulima_analytics'),
'close' => get_string('close', 'local_mulima_analytics'),
'coverage_short' => get_string('coverage_short', 'local_mulima_analytics'),
'disciplina' => get_string('disciplina', 'local_mulima_analytics'),
'estudante' => get_string('estudante', 'local_mulima_analytics'),
'estudantes' => get_string('estudantes', 'local_mulima_analytics'),
'export' => get_string('export', 'local_mulima_analytics'),
'exportar_xlsx' => get_string('exportar_xlsx', 'local_mulima_analytics'),
'filter' => get_string('filter', 'local_mulima_analytics'),
'filtros' => get_string('filtros', 'local_mulima_analytics'),
'first' => get_string('first', 'local_mulima_analytics'),
'index_refresh' => get_string('index_refresh', 'local_mulima_analytics'),
'last' => get_string('last', 'local_mulima_analytics'),
'loading_all_courses' => get_string('loading_all_courses', 'local_mulima_analytics'),
'no_activity_access' => get_string('no_activity_access', 'local_mulima_analytics'),
'no_interaction_log' => get_string('no_interaction_log', 'local_mulima_analytics'),
'no_view_data' => get_string('no_view_data', 'local_mulima_analytics'),
'no_view_data_period' => get_string('no_view_data_period', 'local_mulima_analytics'),
'periodo_execucao' => get_string('periodo_execucao', 'local_mulima_analytics'),
'playback_time' => get_string('playback_time', 'local_mulima_analytics'),
'primeiro_acesso' => get_string('primeiro_acesso', 'local_mulima_analytics'),
'retry' => get_string('retry', 'local_mulima_analytics'),
'search' => get_string('search', 'local_mulima_analytics'),
'search_student' => get_string('search_student', 'local_mulima_analytics'),
'subcategoria' => get_string('subcategoria', 'local_mulima_analytics'),
'tipo' => get_string('tipo', 'local_mulima_analytics'),
'todas_disciplinas_nivel' => get_string('todas_disciplinas_nivel', 'local_mulima_analytics'),
'todos' => get_string('todos', 'local_mulima_analytics'),
'trabalhos' => get_string('trabalhos', 'local_mulima_analytics'),
'users' => get_string('users', 'local_mulima_analytics'),
'video_inventory_actions' => get_string('video_inventory_actions', 'local_mulima_analytics'),
'video_inventory_empty' => get_string('video_inventory_empty', 'local_mulima_analytics'),
'video_inventory_help' => get_string('video_inventory_help', 'local_mulima_analytics'),
'video_inventory_mode' => get_string('video_inventory_mode', 'local_mulima_analytics'),
'video_inventory_page' => get_string('video_inventory_page', 'local_mulima_analytics'),
'video_inventory_time' => get_string('video_inventory_time', 'local_mulima_analytics'),
'video_inventory_title' => get_string('video_inventory_title', 'local_mulima_analytics'),
'video_inventory_users' => get_string('video_inventory_users', 'local_mulima_analytics'),
'video_inventory_views' => get_string('video_inventory_views', 'local_mulima_analytics'),
'visualizacoes' => get_string('visualizacoes', 'local_mulima_analytics'),
'categories' => array_values(array_map(static function ($category) {
    return ['id' => (int)$category->id, 'name' => $category->name];
}, $rootcats)),
'canexport' => has_capability('local/mulima_analytics:exportdata', context_system::instance()),
'indexmessage' => \local_mulima_analytics\local\access_index::status()['message'],
]);
echo \local_mulima_analytics\output\layout::end();
echo $OUTPUT->footer();
