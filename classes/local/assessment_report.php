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
 * Assessment readiness inventory, shared by the report and spreadsheet export.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Read-only checks of quizzes and assignments. No event-log scans are needed.
 */
final class assessment_report {
    /**
     * Small batches keep IN lists within supported database parameter limits.
     */
    private const BATCH = 300;

    /**
     * Inventory all surviving quizzes and assignments in a validated category scope.
     *
     * Teachers are the course's teaching-role holders, including inherited roles;
     * they are not assumed to be the authors of individual activities.
     *
     * @param int $period Root course category.
     * @param int $category Selected child category.
     * @param int $course Optional course, validated against the category.
     * @param bool $recursive Whether descendants were explicitly selected.
     * @param int|null $now Clock override for deterministic checks.
     * @return array Inventory, shared teacher directory and scope totals.
     */
    public static function get(
        int $period,
        int $category = 0,
        int $course = 0,
        bool $recursive = false,
        ?int $now = null
    ): array {
        global $DB;
        $now = $now ?? time();
        $report = ['rows' => [], 'missingcourses' => [], 'teachers' => [], 'checkedat' => $now, 'checkedat_text' => self::date($now)];
        // Never turn an untouched filter into a report over the whole platform.
        if ($period <= 0) {
            $report['stats'] = self::stats([]);
            return $report;
        }
        $courses = access_filters::courses($period, $category, $course, $recursive);
        if (!$courses) {
            $report['stats'] = self::stats([]);
            return $report;
        }
        $raw = [];
        $slots = [];
        $questionmarks = [];
        // Read instruction fields only when present in the installed schema,
        // including sites with an older or customised assignment table.
        $assigncolumns = $DB->get_columns('assign');
        $activityfield = isset($assigncolumns['activity']) ? 'a.activity' : "''";
        $activityformat = isset($assigncolumns['activityformat']) ? 'a.activityformat' : '1';
        foreach (array_chunk(array_keys($courses), self::BATCH) as $ids) {
            [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'ascope');
            foreach (['quiz', 'assign'] as $module) {
                if ($module === 'quiz') {
                    $dates = 'a.timeopen AS opens, a.timeclose AS closes, a.timeclose AS deadline';
                    $contentfields = "'' AS intro, 1 AS introformat, '' AS instructions, 1 AS instructionsformat, a.grade AS quizmaximum, a.sumgrades AS quiztotal";
                } else {
                    $dates = 'a.allowsubmissionsfromdate AS opens, a.cutoffdate AS closes, a.duedate AS deadline';
                    $contentfields = "a.intro, a.introformat, $activityfield AS instructions, $activityformat AS instructionsformat, NULL AS quizmaximum, NULL AS quiztotal";
                }
                // Module names come only from this fixed list, never from a request.
                $records = $DB->get_records_sql(
                    "SELECT cm.id AS cmid, a.id AS instanceid, a.course AS courseid, a.name,
                            $dates, $contentfields, a.timemodified, cm.visible AS activityvisible,
                            cm.visibleoncoursepage, cm.availability, c.visible AS coursevisible,
                            cc.name AS categoryname, cc.path AS categorypath,
                            cs.visible AS sectionvisible, cs.availability AS sectionavailability,
                            cs.name AS sectionname, cs.section AS sectionnumber, m.visible AS pluginvisible
                       FROM {{$module}} a
                       JOIN {course_modules} cm ON cm.instance = a.id AND cm.course = a.course
                       JOIN {modules} m ON m.id = cm.module AND m.name = :amodule
                       JOIN {course} c ON c.id = a.course
                       JOIN {course_categories} cc ON cc.id = c.category
                  LEFT JOIN {course_sections} cs ON cs.id = cm.section AND cs.course = cm.course
                      WHERE a.course $insql AND cm.deletioninprogress = 0
                   ORDER BY a.course, a.id",
                    array_merge($params, ['amodule' => $module])
                );
                foreach ($records as $record) {
                    $record->modname = $module;
                    $raw[(int)$record->cmid] = $record;
                }
            }
            // Count quiz slots, not question-bank entries or attempts. Random slots
            // and ungraded questions count as configured content on Moodle 4.0+.
            foreach (
                $DB->get_records_sql(
                    "SELECT qs.quizid, COUNT(qs.id) AS questioncount, SUM(qs.maxmark) AS questionmarks
                   FROM {quiz_slots} qs JOIN {quiz} q ON q.id = qs.quizid
                  WHERE q.course $insql GROUP BY qs.quizid",
                    $params
                ) as $record
            ) {
                $slots[(int)$record->quizid] = (int)$record->questioncount;
                $questionmarks[(int)$record->quizid] = (float)$record->questionmarks;
            }
        }
        $quizzes = [];
        $assignments = [];
        foreach ($raw as $record) {
            if ($record->modname === 'quiz') {
                $quizzes[] = (int)$record->instanceid;
            } else {
                $assignments[(int)$record->instanceid] = (int)$record->courseid;
            }
        }
        $files = $assignments ? self::assignment_files(array_values(array_unique($assignments))) : [];
        $grading = quiz_progress::get($quizzes);
        $assignmentgrading = [];
        foreach (array_chunk(array_keys($assignments), self::BATCH) as $assignmentids) {
            $assignmentcourses = array_values(array_unique(array_map(static function ($id) use ($assignments) {
                return $assignments[$id];
            }, $assignmentids)));
            $progress = assignment_progress::get($assignmentcourses, 0, $now, false, $assignmentids);
            foreach ($progress['courses'] as $list) {
                foreach ($list as $assignment) {
                    $assignmentgrading[$assignment['id']] = $assignment;
                }
            }
        }
        // A visible course may still sit below a hidden ancestor category.
        $hidden = $raw ? $DB->get_records_select('course_categories', 'visible = 0', [], '', 'id') : [];
        $report['teachers'] = self::teachers(array_keys($courses));
        $seen = [];
        foreach ($raw as $record) {
            $cid = (int)$record->courseid;
            $seen[$cid][$record->modname] = true;
            $flags = [];
            $questions = $record->modname === 'quiz' ? ($slots[(int)$record->instanceid] ?? 0) : null;
            $instructions = $record->modname === 'assign' &&
                (self::has_content($record->intro ?? '', (int)$record->introformat) ||
                self::has_content($record->instructions ?? '', (int)$record->instructionsformat));
            $attachments = (int)($files[(int)$record->cmid] ?? 0);
            $contentempty = $questions === 0 || ($record->modname === 'assign' && !$instructions && !$attachments);
            if ($questions === 0) {
                $flags[] = 'no_questions';
            }
            if ($record->modname === 'assign' && $contentempty) {
                $flags[] = 'no_instructions';
            }
            $progress = ($record->modname === 'quiz' ? $grading : $assignmentgrading)[(int)$record->instanceid] ?? [];
            $progress = array_merge(['submitted' => 0, 'corrected' => 0, 'pending' => 0, 'partial' => 0,
                'percent' => null, 'level' => 'no_submissions', 'oldest' => 0], $progress);
            $progress['unit'] = $record->modname === 'quiz' ? 'attempts' : (!empty($progress['team']) ? 'groups' : 'submissions');
            if (!empty($progress['offline'])) {
                $progress['level'] = 'offline';
            }
            $progress['oldestdays'] = $progress['oldest'] > 0 ? max(0, (int)floor(($now - $progress['oldest']) / 86400)) : null;
            if ($progress['pending'] > 0) {
                $flags[] = 'pending_grading';
            }
            foreach (
                ['activityvisible' => 'hidden_activity', 'sectionvisible' => 'hidden_section',
                    'coursevisible' => 'hidden_course'] as $field => $flag
            ) {
                if ($record->$field !== null && !(int)$record->$field) {
                    $flags[] = $flag;
                }
            }
            foreach (explode('/', trim($record->categorypath, '/')) as $categoryid) {
                if (isset($hidden[(int)$categoryid])) {
                    $flags[] = 'hidden_category';
                    break;
                }
            }
            if (!(int)$record->pluginvisible) {
                $flags[] = 'disabled_module';
            }
            // cm_info::is_stealth() also recognises a visible activity inside a
            // hidden section. The section is a finding, but not an access failure.
            $sectionhidden = in_array('hidden_section', $flags, true);
            $ishidden = (bool)array_intersect(
                $flags,
                ['hidden_activity', 'hidden_course', 'hidden_category']
            );
            $row = [
                'cmid' => (int)$record->cmid, 'id' => (int)$record->instanceid,
                'courseid' => $cid, 'name' => self::text($record->name),
                'coursename' => self::text($courses[$cid]->fullname),
                'categoryname' => self::text($record->categoryname), 'modname' => $record->modname,
                'questions' => $questions, 'instructions' => $instructions, 'attachments' => $attachments,
                'contentempty' => $contentempty, 'grading' => $progress,
                'quizscoring' => $record->modname === 'quiz' ? self::quiz_scoring(
                    (float)$record->quizmaximum,
                    (float)($questionmarks[(int)$record->instanceid] ?? 0),
                    (float)$record->quiztotal
                ) : null,
                'flags' => $flags, 'hidden' => $ishidden,
                'attention' => $contentempty || $progress['pending'] > 0 || $ishidden || in_array('disabled_module', $flags, true),
                'stealth' => !$ishidden && (!(int)$record->visibleoncoursepage || $sectionhidden),
                'restricted' => self::has_restrictions($record->availability) ||
                    self::has_restrictions($record->sectionavailability),
                'opens' => (int)$record->opens, 'closes' => (int)$record->closes,
                'deadline' => (int)$record->deadline,
                'updated' => (int)$record->timemodified,
                'courseurl' => (new \moodle_url('/course/view.php', ['id' => $cid]))->out(false),
                'url' => (new \moodle_url(
                    '/mod/' . $record->modname . '/view.php',
                    ['id' => (int)$record->cmid]
                ))->out(false),
                'gradingurl' => (new \moodle_url(
                    $record->modname === 'quiz' ? '/mod/quiz/report.php' : '/mod/assign/view.php',
                    $record->modname === 'quiz' ? ['id' => (int)$record->cmid, 'mode' => 'grading'] :
                    ['id' => (int)$record->cmid, 'action' => 'grading']
                ))->out(false),
            ];
            $row['schedule'] = $row['opens'] > $now ? 'scheduled' :
                ($row['closes'] > 0 && $row['closes'] <= $now ? 'closed' : 'current');
            foreach (['opens', 'closes', 'deadline', 'updated'] as $field) {
                $row[$field . '_text'] = self::date($row[$field]);
            }
            $terms = [$row['name'], $row['coursename'], $row['categoryname']];
            foreach ($report['teachers'][$cid] ?? [] as $teacher) {
                $terms[] = $teacher['name'];
                $terms[] = $teacher['email'];
            }
            $row['search'] = \core_text::strtolower(implode(' ', $terms));
            $report['rows'][] = $row;
        }
        // Keep courses without these assessment types visible in the same report.
        $categoryids = array_unique(array_map(static function ($item) {
            return (int)$item->category;
        }, $courses));
        $categories = [];
        foreach (array_chunk($categoryids, self::BATCH) as $ids) {
            [$catsql, $catparams] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'emptycat');
            $categories += $DB->get_records_select('course_categories', "id $catsql", $catparams, '', 'id,name');
        }
        foreach ($courses as $cid => $item) {
            $missingtypes = array_values(array_diff(['quiz', 'assign'], array_keys($seen[$cid] ?? [])));
            if (!$missingtypes) {
                continue;
            }
            $teachers = $report['teachers'][$cid] ?? [];
            $row = ['cmid' => 0, 'id' => 0, 'courseid' => (int)$cid, 'missingtypes' => $missingtypes,
                'coursename' => self::text($item->fullname), 'categoryname' => self::text($categories[(int)$item->category]->name ?? ''),
                'name' => get_string('assessment_no_assessments_course', 'local_mulima_analytics'),
                'modname' => 'none', 'questions' => null, 'contentempty' => false, 'instructions' => false,
                'attachments' => 0, 'grading' => ['submitted' => 0, 'corrected' => 0, 'pending' => 0, 'partial' => 0,
                    'percent' => null, 'level' => 'not_applicable', 'unit' => 'submissions', 'oldest' => 0, 'oldestdays' => null],
                'flags' => ['no_assessments'], 'hidden' => false, 'attention' => true, 'stealth' => false, 'restricted' => false,
                'opens' => 0, 'closes' => 0, 'deadline' => 0, 'updated' => 0, 'schedule' => 'current',
                'opens_text' => '', 'closes_text' => '', 'deadline_text' => '', 'updated_text' => '',
                'url' => '', 'gradingurl' => '', 'courseurl' => (new \moodle_url('/course/view.php', ['id' => (int)$cid]))->out(false)];
            $row['search'] = \core_text::strtolower(implode(' ', array_merge(
                [$row['name'], $row['coursename'], $row['categoryname']],
                array_column($teachers, 'name'),
                array_column($teachers, 'email')
            )));
            $report['missingcourses'][] = $row;
            if (count($missingtypes) === 2) {
                $report['rows'][] = $row;
            }
        }
        usort($report['missingcourses'], static function ($a, $b) {
            return strcmp($a['coursename'], $b['coursename']) ?: ($a['courseid'] <=> $b['courseid']);
        });
        usort($report['rows'], function ($a, $b) {
            if ($a['attention'] !== $b['attention']) {
                return $a['attention'] ? -1 : 1;
            }
            $coursecmp = strcmp($a['coursename'], $b['coursename']);
            return $coursecmp ?: (strcmp($a['name'], $b['name']) ?: ($a['cmid'] <=> $b['cmid']));
        });
        $report['stats'] = self::stats($report['rows']);
        $report['stats']['courses'] = count($courses);
        return $report;
    }

    /**
     * Informational quiz scales; a different final maximum is normal Moodle rescaling.
     */
    private static function quiz_scoring(float $maximum, float $questions, float $recorded): array {
        // Moodle stores these marks with five decimal places.
        $consistent = abs($questions - $recorded) < 0.000005;
        $different = $maximum > 0 && $questions > 0 && abs($maximum - $questions) >= 0.000005;
        if (!$consistent) {
            $state = 'inconsistent';
        } else if ($maximum <= 0) {
            $state = 'ungraded';
        } else if ($questions <= 0) {
            $state = 'no_points';
        } else {
            $state = $different ? 'scaled' : 'same';
        }
        return ['maximum' => $maximum, 'questions' => $questions, 'recorded' => $recorded,
            'state' => $state, 'different' => $different];
    }

    /**
     * Whitespace, empty editor markup and formatting alone are not instructions.
     */
    public static function has_content(string $content, int $format = 1): bool {
        if ($format !== 2 && $format !== 4) {
            $content = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', '', $content);
            if (preg_match('~<(img|audio|video|iframe|object|embed)\b[^>]*(src|data)\s*=\s*["\x27]?[^\s"\x27>]+~i', $content)) {
                return true;
            }
            $content = strip_tags($content);
        }
        $content = html_entity_decode($content, ENT_QUOTES, 'UTF-8');
        return (bool)preg_match('/[^\s\x{00a0}\x{200b}\x{feff}]/u', $content);
    }

    /**
     * Only statement files in the assignment's module context, never student uploads.
     */
    private static function assignment_files(array $courseids): array {
        global $DB;
        $files = [];
        foreach (array_chunk($courseids, self::BATCH) as $ids) {
            [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'astatement');
            $records = $DB->get_records_sql(
                "SELECT cm.id, COUNT(f.id) AS attachmentcount
                   FROM {course_modules} cm
                   JOIN {modules} m ON m.id = cm.module AND m.name = 'assign'
                   JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :modulelevel
                   JOIN {files} f ON f.contextid = ctx.id AND f.component = 'mod_assign'
                        AND f.filearea IN ('intro','introattachment','activityattachment')
                        AND f.itemid = 0 AND f.filename <> '.'
                  WHERE cm.course $insql AND cm.deletioninprogress = 0
               GROUP BY cm.id",
                array_merge($params, ['modulelevel' => CONTEXT_MODULE])
            );
            foreach ($records as $id => $record) {
                $files[(int)$id] = (int)$record->attachmentcount;
            }
        }
        return $files;
    }

    /**
     * Empty availability trees do not restrict access. No student is impersonated.
     */
    private static function has_restrictions(?string $json): bool {
        $tree = $json ? json_decode($json, true) : null;
        return is_array($tree) && !empty($tree['c']);
    }

    /**
     * Return active, non-deleted teaching-role holders in batches, de-duplicated per course.
     */
    private static function teachers(array $courseids): array {
        global $DB;
        $roleids = roles::teachers();
        if (!$roleids) {
            return [];
        }
        $ancestors = [];
        foreach (array_chunk($courseids, self::BATCH) as $ids) {
            [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'actx');
            foreach (
                $DB->get_records_sql(
                    "SELECT id, instanceid, path FROM {context}
                  WHERE contextlevel = :acourselevel AND instanceid $insql",
                    array_merge($params, ['acourselevel' => CONTEXT_COURSE])
                ) as $context
            ) {
                foreach (explode('/', trim($context->path, '/')) as $ancestor) {
                    $ancestors[(int)$ancestor][(int)$context->instanceid] = true;
                }
            }
        }
        [$rolesql, $roleparams] = $DB->get_in_or_equal($roleids, SQL_PARAMS_NAMED, 'arole');
        $teachers = [];
        foreach (array_chunk(array_keys($ancestors), self::BATCH) as $ids) {
            [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'ateacher');
            $records = $DB->get_records_sql(
                "SELECT ra.id, ra.contextid, u.id AS userid, u.firstname, u.lastname,
                        u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename, u.email
                   FROM {role_assignments} ra JOIN {user} u ON u.id = ra.userid
                  WHERE ra.contextid $insql AND ra.roleid $rolesql AND u.deleted = 0 AND u.suspended = 0
               ORDER BY u.lastname, u.firstname, u.id",
                array_merge($params, $roleparams)
            );
            foreach ($records as $record) {
                $teacher = [
                    'id' => (int)$record->userid, 'name' => fullname($record),
                    'email' => validate_email($record->email) ? $record->email : '',
                ];
                foreach ($ancestors[(int)$record->contextid] as $cid => $unused) {
                    $teachers[$cid][$teacher['id']] = $teacher;
                }
            }
        }
        foreach ($teachers as &$list) {
            $list = array_values($list);
            usort($list, function ($a, $b) {
                return strcmp($a['name'], $b['name']) ?: ($a['id'] <=> $b['id']);
            });
        }
        unset($list);
        return $teachers;
    }

    /**
     * Scope totals: an assessment with two issues is counted only once in attention.
     */
    public static function stats(array $rows): array {
        $stats = ['total' => 0, 'empty' => 0, 'hidden' => 0, 'attention' => 0,
            'pending' => 0, 'noassessments' => 0, 'courses' => 0];
        $courses = [];
        foreach ($rows as $row) {
            $courses[$row['courseid']] = true;
            $stats['total'] += $row['modname'] !== 'none' ? 1 : 0;
            $stats['noassessments'] += $row['modname'] === 'none' ? 1 : 0;
            $stats['empty'] += $row['contentempty'] ? 1 : 0;
            $stats['hidden'] += $row['hidden'] ? 1 : 0;
            $stats['attention'] += $row['attention'] ? 1 : 0;
            $stats['pending'] += $row['grading']['pending'] > 0 ? 1 : 0;
        }
        $stats['courses'] = count($courses);
        return $stats;
    }

    /**
     * Courses lacking the selected concrete assessment type, within the validated scope.
     */
    public static function missing_courses(array $report, string $type = 'all'): array {
        if (!in_array($type, ['all', 'quiz', 'assign'], true)) {
            throw new \invalid_parameter_exception('Invalid assessment type.');
        }
        $rows = $report['missingcourses'] ?? array_filter($report['rows'], static function ($row) {
            return $row['modname'] === 'none';
        });
        $result = [];
        foreach ($rows as $row) {
            $missing = $row['missingtypes'] ?? ['quiz', 'assign'];
            if ($type === 'all' ? count($missing) !== 2 : !in_array($type, $missing, true)) {
                continue;
            }
            $key = $type === 'quiz' ? 'no_quizzes' : ($type === 'assign' ? 'no_assignments' : 'no_assessments');
            $row['name'] = get_string('assessment_' . $key . '_course', 'local_mulima_analytics');
            $row['flags'] = [$key];
            $row['search'] .= ' ' . \core_text::strtolower($row['name']);
            $result[] = $row;
        }
        return $result;
    }

    /**
     * Apply the same selections used by the browser before exporting.
     */
    public static function select(
        array $report,
        string $status = 'attention',
        string $type = 'all',
        string $query = ''
    ): array {
        if (
            !in_array($status, ['all', 'attention', 'empty', 'hidden', 'restricted', 'stealth',
                'pending', 'notstarted', 'inprogress', 'complete', 'nosubmissions', 'noassessments', 'scales'], true) ||
                !in_array($type, ['all', 'quiz', 'assign'], true)
        ) {
            throw new \invalid_parameter_exception('Invalid assessment filter.');
        }
        $query = \core_text::strtolower(trim($query));
        $source = $status === 'noassessments' ? self::missing_courses($report, $type) : $report['rows'];
        return array_values(array_filter($source, function ($row) use ($status, $type, $query) {
            if ($status !== 'noassessments' && $type !== 'all' && $row['modname'] !== $type) {
                return false;
            }
            if ($status === 'scales' && empty($row['quizscoring']['different'])) {
                return false;
            }
            if ($status === 'empty' && !$row['contentempty']) {
                return false;
            }
            if ($status === 'noassessments' && $row['modname'] !== 'none') {
                return false;
            }
            if ($status === 'pending' && $row['grading']['pending'] <= 0) {
                return false;
            }
            $levels = ['notstarted' => 'not_started', 'inprogress' => 'in_progress',
                'complete' => 'complete', 'nosubmissions' => 'no_submissions'];
            if (isset($levels[$status]) && $row['grading']['level'] !== $levels[$status]) {
                return false;
            }
            if (in_array($status, ['attention', 'hidden', 'restricted', 'stealth'], true) && !$row[$status]) {
                return false;
            }
            return $query === '' || strpos($row['search'], $query) !== false;
        }));
    }

    /**
     * Human-readable reasons for exports and contact drafts.
     */
    public static function findings(array $row): string {
        $labels = [];
        foreach ($row['flags'] as $flag) {
            $labels[] = get_string('assessment_' . $flag, 'local_mulima_analytics');
        }
        if ($row['modname'] !== 'none' && !$row['hidden'] && !in_array('disabled_module', $row['flags'], true)) {
            $labels[] = get_string($row['stealth'] ? 'assessment_stealth' : 'assessment_visible', 'local_mulima_analytics');
        }
        if ($row['restricted']) {
            $labels[] = get_string('assessment_restricted', 'local_mulima_analytics');
        }
        if ($row['grading']['submitted'] > 0) {
            $labels[] = get_string('assessment_grading_summary', 'local_mulima_analytics', (object)[
                'corrected' => $row['grading']['corrected'], 'submitted' => $row['grading']['submitted'],
                'pending' => $row['grading']['pending'], 'percent' => $row['grading']['percent'],
                'unit' => get_string('assessment_unit_' . $row['grading']['unit'], 'local_mulima_analytics')]);
        }
        return implode('; ', $labels);
    }

    /**
     * Returns a localised string of the plugin.
     *
     * @param string $text
     * @return string
     */
    private static function text(string $text): string {
        return trim(html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8'));
    }

    /**
     * Formats a timestamp for the report.
     *
     * @param int $timestamp
     * @return string
     */
    private static function date(int $timestamp): string {
        return $timestamp > 0 ? userdate($timestamp, get_string('strftimedatetimeshort', 'langconfig')) : '';
    }
}
