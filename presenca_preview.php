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
 * Attendance list preview.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
\local_mulima_analytics\local\access::require_report('attendance');
$PAGE->set_context(context_system::instance());
require_sesskey();

$epoch   = required_param('epoch', PARAM_ALPHA);
$scope   = required_param('scope', PARAM_ALPHA);
$catid  = optional_param('cat', 0, PARAM_INT);
$courseid = optional_param('course', 0, PARAM_INT);
$groupid  = optional_param('group', 0, PARAM_INT);
$splitclasses = optional_param('splitclasses', true, PARAM_BOOL);

$cfginst = \local_mulima_analytics\local\attendance_config::get('institution_name') ?: 'INSTITUTO SUPERIOR DE TRANSPORTES E COMUNICACOES';
$cfgshort = \local_mulima_analytics\local\attendance_config::get('institution_short') ?: 'ISUTC';
$exampointstext = (string)\local_mulima_analytics\local\attendance_config::exam_maximum();
$cfgfooternote = \local_mulima_analytics\local\attendance_config::get('footer_note') ?: '';
$cfgshowcode = (int)(\local_mulima_analytics\local\attendance_config::get('show_code') ?? 1);
$cfgshownota = (int)(\local_mulima_analytics\local\attendance_config::get('show_nota') ?? 1);
$cfgshowsign = (int)(\local_mulima_analytics\local\attendance_config::get('show_signature') ?? 1);
$cfgshowemail = (int)(\local_mulima_analytics\local\attendance_config::get('show_email') ?? 0);
$cfgshowobs = (int)(\local_mulima_analytics\local\attendance_config::get('show_obs') ?? 1);
$cfgshowdiscipline = (int)(\local_mulima_analytics\local\attendance_config::get('show_discipline') ?? 1);
$cfgshowperiod = (int)(\local_mulima_analytics\local\attendance_config::get('show_period') ?? 1);
$cfgshowteacher = (int)(\local_mulima_analytics\local\attendance_config::get('show_teacher') ?? 1);
$cfgshowcount = (int)(\local_mulima_analytics\local\attendance_config::get('show_count') ?? 1);
$cfgshowgroup = (int)(\local_mulima_analytics\local\attendance_config::get('show_group') ?? 1);
$cfgshowdate = (int)(\local_mulima_analytics\local\attendance_config::get('show_date') ?? 1);

$epochlabels = [
    'normal' => get_string('exame_normal', 'local_mulima_analytics'),
    'recorrencia' => get_string('exame_recorrencia', 'local_mulima_analytics'),
    'especial' => get_string('exame_especial', 'local_mulima_analytics'),
];
$epochlabel = $epochlabels[$epoch] ?? get_string('exame', 'local_mulima_analytics');

$teacherrid = (int)($DB->get_field('role', 'id', ['shortname' => 'editingteacher']) ?: 3);
$logourl = '';
$fs = get_file_storage();
$logofiles = $fs->get_area_files(
    context_system::instance()->id,
    'local_mulima_analytics',
    'logo_pdf',
    0,
    'id DESC',
    false
);
if ($logofiles) {
    $logofile = reset($logofiles);
    $logourl = moodle_url::make_pluginfile_url(
        $logofile->get_contextid(),
        $logofile->get_component(),
        $logofile->get_filearea(),
        $logofile->get_itemid(),
        $logofile->get_filepath(),
        $logofile->get_filename()
    )->out(false);
}

$groupname = '';
if ($groupid > 0) {
    $grp = $DB->get_record('groups', ['id' => $groupid], 'name');
    if ($grp) {
        $groupname = $grp->name;
    }
}

