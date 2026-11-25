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
 * Web service recording foreground playback time of a Streamable video.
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
 * Validated write service for cumulative playback heartbeats.
 */
final class record_playback extends external_api {
    /**
     * Describes the parameters of the web service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
        'cmid' => new external_value(PARAM_INT, 'Page course module ID'),
        'token' => new external_value(PARAM_ALPHANUM, '32-character browser session token'),
        'videoid' => new external_value(PARAM_ALPHANUM, 'Embedded Streamable video ID'),
        'seconds' => new external_value(PARAM_INT, 'Cumulative measured seconds')]);
    }
    /**
     * Runs the web service.
     *
     * @param int $cmid
     * @param string $token
     * @param string $videoid
     * @param int $seconds
     * @return array
     */
    public static function execute(int $cmid, string $token, string $videoid, int $seconds): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('cmid', 'token', 'videoid', 'seconds'));
        if ($params['cmid'] < 1 || strlen($params['token']) !== 32 || $params['seconds'] < 0 || $params['seconds'] > 86400) {
            throw new \invalid_parameter_exception('Invalid playback session');
        }
        self::validate_context(\context_module::instance($params['cmid']));
        return \local_mulima_analytics\local\playback_recorder::record($params['cmid'], $params['token'], $params['videoid'], $params['seconds']);
    }
    /**
     * Describes the value returned by the web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Stored successfully'),
            'seconds' => new external_value(PARAM_INT, 'Accepted cumulative seconds'),
        ]);
    }
}
