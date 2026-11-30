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
 * Report and attendance settings.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
\local_mulima_analytics\local\access::require_manage_attendance();
$sysctx = context_system::instance();
$PAGE->set_context($sysctx);

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/mulima_analytics/presenca_config.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('cfg_page_title', 'local_mulima_analytics'));
$PAGE->set_heading(''); // own .cfg-title/.cfg-sub rendered in the body below

$indexurl = new moodle_url('/local/mulima_analytics/presenca.php');
$configurl = new moodle_url('/local/mulima_analytics/presenca_config.php');
$permissionsurl = new moodle_url('/local/mulima_analytics/permissoes.php');
$canmanagescore = has_capability('moodle/site:config', $sysctx);
$migration = $canmanagescore ? \local_mulima_analytics\local\legacy_migration::summary() : ['status' => 'unavailable'];
$migrationurl = new moodle_url('/local/mulima_analytics/migration.php');
$scorevalues = \local_mulima_analytics\local\teacher_scoring::settings();
$scoreerrors = [];

// Save.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && optional_param('settingssection', '', PARAM_ALPHA) === 'teacherscore') {
    require_sesskey();
    require_capability('moodle/site:config', $sysctx);
    foreach (\local_mulima_analytics\local\teacher_scoring::defaults() as $key => $default) {
        $scorevalues[$key] = optional_param($key, '', PARAM_RAW_TRIMMED);
    }
    $scoreerrors = \local_mulima_analytics\local\teacher_scoring::errors($scorevalues);
    if (!$scoreerrors) {
        \local_mulima_analytics\local\teacher_scoring::save($scorevalues);
        $scoreurl = new moodle_url($configurl);
        $scoreurl->set_anchor('teacher-scoring');
        redirect($scoreurl, get_string('cfg_saved_msg', 'local_mulima_analytics'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $fields = [
        'maxpoints' => PARAM_INT,
        'institution_name' => PARAM_TEXT,
        'institution_short' => PARAM_TEXT,
        'periodo_lectivo' => PARAM_TEXT,
        'pass_grade' => PARAM_INT,
        'exam_threshold_pct' => PARAM_INT,
        'fr_keywords' => PARAM_TEXT,
        'footer_note' => PARAM_TEXT,
    ];
    $exampoints = optional_param('attendance_exam_points', '', PARAM_RAW_TRIMMED);
    if ($exampoints !== '' && !preg_match('/^[1-9][0-9]{0,7}$/D', $exampoints)) {
        throw new moodle_exception('attendance_exam_points_invalid', 'local_mulima_analytics', $configurl);
    }
    set_config('attendance_exam_points', $exampoints, 'local_mulima_analytics');
    foreach ($fields as $key => $type) {
        $val = optional_param($key, '', $type);
        if ($key === 'maxpoints') {
            $val = max(1, (int)$val);
        }
        set_config($key, $val, 'local_mulima_analytics');
    }
    $checks = [
        'enable_especial', 'include_fr', 'show_code', 'show_nota', 'show_signature',
        'show_email', 'show_obs', 'show_discipline', 'show_period', 'show_teacher',
        'show_count', 'show_group', 'show_date',
    ];
    foreach ($checks as $key) {
        $val = optional_param($key, 0, PARAM_INT);
        set_config($key, $val, 'local_mulima_analytics');
    }

    // Logo upload.
    $ctx = context_system::instance();
    $fs = get_file_storage();
    if (optional_param('remove_logo', 0, PARAM_BOOL)) {
        $fs->delete_area_files($ctx->id, 'local_mulima_analytics', 'logo_pdf');
    }
    if (!empty($_FILES['logo_pdf']['tmp_name']) && is_uploaded_file($_FILES['logo_pdf']['tmp_name'])) {
        $upload = $_FILES['logo_pdf'];
        if (!empty($upload['error']) || (int)$upload['size'] > 5 * 1024 * 1024) {
            throw new moodle_exception('error', 'error', '', null, 'Invalid or oversized logo upload.');
        }
        $imageinfo = @getimagesize($upload['tmp_name']);
        $allowedmimes = ['image/png', 'image/jpeg'];
        if (!$imageinfo || !in_array($imageinfo['mime'] ?? '', $allowedmimes, true)) {
            throw new moodle_exception('logo_invalid', 'local_mulima_analytics');
        }
        // Re-encode the image and store it under a server-chosen name, so neither the browser's file name
        // nor any data appended to the image can make the file be served as anything but PNG or JPEG.
        $logo = \local_mulima_analytics\local\logo::encode($upload['tmp_name'], $imageinfo['mime']);
        if ($logo === null) {
            throw new moodle_exception('logo_invalid', 'local_mulima_analytics');
        }
        $fs->delete_area_files($ctx->id, 'local_mulima_analytics', 'logo_pdf');
        $info = [
            'contextid' => $ctx->id, 'component' => 'local_mulima_analytics',
            'filearea' => 'logo_pdf', 'itemid' => 0, 'filepath' => '/',
            'filename' => $logo['filename'],
            'userid' => (int)$USER->id,
        ];
        $fs->create_file_from_string($info, $logo['content']);
    }

    redirect($configurl, get_string('cfg_saved_msg', 'local_mulima_analytics'), null, \core\output\notification::NOTIFY_SUCCESS);
}

// Load current values.
$cfg = [];
$keys = ['maxpoints', 'institution_name', 'institution_short', 'periodo_lectivo', 'pass_grade', 'exam_threshold_pct',
         'fr_keywords', 'enable_especial', 'include_fr',
         'show_code', 'show_nota', 'show_signature', 'show_email', 'show_obs',
         'show_discipline', 'show_period', 'show_teacher', 'show_count', 'show_group',
         'show_date', 'footer_note'];
$defaults = [
    'maxpoints' => 800,
    'institution_name' => 'INSTITUTO SUPERIOR DE TRANSPORTES E COMUNICACOES',
    'institution_short' => 'ISUTC', 'periodo_lectivo' => '', 'pass_grade' => 10,
    'exam_threshold_pct' => 50, 'fr_keywords' => 'FR,FRAUDE,FRAUD',
    'enable_especial' => 0, 'include_fr' => 0, 'show_code' => 1, 'show_nota' => 1, 'show_signature' => 1,
    'show_email' => 0, 'show_obs' => 1, 'show_discipline' => 1, 'show_period' => 1,
    'show_teacher' => 1, 'show_count' => 1, 'show_group' => 1, 'show_date' => 1,
    'footer_note' => '',
];
foreach ($keys as $k) {
    $v = \local_mulima_analytics\local\attendance_config::get($k);
    $cfg[$k] = ($v !== null) ? $v : ($defaults[$k] ?? '');
}

$cfg['attendance_exam_points'] = \local_mulima_analytics\local\attendance_config::exam_maximum();

$logourl = '';
$logoname = '';
$logofiles = get_file_storage()->get_area_files($sysctx->id, 'local_mulima_analytics', 'logo_pdf', 0, 'id DESC', false);
if ($logofiles) {
    $logofile = reset($logofiles);
    $logoname = $logofile->get_filename();
    $logourl = moodle_url::make_pluginfile_url(
        $logofile->get_contextid(),
        $logofile->get_component(),
        $logofile->get_filearea(),
        $logofile->get_itemid(),
        $logofile->get_filepath(),
        $logofile->get_filename()
    )->out(false);
}

echo $OUTPUT->header();

$settingscontext = [
    'cfg_eyebrow' => get_string('cfg_eyebrow', 'local_mulima_analytics'),
    'cfg_page_title' => get_string('cfg_page_title', 'local_mulima_analytics'),
    'cfg_page_subtitle' => get_string('cfg_page_subtitle', 'local_mulima_analytics'),
    'configurl' => $configurl->out(false),
    'cfg_tab_general' => get_string('cfg_tab_general', 'local_mulima_analytics'),
    'permissionsurl' => $permissionsurl->out(false),
    'cfg_tab_permissions' => get_string('cfg_tab_permissions', 'local_mulima_analytics'),
    'indexurl' => $indexurl->out(false),
    'cfg_tab_lists' => get_string('cfg_tab_lists', 'local_mulima_analytics'),
    'migration_title' => get_string('migration_title', 'local_mulima_analytics'),
    'migrationhelp' => get_string($migration['status'] === 'completed' ? 'migration_complete_help' : 'migration_help', 'local_mulima_analytics'),
    'migrationurl' => $migrationurl->out(false),
    'migration_review' => get_string('migration_review', 'local_mulima_analytics'),
    'score_section' => get_string('score_section', 'local_mulima_analytics'),
    'score_settings_help' => get_string('score_settings_help', 'local_mulima_analytics'),
    'sesskey' => sesskey(),
    'score_correct_errors' => get_string('score_correct_errors', 'local_mulima_analytics'),
    'cfg_guardar' => get_string('cfg_guardar', 'local_mulima_analytics'),
    'cfg_section_reports' => get_string('cfg_section_reports', 'local_mulima_analytics'),
    'maxpoints' => get_string('maxpoints', 'local_mulima_analytics'),
    'value_maxpoints' => (int)$cfg['maxpoints'],
    'maxpoints_desc' => get_string('maxpoints_desc', 'local_mulima_analytics'),
    'cfg_section_identidade' => get_string('cfg_section_identidade', 'local_mulima_analytics'),
    'cfg_nome_instituicao' => get_string('cfg_nome_instituicao', 'local_mulima_analytics'),
    'value_institution_name' => $cfg['institution_name'],
    'cfg_sigla' => get_string('cfg_sigla', 'local_mulima_analytics'),
    'value_institution_short' => $cfg['institution_short'],
    'cfg_periodo_lectivo' => get_string('cfg_periodo_lectivo', 'local_mulima_analytics'),
    'value_periodo_lectivo' => $cfg['periodo_lectivo'],
    'cfg_periodo_placeholder' => get_string('cfg_periodo_placeholder', 'local_mulima_analytics'),
    'cfg_logo_pdf' => get_string('cfg_logo_pdf', 'local_mulima_analytics'),
    'logourl' => $logourl,
    'cfg_current_logo' => get_string('cfg_current_logo', 'local_mulima_analytics'),
    'logoname' => $logoname,
    'cfg_remove_logo' => get_string('cfg_remove_logo', 'local_mulima_analytics'),
    'cfg_no_logo' => get_string('cfg_no_logo', 'local_mulima_analytics'),
    'cfg_logo_hint' => get_string('cfg_logo_hint', 'local_mulima_analytics'),
    'cfg_section_avaliacao' => get_string('cfg_section_avaliacao', 'local_mulima_analytics'),
    'cfg_nota_aprovacao' => get_string('cfg_nota_aprovacao', 'local_mulima_analytics'),
    'value_pass_grade' => (int)$cfg['pass_grade'],
    'attendance_exam_points' => get_string('attendance_exam_points', 'local_mulima_analytics'),
    'value_attendance_exam_points' => $cfg['attendance_exam_points'] ?? '',
    'attendance_exam_points_hint' => get_string('attendance_exam_points_hint', 'local_mulima_analytics'),
    'cfg_limiar_exame' => get_string('cfg_limiar_exame', 'local_mulima_analytics'),
    'value_exam_threshold_pct' => (int)$cfg['exam_threshold_pct'],
    'cfg_palavras_fraude' => get_string('cfg_palavras_fraude', 'local_mulima_analytics'),
    'value_fr_keywords' => $cfg['fr_keywords'],
    'cfg_palavras_fraude_hint' => get_string('cfg_palavras_fraude_hint', 'local_mulima_analytics'),
    'cfg_enable_especial_checked' => $cfg['enable_especial'] ? 'checked' : '',
    'cfg_activar_especial' => get_string('cfg_activar_especial', 'local_mulima_analytics'),
    'cfg_include_fr_checked' => $cfg['include_fr'] ? 'checked' : '',
    'cfg_incluir_fr' => get_string('cfg_incluir_fr', 'local_mulima_analytics'),
    'cfg_section_colunas' => get_string('cfg_section_colunas', 'local_mulima_analytics'),
    'cfg_show_code_checked' => $cfg['show_code'] ? 'checked' : '',
    'cfg_codigo_estudante' => get_string('cfg_codigo_estudante', 'local_mulima_analytics'),
    'cfg_show_nota_checked' => $cfg['show_nota'] ? 'checked' : '',
    'nota' => get_string('nota', 'local_mulima_analytics'),
    'cfg_show_signature_checked' => $cfg['show_signature'] ? 'checked' : '',
    'cfg_assinatura' => get_string('cfg_assinatura', 'local_mulima_analytics'),
    'cfg_show_email_checked' => $cfg['show_email'] ? 'checked' : '',
    'cfg_email_estudante' => get_string('cfg_email_estudante', 'local_mulima_analytics'),
    'cfg_show_obs_checked' => $cfg['show_obs'] ? 'checked' : '',
    'cfg_observacoes' => get_string('cfg_observacoes', 'local_mulima_analytics'),
    'cfg_section_header_fields' => get_string('cfg_section_header_fields', 'local_mulima_analytics'),
    'cfg_section_rodape' => get_string('cfg_section_rodape', 'local_mulima_analytics'),
    'cfg_footer_note' => get_string('cfg_footer_note', 'local_mulima_analytics'),
    'value_footer_note' => $cfg['footer_note'],
    'cfg_footer_note_hint' => get_string('cfg_footer_note_hint', 'local_mulima_analytics'),
    'cfg_cancelar' => get_string('cfg_cancelar', 'local_mulima_analytics'),
    'showmigration' => $canmanagescore && $migration['status'] !== 'unavailable',
    'canmanagescore' => $canmanagescore,
    'hasscoreerrors' => !empty($scoreerrors),
    'haslogo' => !empty($logourl),
    'nologo' => empty($logourl),
    'scorefields' => [],
    'headerchecks' => [],
];
// Do not expose score values to attendance managers without site configuration access.
if ($canmanagescore) {
    foreach (\local_mulima_analytics\local\teacher_scoring::defaults() as $key => $default) {
        $isweight = strpos($key, 'weight_') === 0;
        $settingscontext['scorefields'][] = [
            'key' => $key,
            'label' => get_string('score_' . $key, 'local_mulima_analytics'),
            'minimum' => $isweight ? 0 : ($key === 'maximum' ? 2 : 1),
            'maximum' => $isweight ? 100 : 100000,
            'value' => $scorevalues[$key],
            'hint' => get_string($scoreerrors[$key] ?? ($isweight ? 'score_weight_hint' : 'score_threshold_hint'), 'local_mulima_analytics'),
            'invalid' => isset($scoreerrors[$key]),
        ];
    }
}
$headerchecks = [
            'show_discipline' => 'cfg_show_discipline',
            'show_period' => 'cfg_show_period',
            'show_teacher' => 'cfg_show_teacher',
            'show_count' => 'cfg_show_count',
            'show_group' => 'cfg_show_group',
            'show_date' => 'cfg_show_date',
        ];
foreach ($headerchecks as $field => $stringkey) {
    $settingscontext['headerchecks'][] = [
        'field' => $field,
        'checked' => $cfg[$field] ? 'checked' : '',
        'label' => get_string($stringkey, 'local_mulima_analytics'),
    ];
}
echo $OUTPUT->render_from_template('local_mulima_analytics/attendance_settings', $settingscontext);
echo $OUTPUT->footer();
