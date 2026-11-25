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
 * Report permission settings.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_login();
require_capability('moodle/site:config', context_system::instance());

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/mulima_analytics/permissoes.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('title_permissoes', 'local_mulima_analytics'));
$PAGE->set_heading(''); // own back-link + card layout rendered below

$sk  = sesskey();
$reporturl   = (new moodle_url('/local/mulima_analytics/index.php'))->out(false);
$configurl   = (new moodle_url('/local/mulima_analytics/presenca_config.php'))->out(false);
$permissionsurl = (new moodle_url('/local/mulima_analytics/permissoes.php'))->out(false);
// admin/search.php is stable across every Moodle version/theme - safer than
// guessing a theme settings section id, which changed in Moodle 4.4.
$searchurl = (new moodle_url('/admin/search.php', ['query' => 'custommenuitems']))->out(false);

$settingslang = [
    'protected'   => get_string('qap_role_protected', 'local_mulima_analytics'),
    'sempre'      => get_string('sempre', 'local_mulima_analytics'),
    'granted'     => get_string('qap_access_granted', 'local_mulima_analytics'),
    'removed'     => get_string('qap_access_removed', 'local_mulima_analytics'),
    'updated'     => get_string('qap_name_updated', 'local_mulima_analytics'),
    'menuadded'   => get_string('qap_menu_added', 'local_mulima_analytics'),
    'linecopied'  => get_string('qap_line_copied', 'local_mulima_analytics'),
    'menu_add'    => get_string('qap_menu_add', 'local_mulima_analytics'),
    'menu_update' => get_string('qap_menu_update', 'local_mulima_analytics'),
    'menu_inmenu' => get_string('qap_menu_inmenu', 'local_mulima_analytics'),
    'menu_notinmenu' => get_string('qap_menu_notinmenu', 'local_mulima_analytics'),
    'roles_none'  => get_string('qap_roles_none', 'local_mulima_analytics'),
    'invalid_response' => get_string('invalid_response', 'local_mulima_analytics'),
];
$settingslang['copy_prompt'] = get_string('settings_copy_prompt', 'local_mulima_analytics');
$PAGE->requires->js_call_amd('local_mulima_analytics/settings_report', 'init', [[ 'lang' => $settingslang ]]);
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_mulima_analytics/permission_settings', [
    'cfg_eyebrow' => get_string('cfg_eyebrow', 'local_mulima_analytics'),
    'cfg_page_title' => get_string('cfg_page_title', 'local_mulima_analytics'),
    'cfg_permissions_subtitle' => get_string('cfg_permissions_subtitle', 'local_mulima_analytics'),
    'cfg_tab_general' => get_string('cfg_tab_general', 'local_mulima_analytics'),
    'cfg_tab_lists' => get_string('cfg_tab_lists', 'local_mulima_analytics'),
    'cfg_tab_permissions' => get_string('cfg_tab_permissions', 'local_mulima_analytics'),
    'pluginname' => get_string('pluginname', 'local_mulima_analytics'),
    'qap_generating' => get_string('qap_generating', 'local_mulima_analytics'),
    'qap_menu_add' => get_string('qap_menu_add', 'local_mulima_analytics'),
    'qap_menu_copy' => get_string('qap_menu_copy', 'local_mulima_analytics'),
    'qap_menu_desc' => get_string('qap_menu_desc', 'local_mulima_analytics'),
    'qap_menu_name' => get_string('qap_menu_name', 'local_mulima_analytics'),
    'qap_menu_title' => get_string('qap_menu_title', 'local_mulima_analytics'),
    'qap_roles_loading' => get_string('qap_roles_loading', 'local_mulima_analytics'),
    'qap_roles_title' => get_string('qap_roles_title', 'local_mulima_analytics'),
    'qap_verifying' => get_string('qap_verifying', 'local_mulima_analytics'),
    'config_url' => $configurl,
    'permissions_url' => $permissionsurl,
    'report_url' => $reporturl,
    'menuhint' => get_string(
        'qap_menu_hint',
        'local_mulima_analytics',
        '<a href="' . $searchurl . '" target="_blank">' . s(get_string('qap_menu_hint_link', 'local_mulima_analytics')) . '</a>',
    ),
]);
echo $OUTPUT->footer();
