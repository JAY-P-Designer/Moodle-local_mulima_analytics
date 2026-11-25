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
 * Read-only manager diagnostic for one Streamable video per Moodle Page.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
\local_mulima_analytics\local\access::require_report('accesses');
$input = optional_param('page', '', PARAM_RAW_TRIMMED);
$video = null;
$error = '';
$resource = null;
$cm = null;
if ($input !== '') {
    $cmid = \local_mulima_analytics\local\video_probe::page_id($input, $CFG->wwwroot);
    if (!$cmid) {
        $error = get_string('video_probe_invalid', 'local_mulima_analytics');
    } else {
        $cm = get_coursemodule_from_id('page', $cmid, 0, false, MUST_EXIST);
        $course = get_course($cm->course);
        require_login($course, false, $cm);
        require_capability('mod/page:view', context_module::instance($cm->id));
        $resource = $DB->get_record('page', ['id' => $cm->instance, 'course' => $course->id], '*', MUST_EXIST);
        try {
            $video = \local_mulima_analytics\local\video_probe::iframe($resource->content);
        } catch (moodle_exception $exception) {
            $error = $exception->getMessage();
        }
    }
}
\local_mulima_analytics\local\page::setup('video_diagnostic.php', get_string('video_probe_title', 'local_mulima_analytics'));
$back = new moodle_url('/local/mulima_analytics/acessos.php');
$formurl = new moodle_url('/local/mulima_analytics/video_diagnostic.php');
if ($video) {
    $labels = [];
    foreach (
        ['waiting', 'timeout', 'ready', 'signals', 'copied', 'copy_failed', 'report', 'events', 'position',
            'duration', 'pageid', 'advertised', 'observed', 'visibility', 'visible', 'hidden', 'no_storage', 'error'] as $key
    ) {
        $labels[$key] = get_string('video_probe_' . $key, 'local_mulima_analytics');
    }
    $PAGE->requires->js_call_amd('local_mulima_analytics/video_diagnostic', 'init', [[
        'src' => $video['src'], 'video' => $video['id'], 'cmid' => (int)$cm->id,
        'labels' => $labels, 'release' => \core_plugin_manager::instance()->get_plugin_info('local_mulima_analytics')->release,
        'product' => get_string('pluginname', 'local_mulima_analytics'),
    ]]);
}
echo $OUTPUT->header();
echo \local_mulima_analytics\output\layout::start('acessos', get_string('video_probe_title', 'local_mulima_analytics'), get_string('video_probe_intro', 'local_mulima_analytics'));
echo $OUTPUT->render_from_template('local_mulima_analytics/video_diagnostic', [
    'backurl' => $back->out(false),
    'formurl' => $formurl->out(false),
    'input' => $input,
    'error' => $error,
    'hasvideo' => (bool)$video,
    'pagename' => $resource ? format_string($resource->name) : '',
]);
echo \local_mulima_analytics\output\layout::end();
echo $OUTPUT->footer();
