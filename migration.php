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
 * Site administrator's preview and transfer of the previous report settings.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
admin_externalpage_setup('local_mulima_analytics_migration');
require_capability('moodle/site:config', context_system::instance());

$url = new moodle_url('/local/mulima_analytics/migration.php');
$settingsurl = new moodle_url('/local/mulima_analytics/presenca_config.php');
$PAGE->set_heading(get_string('pluginname', 'local_mulima_analytics'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    \local_mulima_analytics\local\legacy_migration::migrate();
    redirect(
        $url,
        get_string('migration_success', 'local_mulima_analytics'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}
$summary = \local_mulima_analytics\local\legacy_migration::summary();
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('migration_title', 'local_mulima_analytics'));
$counts = [];
foreach ($summary['counts'] as $key => $count) {
    $counts[] = ['label' => get_string('migration_' . $key, 'local_mulima_analytics'), 'count' => (int)$count];
}
echo $OUTPUT->render_from_template('local_mulima_analytics/migration', [
    'unavailable' => $summary['status'] === 'unavailable',
    'help' => get_string(
        $summary['status'] === 'completed' ? 'migration_complete_help' : 'migration_help',
        'local_mulima_analytics'
    ),
    'hascounts' => !empty($counts),
    'counts' => $counts,
    'ready' => $summary['status'] === 'ready',
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
    'backurl' => $settingsurl->out(false),
]);
echo $OUTPUT->footer();
