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
 * Restore of playback statistics stored for Page activities.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Restores per-user playback sessions and remaps them to the new course module and users.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_local_mulima_analytics_plugin extends restore_local_plugin {
    /**
     * Declares the paths handled at course module level.
     *
     * @return restore_path_element[]
     */
    protected function define_module_plugin_structure() {
        if (!$this->get_setting_value('userinfo')) {
            return [];
        }
        return [
            new restore_path_element(
                'local_mulima_analytics_playback_session',
                $this->get_pathfor('/playback_sessions/playback_session')
            ),
        ];
    }

    /**
     * Restores one playback session row.
     *
     * @param array|stdClass $data Backed up row.
     */
    public function process_local_mulima_analytics_playback_session($data) {
        global $DB;

        $data = (object)$data;
        $userid = $this->get_mappingid('user', $data->userid);
        $cmid = (int)$this->task->get_moduleid();
        if (!$userid || !$cmid) {
            return;
        }
        // A restore into the same module (e.g. merge into an existing course) must not
        // duplicate a session that is already present.
        if (
            $DB->record_exists(
                'local_mulima_analytics_video',
                ['userid' => $userid, 'cmid' => $cmid, 'token' => $data->token]
            )
        ) {
            return;
        }
        $record = (object)[
            'userid' => $userid,
            'cmid' => $cmid,
            'videoid' => (string)$data->videoid,
            'token' => (string)$data->token,
            'seconds' => (int)$data->seconds,
            'timecreated' => (int)$data->timecreated,
            'timemodified' => (int)$data->timemodified,
        ];
        $DB->insert_record('local_mulima_analytics_video', $record);
    }
}
