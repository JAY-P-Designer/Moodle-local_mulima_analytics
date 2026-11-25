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
 * Web service returning the groups of a course for the attendance lists.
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
 * Read the selected course's groups with one aggregate query.
 */
final class get_attendance_groups extends external_api {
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
        global $DB;
        self::validate_parameters(self::execute_parameters(), compact('period', 'catid', 'courseid', 'descendants'));
        self::validate_context(\context_system::instance());
        require_capability('local/mulima_analytics:viewattendance', \context_system::instance());
        if ($period < 1 || $catid < 0 || $courseid < 1) {
            throw new \invalid_parameter_exception('Invalid attendance scope');
        }
        \local_mulima_analytics\local\access_filters::courses($period, $catid, $courseid, $descendants, true);
        $records = $DB->get_records_sql('SELECT g.id,g.name,COUNT(gm.id) AS members
    FROM {groups} g LEFT JOIN {groups_members} gm ON gm.groupid=g.id
    WHERE g.courseid=:courseid GROUP BY g.id,g.name ORDER BY g.name,g.id', ['courseid' => $courseid]);
        $out = [];
        foreach ($records as $g) {
            $out[] = ['id' => (int)$g->id, 'name' => $g->name, 'count' => (int)$g->members];
        }
        return ['ok' => true, 'groups' => $out];
    }
    /**
     * Describes the value returned by the web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure(['ok' => new external_value(PARAM_BOOL, 'Successful result'),
        'groups' => new external_multiple_structure(new external_single_structure(['id' => new external_value(PARAM_INT, 'Group ID'),
        'name' => new external_value(PARAM_RAW, 'Group name'), 'count' => new external_value(PARAM_INT, 'Members')]))]);
    }
}
