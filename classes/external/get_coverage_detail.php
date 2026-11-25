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
 * Web service returning the submissions of one assessment in the coverage report.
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
 * Web service local_mulima_analytics_get_coverage_detail.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class get_coverage_detail extends external_api {
    /**
     * Describes the parameters of the web service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'itemid' => new external_value(PARAM_INT, 'itemid'),
        ]);
    }
    /**
     * Runs the web service.
     *
     * @param int $itemid
     * @return array
     */
    public static function execute(int $itemid): array {
        global $DB;
        $params = self::validate_parameters(self::execute_parameters(), ['itemid' => $itemid]);
        self::validate_context(\context_system::instance());
        require_capability('local/mulima_analytics:viewcoverage', \context_system::instance());
        if ($params['itemid'] < 1) {
            throw new \invalid_parameter_exception('Invalid itemid.');
        }
        $item = $DB->get_record('grade_items', ['id' => $params['itemid']], '*', MUST_EXIST);
        if ($item->courseid == SITEID || $item->itemtype !== 'mod' || $item->grademax <= 0) {
            throw new \invalid_parameter_exception('Not an assessable module item.');
        }
        if (!$DB->record_exists('course', ['id' => $item->courseid])) {
            throw new \invalid_parameter_exception('Unknown course.');
        }
        return \local_mulima_analytics\local\coverage_report::read('detail', $params);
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
            'days_wait' => new external_value(PARAM_INT, 'days_wait'),
            'fullname' => new external_value(PARAM_RAW, 'fullname'),
            'email' => new external_value(PARAM_RAW, 'email'),
            'submitted' => new external_value(PARAM_BOOL, 'Has a counted submission'),
            'team' => new external_value(PARAM_BOOL, 'Team submission row'),
            'pending' => new external_value(PARAM_BOOL, 'Awaiting correction'),
            'graded' => new external_value(PARAM_BOOL, 'graded'),
            'grade' => new external_value(PARAM_FLOAT, 'grade', VALUE_REQUIRED, null, NULL_ALLOWED),
            'submitted_at' => new external_value(PARAM_RAW, 'submitted_at', VALUE_REQUIRED, null, NULL_ALLOWED),
            ])),
            'grademax' => new external_value(PARAM_FLOAT, 'grademax'),
            'name' => new external_value(PARAM_RAW, 'name', VALUE_REQUIRED, null, NULL_ALLOWED),
        ]);
    }
}
