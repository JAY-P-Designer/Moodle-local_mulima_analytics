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
 * Current grading of submitted quiz attempts, independent of retained event logs.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Finished attempts only; automatically marked answers count as corrected.
 */
final class quiz_progress {
    /**
     * Latest question-state predicate shared with pending attempt details.
     */
    public static function pending_answer_sql(): string {
        return "qa.maxmark > 0 AND (st.id IS NULL OR st.state NOT IN
                ('gradedright','gradedwrong','gradedpartial','gaveup','mangrright','mangrwrong',
                 'mangrpartial','mangaveup','finished','manfinished'))";
    }

    /**
     * Counts quiz attempts awaiting manual grading per quiz.
     *
     * @param array $quizids
     * @return array
     */
    public static function get(array $quizids): array {
        global $DB;
        if (!$quizids) {
            return [];
        }
        $result = [];
        foreach (array_chunk($quizids, 300) as $ids) {
            [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'qprogress');
            // One latest state per question attempt. A zero mark is a real mark.
            // Questions still needing grading, missing states, and unfinished
            // answer states cannot be treated as corrected in a finished attempt.
            $pendinganswer = self::pending_answer_sql();
            $attemptpending = '(q.pendinganswers > 0 OR q.sumgrades IS NULL)';
            $records = $DB->get_records_sql(
                "SELECT q.quizid, COUNT(q.id) AS submitted,
                        SUM(CASE WHEN $attemptpending THEN 0 ELSE 1 END) AS corrected,
                        SUM(CASE WHEN $attemptpending AND q.answers > q.pendinganswers THEN 1 ELSE 0 END) AS partial,
                        SUM(q.answers) AS answers, SUM(q.pendinganswers) AS pendinganswers,
                        MIN(CASE WHEN $attemptpending THEN q.timefinish ELSE NULL END) AS oldest
                   FROM (SELECT att.id, att.quiz AS quizid, att.sumgrades, att.timefinish,
                                SUM(CASE WHEN qa.maxmark > 0 THEN 1 ELSE 0 END) AS answers,
                                SUM(CASE WHEN $pendinganswer THEN 1 ELSE 0 END) AS pendinganswers
                           FROM {quiz_attempts} att
                           JOIN {user} u ON u.id = att.userid AND u.deleted = 0
                      LEFT JOIN {question_attempts} qa ON qa.questionusageid = att.uniqueid
                      LEFT JOIN {question_attempt_steps} st ON st.questionattemptid = qa.id
                                AND NOT EXISTS (SELECT 1 FROM {question_attempt_steps} newer
                                                 WHERE newer.questionattemptid = qa.id
                                                   AND newer.sequencenumber > st.sequencenumber)
                          WHERE att.quiz $insql AND att.state = 'finished' AND att.preview = 0
                       GROUP BY att.id, att.quiz, att.sumgrades, att.timefinish) q
               GROUP BY q.quizid",
                $params
            );
            foreach ($records as $id => $record) {
                $submitted = (int)$record->submitted;
                $corrected = (int)$record->corrected;
                $result[(int)$id] = [
                    'submitted' => $submitted, 'corrected' => $corrected,
                    'pending' => $submitted - $corrected, 'partial' => (int)$record->partial,
                    'percent' => assignment_progress::percent($submitted, $corrected),
                    'level' => assignment_progress::level($submitted, $corrected, (int)$record->partial),
                    'oldest' => (int)($record->oldest ?? 0),
                    'answers' => (int)$record->answers,
                    'pendinganswers' => (int)$record->pendinganswers,
                ];
            }
        }
        return $result;
    }
}
