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
 * Student assessment details.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
\local_mulima_analytics\local\access::require_report('dashboard');
require_sesskey();

$cid = required_param('id', PARAM_INT);
$itemid = required_param('item', PARAM_INT);

$course = $DB->get_record('course', ['id' => $cid], '*', MUST_EXIST);
$gi = $DB->get_record('grade_items', ['id' => $itemid, 'courseid' => $cid, 'itemtype' => 'mod'], '*', MUST_EXIST);

\local_mulima_analytics\local\page::setup('students.php', $gi->itemname . ' - ' . get_string('estudantes', 'local_mulima_analytics'));
$PAGE->set_url(new moodle_url('/local/mulima_analytics/students.php', ['id' => $cid, 'item' => $itemid]));

$srid = (int)($DB->get_field('role', 'id', ['shortname' => 'student']) ?: 5);
$ctx = $DB->get_record_sql("SELECT id FROM {context} WHERE contextlevel = 50 AND instanceid = :cid", ['cid' => $cid]);

// Preserve the existing course-context student-role population.
$students = [];
if ($ctx) {
    $students = $DB->get_records_sql(
        "SELECT DISTINCT u.id, u.firstname, u.lastname, u.email
         FROM {role_assignments} ra
         JOIN {user} u ON u.id = ra.userid AND u.deleted = 0
         WHERE ra.contextid = :ctx AND ra.roleid = :rid
         ORDER BY u.lastname, u.firstname",
        ['ctx' => $ctx->id, 'rid' => $srid]
    );
}

// Get grades for this item.
$grades = [];
$recs = $DB->get_records('grade_grades', ['itemid' => $itemid], '', 'userid,finalgrade,rawgrade,timemodified');
foreach ($recs as $g) {
    $grades[(int)$g->userid] = $g;
}

// Check submissions for assignments.
$submissions = [];
if ($gi->itemmodule === 'assign') {
    $cm = $DB->get_record_sql(
        "SELECT cm.id, cm.instance FROM {course_modules} cm
         JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
         WHERE cm.course = :cid AND cm.instance = :iid",
        ['cid' => $cid, 'iid' => $gi->iteminstance]
    );
    if ($cm) {
        $subs = $DB->get_records_sql(
            "SELECT userid, status, timemodified FROM {assign_submission}
             WHERE assignment = :aid AND latest = 1 AND userid > 0
             ORDER BY timemodified DESC",
            ['aid' => $cm->instance]
        );
        foreach ($subs as $s) {
            $submissions[(int)$s->userid] = $s;
        }
    }
}

// Check attempts for quizzes.
$attempts = [];
if ($gi->itemmodule === 'quiz') {
    $atts = $DB->get_records_sql(
        "SELECT userid, state, timefinish FROM {quiz_attempts}
         WHERE quiz = :qid AND state = 'finished'
         ORDER BY timefinish DESC",
        ['qid' => $gi->iteminstance]
    );
    foreach ($atts as $a) {
        if (!isset($attempts[(int)$a->userid])) {
            $attempts[(int)$a->userid] = $a;
        }
    }
}

$classified = \local_mulima_analytics\local\student_assessments::classify(
    $students,
    $grades,
    $submissions,
    $attempts,
    $gi->itemmodule
);
$graded = $classified['graded'];
$submittednotgraded = $classified['submitted_not_graded'];
$notsubmitted = $classified['not_submitted'];

$backurl = (new moodle_url('/local/mulima_analytics/detail.php', ['id' => $cid, 'sesskey' => sesskey()]))->out(false);
$types = [
    'quiz' => get_string('mod_quiz', 'local_mulima_analytics'),
    'assign' => get_string('mod_assign', 'local_mulima_analytics'),
    'forum' => get_string('mod_forum', 'local_mulima_analytics'),
    'lesson' => get_string('mod_lesson', 'local_mulima_analytics'),
    'workshop' => get_string('mod_workshop', 'local_mulima_analytics'),
    'attendance' => get_string('mod_attendance', 'local_mulima_analytics'),
    'scorm' => get_string('mod_scorm', 'local_mulima_analytics'),
    'h5pactivity' => get_string('mod_h5p', 'local_mulima_analytics'),
];
$typename = $types[$gi->itemmodule] ?? $gi->itemmodule;

echo $OUTPUT->header();
echo \local_mulima_analytics\output\layout::start('index', get_string('estudantes', 'local_mulima_analytics'), $course->fullname);
$studentgroups = [];
$groupdefinitions = [
    ['submitted_not_graded', 'submeteram_nao_avaliados', 'sg-r'],
    ['not_submitted', 'sem_submissao', 'sg-y'],
    ['graded', 'avaliados', 'sg-g'],
];
foreach ($groupdefinitions as [$key, $label, $tone]) {
    if (!$classified[$key]) {
        continue;
    }
    $rows = [];
    foreach ($classified[$key] as $index => $student) {
        $rows[] = [
            'index' => $index + 1,
            'name' => $student->firstname . ' ' . $student->lastname,
            'email' => $student->email,
        ];
    }
    $studentgroups[] = [
        'label' => get_string($label, 'local_mulima_analytics'),
        'tone' => $tone,
        'count' => count($rows),
        'rows' => $rows,
    ];
}
$studentmetrics = [];
$metricdefinitions = [
    [$students, 'total_estudantes', ''],
    [$graded, 'avaliados', 'student-positive'],
    [$submittednotgraded, 'submeteram_sem_nota', 'student-negative'],
    [$notsubmitted, 'sem_submissao', 'student-warning'],
];
foreach ($metricdefinitions as [$population, $label, $tone]) {
    $studentmetrics[] = [
        'value' => count($population),
        'label' => get_string($label, 'local_mulima_analytics'),
        'tone' => $tone,
    ];
}
echo $OUTPUT->render_from_template('local_mulima_analytics/student_assessments', [
    'backurl' => $backurl,
    'backlabel' => get_string('voltar_a', 'local_mulima_analytics', $course->shortname),
    'itemname' => $gi->itemname ?: get_string('sem_nome', 'local_mulima_analytics'),
    'coursename' => $course->fullname,
    'typename' => $typename,
    'maximumlabel' => get_string('nota_maxima_valor', 'local_mulima_analytics', (float)$gi->grademax),
    'metrics' => $studentmetrics,
    'groups' => $studentgroups,
    'empty' => empty($students),
    'studentlabel' => get_string('estudante', 'local_mulima_analytics'),
    'emaillabel' => get_string('email', 'local_mulima_analytics'),
    'emptylabel' => get_string('nenhum_estudante_inscrito', 'local_mulima_analytics'),
]);
echo \local_mulima_analytics\output\layout::end();
echo $OUTPUT->footer();
