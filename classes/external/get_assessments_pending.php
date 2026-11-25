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
 * Web service returning the students with work awaiting grading for one assessment.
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
 * Typed read-only assessment pending service.
 */
final class get_assessments_pending extends external_api {
    /**
     * Describes the parameters of the web service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'period' => new external_value(PARAM_INT, 'Execution period'),
            'catid' => new external_value(PARAM_INT, 'Category', VALUE_DEFAULT, 0),
            'courseid' => new external_value(PARAM_INT, 'Course', VALUE_DEFAULT, 0),
            'descendants' => new external_value(PARAM_BOOL, 'Include descendants', VALUE_DEFAULT, false),
            'cmid' => new external_value(PARAM_INT, 'Activity', VALUE_DEFAULT, 0),
            'page' => new external_value(PARAM_INT, 'Page', VALUE_DEFAULT, 0),
            'q' => new external_value(PARAM_TEXT, 'Search', VALUE_DEFAULT, ''),
        ]);
    }
    /**
     * Runs the web service.
     *
     * @param int $period
     * @param int $catid
     * @param int $courseid
     * @param bool $descendants
     * @param int $cmid
     * @param int $page
     * @param string $q
     * @return array
     */
    public static function execute(int $period, int $catid = 0, int $courseid = 0, bool $descendants = false, int $cmid = 0, int $page = 0, string $q = ''): array {
        $validated = self::validate_parameters(self::execute_parameters(), compact('period', 'catid', 'courseid', 'descendants', 'cmid', 'page', 'q'));
        $q = $validated['q'];
        self::validate_context(\context_system::instance());
        require_capability('local/mulima_analytics:viewassessments', \context_system::instance());
        if ($period < 1 || $catid < 0 || $courseid < 0) {
            throw new \invalid_parameter_exception('Invalid assessment scope');
        }
        return ['ok' => true, 'details' => \local_mulima_analytics\local\pending_submissions::get($period, $catid, $courseid, $descendants, $cmid, $page, $q)];
    }
    /**
     * Describes the value returned by the web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
            'details' => new external_single_structure([
                'total' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                'students' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                'units' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                'page' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                'pagesize' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                'query' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                'unit' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                'restricted' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                'name' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                'gradingurl' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                'rows' => new external_multiple_structure(new external_single_structure([
                    'name' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'group' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'submitted' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'reason' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'url' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'attempt' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'days' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                ])),
            ]),
        ]);
    }
}
