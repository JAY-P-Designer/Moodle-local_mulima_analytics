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
 * Student eligibility rules for the attendance lists.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

/**
 * Student eligibility shared by attendance exports, previews and the availability service.
 *
 * Data for all requested courses is read with a fixed number of grouped queries;
 * the eligibility rules are then applied in memory.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class attendance_eligibility {
    /** @var int Number of courses or grade items read per query. */
    private const BATCH = 200;

    /**
     * Load eligible students and fraud flags for one course and optional group.
     *
     * @param int $cid Course ID.
     * @param int $contextid Course context ID.
     * @param int $groupid Optional group ID, or zero.
     * @param string $epoch Exam session.
     * @return array Student records and fraud flags keyed by user ID.
     */
    public static function for_course(int $cid, int $contextid, int $groupid, string $epoch): array {
        return self::for_courses([$cid => $contextid], $groupid, $epoch)[$cid];
    }

    /**
     * Load eligible students and fraud flags for several courses.
     *
     * @param array $contexts Course context IDs keyed by course ID.
     * @param int $groupid Optional group ID, or zero. Only meaningful for a single course.
     * @param string $epoch Exam session.
     * @param array|null $memberships Optional result of attendance_membership::for_attendance_courses().
     * @return array For each course ID, a list of [students keyed by user ID, fraud flags keyed by user ID].
     */
    public static function for_courses(array $contexts, int $groupid, string $epoch, ?array $memberships = null): array {
        global $DB;

        $result = [];
        foreach ($contexts as $courseid => $unused) {
            $result[(int)$courseid] = [[], []];
        }
        if (!$contexts) {
            return $result;
        }

        $studentrole = (int)($DB->get_field('role', 'id', ['shortname' => 'student']) ?: 5);
        $students = self::students($contexts, $studentrole);
        if ($groupid > 0) {
            $memberships = $memberships ?? attendance_membership::for_attendance_courses($contexts);
            foreach ($students as $courseid => $list) {
                $members = $memberships[$courseid][0][$groupid] ?? [];
                $students[$courseid] = array_intersect_key($list, $members);
            }
        }
        $students = array_filter($students);
        if (!$students) {
            return $result;
        }

        [$examitems, $grades] = self::exam_data(array_keys($students));
        $settings = [
            'pass' => (int)(attendance_config::get('pass_grade') ?: 10),
            'includefr' => attendance_config::integer('include_fr'),
            'keywords' => attendance_config::get('fr_keywords') ?: 'FR,FRAUDE,FRAUD',
        ];
        foreach ($students as $courseid => $list) {
            $result[$courseid] = self::apply_rules($list, $examitems[$courseid] ?? [], $grades, $epoch, $settings);
        }
        return $result;
    }

    /**
     * Student records per course, ordered by first and last name.
     *
     * @param array $contexts Course context IDs keyed by course ID.
     * @param int $studentrole Student role ID.
     * @return array Students keyed by course ID and user ID.
     */
    private static function students(array $contexts, int $studentrole): array {
        global $DB;
        $result = [];
        foreach (array_chunk(array_map('intval', array_values($contexts)), self::BATCH) as $batch) {
            [$insql, $params] = $DB->get_in_or_equal($batch, SQL_PARAMS_NAMED, 'ectx');
            $params += ['rid' => $studentrole, 'ctxlevel' => CONTEXT_COURSE];
            $rows = $DB->get_recordset_sql(
                "SELECT DISTINCT " . $DB->sql_concat('ctx.instanceid', "'_'", 'u.id') . " AS rowkey,
                        ctx.instanceid AS courseid, u.id, u.username, u.idnumber, u.firstname, u.lastname, u.email
                   FROM {role_assignments} ra
                   JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :ctxlevel
                   JOIN {user} u ON u.id = ra.userid AND u.deleted = 0
                  WHERE ra.contextid $insql AND ra.roleid = :rid
               ORDER BY u.firstname, u.lastname, u.id",
                $params
            );
            foreach ($rows as $row) {
                $courseid = (int)$row->courseid;
                unset($row->rowkey, $row->courseid);
                $result[$courseid][(int)$row->id] = $row;
            }
            $rows->close();
        }
        return $result;
    }

    /**
     * Exam-related grade items and their grades for several courses.
     *
     * @param int[] $courseids Course IDs.
     * @return array [items per course: course, ne, er, fraud item IDs; grades keyed by item ID and user ID]
     */
    private static function exam_data(array $courseids): array {
        global $DB;

        $bycourse = [];
        foreach (array_chunk(array_map('intval', $courseids), self::BATCH) as $batch) {
            [$insql, $params] = $DB->get_in_or_equal($batch, SQL_PARAMS_NAMED, 'egi');
            $rows = $DB->get_records_select(
                'grade_items',
                "courseid $insql AND (itemtype IN ('manual', 'course') OR idnumber IN ('NE', 'ER'))",
                $params,
                'id',
                'id, courseid, itemtype, itemname, idnumber, grademax, gradepass'
            );
            foreach ($rows as $row) {
                $bycourse[(int)$row->courseid][] = $row;
            }
        }

        $items = [];
        $itemids = [];
        foreach ($bycourse as $courseid => $rows) {
            $ne = self::find_item($rows, 'NE', ['exame', 'exam']);
            $er = self::find_item($rows, 'ER', ['recorr', 'recur']);
            $course = null;
            foreach ($rows as $row) {
                if ($row->itemtype === 'course') {
                    $course = $row;
                    break;
                }
            }
            $fraud = array_values(array_filter([$ne ? (int)$ne->id : 0, $er ? (int)$er->id : 0]));
            if (!$fraud) {
                foreach ($rows as $row) {
                    if ($row->itemtype === 'manual' || $row->itemtype === 'course') {
                        $fraud[] = (int)$row->id;
                    }
                }
            }
            $items[$courseid] = ['course' => $course, 'ne' => $ne, 'er' => $er, 'fraud' => $fraud];
            foreach (array_merge($fraud, [$course->id ?? 0, $ne->id ?? 0, $er->id ?? 0]) as $id) {
                if ($id) {
                    $itemids[(int)$id] = (int)$id;
                }
            }
        }

        $grades = [];
        foreach (array_chunk(array_values($itemids), self::BATCH) as $batch) {
            [$insql, $params] = $DB->get_in_or_equal($batch, SQL_PARAMS_NAMED, 'egg');
            $rows = $DB->get_recordset_select(
                'grade_grades',
                "itemid $insql",
                $params,
                '',
                'id, itemid, userid, finalgrade, feedback, excluded'
            );
            foreach ($rows as $row) {
                $grades[(int)$row->itemid][(int)$row->userid] = $row;
            }
            $rows->close();
        }
        return [$items, $grades];
    }

    /**
     * Finds an exam item by ID number, then by the first manual item whose name matches.
     *
     * @param \stdClass[] $rows Course grade items ordered by ID.
     * @param string $idnumber Preferred ID number.
     * @param string[] $names Lower-case name fragments.
     * @return \stdClass|null
     */
    private static function find_item(array $rows, string $idnumber, array $names): ?\stdClass {
        foreach ($rows as $row) {
            if ((string)$row->idnumber === $idnumber) {
                return $row;
            }
        }
        foreach ($rows as $row) {
            if ($row->itemtype !== 'manual') {
                continue;
            }
            $name = \core_text::strtolower((string)$row->itemname);
            foreach ($names as $fragment) {
                if (strpos($name, $fragment) !== false) {
                    return $row;
                }
            }
        }
        return null;
    }

    /**
     * Applies the eligibility rules to one course.
     *
     * @param array $students Students keyed by user ID.
     * @param array $items Exam items for the course.
     * @param array $grades Grades keyed by item ID and user ID.
     * @param string $epoch Exam session.
     * @param array $settings Pass grade, fraud inclusion and fraud keywords.
     * @return array [eligible students, fraud flags]
     */
    private static function apply_rules(array $students, array $items, array $grades, string $epoch, array $settings): array {
        $keywords = array_filter(array_map(function ($keyword) {
            return strtoupper(trim($keyword));
        }, explode(',', $settings['keywords'])), 'strlen');

        // Always detect fraud flags (used to mark the grade column).
        $fraud = [];
        foreach ($items['fraud'] ?? [] as $itemid) {
            foreach ($grades[$itemid] ?? [] as $userid => $grade) {
                $feedback = strtoupper(strip_tags($grade->feedback ?? ''));
                $found = (int)$grade->excluded > 0;
                foreach ($keywords as $keyword) {
                    if (!$found && strpos($feedback, $keyword) !== false) {
                        $found = true;
                    }
                }
                if ($found) {
                    $fraud[$userid] = true;
                }
            }
        }

        if ($epoch === 'normal') {
            return [$students, $fraud];
        }

        $course = $items['course'] ?? null;
        $pass = $settings['pass'];
        if ($course && (float)$course->gradepass > 0) {
            $pass = (float)$course->gradepass;
        }
        $threshold = !empty($items['ne']) ? (float)$items['ne']->grademax / 2 : 0;
        $erid = !empty($items['er']) ? (int)$items['er']->id : 0;

        $eligible = [];
        foreach ($students as $userid => $student) {
            $media = $course ? (float)($grades[(int)$course->id][$userid]->finalgrade ?? 0) : 0.0;
            if (!$settings['includefr'] && isset($fraud[$userid])) {
                continue;
            }
            // Students already approved by the course total are not eligible.
            if ($media >= $pass && $media > 0) {
                continue;
            }
            if ($epoch === 'especial' && $erid) {
                $er = (float)($grades[$erid][$userid]->finalgrade ?? 0);
                if ($er >= $threshold && $threshold > 0 && $media >= $pass && $media > 0) {
                    continue;
                }
            }
            $eligible[$userid] = $student;
        }
        return [$eligible, $fraud];
    }
}
