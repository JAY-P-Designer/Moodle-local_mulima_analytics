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
 * Web service returning the assessments of one course in the coverage report.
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
 * Web service local_mulima_analytics_get_coverage_acts.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class get_coverage_acts extends external_api {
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
        require_capability('local/mulima_analytics:viewcoverage', \context_system::instance());
        if ($params['courseid'] < 1) {
            throw new \invalid_parameter_exception('Invalid courseid.');
        }
        if ($params['courseid'] == SITEID || !$DB->record_exists('course', ['id' => $params['courseid']])) {
            throw new \invalid_parameter_exception('Unknown course.');
        }
        return \local_mulima_analytics\local\coverage_report::read('acts', $params);
    }
    /**
     * Describes the value returned by the web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Successful result'),
            'grade_setup_url' => new external_value(PARAM_RAW, 'Gradebook setup URL, or empty if unavailable'),
            'summary' => new external_single_structure([
                'n_items' => new external_value(PARAM_INT, 'Number of assessable items'),
                'points' => new external_value(PARAM_FLOAT, 'Coverage points'),
                'graded' => new external_value(PARAM_INT, 'Graded entries'),
                'submitted' => new external_value(PARAM_INT, 'Submitted entries'),
                'pending' => new external_value(PARAM_INT, 'Pending entries'),
            'plan_found' => new external_value(PARAM_BOOL, 'One assessment plan identified'),
            'outside_plan' => new external_value(PARAM_INT, 'Assessable activities outside the plan'),
            'plan_unverified' => new external_value(PARAM_INT, 'Activities with unverified placement'),
            'outside_plan_names' => new external_value(PARAM_RAW, 'Names of activities outside the plan'),

            ]),
            'acts' => new external_multiple_structure(new external_single_structure([
            'itemid' => new external_value(PARAM_INT, 'itemid'),
            'submitted' => new external_value(PARAM_INT, 'submitted'),
            'graded' => new external_value(PARAM_INT, 'graded'),
            'pending' => new external_value(PARAM_INT, 'pending'),
            'name' => new external_value(PARAM_RAW, 'name'),
            'module' => new external_value(PARAM_RAW, 'module'),
            'plan_status' => new external_value(PARAM_ALPHA, 'inside, outside or unknown'),
            'grade_category' => new external_value(PARAM_RAW, 'Immediate grade category'),
            'grade_url' => new external_value(PARAM_RAW, 'grade_url'),
            'grademax' => new external_value(PARAM_FLOAT, 'grademax'),
            ])),
        ]);
    }
}
