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
 * Web service granting or removing report access for one role.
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
 * Typed administrator settings service.
 */
final class settings_toggle_role extends external_api {
    /**
     * Describes the parameters of the web service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters(['roleid' => new external_value(PARAM_INT, 'Role ID'), 'on' => new external_value(PARAM_BOOL, 'Grant access')]);
    }
    /**
     * Runs the web service.
     *
     * @param int $roleid
     * @param bool $on
     * @return array
     */
    public static function execute(int $roleid, bool $on): array {
        $params = self::validate_parameters(self::execute_parameters(), ['roleid' => $roleid, 'on' => $on]);
        self::validate_context(\context_system::instance());
        require_capability('moodle/site:config', \context_system::instance());
        return \local_mulima_analytics\local\permission_settings::toggle_role($roleid, $on);
    }
    /**
     * Describes the value returned by the web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Successful result'),
            'allowed' => new external_value(PARAM_BOOL, 'Access'),
            'protected' => new external_value(PARAM_BOOL, 'Protected role', VALUE_OPTIONAL),
        ]);
    }
}
