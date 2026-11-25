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
 * Bounded, resumable access aggregation. Core logs remain owned by Moodle.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Bounded, resumable aggregation of the standard log into the activity access index.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access_index {
    /**
     * The single state record of the index, or false before the first run.
     *
     * The table holds one row. It is read by order instead of by a fixed ID because the
     * first ID depends on the database sequence.
     *
     * @return \stdClass|false
     */
    private static function state() {
        global $DB;
        $rows = $DB->get_records('local_mulima_analytics_state', null, 'id ASC', '*', 0, 1);
        return $rows ? reset($rows) : false;
    }

    /**
     * Public processing state; never scans logs in a web request.
     */
    public static function status(): array {
        global $DB;
        $s = self::state();
        $ready = $s && $s->activegen > 0;
        $busy = !$ready || $s->workgen > 0 || $s->cursorid < $s->targetid;
        $percent = $s && $s->targetid ? min(99, (int)(100 * $s->cursorid / $s->targetid)) : 0;
        $key = !$ready ? 'index_building' : ($busy ? 'index_updating' : 'index_ready');
        if ($ready && !$busy && time() - $s->published > 600) {
            $key = 'index_stale';
        }
        $a = (object)['progress' => $percent, 'date' => $ready ? userdate($s->published) : ''];
        return ['ready' => (bool)$ready, 'busy' => (bool)$busy,
            'generation' => $ready ? (int)$s->activegen : 0,
            'updated' => $ready ? (int)$s->published : 0,
            'message' => get_string($key, 'local_mulima_analytics', $a)];
    }

    /**
     * Require a published generation before returning report data.
     */
    public static function require_generation(): int {
        $state = self::status();
        if (!$state['ready']) {
            throw new \moodle_exception('index_not_ready', 'local_mulima_analytics');
        }
        return $state['generation'];
    }

    /**
     * Privacy cutoff also covers retained logs when their reader is disabled.
     */
    private static function privacy_horizon(): int {
        global $DB;
        $rows = $DB->get_records_sql('SELECT id FROM {logstore_standard_log} ORDER BY id DESC', [], 0, 1);
        return $rows ? (int)reset($rows)->id : 0;
    }

    /**
     * Highest ID available from the enabled standard log reader.
     */
    private static function reader_horizon(\logstore_standard\log\store $reader): int {
        $events = $reader->get_events_select('id > :minimum', ['minimum' => 0], 'id DESC', 0, 1);
        return (int)array_key_first($events);
    }

    /**
     * Process at most ten batches of 500 source rows per cron invocation.
     */
    public static function run(int $maxbatches = 10): void {
        global $DB;
        $reader = null;
        foreach (get_log_manager()->get_readers() as $candidate) {
            if ($candidate instanceof \logstore_standard\log\store) {
                $reader = $candidate;
                break;
            }
        }
        // Keep published results and checkpoints intact while logging is disabled.
        if (!$reader) {
            return;
        }
        $lock = \core\lock\lock_config::get_lock_factory('local_mulima_analytics')->get_lock('access_index', 0);
        if (!$lock) {
            return;
        }
        try {
            $s = self::state();
            if (!$s) {
                $s = (object)['activegen' => 0, 'workgen' => 0, 'cursorid' => 0, 'targetid' => 0,
                    'published' => 0, 'lastfull' => 0, 'started' => 0];
                $s->id = $DB->insert_record('local_mulima_analytics_state', $s);
            }
            if (!$s->workgen && (!$s->activegen || time() - $s->lastfull >= DAYSECS)) {
                // Retire old generations in bounded chunks, without touching current results.
                $old = $DB->get_records_select(
                    'local_mulima_analytics_views',
                    'generation <> :g',
                    ['g' => $s->activegen],
                    'id',
                    'id',
                    0,
                    500
                );
                if ($old) {
                    $DB->delete_records_list('local_mulima_analytics_views', 'id', array_keys($old));
                }
                if (count($old) === 500) {
                    return;
                }
                $s->workgen = $s->activegen + 1;
                $s->cursorid = 0;
                $s->targetid = self::reader_horizon($reader);
                $s->started = time();
                $DB->update_record('local_mulima_analytics_state', $s);
            } else if ($s->cursorid >= $s->targetid) {
                $s->targetid = self::reader_horizon($reader);
                $DB->update_record('local_mulima_analytics_state', $s);
            }
            $deadline = microtime(true) + 20;
            for ($batch = 0; $batch < min(10, $maxbatches) && microtime(true) < $deadline; $batch++) {
                // Read all actions by ID. Filtering viewed first could scan an unbounded gap.
                $events = $reader->get_events_select(
                    'id > :cursor AND id <= :target',
                    ['cursor' => $s->cursorid, 'target' => $s->targetid],
                    'id ASC',
                    0,
                    500
                );
                $rows = [];
                foreach ($events as $id => $event) {
                    if ($event) {
                        $rows[] = (object)(['id' => (int)$id] + $event->get_data());
                    }
                }
                $ids = [0];
                foreach ($rows as $r) {
                    $ids[] = (int)$r->userid;
                }
                $erased = $DB->get_records_list('local_mulima_analytics_erase', 'userid', array_unique($ids));
                $cutoffs = [];
                foreach ($erased as $e) {
                    $cutoffs[$e->userid] = $e->cutoff;
                }
                $groups = [];
                foreach ($rows as $r) {
                    $s->cursorid = (int)$r->id;
                    if (
                        $r->contextlevel != 70 || $r->action !== 'viewed' ||
                            $r->id <= max($cutoffs[0] ?? 0, $cutoffs[$r->userid] ?? 0)
                    ) {
                        continue;
                    }
                    $key = $r->courseid . ':' . (int)$r->contextinstanceid . ':' . $r->userid;
                    if (!isset($groups[$key])) {
                        $groups[$key] = (object)['generation' => $s->workgen ?: $s->activegen,
                            'courseid' => (int)$r->courseid, 'cmid' => (int)$r->contextinstanceid,
                            'userid' => (int)$r->userid, 'views' => 0,
                            'firstaccess' => (int)$r->timecreated, 'lastaccess' => (int)$r->timecreated];
                    }
                    $g = $groups[$key];
                    $g->views++;
                    $g->firstaccess = min($g->firstaccess, $r->timecreated);
                    $g->lastaccess = max($g->lastaccess, $r->timecreated);
                }
                if ($events) {
                    $s->cursorid = (int)array_key_last($events);
                }
                if (count($events) < 500) {
                    $s->cursorid = $s->targetid;
                }
                $tx = $DB->start_delegated_transaction();
                foreach ($groups as $g) {
                    $old = $DB->get_record(
                        'local_mulima_analytics_views',
                        ['generation' => $g->generation, 'courseid' => $g->courseid, 'cmid' => $g->cmid, 'userid' => $g->userid]
                    );
                    if ($old) {
                        $g->id = $old->id;
                        $g->views += $old->views;
                        $g->firstaccess = min($g->firstaccess, $old->firstaccess);
                        $g->lastaccess = max($g->lastaccess, $old->lastaccess);
                        $DB->update_record('local_mulima_analytics_views', $g);
                    } else {
                        $DB->insert_record('local_mulima_analytics_views', $g);
                    }
                }
                if ($s->cursorid >= $s->targetid) {
                    if ($s->workgen) {
                        $s->activegen = $s->workgen;
                        $s->workgen = 0;
                        $s->lastfull = time();
                    }
                    $s->published = time();
                }
                $DB->update_record('local_mulima_analytics_state', $s);
                $tx->allow_commit();
                unset($tx);
                if ($s->cursorid >= $s->targetid) {
                    break;
                }
            }
        } catch (\Throwable $error) {
            if (isset($tx)) {
                $tx->rollback($error);
            }
            throw $error;
        } finally {
            $lock->release();
        }
    }

    /**
     * Erase derived data and prevent its restoration from existing source logs.
     */
    public static function erase(?array $userids = null): void {
        global $DB;
        $lock = \core\lock\lock_config::get_lock_factory('local_mulima_analytics')->get_lock('access_index', 10);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            $s = self::state();
            $cutoff = $DB->get_manager()->table_exists('logstore_standard_log') ? self::privacy_horizon() : 0;
            $cutoff = max($cutoff, $s ? $s->targetid : 0);
            $tx = $DB->start_delegated_transaction();
            if ($userids === null) {
                $DB->delete_records('local_mulima_analytics_views');
                $DB->delete_records('local_mulima_analytics_erase');
                $userids = [0];
            } else if ($userids) {
                $DB->delete_records_list('local_mulima_analytics_views', 'userid', $userids);
            }
            foreach ($userids as $userid) {
                $record = $DB->get_record('local_mulima_analytics_erase', ['userid' => $userid]);
                if ($record) {
                    $record->cutoff = max($cutoff, $record->cutoff);
                    $DB->update_record('local_mulima_analytics_erase', $record);
                } else {
                    $DB->insert_record('local_mulima_analytics_erase', (object)['userid' => $userid, 'cutoff' => $cutoff]);
                }
            }
            $tx->allow_commit();
                unset($tx);
        } catch (\Throwable $error) {
            if (isset($tx)) {
                $tx->rollback($error);
            }
            throw $error;
        } finally {
            $lock->release();
        }
    }
}
