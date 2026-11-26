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
 * Assessment readiness checks using real Moodle generators and database APIs.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics;

defined('MOODLE_INTERNAL') || die();

use local_mulima_analytics\local\access;
use local_mulima_analytics\local\assessment_report;

/**
 * Integration tests to run inside a disposable Moodle installation.
 */
final class assessment_report_test extends \advanced_testcase {
    /**
     * A course in a child category, with no hidden initial scope.
     */
    private function scope(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $period = $generator->create_category(['parent' => 0]);
        $category = $generator->create_category(['parent' => $period->id]);
        $course = $generator->create_course(['category' => $category->id]);
        return [$period, $category, $course];
    }

    public function test_empty_quiz_and_hidden_assignment_are_independent_findings(): void {
        [$period, $category, $course] = $this->scope();
        $generator = $this->getDataGenerator();
        $generator->create_module('quiz', ['course' => $course->id, 'name' => 'Empty quiz']);
        $generator->create_module('assign', ['course' => $course->id, 'name' => 'Hidden assignment',
            'visible' => 0, 'intro' => 'Assignment instructions']);
        $report = assessment_report::get((int)$period->id, (int)$category->id);
        $this->assertSame(['total' => 2, 'empty' => 1, 'hidden' => 1, 'attention' => 2,
            'pending' => 0, 'noassessments' => 0, 'courses' => 1], $report['stats']);
        $assignments = assessment_report::select($report, 'all', 'assign');
        $this->assertNull($assignments[0]['questions']);
        $this->assertContains('hidden_activity', $assignments[0]['flags']);
    }

    public function test_bank_questions_only_count_when_added_to_the_quiz(): void {
        global $CFG;
        [$period, $category, $course] = $this->scope();
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $generator = $this->getDataGenerator();
        $quiz = $generator->create_module('quiz', ['course' => $course->id]);
        $questions = $generator->get_plugin_generator('core_question');
        $bank = $questions->create_question_category(['contextid' => \context_course::instance($course->id)->id]);
        $question = $questions->create_question('shortanswer', null, ['category' => $bank->id]);
        $empty = assessment_report::get((int)$period->id, (int)$category->id);
        $this->assertSame(0, $empty['rows'][0]['questions']);
        quiz_add_quiz_question($question->id, $quiz);
        $filled = assessment_report::get((int)$period->id, (int)$category->id);
        $this->assertSame(1, $filled['rows'][0]['questions']);
        $this->assertSame(0, $filled['stats']['empty']);
    }

    public function test_hidden_parent_and_explicit_descendant_selection(): void {
        global $DB;
        [$period, $category, $course] = $this->scope();
        $generator = $this->getDataGenerator();
        $child = $generator->create_category(['parent' => $category->id]);
        $descendant = $generator->create_course(['category' => $child->id]);
        $generator->create_module('quiz', ['course' => $course->id]);
        $generator->create_module('quiz', ['course' => $descendant->id]);
        $direct = assessment_report::get((int)$period->id, (int)$category->id);
        $this->assertCount(1, $direct['rows']);
        $all = assessment_report::get((int)$period->id, (int)$category->id, 0, true);
        $this->assertCount(2, $all['rows']);
        $DB->set_field('course_categories', 'visible', 0, ['id' => $category->id]);
        $hidden = assessment_report::get((int)$period->id, (int)$category->id, 0, true);
        $this->assertSame(2, $hidden['stats']['hidden']);
        foreach ($hidden['rows'] as $row) {
            $this->assertContains('hidden_category', $row['flags']);
        }
    }

    public function test_teachers_are_enrolled_course_teachers_without_duplicates(): void {
        global $DB;
        [$period, $category, $course] = $this->scope();
        $generator = $this->getDataGenerator();
        $generator->create_module('quiz', ['course' => $course->id]);
        $teacher = $generator->create_user();
        $inherited = $generator->create_user();
        $manager = $generator->create_user();
        $custom = $generator->create_user();
        $role = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        $otherrole = $DB->get_field('role', 'id', ['shortname' => 'teacher'], MUST_EXIST);
        $managerrole = $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        $generator->enrol_user($teacher->id, $course->id, $role);
        role_assign($otherrole, $teacher->id, \context_course::instance($course->id)->id);
        role_assign($role, $inherited->id, \context_coursecat::instance($category->id)->id);
        role_assign($managerrole, $manager->id, \context_course::instance($course->id)->id);
        $customrole = $generator->create_role(['shortname' => 'assessmentcustom', 'archetype' => 'editingteacher']);
        $generator->enrol_user($custom->id, $course->id, $customrole);
        $report = assessment_report::get((int)$period->id, (int)$category->id);
        // Category-level roles and managers are not teachers of the course.
        $this->assertEqualsCanonicalizing(
            [(int)$teacher->id, (int)$custom->id],
            array_column($report['teachers'][$course->id], 'id')
        );
    }

