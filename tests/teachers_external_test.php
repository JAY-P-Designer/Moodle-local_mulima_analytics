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
 * Teacher services through the real Moodle dispatcher.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests for the teacher activity web services.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class teachers_external_test extends \advanced_testcase {
    /**
     * Validate installed service definitions, nested return schemas and permissions.
     */
    public function test_registered_services(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $_POST['sesskey'] = sesskey();
        $category = $this->getDataGenerator()->create_category(['parent' => 0]);
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $teacher = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');
        $assignment = $this->getDataGenerator()->create_module('assign', ['course' => $course->id, 'grade' => 100]);
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id, 'type' => 'general', 'visible' => 0]);
        $args = ['cats' => ['period' => $category->id], 'courses' => ['period' => $category->id],
            'report' => ['period' => $category->id]];
        foreach ($args as $op => $params) {
            $response = \core_external\external_api::call_external_function('local_mulima_analytics_get_teachers_' . $op, $params, true);
            $this->assertFalse($response['error'], $op);
            $this->assertTrue((bool)$response['data']['ok']);
            if ($op === 'report') {
                $this->assertCount(1, $response['data']['teachers']);
                $row = $response['data']['teachers'][0];
                $this->assertEquals($teacher->id, $row['userid']);
                $this->assertCount(1, $row['assignments']);
                $this->assertEquals($assignment->id, $row['assignments'][0]['id']);
                $this->assertNull($row['assignments'][0]['percent']);
                $this->assertCount(1, $row['course_scores']);
                $found = array_values(array_filter($row['forums'], function ($item) use ($forum) {
                    return $item['id'] == $forum->id;
                }));
                $this->assertCount(1, $found);
                $this->assertFalse((bool)$found[0]['visible']);
                $this->assertEquals(0, $found[0]['topics']);
                $this->assertFalse((bool)$found[0]['participated']);
                $this->assertNull($found[0]['last_post']);
            }
        }
        // An unrelated ordinary user must not obtain teacher report data.
        $this->setUser($this->getDataGenerator()->create_user());
        $_POST['sesskey'] = sesskey();
        foreach ($args as $op => $params) {
            $response = \core_external\external_api::call_external_function('local_mulima_analytics_get_teachers_' . $op, $params, true);
            $this->assertTrue($response['error'], $op . ' requires teachers permission');
        }
    }

    /**
     * A course outside the selected root must be rejected.
     */
    public function test_out_of_scope_course(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $_POST['sesskey'] = sesskey();
        $first = $this->getDataGenerator()->create_category(['parent' => 0]);
        $second = $this->getDataGenerator()->create_category(['parent' => 0]);
        $course = $this->getDataGenerator()->create_course(['category' => $second->id]);
        $this->expectException(\invalid_parameter_exception::class);
        external\get_teachers_report::execute($first->id, 0, $course->id);
    }
}
