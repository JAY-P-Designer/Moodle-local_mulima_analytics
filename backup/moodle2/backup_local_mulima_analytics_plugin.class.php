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
 * Backup of playback statistics stored for Page activities.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Adds the per-user playback sessions of a course module to activity backups.
 *
 * The rows are user data, so they are only included when the backup includes
 * user information. The activity access index (local_mulima_analytics_views)
 * is rebuilt from the standard logs and is intentionally not backed up.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_local_mulima_analytics_plugin extends backup_local_plugin {
    /**
     * Defines the structure attached to each course module.
     *
     * @return backup_plugin_element
     */
    protected function define_module_plugin_structure() {
        $plugin = $this->get_plugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($wrapper);

        $sessions = new backup_nested_element('playback_sessions');
        $session = new backup_nested_element('playback_session', ['id'], [
            'userid', 'videoid', 'token', 'seconds', 'timecreated', 'timemodified',
        ]);
        $wrapper->add_child($sessions);
        $sessions->add_child($session);

        if ($this->get_setting_value('userinfo')) {
            $session->set_source_table('local_mulima_analytics_video', ['cmid' => backup::VAR_MODID]);
        }
        $session->annotate_ids('user', 'userid');

        return $plugin;
    }
}