    public function test_visible_activity_inside_hidden_section_is_stealth(): void {
        global $DB;
        [$period, $category, $course] = $this->scope();
        $assignment = $this->getDataGenerator()->create_module(
            'assign',
            ['course' => $course->id, 'section' => 1, 'visible' => 1, 'intro' => 'Assignment instructions']
        );
        $cm = $DB->get_record('course_modules', ['id' => $assignment->cmid], '*', MUST_EXIST);
        $DB->set_field('course_sections', 'visible', 0, ['id' => $cm->section]);
        $DB->set_field('course_modules', 'visible', 1, ['id' => $cm->id]);
        $report = assessment_report::get((int)$period->id, (int)$category->id);
        $this->assertContains('hidden_section', $report['rows'][0]['flags']);
        $this->assertTrue($report['rows'][0]['stealth']);
        $this->assertFalse($report['rows'][0]['hidden']);
        $this->assertFalse($report['rows'][0]['attention']);
    }

    public function test_assignment_instructions_or_statement_attachment_satisfy_content(): void {
        [$period, $category, $course] = $this->scope();
        $generator = $this->getDataGenerator();
        $text = $generator->create_module('assign', ['course' => $course->id, 'intro' => 'Instructions']);
        $file = $generator->create_module('assign', ['course' => $course->id, 'intro' => '', 'activity' => '']);
        $empty = $generator->create_module('assign', ['course' => $course->id, 'intro' => '<p><br></p>', 'activity' => '']);
        get_file_storage()->create_file_from_string(['contextid' => \context_module::instance($file->cmid)->id,
            'component' => 'mod_assign', 'filearea' => 'introattachment', 'itemid' => 0,
            'filepath' => '/', 'filename' => 'statement.txt'], 'Answer these questions.');
        $report = assessment_report::get((int)$period->id, (int)$category->id);
        $rows = array_column($report['rows'], null, 'cmid');
        $this->assertFalse($rows[$text->cmid]['contentempty']);
        $this->assertFalse($rows[$file->cmid]['contentempty']);
        $this->assertTrue($rows[$empty->cmid]['contentempty']);
        $this->assertSame(1, $rows[$file->cmid]['attachments']);
    }

    public function test_empty_course_is_a_record_in_the_same_assessment_report(): void {
        [$period, $category, $course] = $this->scope();
        $report = assessment_report::get((int)$period->id, (int)$category->id);
        $this->assertSame(0, $report['stats']['total']);
        $this->assertSame(1, $report['stats']['noassessments']);
        $rows = assessment_report::select($report, 'noassessments');
        $this->assertCount(1, $rows);
        $this->assertSame((int)$course->id, $rows[0]['courseid']);
        $this->assertSame('none', $rows[0]['modname']);
        $this->assertNull($rows[0]['grading']['percent']);
    }

    public function test_assignment_grading_counts_submitted_work_and_a_zero_mark(): void {
        global $DB;
        [$period, $category, $course] = $this->scope();
        $generator = $this->getDataGenerator();
        $assign = $generator->create_module('assign', ['course' => $course->id, 'intro' => 'Instructions',
            'assignsubmission_onlinetext_enabled' => 1]);
        $first = $generator->create_and_enrol($course, 'student');
        $second = $generator->create_and_enrol($course, 'student');
        $now = time();
        foreach ([$first, $second] as $user) {
            $DB->insert_record('assign_submission', (object)['assignment' => $assign->id, 'userid' => $user->id,
                'groupid' => 0, 'attemptnumber' => 0, 'latest' => 1, 'status' => 'submitted',
                'timecreated' => $now - 100, 'timemodified' => $now - 100]);
        }
        $DB->insert_record('assign_grades', (object)['assignment' => $assign->id, 'userid' => $first->id,
            'attemptnumber' => 0, 'grader' => get_admin()->id, 'grade' => 0,
            'timecreated' => $now, 'timemodified' => $now]);
        $report = assessment_report::get((int)$period->id, (int)$category->id);
        $progress = $report['rows'][0]['grading'];
        $this->assertSame(2, $progress['submitted']);
        $this->assertSame(1, $progress['corrected']);
        $this->assertSame(1, $progress['pending']);
        $this->assertSame(50.0, $progress['percent']);
        $this->assertCount(1, assessment_report::select($report, 'pending'));
    }

    public function test_report_access_is_separate_from_student_course_access(): void {
        [$period, $category, $course] = $this->scope();
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        $this->assertFalse(access::can_view('assessments'));
        $this->setAdminUser();
        $this->assertTrue(access::can_view('assessments'));
    }

    public function test_pending_by_course_lists_assessments_with_pending_grading(): void {
        $this->resetAfterTest();
        $grading = function (int $pending, string $unit = 'submissions'): array {
            return ['pending' => $pending, 'unit' => $unit];
        };
        $rows = [
            ['courseid' => 1, 'modname' => 'assign', 'name' => 'TPC 1', 'grading' => $grading(3)],
            ['courseid' => 1, 'modname' => 'assign', 'name' => 'TPC 2', 'grading' => $grading(0)],
            ['courseid' => 1, 'modname' => 'quiz', 'name' => 'Teste 1', 'grading' => $grading(2, 'attempts')],
            ['courseid' => 2, 'modname' => 'assign', 'name' => 'Grupo', 'grading' => $grading(1, 'groups')],
            ['courseid' => 3, 'modname' => 'none', 'name' => '', 'grading' => $grading(0)],
        ];
        $this->assertSame([
            1 => ['TPC 1: 3', 'Teste 1: 2'],
            2 => ['Grupo: 1 groups'],
        ], assessment_report::pending_by_course($rows));
    }
}
