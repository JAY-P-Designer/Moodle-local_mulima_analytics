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
 * Tests for the course teacher rule.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics;

use local_mulima_analytics\local\coverage_report;
use local_mulima_analytics\local\course_teachers;

/**
 * Only course participants with a teaching role are reported as teachers.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_mulima_analytics\local\course_teachers
 */
final class course_teachers_test extends \advanced_testcase {
    /**
     * Roles held outside the course or without an active enrolment are ignored.
     */
    public function test_only_enrolled_course_teachers(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $category = $generator->create_category();
        $course = $generator->create_course(['category' => $category->id]);
        $coursecontext = \context_course::instance($course->id);
        $editing = (int)$DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        $technician = create_role('Technician', 'technician', '', 'teacher');
        set_role_contextlevels($technician, [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE]);

        $editor = $generator->create_user(['firstname' => 'Ana', 'lastname' => 'Editor']);
        $generator->enrol_user($editor->id, $course->id, 'editingteacher');
        $tutor = $generator->create_user(['firstname' => 'Bia', 'lastname' => 'Tutor']);
        $generator->enrol_user($tutor->id, $course->id, 'teacher');

        // Site staff with a teacher-based role at system and category level, not enrolled.
        $sitestaff = $generator->create_user(['firstname' => 'Caio', 'lastname' => 'Site']);
        role_assign($technician, $sitestaff->id, \context_system::instance()->id);
        $categorystaff = $generator->create_user(['firstname' => 'Dina', 'lastname' => 'Category']);
        role_assign($technician, $categorystaff->id, \context_coursecat::instance($category->id)->id);
        // Role in the course without enrolment.
        $notenrolled = $generator->create_user(['firstname' => 'Edu', 'lastname' => 'Other']);
        role_assign($editing, $notenrolled->id, $coursecontext->id);
        // Suspended and expired enrolments.
        $suspended = $generator->create_user(['firstname' => 'Fia', 'lastname' => 'Suspended']);
        $generator->enrol_user($suspended->id, $course->id, 'teacher', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $expired = $generator->create_user(['firstname' => 'Gil', 'lastname' => 'Expired']);
        $generator->enrol_user($expired->id, $course->id, 'editingteacher', 'manual', 0, time() - DAYSECS);
        // A student is not a teacher.
        $student = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');

        $teachers = course_teachers::for_courses([$course->id]);
        $this->assertEqualsCanonicalizing([$editor->id, $tutor->id], array_keys($teachers[$course->id]));

        // Only the editing teacher when the caller restricts the roles.
        $teachers = course_teachers::for_courses([$course->id], [$editing]);
        $this->assertSame([(int)$editor->id], array_keys($teachers[$course->id]));

        // An enrolled technician with the custom teacher-based role in the course is a teacher.
        $generator->enrol_user($sitestaff->id, $course->id, 'technician');
        $teachers = course_teachers::for_courses([$course->id]);
        $this->assertArrayHasKey((int)$sitestaff->id, $teachers[$course->id]);
        $this->assertArrayNotHasKey((int)$categorystaff->id, $teachers[$course->id]);
    }

    /**
     * The Scores report no longer inherits teachers from the category or the site.
     */
    public function test_scores_report_ignores_site_roles(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $technician = create_role('Technician', 'technician', '', 'teacher');
        set_role_contextlevels($technician, [CONTEXT_SYSTEM, CONTEXT_COURSE]);
        $staff = $generator->create_user(['firstname' => 'Caio', 'lastname' => 'Site']);
        role_assign($technician, $staff->id, \context_system::instance()->id);
        $teacher = $generator->create_user(['firstname' => 'Ana', 'lastname' => 'Editor']);
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');

        $method = new \ReflectionMethod(\local_mulima_analytics\local\assessment_report::class, 'teachers');
        $method->setAccessible(true);
        $teachers = $method->invoke(null, [$course->id]);
        $this->assertSame([(int)$teacher->id], array_column($teachers[$course->id], 'id'));

        $method = new \ReflectionMethod(coverage_report::class, 'teachers');
        $method->setAccessible(true);
        $this->assertSame([(int)$teacher->id], array_keys($method->invoke(null, [$course->id])[$course->id]));
    }
}
