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
 * Coverage services through the real Moodle dispatcher.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/gradelib.php');


/**
 * Tests for the assessment coverage web services.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class coverage_external_test extends \advanced_testcase {
    /**
     * Test installed service definitions, schemas and report permission.
     */
    public function test_registered_services(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $_POST['sesskey'] = sesskey();
        $category = $this->getDataGenerator()->create_category(['parent' => 0]);
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $assignment = $this->getDataGenerator()->create_module('assign', ['course' => $course->id, 'grade' => 100]);
        $item = $DB->get_record('grade_items', ['courseid' => $course->id, 'itemtype' => 'mod',
            'itemmodule' => 'assign', 'iteminstance' => $assignment->id], '*', MUST_EXIST);
        $args = [
            'cats' => ['period' => $category->id],
            'courses' => ['period' => $category->id],
            'overview' => ['period' => $category->id],
            'acts' => ['courseid' => $course->id],
            'detail' => ['itemid' => $item->id],
        ];
        foreach ($args as $operation => $params) {
            $response = \core_external\external_api::call_external_function(
                'local_mulima_analytics_get_coverage_' . $operation,
                $params,
                true
            );
            $this->assertFalse($response['error'], $operation);
            $this->assertTrue((bool)$response['data']['ok']);
            if ($operation === 'overview') {
                $this->assertCount(1, $response['data']['courses']);
                $this->assertEquals(100, $response['data']['courses'][0]['points']);
                $this->assertEquals(0, $response['data']['courses'][0]['pending']);
            }
        }
        $this->setUser($this->getDataGenerator()->create_user());
        $_POST['sesskey'] = sesskey();
        foreach ($args as $operation => $params) {
            $response = \core_external\external_api::call_external_function(
                'local_mulima_analytics_get_coverage_' . $operation,
                $params,
                true
            );
            $this->assertTrue($response['error'], $operation . ' requires coverage permission');
        }
    }

    /**
     * Course totals cannot be queried as activity submission lists.
     */
    public function test_reject_course_total(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $_POST['sesskey'] = sesskey();
        $course = $this->getDataGenerator()->create_course();
        // The course total is created on demand by the gradebook.
        \grade_item::fetch_course_item($course->id);
        $item = $DB->get_record('grade_items', ['courseid' => $course->id, 'itemtype' => 'course'], '*', MUST_EXIST);
        $this->expectException(\invalid_parameter_exception::class);
        external\get_coverage_detail::execute($item->id);
    }
}
