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
 * Web service returning the inactive students of the students at risk report.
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
 * Web service local_mulima_analytics_get_risk_students.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class get_risk_students extends external_api {
    /**
     * Describes the parameters of the web service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'period' => new external_value(PARAM_INT, 'Period category ID'),
            'catid' => new external_value(PARAM_INT, 'Category ID', VALUE_DEFAULT, 0),
            'courseid' => new external_value(PARAM_INT, 'Course ID', VALUE_DEFAULT, 0),
            'days' => new external_value(PARAM_INT, 'Inactivity threshold, 1 to 365 days', VALUE_DEFAULT, 7),
            'scope' => new external_value(PARAM_ALPHA, 'platform or courses', VALUE_DEFAULT, 'platform'),
            'descendants' => new external_value(PARAM_BOOL, 'Include descendants', VALUE_DEFAULT, false),
        ]);
    }
    /**
     * Runs the web service.
     *
     * @param int $period
     * @param int $catid
     * @param int $courseid
     * @param int $days
     * @param string $scope
     * @param bool $descendants
     * @return array
     */
    public static function execute(
        int $period,
        int $catid = 0,
        int $courseid = 0,
        int $days = 7,
        string $scope = 'platform',
        bool $descendants = false
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'period' => $period, 'catid' => $catid, 'courseid' => $courseid,
            'days' => $days, 'scope' => $scope, 'descendants' => $descendants,
        ]);
        self::validate_context(\context_system::instance());
        require_capability('local/mulima_analytics:viewrisk', \context_system::instance());
        if ($params['period'] < 1 || $params['catid'] < 0 || $params['courseid'] < 0) {
            throw new \invalid_parameter_exception('Invalid category or course ID.');
        }
        if ($params['days'] < 1 || $params['days'] > 365) {
            throw new \invalid_parameter_exception('Days must be between 1 and 365.');
        }
        if (!in_array($params['scope'], ['platform', 'courses'], true)) {
            throw new \invalid_parameter_exception('Unknown access scope.');
        }
        return ['ok' => true] + \local_mulima_analytics\local\risk_report::get(
            $params['period'],
            $params['catid'],
            $params['courseid'],
            $params['days'],
            $params['scope'],
            null,
            $params['descendants']
        );
    }
    /**
     * Describes the value returned by the web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Successful result'),
            'students' => new external_multiple_structure(new external_single_structure([
                'userid' => new external_value(PARAM_INT, 'Student ID'),
                'fullname' => new external_value(PARAM_RAW, 'Full name'),
                'email' => new external_value(PARAM_RAW, 'Email'),
                'phone' => new external_value(PARAM_RAW, 'Phone', VALUE_REQUIRED, null, NULL_ALLOWED),
                'coursename' => new external_value(PARAM_RAW, 'Course name or platform label'),
                'catname' => new external_value(PARAM_RAW, 'Category names'),
                'last_access' => new external_value(PARAM_RAW, 'Last access', VALUE_REQUIRED, null, NULL_ALLOWED),
                'days_since' => new external_value(PARAM_INT, 'Elapsed days; 9999 means no access record'),
            ])),
            'stats' => new external_single_structure([
                'critical' => new external_value(PARAM_INT, 'More than 30 days or no access record'),
                'alert' => new external_value(PARAM_INT, 'More than 15 and at most 30 days'),
                'warn' => new external_value(PARAM_INT, 'At most 15 days, above selected threshold'),
            ]),
        ]);
    }
}
