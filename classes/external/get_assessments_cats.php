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
 * Web service returning the categories available to the assessment review report.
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
 * Web service local_mulima_analytics_get_assessments_cats.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class get_assessments_cats extends external_api {
    /**
     * Describes the parameters of the web service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'period' => new external_value(PARAM_INT, 'period'),
            'parent' => new external_value(PARAM_INT, 'parent', VALUE_DEFAULT, 0),
        ]);
    }
    /**
     * Runs the web service.
     *
     * @param int $period
     * @param int $parent
     * @return array
     */
    public static function execute(int $period, int $parent = 0): array {
        $params = self::validate_parameters(self::execute_parameters(), ['period' => $period, 'parent' => $parent]);
        self::validate_context(\context_system::instance());
        require_capability('local/mulima_analytics:viewassessments', \context_system::instance());
        if ($params['period'] < 1) {
            throw new \invalid_parameter_exception('Invalid period.');
        }
        if ($params['parent'] < 0) {
            throw new \invalid_parameter_exception('Invalid parent.');
        }
        if (!$params['parent']) {
            $params['parent'] = $params['period'];
        }
        return ['ok' => true, 'cats' => \local_mulima_analytics\local\access_filters::children($params['period'], $params['parent'])];
    }
    /**
     * Describes the value returned by the web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Successful result'),
            'cats' => new external_multiple_structure(new external_single_structure([
            'id' => new external_value(PARAM_INT, 'id'),
            'count' => new external_value(PARAM_INT, 'count'),
            'name' => new external_value(PARAM_RAW, 'name'),
            'haschildren' => new external_value(PARAM_BOOL, 'haschildren'),
            ])),
        ]);
    }
}
