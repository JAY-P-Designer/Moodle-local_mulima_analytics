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
 * Registers playback measurement on Page activities with one Streamable video.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();
/**
 * Playback measurement of Streamable videos in Page activities.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class playback {
    /**
     * Playback seconds that can be accepted, limited by the elapsed server time.
     *
     * @param int $previous
     * @param int $reported
     * @param int $created
     * @param int $now
     * @return int
     */
    public static function accepted(int $previous, int $reported, int $created, int $now): int {
        return max($previous, min($reported, max(0, $now - $created) + 15));
    }
    /**
     * Total playback seconds per Page activity.
     *
     * @param int $cmid
     * @return array
     */
    public static function totals(int $cmid): array {
        global $DB;
        return $DB->get_records_sql("SELECT userid, SUM(seconds) AS seconds FROM {local_mulima_analytics_video}
            WHERE cmid = :cmid GROUP BY userid", ['cmid' => $cmid]);
    }
    /**
     * Formats a number of seconds for display.
     *
     * @param mixed $seconds
     * @return string
     */
    public static function display($seconds): string {
        if ($seconds === null) {
            return get_string('playback_missing', 'local_mulima_analytics');
        }
        return sprintf('%02d:%02d:%02d', floor($seconds / 3600), floor($seconds / 60) % 60, $seconds % 60);
    }
    /**
     * Registers the playback listener on a supported Page activity.
     *
     * @return void
     */
    public static function boot(): void {
        global $PAGE, $DB, $CFG;
        static $started = false;
        if (
            $started || !isloggedin() || isguestuser() ||
                !$PAGE->cm || $PAGE->cm->modname !== 'page' ||
                !$PAGE->url->compare(new \moodle_url('/mod/page/view.php'), URL_MATCH_BASE)
        ) {
            return;
        }
        $cm = $PAGE->cm;
        $context = \context_module::instance($cm->id);
        if (!has_capability('mod/page:view', $context)) {
            return;
        }
        $content = $DB->get_field('page', 'content', ['id' => $cm->instance]);
        $videos = video_probe::iframes((string)$content);
        if (count($videos) !== 1) {
            return;
        }
        $started = true;
        $labels = [];
        foreach (['waiting', 'playing', 'saved', 'error', 'blocked', 'missing', 'idle'] as $key) {
            $labels[$key] = get_string('playback_status_' . $key, 'local_mulima_analytics');
        }
        $PAGE->requires->js_call_amd('local_mulima_analytics/playback', 'init', [[
            'labels' => $labels, 'blocked' => \core\session\manager::is_loggedinas(),
            'cmid' => (int)$cm->id, 'videoid' => $videos[0]['id'], 'sesskey' => sesskey(),
        ]]);
    }
}
