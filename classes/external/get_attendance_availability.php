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
 * Web service checking whether an attendance list would contain students.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\external;

use local_mulima_analytics\local\access;
use local_mulima_analytics\local\access_filters;
use local_mulima_analytics\local\attendance_eligibility;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Check whether the attendance export would contain students.
 */
final class get_attendance_availability extends external_api {
    /**
     * Describes the parameters of the web service.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'period' => new external_value(PARAM_INT, 'Execution period'),
            'catid' => new external_value(PARAM_INT, 'Category'),
            'courseid' => new external_value(PARAM_INT, 'Course'),
            'descendants' => new external_value(PARAM_BOOL, 'Include descendant categories'),
            'groupid' => new external_value(PARAM_INT, 'Group'),
            'epoch' => new external_value(PARAM_ALPHA, 'Exam session'),
        ]);
    }

    /**
     * Runs the web service.
     *
     * @param int $period
     * @param int $catid
     * @param int $courseid
     * @param bool $descendants
     * @param int $groupid
     * @param string $epoch
     * @return array
     */
    public static function execute(int $period, int $catid, int $courseid, bool $descendants, int $groupid, string $epoch): array {
        global $DB;
        self::validate_parameters(self::execute_parameters(), compact('period', 'catid', 'courseid', 'descendants', 'groupid', 'epoch'));
        self::validate_context(\context_system::instance());
        access::require_export('attendance');
        if (
            $period < 1 || min($catid, $courseid, $groupid) < 0 ||
                !in_array($epoch, ['normal', 'recorrencia', 'especial'], true)
        ) {
            throw new \invalid_parameter_exception('Invalid attendance selection');
        }
        $courses = access_filters::courses($period, $catid, $courseid, $descendants, true);
        if ($groupid && (!$courseid || !$DB->record_exists('groups', ['id' => $groupid, 'courseid' => $courseid]))) {
            throw new \invalid_parameter_exception('Group is outside the selected course');
        }
        $courseids = array_map(function ($course) {
            return (int)$course->id;
        }, array_values($courses));
        foreach (array_chunk($courseids, 200) as $batch) {
            [$insql, $params] = $DB->get_in_or_equal($batch, SQL_PARAMS_NAMED, 'avc');
            $contexts = $DB->get_records_sql_menu(
                "SELECT instanceid, id FROM {context} WHERE contextlevel = :ctxlevel AND instanceid $insql",
                $params + ['ctxlevel' => CONTEXT_COURSE]
            );
            foreach (attendance_eligibility::for_courses($contexts, $groupid, $epoch) as [$students]) {
                if ($students) {
                    return ['ok' => true, 'hasstudents' => true];
                }
            }
        }
        return ['ok' => true, 'hasstudents' => false];
    }

    /**
     * Describes the value returned by the web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Successful result'),
            'hasstudents' => new external_value(PARAM_BOOL, 'Eligible students exist'),
        ]);
    }
}
