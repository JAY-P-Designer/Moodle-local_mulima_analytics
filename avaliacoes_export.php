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
 * Export the selected assessment inventory using the report's counting rules.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/excellib.class.php');

use local_mulima_analytics\local\access;
use local_mulima_analytics\local\assessment_report;
use local_mulima_analytics\local\audit;

access::require_export('assessments');
$PAGE->set_context(context_system::instance());
require_sesskey();
$period = required_param('period', PARAM_INT);
$category = optional_param('catid', 0, PARAM_INT);
$course = optional_param('courseid', 0, PARAM_INT);
$recursive = optional_param('descendants', false, PARAM_BOOL);
$status = optional_param('status', 'attention', PARAM_ALPHA);
$type = optional_param('type', 'all', PARAM_ALPHA);
$query = optional_param('q', '', PARAM_TEXT);
$mode = optional_param('mode', 'full', PARAM_ALPHA) === 'simple' ? 'simple' : 'full';
\core\session\manager::write_close();
$report = assessment_report::get($period, $category, $course, $recursive);
$rows = assessment_report::select($report, $status, $type, $query);
audit::export('assessments', 'avaliacoes_export.php');

$suffix = $mode === 'simple' ? '_Simple_' : '_';
$workbook = new MoodleExcelWorkbook('Learning_Analytics_Assessments' . $suffix . date('Ymd'));
$sheet = $workbook->add_worksheet(get_string('nav_avaliacoes_l', 'local_mulima_analytics'));
$heading = $workbook->add_format(['bold' => 1, 'bg_color' => '#334155', 'color' => 'white', 'text_wrap' => true]);
$cell = $workbook->add_format(['text_wrap' => true, 'v_align' => 'top']);

if ($mode === 'simple') {
    // One row per assessment, plus every assessment of the course that still has pending grading.
    $pendingbycourse = assessment_report::pending_by_course($report['rows']);
    $columns = ['disciplina', 'categoria', 'assessment_name', 'tipo', 'assessment_findings',
        'assessment_teachers', 'assessment_pending_list'];
    $widths = [6, 36, 24, 40, 18, 60, 40, 48];
    foreach ($widths as $column => $width) {
        $sheet->set_column($column, $column, $width);
    }
    $sheet->write_string(0, 0, '#', $heading);
    foreach ($columns as $index => $key) {
        $sheet->write_string(0, $index + 1, get_string($key, 'local_mulima_analytics'), $heading);
    }
    $index = 0;
    foreach ($rows as $row) {
        $index++;
        $teachers = $report['teachers'][$row['courseid']] ?? [];
        $names = implode('; ', array_column($teachers, 'name'));
        $values = [$row['coursename'], $row['categoryname'], $row['name'],
            get_string('assessment_type_' . $row['modname'], 'local_mulima_analytics'),
            assessment_report::findings($row),
            $names ?: get_string('assessment_no_teacher', 'local_mulima_analytics'),
            implode("\n", $pendingbycourse[$row['courseid']] ?? [])];
        $sheet->write_number($index, 0, $index, $cell);
        foreach ($values as $column => $value) {
            $sheet->write_string($index, $column + 1, $value, $cell);
        }
    }
    $workbook->close();
    exit;
}

$sheet->set_column(0, 0, 6);
$sheet->set_column(1, 3, 36);
$sheet->set_column(4, 5, 18);
$sheet->set_column(6, 6, 48);
$sheet->set_column(7, 10, 22);
$sheet->set_column(11, 14, 42);
$sheet->set_column(15, 27, 22);
$sheet->set_column(28, 28, 48);
$columns = ['disciplina', 'categoria', 'assessment_name', 'tipo', 'assessment_questions', 'assessment_findings',
    'assessment_opens', 'assessment_deadline', 'assessment_closes', 'assessment_updated',
    'assessment_teachers', 'email', 'assessment_activity_link', 'assessment_course_link',
    'assessment_instructions', 'assessment_attachments', 'assessment_received', 'assessment_corrected',
    'assessment_pending_total', 'assessment_grading_percent', 'assessment_grading', 'assessment_unit',
    'assessment_pending_days', 'assessment_open_grading', 'assessment_score_maximum',
    'assessment_score_questions', 'assessment_score_recorded', 'assessment_score_status'];
$sheet->write_string(0, 0, '#', $heading);
foreach ($columns as $index => $key) {
    $sheet->write_string(0, $index + 1, get_string($key, 'local_mulima_analytics'), $heading);
}
$index = 0;
foreach ($rows as $row) {
    $index++;
    $teachers = $report['teachers'][$row['courseid']] ?? [];
    $names = implode('; ', array_column($teachers, 'name'));
    $emails = implode('; ', array_unique(array_filter(array_column($teachers, 'email'))));
    $values = [$row['coursename'], $row['categoryname'], $row['name'],
        get_string('assessment_type_' . $row['modname'], 'local_mulima_analytics'),
        $row['questions'] === null ? get_string('assessment_not_applicable', 'local_mulima_analytics') : (string)$row['questions'],
        assessment_report::findings($row), $row['opens_text'], $row['deadline_text'], $row['closes_text'],
        $row['updated_text'], $names ?: get_string('assessment_no_teacher', 'local_mulima_analytics'),
        $emails, $row['url'], $row['courseurl'],
        $row['modname'] === 'assign' ? get_string($row['instructions'] ? 'assessment_instructions_present' :
            'assessment_instructions_absent', 'local_mulima_analytics') : get_string('assessment_not_applicable', 'local_mulima_analytics'),
        $row['modname'] === 'assign' ? (string)$row['attachments'] : '',
        (string)$row['grading']['submitted'], (string)$row['grading']['corrected'], (string)$row['grading']['pending'],
        $row['grading']['percent'] === null ? '' : (string)$row['grading']['percent'],
        get_string('assessment_grading_' . $row['grading']['level'], 'local_mulima_analytics'),
        $row['modname'] === 'none' ? '' : get_string('assessment_unit_' . $row['grading']['unit'], 'local_mulima_analytics'),
        $row['grading']['oldestdays'] === null ? '' : (string)$row['grading']['oldestdays'], $row['gradingurl'],
        isset($row['quizscoring']) ? (string)$row['quizscoring']['maximum'] : '',
        isset($row['quizscoring']) ? (string)$row['quizscoring']['questions'] : '',
        isset($row['quizscoring']) ? (string)$row['quizscoring']['recorded'] : '',
        isset($row['quizscoring']) ? get_string('assessment_score_' . $row['quizscoring']['state'], 'local_mulima_analytics') : ''];
    $sheet->write_number($index, 0, $index, $cell);
    foreach ($values as $column => $value) {
        if (in_array($column, [15, 16, 17, 18, 19, 22, 24, 25, 26], true) && $value !== '') {
            $sheet->write_number($index, $column + 1, (float)$value, $cell);
            continue;
        }
        // Explicit string cells keep activity names and contact data out of formulas.
        $sheet->write_string($index, $column + 1, $value, $cell);
    }
}
$workbook->close();
exit;
