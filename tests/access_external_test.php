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
 * Native Moodle service registration, permissions and typed response tests.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests for the activity access web services.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access_external_test extends \advanced_testcase {
    /**
     * Registered AJAX dispatcher applies real Moodle return validation.
     */
    public function test_registered_services(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $_POST['sesskey'] = sesskey();
        $category = $this->getDataGenerator()->create_category(['parent' => 0]);
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id,
            'content' => '<iframe src="https://streamable.com/e/p9yx6i"></iframe>']);
        $user = $this->getDataGenerator()->create_user();
        $DB->insert_record('local_mulima_analytics_state', (object)['activegen' => 1,
            'published' => time()]);
        $DB->insert_record('local_mulima_analytics_views', (object)['generation' => 1,
            'courseid' => $course->id, 'cmid' => $page->cmid, 'userid' => $user->id,
            'views' => 2, 'firstaccess' => time() - 60, 'lastaccess' => time()]);
        $args = [
            'cats' => ['period' => $category->id],
            'courses' => ['period' => $category->id],
            'panoramic' => ['period' => $category->id],
            'activities' => ['courseid' => $course->id],
            'detail' => ['courseid' => $course->id, 'cmid' => $page->cmid],
            'videos' => ['period' => $category->id],
            'indexstatus' => [],
        ];
        foreach ($args as $operation => $params) {
            $response = \core_external\external_api::call_external_function(
                'local_mulima_analytics_get_access_' . $operation,
                $params,
                true
            );
            $this->assertFalse($response['error'], $operation . ': ' . json_encode($response['exception'] ?? null));
            $this->assertTrue((bool)$response['data']['ok']);
            if ($operation === 'activities') {
                $this->assertEquals(2, $response['data']['stats']['total_views']);
                $this->assertEquals(1, $response['data']['stats']['students']);
            }
        }
        $this->setUser($user);
        $_POST['sesskey'] = sesskey();
        foreach ($args as $operation => $params) {
            $response = \core_external\external_api::call_external_function(
                'local_mulima_analytics_get_access_' . $operation,
                $params,
                true
            );
            $this->assertTrue($response['error'], $operation . ' must require report permission');
        }
    }

    /**
     * Do not accept an activity ID from a different course.
     */
    public function test_mismatched_activity(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $_POST['sesskey'] = sesskey();
        $first = $this->getDataGenerator()->create_course();
        $second = $this->getDataGenerator()->create_course();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $first->id]);
        $this->expectException(\invalid_parameter_exception::class);
        \local_mulima_analytics\external\get_access_detail::execute($second->id, $page->cmid);
    }
}
