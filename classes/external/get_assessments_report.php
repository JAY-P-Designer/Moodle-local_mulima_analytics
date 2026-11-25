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
 * Web service returning the assessment review inventory.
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
 * Typed read-only assessment report service.
 */
final class get_assessments_report extends external_api {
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
        ]);
    }
    /**
     * Runs the web service.
     *
     * @param int $period
     * @param int $catid
     * @param int $courseid
     * @param bool $descendants
     * @return array
     */
    public static function execute(int $period, int $catid = 0, int $courseid = 0, bool $descendants = false): array {
        self::validate_parameters(self::execute_parameters(), compact('period', 'catid', 'courseid', 'descendants'));
        self::validate_context(\context_system::instance());
        require_capability('local/mulima_analytics:viewassessments', \context_system::instance());
        if ($period < 1 || $catid < 0 || $courseid < 0) {
            throw new \invalid_parameter_exception('Invalid assessment scope');
        }
        $result = \local_mulima_analytics\local\assessment_report::get($period, $catid, $courseid, $descendants);
        $directory = [];
        foreach ($result['teachers'] as $cid => $teachers) {
            $directory[] = ['courseid' => (int)$cid, 'teachers' => $teachers];
        }$result['teachers'] = $directory;
        return ['ok' => true, 'report' => $result];
    }
    /**
     * Describes the value returned by the web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
            'report' => new external_single_structure([
                'rows' => new external_multiple_structure(new external_single_structure([
                    'cmid' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'id' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'courseid' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'attachments' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'opens' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'closes' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'deadline' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'updated' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'name' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'coursename' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'categoryname' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'modname' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'courseurl' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'url' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'gradingurl' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'schedule' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'opens_text' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'closes_text' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'deadline_text' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'updated_text' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'search' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'instructions' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                    'contentempty' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                    'hidden' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                    'attention' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                    'stealth' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                    'restricted' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                    'questions' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED, null, NULL_ALLOWED),
                    'grading' => new external_single_structure([
                        'submitted' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                        'corrected' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                        'pending' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                        'partial' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                        'oldest' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                        'level' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                        'unit' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                        'percent' => new external_value(PARAM_FLOAT, 'Report field', VALUE_REQUIRED, null, NULL_ALLOWED),
                        'oldestdays' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED, null, NULL_ALLOWED),
                        'answers' => new external_value(PARAM_INT, 'Report field', VALUE_OPTIONAL),
                        'pendinganswers' => new external_value(PARAM_INT, 'Report field', VALUE_OPTIONAL),
                        'id' => new external_value(PARAM_INT, 'Report field', VALUE_OPTIONAL),
                        'courseid' => new external_value(PARAM_INT, 'Report field', VALUE_OPTIONAL),
                        'cmid' => new external_value(PARAM_INT, 'Report field', VALUE_OPTIONAL),
                        'name' => new external_value(PARAM_RAW, 'Report field', VALUE_OPTIONAL),
                        'team' => new external_value(PARAM_BOOL, 'Report field', VALUE_OPTIONAL),
                        'offline' => new external_value(PARAM_BOOL, 'Report field', VALUE_OPTIONAL),
                    ]),
                    'flags' => new external_multiple_structure(new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED)),
                    'missingtypes' => new external_multiple_structure(
                        new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                        'Missing types',
                        VALUE_OPTIONAL,
                    ),
                    'quizscoring' => new external_single_structure(
                        [
                            'maximum' => new external_value(PARAM_FLOAT, 'Report field', VALUE_REQUIRED),
                            'questions' => new external_value(PARAM_FLOAT, 'Report field', VALUE_REQUIRED),
                            'recorded' => new external_value(PARAM_FLOAT, 'Report field', VALUE_REQUIRED),
                            'state' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                            'different' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                        ],
                        'Quiz scoring',
                        VALUE_OPTIONAL,
                        null,
                        NULL_ALLOWED,
                    ),
                ])),
                'missingcourses' => new external_multiple_structure(new external_single_structure([
                    'cmid' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'id' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'courseid' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'attachments' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'opens' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'closes' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'deadline' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'updated' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'name' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'coursename' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'categoryname' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'modname' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'courseurl' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'url' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'gradingurl' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'schedule' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'opens_text' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'closes_text' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'deadline_text' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'updated_text' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'search' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    'instructions' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                    'contentempty' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                    'hidden' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                    'attention' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                    'stealth' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                    'restricted' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                    'questions' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED, null, NULL_ALLOWED),
                    'grading' => new external_single_structure([
                        'submitted' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                        'corrected' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                        'pending' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                        'partial' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                        'oldest' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                        'level' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                        'unit' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                        'percent' => new external_value(PARAM_FLOAT, 'Report field', VALUE_REQUIRED, null, NULL_ALLOWED),
                        'oldestdays' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED, null, NULL_ALLOWED),
                        'answers' => new external_value(PARAM_INT, 'Report field', VALUE_OPTIONAL),
                        'pendinganswers' => new external_value(PARAM_INT, 'Report field', VALUE_OPTIONAL),
                        'id' => new external_value(PARAM_INT, 'Report field', VALUE_OPTIONAL),
                        'courseid' => new external_value(PARAM_INT, 'Report field', VALUE_OPTIONAL),
                        'cmid' => new external_value(PARAM_INT, 'Report field', VALUE_OPTIONAL),
                        'name' => new external_value(PARAM_RAW, 'Report field', VALUE_OPTIONAL),
                        'team' => new external_value(PARAM_BOOL, 'Report field', VALUE_OPTIONAL),
                        'offline' => new external_value(PARAM_BOOL, 'Report field', VALUE_OPTIONAL),
                    ]),
                    'flags' => new external_multiple_structure(new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED)),
                    'missingtypes' => new external_multiple_structure(
                        new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                        'Missing types',
                        VALUE_OPTIONAL,
                    ),
                    'quizscoring' => new external_single_structure(
                        [
                            'maximum' => new external_value(PARAM_FLOAT, 'Report field', VALUE_REQUIRED),
                            'questions' => new external_value(PARAM_FLOAT, 'Report field', VALUE_REQUIRED),
                            'recorded' => new external_value(PARAM_FLOAT, 'Report field', VALUE_REQUIRED),
                            'state' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                            'different' => new external_value(PARAM_BOOL, 'Report field', VALUE_REQUIRED),
                        ],
                        'Quiz scoring',
                        VALUE_OPTIONAL,
                        null,
                        NULL_ALLOWED,
                    ),
                ])),
                'teachers' => new external_multiple_structure(new external_single_structure([
                    'courseid' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'teachers' => new external_multiple_structure(new external_single_structure([
                        'id' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                        'name' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                        'email' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                    ])),
                ])),
                'checkedat' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                'checkedat_text' => new external_value(PARAM_RAW, 'Report field', VALUE_REQUIRED),
                'stats' => new external_single_structure([
                    'total' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'empty' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'hidden' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'attention' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'pending' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'noassessments' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                    'courses' => new external_value(PARAM_INT, 'Report field', VALUE_REQUIRED),
                ]),
            ]),
        ]);
    }
}
