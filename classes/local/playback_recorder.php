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
 * Validates and stores playback time reported by the browser.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();
/**
 * Stores cumulative playback for the authenticated user only.
 */
final class playback_recorder {
    /**
     * Validates and stores the playback time reported by the browser.
     *
     * @param int $cmid
     * @param string $token
     * @param string $videoid
     * @param int $seconds
     * @return array
     */
    public static function record(int $cmid, string $token, string $videoid, int $seconds): array {
        global $DB, $USER;
        require_login();
        if (isguestuser() || \core\session\manager::is_loggedinas()) {
            throw new \moodle_exception('nopermissions', 'error', '', 'record playback');
        }
        if (strlen($token) !== 32 || $seconds < 0 || $seconds > 86400) {
            throw new \invalid_parameter_exception('Invalid session');
        }
        $cm = get_coursemodule_from_id('page', $cmid, 0, false, MUST_EXIST);
        require_login($cm->course, false, $cm);
        require_capability('mod/page:view', \context_module::instance($cmid));
        $content = $DB->get_field('page', 'content', ['id' => $cm->instance], MUST_EXIST);
        $videos = \local_mulima_analytics\local\video_probe::iframes($content);
        if (count($videos) !== 1 || $videos[0]['id'] !== $videoid) {
            throw new \invalid_parameter_exception('Video changed');
        }
        // The service keeps the user session locked to serialise heartbeats; cumulative values make retries idempotent.
        $key = ['userid' => $USER->id, 'cmid' => $cmid, 'token' => $token];
        $row = $DB->get_record('local_mulima_analytics_video', $key);
        $now = time();
        if (!$row) {
              $row = (object)($key + ['videoid' => $videoid, 'seconds' => 0, 'timecreated' => $now, 'timemodified' => $now]);
              $row->id = $DB->insert_record('local_mulima_analytics_video', $row);
        }
        if ($row->videoid !== $videoid) {
            throw new \invalid_parameter_exception('Session video mismatch');
        }
        // Reported playback cannot exceed elapsed server time (15s allowance for first batch).
        $accepted = \local_mulima_analytics\local\playback::accepted((int)$row->seconds, $seconds, (int)$row->timecreated, $now);
        if ($accepted > $row->seconds) {
            $row->seconds = $accepted;
            $row->timemodified = $now;
            $DB->update_record('local_mulima_analytics_video', $row);
        }

        return ['ok' => true, 'seconds' => $accepted];
    }
}
