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
 * Web service returning the course totals of the assessment coverage report.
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
 * Web service local_mulima_analytics_get_coverage_overview.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class get_coverage_overview extends external_api {
    /**
     * Describes the parameters of the web service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'period' => new external_value(PARAM_INT, 'period'),
            'catid' => new external_value(PARAM_INT, 'catid', VALUE_DEFAULT, 0),
            'descendants' => new external_value(PARAM_BOOL, 'descendants', VALUE_DEFAULT, false),
        ]);
    }
    /**
     * Runs the web service.
     *
     * @param int $period
     * @param int $catid
     * @param bool $descendants
     * @return array
     */
    public static function execute(int $period, int $catid = 0, bool $descendants = false): array {
        global $DB;
        $params = self::validate_parameters(self::execute_parameters(), ['period' => $period, 'catid' => $catid, 'descendants' => $descendants]);
        self::validate_context(\context_system::instance());
        require_capability('local/mulima_analytics:viewcoverage', \context_system::instance());
        if ($params['period'] < 1) {
            throw new \invalid_parameter_exception('Invalid period.');
        }
        if ($params['catid'] < 0) {
            throw new \invalid_parameter_exception('Invalid catid.');
        }
        return \local_mulima_analytics\local\coverage_report::read('overview', $params);
    }
    /**
     * Describes the value returned by the web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Successful result'),
            'courses' => new external_multiple_structure(new external_single_structure([
            'id' => new external_value(PARAM_INT, 'id'),
            'n_items' => new external_value(PARAM_INT, 'n_items'),
            'graded' => new external_value(PARAM_INT, 'graded'),
            'submitted' => new external_value(PARAM_INT, 'submitted'),
            'pending' => new external_value(PARAM_INT, 'pending'),
            'name' => new external_value(PARAM_RAW, 'name'),
            'short' => new external_value(PARAM_RAW, 'short'),
            'teachers' => new external_value(PARAM_RAW, 'Assigned teachers'),
            'catname' => new external_value(PARAM_RAW, 'catname'),
            'course_url' => new external_value(PARAM_RAW, 'course_url'),
            'plan_found' => new external_value(PARAM_BOOL, 'One assessment plan identified'),
            'outside_plan' => new external_value(PARAM_INT, 'Assessable activities outside the plan'),
            'plan_unverified' => new external_value(PARAM_INT, 'Activities with unverified placement'),
            'outside_plan_names' => new external_value(PARAM_RAW, 'Names of activities outside the plan'),
            'points' => new external_value(PARAM_FLOAT, 'points'),
            ])),
        ]);
    }
}
