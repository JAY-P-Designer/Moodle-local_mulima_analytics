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
 * Inactivity services through the real Moodle dispatcher.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests for the students at risk web services.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class risk_external_test extends \advanced_testcase {
    /**
     * Registered services preserve unique platform users and per-course records.
     */
    public function test_registered_services(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $_POST['sesskey'] = sesskey();
        $category = $this->getDataGenerator()->create_category(['parent' => 0]);
        $first = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $second = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $student = $this->getDataGenerator()->create_user(['lastaccess' => time() - 40 * DAYSECS]);
        $this->getDataGenerator()->enrol_user($student->id, $first->id, 'student');
        $this->getDataGenerator()->enrol_user($student->id, $second->id, 'student');
        foreach ([$first, $second] as $course) {
            $DB->insert_record('user_lastaccess', (object)['userid' => $student->id,
                'courseid' => $course->id, 'timeaccess' => time() - 40 * DAYSECS]);
        }
        $args = ['cats' => ['period' => $category->id], 'courses' => ['period' => $category->id],
            'students' => ['period' => $category->id, 'scope' => 'platform']];
        foreach ($args as $op => $params) {
            $response = \core_external\external_api::call_external_function('local_mulima_analytics_get_risk_' . $op, $params, true);
            $this->assertFalse($response['error'], $op);
            $this->assertTrue((bool)$response['data']['ok']);
            if ($op === 'students') {
                $this->assertCount(1, $response['data']['students']);
                $this->assertEquals(1, $response['data']['stats']['critical']);
            }
        }
        $response = \core_external\external_api::call_external_function(
            'local_mulima_analytics_get_risk_students',
            ['period' => $category->id, 'scope' => 'courses'],
            true
        );
        $this->assertFalse($response['error']);
        $this->assertCount(2, $response['data']['students']);
        $this->setUser($student);
        $_POST['sesskey'] = sesskey();
        foreach ($args as $op => $params) {
            $response = \core_external\external_api::call_external_function('local_mulima_analytics_get_risk_' . $op, $params, true);
            $this->assertTrue($response['error'], $op . ' requires risk permission');
        }
    }

    /**
     * An unrelated course cannot broaden the selected cohort.
     */
    public function test_out_of_scope_course(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $_POST['sesskey'] = sesskey();
        $first = $this->getDataGenerator()->create_category(['parent' => 0]);
        $second = $this->getDataGenerator()->create_category(['parent' => 0]);
        $course = $this->getDataGenerator()->create_course(['category' => $second->id]);
        $this->expectException(\invalid_parameter_exception::class);
        external\get_risk_students::execute($first->id, 0, $course->id);
    }
}
