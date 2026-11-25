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
 * Assessment coverage report.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
\local_mulima_analytics\local\access::require_report('coverage');
\local_mulima_analytics\local\page::setup('cobertura.php', get_string('title_cobertura', 'local_mulima_analytics'));

$sk  = sesskey();
$xls = (new moodle_url('/local/mulima_analytics/cobertura_export.php'))->out(false);

$rootcats = $DB->get_records_select('course_categories', 'depth = 1', [], 'sortorder', 'id,name');
$maxpoints = (int)(get_config('local_mulima_analytics', 'maxpoints') ?: 800); // same setting used by the Painel

$PAGE->requires->js_call_amd('local_mulima_analytics/coverage_report', 'init', [['sesskey' => $sk, 'exporturl' => $xls, 'userid' => (int)$USER->id]]);
echo $OUTPUT->header();

echo \local_mulima_analytics\output\layout::start('cobertura', get_string('title_cobertura', 'local_mulima_analytics'), get_string('subtitle_cobertura', 'local_mulima_analytics'));
echo $OUTPUT->render_from_template('local_mulima_analytics/cobertura', [
'actividade' => get_string('actividade', 'local_mulima_analytics'),
'assessment_by_course' => get_string('assessment_by_course', 'local_mulima_analytics'),
'avaliados' => get_string('avaliados', 'local_mulima_analytics'),
'avaliaveis' => get_string('avaliaveis', 'local_mulima_analytics'),
'calculating' => get_string('calculating', 'local_mulima_analytics'),
'categoria' => get_string('categoria', 'local_mulima_analytics'),
'coverage_teachers' => get_string('coverage_teachers', 'local_mulima_analytics'),
'com_pendentes' => get_string('com_pendentes', 'local_mulima_analytics'),
'disciplina' => get_string('disciplina', 'local_mulima_analytics'),
'disciplinas' => get_string('disciplinas', 'local_mulima_analytics'),
'estado' => get_string('estado', 'local_mulima_analytics'),
'estudante' => get_string('estudante', 'local_mulima_analytics'),
'exportar_xlsx' => get_string('exportar_xlsx', 'local_mulima_analytics'),
'filtros' => get_string('filtros', 'local_mulima_analytics'),
'fora_meta' => get_string('fora_meta', 'local_mulima_analytics'),
'loading_submissions' => get_string('loading_submissions', 'local_mulima_analytics'),
'na_meta' => get_string('na_meta', 'local_mulima_analytics'),
'no_courses_scope' => get_string('no_courses_scope', 'local_mulima_analytics'),
'nota' => get_string('nota', 'local_mulima_analytics'),
'coverage_grade_setup' => get_string('coverage_grade_setup', 'local_mulima_analytics'),
'open_moodle_grade' => get_string('open_moodle_grade', 'local_mulima_analytics'),
'periodo_execucao' => get_string('periodo_execucao', 'local_mulima_analytics'),
'pontos' => get_string('pontos', 'local_mulima_analytics'),
'pontuacao' => get_string('pontuacao', 'local_mulima_analytics'),
'por_corrigir' => get_string('por_corrigir', 'local_mulima_analytics'),
'score_target' => get_string('score_target', 'local_mulima_analytics'),
'search_course_category' => get_string('search_course_category', 'local_mulima_analytics'),
'sem_submissoes_act' => get_string('sem_submissoes_act', 'local_mulima_analytics'),
'subcategoria' => get_string('subcategoria', 'local_mulima_analytics'),
'submetido_em' => get_string('submetido_em', 'local_mulima_analytics'),
'submetidos' => get_string('submetidos', 'local_mulima_analytics'),
'tipo' => get_string('tipo', 'local_mulima_analytics'),
'todas' => get_string('todas', 'local_mulima_analytics'),
'todos' => get_string('todos', 'local_mulima_analytics'),
'categories' => array_values(array_map(static function ($category) {
    return ['id' => (int)$category->id, 'name' => $category->name];
}, $rootcats)),
'maxpoints' => (int)$maxpoints,
]);
echo \local_mulima_analytics\output\layout::end();
echo $OUTPUT->footer();
