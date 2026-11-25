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
 * Web service returning the preparation status of the activity access index.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Web service local_mulima_analytics_get_access_indexstatus.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class get_access_indexstatus extends external_api {
    /**
     * Describes the parameters of the web service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([

        ]);
    }
    /**
     * Runs the web service.
     *
     * @return array
     */
    public static function execute(): array {
        global $DB;
        $params = self::validate_parameters(self::execute_parameters(), []);
        self::validate_context(\context_system::instance());
        require_capability('local/mulima_analytics:viewaccesses', \context_system::instance());

        return \local_mulima_analytics\local\access_report::read('indexstatus', $params);
    }
    /**
     * Describes the value returned by the web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Successful result'),
            'index' => new external_single_structure([
            'generation' => new external_value(PARAM_INT, 'generation'),
            'updated' => new external_value(PARAM_INT, 'updated'),
            'message' => new external_value(PARAM_RAW, 'message'),
            'ready' => new external_value(PARAM_BOOL, 'ready'),
            'busy' => new external_value(PARAM_BOOL, 'busy'),
            ]),
        ]);
    }
}
