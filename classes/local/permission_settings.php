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
 * Report permission and custom menu settings.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();
/**
 * Administrator-only permission and navigation settings operations.
 */
final class permission_settings {
    /**
     * Decodes the label of the custom menu entry.
     *
     * @param mixed $raw
     */
    private static function decode_menu($raw) {
        if ($raw === '' || $raw === null) {
            return '';
        }
        $decoded = base64_decode($raw, true);
        if ($decoded === false) {
            return '';
        }
        // Reject anything that isn't valid UTF-8 rather than silently mangling it.
        return mb_check_encoding($decoded, 'UTF-8') ? $decoded : '';
    }
    /**
     * Current role permissions and custom menu state.
     *
     * @return array
     */
    public static function state(): array {
        global $DB;

        $sysctx = \context_system::instance();
        $managerroleids = $DB->get_records_menu('role', ['archetype' => 'manager'], '', 'id,id');
        $permissions = $DB->get_records_sql("SELECT roleid,permission FROM {role_capabilities}
            WHERE contextid=:contextid AND capability=:capability", ['contextid' => $sysctx->id, 'capability' => 'local/mulima_analytics:view']);
        $roles = [];
        foreach (get_all_roles() as $role) {
            $ismanager = isset($managerroleids[(int)$role->id]);
            $perm = $permissions[$role->id]->permission ?? 0;
            $roles[] = [
                'id'      => (int)$role->id,
                'name'    => role_get_name($role, $sysctx, ROLENAME_ORIGINALANDSHORT),
                'manager' => $ismanager,
                'allowed' => $ismanager || (int)$perm === CAP_ALLOW,
            ];
        }
        usort($roles, function ($a, $b) {
            return strcmp($a['name'], $b['name']);
        });

        $navlabel = get_config('local_mulima_analytics', 'navlabel');
        $label    = trim((string)($navlabel === false ? '' : $navlabel));
        if ($label === '') {
            $label = get_string('pluginname', 'local_mulima_analytics');
        }

        $reporturl = (new \moodle_url('/local/mulima_analytics/index.php'))->out_as_local_url(false);
        $menuline  = $label . '|' . $reporturl;

        // Is our line already present in the site's custom menu?
        $custommenu = (string)(get_config(null, 'custommenuitems') ?: '');
        $inmenu = strpos($custommenu, $reporturl) !== false;

        return ['ok' => true, 'roles' => $roles,
            'navlabel' => base64_encode($label),
            'menuline' => $menuline,
            'inmenu'   => $inmenu,
        ];
    }
    /**
     * Grants or removes report access for one role.
     *
     * @param int $roleid
     * @param bool $on
     * @return array
     */
    public static function toggle_role(int $roleid, bool $on): array {
        global $DB;

        if ($roleid < 1 || !$DB->record_exists('role', ['id' => $roleid])) {
            throw new \invalid_parameter_exception('Invalid role');
        }

        $managerroleids = $DB->get_records_menu('role', ['archetype' => 'manager'], '', 'id,id');
        if (isset($managerroleids[$roleid])) {
            return ['ok' => true, 'allowed' => true, 'protected' => true];
        }

        $sysctx = \context_system::instance();
        if ($on) {
            assign_capability('local/mulima_analytics:view', CAP_ALLOW, $roleid, $sysctx->id, true);
            foreach (\local_mulima_analytics\local\access::grantable_capabilities() as $capability) {
                assign_capability($capability, CAP_ALLOW, $roleid, $sysctx->id, true);
            }
        } else {
            unassign_capability('local/mulima_analytics:view', $roleid, $sysctx->id);
            foreach (\local_mulima_analytics\local\access::grantable_capabilities() as $capability) {
                unassign_capability($capability, $roleid, $sysctx->id);
            }
        }

        // Keep the admin_setting_configmulticheckbox in sync so the full
        // settings page shows the same state if opened afterwards.
        $selected = [];
        foreach (
            $DB->get_records_sql(
                "SELECT DISTINCT roleid FROM {role_capabilities}
             WHERE contextid = :ctx AND capability = :cap AND permission = :allow",
                ['ctx' => $sysctx->id, 'cap' => 'local/mulima_analytics:view', 'allow' => CAP_ALLOW]
            ) as $r
        ) {
            if (!isset($managerroleids[(int)$r->roleid])) {
                $selected[] = (int)$r->roleid;
            }
        }
        set_config('allowedroles', implode(',', $selected), 'local_mulima_analytics');

        accesslib_clear_all_caches(false);
        return ['ok' => true, 'allowed' => (bool)$on];
    }
    /**
     * Saves the label used for the report link.
     *
     * @param string $navlabelraw
     * @return array
     */
    public static function set_nav(string $navlabelraw): array {
        global $DB;

        $navlabel = self::decode_menu($navlabelraw);
        set_config('navlabel', trim($navlabel), 'local_mulima_analytics');

        $label = trim($navlabel) !== '' ? trim($navlabel) : get_string('pluginname', 'local_mulima_analytics');
        $menuline = $label . '|' . (new \moodle_url('/local/mulima_analytics/index.php'))->out_as_local_url(false);
        return ['ok' => true, 'menuline' => $menuline];
    }
    /**
     * Adds or updates the report link in the site custom menu.
     *
     * @param string $navlabelraw
     * @return array
     */
    public static function add_to_menu(string $navlabelraw): array {
        global $DB;

        $label = self::decode_menu($navlabelraw);
        if ($label === '') {
            $label = get_string('pluginname', 'local_mulima_analytics');
        }

        $reporturl = (new \moodle_url('/local/mulima_analytics/index.php'))->out_as_local_url(false);
        $newline   = $label . '|' . $reporturl;

        $current = (string)(get_config(null, 'custommenuitems') ?: '');
        $lines = $current === '' ? [] : preg_split('/\r\n|\r|\n/', $current);

        // Remove any previous entry we added (by URL match), then append the
        // fresh one - keeps this idempotent across repeated clicks / label
        // changes instead of accumulating duplicates.
        $lines = array_values(array_filter($lines, function ($l) use ($reporturl) {
            return trim($l) !== '' && strpos($l, $reporturl) === false;
        }));
        $lines[] = $newline;

        set_config('custommenuitems', implode("\n", $lines));

        // Custom menu output is cached with the rest of the theme output.
        if (function_exists('theme_reset_all_caches')) {
            theme_reset_all_caches();
        } else {
            \cache_helper::purge_by_definition('core', 'plugin_manager');
        }

        return ['ok' => true];
    }
    /**
     * Removes the report link from the site custom menu.
     *
     * @return array
     */
    public static function remove_from_menu(): array {
        global $DB;

        $reporturl = (new \moodle_url('/local/mulima_analytics/index.php'))->out_as_local_url(false);
        $current = (string)(get_config(null, 'custommenuitems') ?: '');
        $lines = $current === '' ? [] : preg_split('/\r\n|\r|\n/', $current);
        $lines = array_values(array_filter($lines, function ($l) use ($reporturl) {
            return trim($l) !== '' && strpos($l, $reporturl) === false;
        }));
        set_config('custommenuitems', implode("\n", $lines));
        if (function_exists('theme_reset_all_caches')) {
            theme_reset_all_caches();
        }
        return ['ok' => true];
    }
}
