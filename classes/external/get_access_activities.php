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
 * Web service returning the activities of a course with their access totals.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Web service local_mulima_analytics_get_access_activities.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class get_access_activities extends external_api {
    /**
     * Describes the parameters of the web service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'courseid'),
        ]);
    }
    /**
     * Runs the web service.
     *
     * @param int $courseid
     * @return array
     */
    public static function execute(int $courseid): array {
        global $DB;
        $params = self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid]);
        self::validate_context(\context_system::instance());
        require_capability('local/mulima_analytics:viewaccesses', \context_system::instance());
        if ($params['courseid'] < 1) {
            throw new \invalid_parameter_exception('Invalid courseid.');
        }
        $course = $DB->get_record('course', ['id' => $params['courseid']], 'id');
        if (!$course || $course->id == SITEID) {
            throw new \invalid_parameter_exception('Unknown course.');
        }
        return \local_mulima_analytics\local\access_report::read('activities', $params);
    }
    /**
     * Describes the value returned by the web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Successful result'),
            'course_name' => new external_value(PARAM_RAW, 'Course name'),
            'activities' => new external_multiple_structure(new external_single_structure([
            'cmid' => new external_value(PARAM_INT, 'cmid'),
            'total_views' => new external_value(PARAM_INT, 'total_views'),
            'unique_students' => new external_value(PARAM_INT, 'unique_students'),
            'enrolled' => new external_value(PARAM_INT, 'enrolled'),
            'name' => new external_value(PARAM_RAW, 'name'),
            'modname' => new external_value(PARAM_RAW, 'modname'),
            'section_name' => new external_value(PARAM_RAW, 'section_name'),
            ])),
            'stats' => new external_single_structure([
            'total_views' => new external_value(PARAM_INT, 'total_views'),
            'students' => new external_value(PARAM_INT, 'students'),
            'enrolled' => new external_value(PARAM_INT, 'enrolled'),
            ]),
        ]);
    }
}
