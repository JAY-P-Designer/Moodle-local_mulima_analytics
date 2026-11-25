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
 * Classifies students by submission and grading state for one assessment.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();
/**
 * Classifies the already-authorized course population without additional queries.
 */
final class student_assessments {
    /**
     * Splits the students of an assessment into graded, submitted and not submitted.
     *
     * @param array $students
     * @param array $grades
     * @param array $submissions
     * @param array $attempts
     * @param string $module
     * @return array
     */
    public static function classify(
        array $students,
        array $grades,
        array $submissions,
        array $attempts,
        string $module
    ): array {
        $graded = [];
        $submittednotgraded = [];
        $notsubmitted = [];

        foreach ($students as $stu) {
            $uid = (int)$stu->id;
            $hasgrade = isset($grades[$uid]) && $grades[$uid]->finalgrade !== null;
            $hassubmission = false;

            if ($module === 'assign') {
                $hassubmission = isset($submissions[$uid]) && $submissions[$uid]->status === 'submitted';
            } else if ($module === 'quiz') {
                $hassubmission = isset($attempts[$uid]);
            } else {
                // Other activity types retain the existing raw-grade presence rule.
                $hassubmission = isset($grades[$uid]) && $grades[$uid]->rawgrade !== null;
            }

            if ($hasgrade) {
                $graded[] = $stu;
            } else if ($hassubmission) {
                $submittednotgraded[] = $stu;
            } else {
                $notsubmitted[] = $stu;
            }
        }

        return [
            'graded' => $graded,
            'submitted_not_graded' => $submittednotgraded,
            'not_submitted' => $notsubmitted,
        ];
    }
}
