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
 * Course assessment details.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
\local_mulima_analytics\local\access::require_report('dashboard');
require_sesskey();

$cid = required_param('id', PARAM_INT);
$course = $DB->get_record('course', ['id' => $cid], '*', MUST_EXIST);
$maxpoints = (int)(get_config('local_mulima_analytics', 'maxpoints') ?: 800);

\local_mulima_analytics\local\page::setup('detail.php', $course->fullname . ' - ' . get_string('detail', 'local_mulima_analytics'));
$PAGE->set_url(new moodle_url('/local/mulima_analytics/detail.php', ['id' => $cid]));

$srid = (int)($DB->get_field('role', 'id', ['shortname' => 'student']) ?: 5);
$ctx = $DB->get_record_sql("SELECT id FROM {context} WHERE contextlevel = 50 AND instanceid = :cid", ['cid' => $cid]);
$totalstudents = 0;
if ($ctx) {
    $totalstudents = (int)$DB->count_records_sql(
        "SELECT COUNT(DISTINCT ra.userid) FROM {role_assignments} ra WHERE ra.contextid = :ctx AND ra.roleid = :rid",
        ['ctx' => $ctx->id, 'rid' => $srid]
    );
}

$assessmentdata = \local_mulima_analytics\local\course_assessments::get($cid, $totalstudents);
$details = $assessmentdata['details'];
$sum = $assessmentdata['sum'];

$diff = (int)$sum - $maxpoints;
$dashboardurl = new moodle_url('/local/mulima_analytics/index.php');
$dashboardurl->set_anchor('la-dash-attention-title');
$backurl = $dashboardurl->out(false);

echo $OUTPUT->header();
echo \local_mulima_analytics\output\layout::start('index', get_string('course_detail_title', 'local_mulima_analytics'), $course->fullname);
$detailrows = [];
$types = [];
foreach (['quiz', 'assign', 'forum', 'lesson', 'workshop', 'attendance', 'scorm'] as $module) {
    $types[$module] = get_string('mod_' . $module, 'local_mulima_analytics');
}
$types['h5pactivity'] = get_string('mod_h5p', 'local_mulima_analytics');
foreach ($details as $index => $row) {
    $progress = $totalstudents > 0 ? (int)round($row['graded'] / $totalstudents * 100) : 0;
    $row['index'] = $index + 1;
    $row['progress'] = $progress;
    $row['progresstone'] = $progress === 100 ? 'detail-ok' : ($progress >= 50 ? 'detail-warning' : 'detail-danger');
    $row['type_label'] = $types[$row['type']] ?? $row['type'];
    $row['pendingclass'] = $row['pending'] > 0 ? 'pl-a' : 'pl-g';
    $row['studentsurl'] = (new moodle_url('/local/mulima_analytics/students.php', ['id' => $cid, 'item' => $row['id'], 'sesskey' => sesskey()]))->out(false);
    $detailrows[] = $row;
}
echo $OUTPUT->render_from_template('local_mulima_analytics/course_detail', [
'avaliacao' => get_string('avaliacao', 'local_mulima_analytics'),
'avaliacoes' => get_string('avaliacoes', 'local_mulima_analytics'),
'diferenca' => get_string('diferenca', 'local_mulima_analytics'),
'estudantes' => get_string('estudantes', 'local_mulima_analytics'),
'maximo_esperado' => get_string('maximo_esperado', 'local_mulima_analytics'),
'nota_maxima' => get_string('nota_maxima', 'local_mulima_analytics'),
'progresso' => get_string('progresso', 'local_mulima_analytics'),
'sem_nota' => get_string('sem_nota', 'local_mulima_analytics'),
'soma_maximos' => get_string('soma_maximos', 'local_mulima_analytics'),
'tipo' => get_string('tipo', 'local_mulima_analytics'),
'trabalhos_corrigidos' => get_string('trabalhos_corrigidos', 'local_mulima_analytics'),
'ver' => get_string('ver', 'local_mulima_analytics'),
'voltar_relatorio' => get_string('voltar_relatorio', 'local_mulima_analytics'),
 'detailtitle' => get_string('course_detail_title', 'local_mulima_analytics'),
'courseopen' => get_string('course_detail_open', 'local_mulima_analytics'),
'emptylabel' => get_string('course_detail_empty', 'local_mulima_analytics'),
'hasdetails' => !empty($detailrows),
'emptydetails' => empty($detailrows),
'courseurl' => (new moodle_url('/course/view.php', ['id' => $cid]))->out(false),
'backurl' => $backurl,
'coursename' => $course->fullname,
'shortname' => $course->shortname,
'count' => count($details),
'sum' => (int)$sum,
'maxpoints' => $maxpoints,
'students' => $totalstudents,
'difftone' => $diff === 0 ? 'detail-ok' : ($diff < 0 ? 'detail-warning' : 'detail-danger'),
'difftext' => $diff === 0 ? get_string('estado_ok', 'local_mulima_analytics') : ($diff > 0 ? '+' . $diff : (string)$diff),
'details' => $detailrows,
]);
echo \local_mulima_analytics\output\layout::end();
echo $OUTPUT->footer();
