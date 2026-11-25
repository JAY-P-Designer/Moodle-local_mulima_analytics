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
 * Web service returning the teacher activity report.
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
 * Web service local_mulima_analytics_get_teachers_report.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class get_teachers_report extends external_api {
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
            'range' => new external_value(PARAM_INT, 'Monitoring interval, 1 to 365 days', VALUE_DEFAULT, 30),
            'descendants' => new external_value(PARAM_BOOL, 'Include descendants', VALUE_DEFAULT, false),
        ]);
    }
    /**
     * Runs the web service.
     *
     * @param int $period
     * @param int $catid
     * @param int $courseid
     * @param int $range
     * @param bool $descendants
     * @return array
     */
    public static function execute(
        int $period,
        int $catid = 0,
        int $courseid = 0,
        int $range = 30,
        bool $descendants = false
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'period' => $period, 'catid' => $catid, 'courseid' => $courseid,
            'range' => $range, 'descendants' => $descendants,
        ]);
        self::validate_context(\context_system::instance());
        require_capability('local/mulima_analytics:viewteachers', \context_system::instance());
        if ($params['period'] < 1 || $params['catid'] < 0 || $params['courseid'] < 0) {
            throw new \invalid_parameter_exception('Invalid category or course ID.');
        }
        if ($params['range'] < 1 || $params['range'] > 365) {
            throw new \invalid_parameter_exception('Range must be between 1 and 365 days.');
        }
        $scoring = \local_mulima_analytics\local\teacher_scoring::settings();
        $teachers = \local_mulima_analytics\local\teachers_report::get(
            $params['period'],
            $params['catid'],
            $params['courseid'],
            $params['range'],
            null,
            $params['descendants'],
            $scoring
        );
        return ['ok' => true, 'teachers' => $teachers, 'scoring' => $scoring];
    }
    /**
     * Describes the value returned by the web service.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'ok' => new external_value(PARAM_BOOL, 'Successful result'),
            'teachers' => new external_multiple_structure(new external_single_structure([
            'userid' => new external_value(PARAM_INT, 'userid'),
            'activities' => new external_value(PARAM_INT, 'activities'),
            'resources' => new external_value(PARAM_INT, 'resources'),
            'graded' => new external_value(PARAM_INT, 'graded'),
            'forum_posts' => new external_value(PARAM_INT, 'forum_posts'),
            'forums_total' => new external_value(PARAM_INT, 'forums_total'),
            'forums_participated' => new external_value(PARAM_INT, 'forums_participated'),
            'forum_discussions' => new external_value(PARAM_INT, 'forum_discussions'),
            'forum_replies' => new external_value(PARAM_INT, 'forum_replies'),
            'forum_last_ts' => new external_value(PARAM_INT, 'forum_last_ts'),
            'assignments_total' => new external_value(PARAM_INT, 'assignments_total'),
            'submissions_total' => new external_value(PARAM_INT, 'submissions_total'),
            'submissions_graded' => new external_value(PARAM_INT, 'submissions_graded'),
            'submissions_pending' => new external_value(PARAM_INT, 'submissions_pending'),
            'submissions_partial' => new external_value(PARAM_INT, 'submissions_partial'),
            'last_ts' => new external_value(PARAM_INT, 'last_ts'),
            'fullname' => new external_value(PARAM_RAW, 'fullname'),
            'email' => new external_value(PARAM_RAW, 'email'),
            'grading_level' => new external_value(PARAM_RAW, 'grading_level'),
            'score' => new external_value(PARAM_INT, 'score'),
            'score_raw' => new external_value(PARAM_INT, 'score_raw'),
            'score_max' => new external_value(PARAM_INT, 'score_max'),
            'score_level' => new external_value(PARAM_RAW, 'score_level'),
            'has_activity' => new external_value(PARAM_BOOL, 'has_activity'),
            'score_components' => new external_single_structure([
            'activities' => new external_single_structure([
            'count' => new external_value(PARAM_INT, 'count'),
            'weight' => new external_value(PARAM_INT, 'weight'),
            'points' => new external_value(PARAM_INT, 'points'),
            ]),
            'resources' => new external_single_structure([
            'count' => new external_value(PARAM_INT, 'count'),
            'weight' => new external_value(PARAM_INT, 'weight'),
            'points' => new external_value(PARAM_INT, 'points'),
            ]),
            'graded' => new external_single_structure([
            'count' => new external_value(PARAM_INT, 'count'),
            'weight' => new external_value(PARAM_INT, 'weight'),
            'points' => new external_value(PARAM_INT, 'points'),
            ]),
            'forum_posts' => new external_single_structure([
            'count' => new external_value(PARAM_INT, 'count'),
            'weight' => new external_value(PARAM_INT, 'weight'),
            'points' => new external_value(PARAM_INT, 'points'),
            ]),
            ]),
            'courses' => new external_multiple_structure(new external_value(PARAM_RAW, 'Course name')),
            'course_details' => new external_multiple_structure(new external_single_structure([
            'id' => new external_value(PARAM_INT, 'id'),
            'name' => new external_value(PARAM_RAW, 'name'),
            ])),
            'forums' => new external_multiple_structure(new external_single_structure([
            'id' => new external_value(PARAM_INT, 'id'),
            'cmid' => new external_value(PARAM_INT, 'cmid'),
            'courseid' => new external_value(PARAM_INT, 'courseid'),
            'topics' => new external_value(PARAM_INT, 'topics'),
            'posts' => new external_value(PARAM_INT, 'posts'),
            'discussions' => new external_value(PARAM_INT, 'discussions'),
            'replies' => new external_value(PARAM_INT, 'replies'),
            'last_ts' => new external_value(PARAM_INT, 'last_ts'),
            'coursename' => new external_value(PARAM_RAW, 'coursename'),
            'name' => new external_value(PARAM_RAW, 'name'),
            'visible' => new external_value(PARAM_BOOL, 'visible'),
            'participated' => new external_value(PARAM_BOOL, 'participated'),
            'last_post' => new external_value(PARAM_RAW, 'last_post', VALUE_REQUIRED, null, NULL_ALLOWED),
            ])),
            'assignments' => new external_multiple_structure(new external_single_structure([
            'id' => new external_value(PARAM_INT, 'id'),
            'courseid' => new external_value(PARAM_INT, 'courseid'),
            'cmid' => new external_value(PARAM_INT, 'cmid'),
            'submitted' => new external_value(PARAM_INT, 'submitted'),
            'corrected' => new external_value(PARAM_INT, 'corrected'),
            'pending' => new external_value(PARAM_INT, 'pending'),
            'partial' => new external_value(PARAM_INT, 'partial'),
            'oldest' => new external_value(PARAM_INT, 'oldest'),
            'name' => new external_value(PARAM_RAW, 'name'),
            'coursename' => new external_value(PARAM_RAW, 'coursename'),
            'level' => new external_value(PARAM_RAW, 'level'),
            'team' => new external_value(PARAM_BOOL, 'team'),
            'offline' => new external_value(PARAM_BOOL, 'offline'),
            'percent' => new external_value(PARAM_FLOAT, 'percent', VALUE_REQUIRED, null, NULL_ALLOWED),
            ])),
            'course_scores' => new external_multiple_structure(new external_single_structure([
            'courseid' => new external_value(PARAM_INT, 'courseid'),
            'coursename' => new external_value(PARAM_RAW, 'coursename'),
            'score' => new external_value(PARAM_INT, 'score'),
            'score_raw' => new external_value(PARAM_INT, 'score_raw'),
            'score_max' => new external_value(PARAM_INT, 'score_max'),
            'score_level' => new external_value(PARAM_RAW, 'score_level'),
            'has_activity' => new external_value(PARAM_BOOL, 'has_activity'),
            'score_components' => new external_single_structure([
            'activities' => new external_single_structure([
            'count' => new external_value(PARAM_INT, 'count'),
            'weight' => new external_value(PARAM_INT, 'weight'),
            'points' => new external_value(PARAM_INT, 'points'),
            ]),
            'resources' => new external_single_structure([
            'count' => new external_value(PARAM_INT, 'count'),
            'weight' => new external_value(PARAM_INT, 'weight'),
            'points' => new external_value(PARAM_INT, 'points'),
            ]),
            'graded' => new external_single_structure([
            'count' => new external_value(PARAM_INT, 'count'),
            'weight' => new external_value(PARAM_INT, 'weight'),
            'points' => new external_value(PARAM_INT, 'points'),
            ]),
            'forum_posts' => new external_single_structure([
            'count' => new external_value(PARAM_INT, 'count'),
            'weight' => new external_value(PARAM_INT, 'weight'),
            'points' => new external_value(PARAM_INT, 'points'),
            ]),
            ]),
            ])),
            'grading_percent' => new external_value(PARAM_FLOAT, 'grading_percent', VALUE_REQUIRED, null, NULL_ALLOWED),
            'last_access' => new external_value(PARAM_RAW, 'last_access', VALUE_REQUIRED, null, NULL_ALLOWED),
            'forum_last_post' => new external_value(PARAM_RAW, 'forum_last_post', VALUE_REQUIRED, null, NULL_ALLOWED),
            ])),
            'scoring' => new external_single_structure([
            'weight_activities' => new external_value(PARAM_INT, 'weight_activities'),
            'weight_resources' => new external_value(PARAM_INT, 'weight_resources'),
            'weight_grading' => new external_value(PARAM_INT, 'weight_grading'),
            'weight_forums' => new external_value(PARAM_INT, 'weight_forums'),
            'maximum' => new external_value(PARAM_INT, 'maximum'),
            'moderate' => new external_value(PARAM_INT, 'moderate'),
            'high' => new external_value(PARAM_INT, 'high'),
            ]),
        ]);
    }
}
