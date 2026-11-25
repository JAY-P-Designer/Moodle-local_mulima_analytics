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

namespace local_mulima_analytics;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Tests for the backup and restore of playback sessions.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_local_mulima_analytics_plugin
 * @covers     \restore_local_mulima_analytics_plugin
 */
final class backup_restore_test extends \advanced_testcase {
    /**
     * Backs up a course and restores it into a new course.
     *
     * @param \stdClass $course Source course.
     * @param bool $userdata Whether user data is included.
     * @return int New course ID.
     */
    private function backup_and_restore(\stdClass $course, bool $userdata): int {
        global $USER;

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $bc->get_plan()->get_setting('users')->set_value($userdata);
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $newcourseid = \restore_dbops::create_new_course('Restored', 'R1', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $rc->get_plan()->get_setting('users')->set_value($userdata);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return $newcourseid;
    }

    /**
     * Creates a course with a Page and one playback session.
     *
     * @return array [course, page, user]
     */
    private function create_session(): array {
        global $DB;

        $course = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $DB->insert_record('local_mulima_analytics_video', (object)[
            'userid' => $user->id, 'cmid' => $page->cmid, 'videoid' => 'abc123', 'token' => str_repeat('a', 32),
            'seconds' => 75, 'timecreated' => 1000, 'timemodified' => 2000,
        ]);
        return [$course, $page, $user];
    }

    /**
     * Playback sessions are restored and mapped to the new course module.
     */
    public function test_restore_with_user_data(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course, $page, $user] = $this->create_session();

        $newcourseid = $this->backup_and_restore($course, true);

        $newcm = get_fast_modinfo($newcourseid)->get_instances_of('page');
        $this->assertCount(1, $newcm);
        $newcmid = reset($newcm)->id;
        $this->assertNotEquals($page->cmid, $newcmid);

        $restored = $DB->get_records('local_mulima_analytics_video', ['cmid' => $newcmid]);
        $this->assertCount(1, $restored);
        $row = reset($restored);
        $this->assertEquals($user->id, $row->userid);
        $this->assertEquals('abc123', $row->videoid);
        $this->assertEquals(75, $row->seconds);
        $this->assertEquals(1000, $row->timecreated);
        // The original session is untouched.
        $this->assertEquals(1, $DB->count_records('local_mulima_analytics_video', ['cmid' => $page->cmid]));
    }

    /**
     * Without user data, no playback session is copied.
     */
    public function test_restore_without_user_data(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course] = $this->create_session();

        $newcourseid = $this->backup_and_restore($course, false);

        $newcm = get_fast_modinfo($newcourseid)->get_instances_of('page');
        $newcmid = reset($newcm)->id;
        $this->assertEquals(0, $DB->count_records('local_mulima_analytics_video', ['cmid' => $newcmid]));
    }
}