// Get courses (same logic as export.php).
$courses = [];
if (($scope === 'course' || $scope === 'group') && $courseid > 0) {
    $co = $DB->get_record('course', ['id' => $courseid, 'visible' => 1], 'id,fullname,shortname,category');
    if ($co) {
        $courses = [$co];
    }
} else if ($scope === 'category' && $catid > 0) {
    $expanded = [$catid];
    $subs = $DB->get_fieldset_select('course_categories', 'id', "path LIKE :p", ['p' => '%/' . $catid . '/%']);
    $expanded = array_unique(array_map('intval', array_merge($expanded, $subs)));
    [$insql, $inparams] = $DB->get_in_or_equal($expanded, SQL_PARAMS_NAMED, 'ec');
    $courses = $DB->get_records_select(
        'course',
        "category $insql AND id <> :s AND visible = 1",
        array_merge($inparams, ['s' => SITEID]),
        'fullname',
        'id,fullname,shortname,category'
    );
}

// Build the lists with grouped queries for every selected course.
$alldata = \local_mulima_analytics\local\attendance_lists::build(
    array_values($courses),
    $scope,
    $groupid,
    $groupname,
    $epoch,
    (bool)$splitclasses,
    (bool)$cfgshowteacher,
    $teacherrid
);

if (empty($alldata)) {
    redirect(new moodle_url('/local/mulima_analytics/presenca.php'), get_string('no_students_found', 'local_mulima_analytics'));
}
$lists = [];
foreach (array_values($alldata) as $index => $d) {
    $rows = [];
    $number = 0;
    foreach ($d['students'] as $st) {
        $rows[] = [
            'number' => ++$number,
            'code' => !empty($st->idnumber) ? $st->idnumber : $st->username,
            'name' => $st->firstname . ' ' . $st->lastname,
            'email' => $st->email,
        ];
    }
    // The last three students stay on the same printed page as the signature block.
    $tailstart = max(0, count($rows) - 3);
    $lists[] = [
        'period' => $d['ano'],
        'group' => $d['group'] ?? '',
        'course' => format_string($d['course']->fullname),
        'teachers' => $d['teachers'] ? implode(', ', $d['teachers'])
            : get_string('attendance_no_assigned_teacher', 'local_mulima_analytics'),
        'count' => get_string('lp_inscritos_n', 'local_mulima_analytics', count($d['students'])),
        'pagenumber' => get_string('page_number', 'local_mulima_analytics', $index + 1),
        'rows' => array_slice($rows, 0, $tailstart),
        'endrows' => array_slice($rows, $tailstart),
    ];
}

$PAGE->set_url(new moodle_url('/local/mulima_analytics/presenca_preview.php'));
$PAGE->set_pagelayout('embedded');
$PAGE->set_title(get_string('title_presenca', 'local_mulima_analytics') . ' - ' . $epochlabel);
$PAGE->requires->css(new moodle_url('/local/mulima_analytics/attendance-preview.css'));
$PAGE->requires->js_call_amd('local_mulima_analytics/attendance_preview', 'init');

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_mulima_analytics/attendance_preview', [
    'summary' => $epochlabel . ' - ' . get_string('listas_count', 'local_mulima_analytics', count($lists)),
    'institution' => $cfginst,
    'institutionshort' => $cfgshort,
    'logourl' => $logourl,
    'epoch' => $epochlabel,
    'showperiod' => (bool)$cfgshowperiod,
    'showgroup' => (bool)$cfgshowgroup,
    'showdiscipline' => (bool)$cfgshowdiscipline,
    'showteacher' => (bool)$cfgshowteacher,
    'showcount' => (bool)$cfgshowcount,
    'showdate' => (bool)$cfgshowdate,
    'showcode' => (bool)$cfgshowcode,
    'showemail' => (bool)$cfgshowemail,
    'showsign' => (bool)$cfgshowsign,
    'showgrade' => (bool)$cfgshownota,
    'showobs' => (bool)$cfgshowobs,
    'colspan' => 2 + (int)$cfgshowcode + (int)$cfgshowemail + (int)$cfgshowsign + (int)$cfgshownota
        + (int)$cfgshowobs,
    'points' => get_string('attendance_exam_points', 'local_mulima_analytics') . ': ' . $exampointstext,
    'footernote' => $cfgfooternote,
    'lists' => $lists,
]);
echo $OUTPUT->footer();
