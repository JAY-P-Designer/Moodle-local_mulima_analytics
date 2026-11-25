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
 * Report shell shared by all report pages.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\output;

use html_writer;
use moodle_url;

/**
 * Report shell shared by every Learning Analytics page.
 *
 * The sidebar, header and string payload are rendered from Mustache templates;
 * this class only prepares their context and opens/closes the wrapping regions.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class layout {
    /** @var array Report pages: capability key, script, labels and icon path data. */
    private const PAGES = [
        'index' => ['report' => 'dashboard', 'file' => 'index.php', 'label' => 'nav_index_l', 'sublabel' => 'nav_index_s',
            'icon' => 'M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z M9 22V12h6v10'],
        'acessos' => ['report' => 'accesses', 'file' => 'acessos.php', 'label' => 'nav_acessos_l', 'sublabel' => 'nav_acessos_s',
            'icon' => 'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z'],
        'cobertura' => ['report' => 'coverage', 'file' => 'cobertura.php', 'label' => 'nav_cobertura_l', 'sublabel' => 'nav_cobertura_s',
            'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 '
                . '002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        'avaliacoes' => ['report' => 'assessments', 'file' => 'avaliacoes.php', 'label' => 'nav_avaliacoes_l', 'sublabel' => 'nav_avaliacoes_s',
            'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5h6M9 12l2 2 4-4'],
        'risco' => ['report' => 'risk', 'file' => 'risco.php', 'label' => 'nav_risco_l', 'sublabel' => 'nav_risco_s',
            'icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
        'docentes' => ['report' => 'teachers', 'file' => 'docentes.php', 'label' => 'nav_docentes_l', 'sublabel' => 'nav_docentes_s',
            'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126'
                . '-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
        'presenca' => ['report' => 'attendance', 'file' => 'presenca.php', 'label' => 'nav_presenca_l', 'sublabel' => 'nav_presenca_s',
            'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
    ];

    /** @var string[] Language strings exposed to the report modules. */
    private const STRINGS = [
        'assessment_title', 'assessment_subtitle', 'assessment_name', 'assessment_choose_scope',
        'assessment_scope_totals', 'assessment_total', 'assessment_empty_count', 'assessment_hidden_count',
        'assessment_attention', 'assessment_all', 'assessment_all_types', 'assessment_type_quiz',
        'assessment_type_assign', 'assessment_questions', 'assessment_not_applicable', 'assessment_findings',
        'assessment_no_questions', 'assessment_hidden_activity', 'assessment_hidden_section',
        'assessment_hidden_course', 'assessment_hidden_category', 'assessment_disabled_module', 'assessment_visible',
        'assessment_restricted', 'assessment_stealth', 'assessment_dates', 'assessment_opens', 'assessment_deadline',
        'assessment_closes', 'assessment_no_dates', 'assessment_scheduled', 'assessment_closed',
        'assessment_score_filter', 'assessment_score_maximum', 'assessment_score_questions',
        'assessment_score_recorded', 'assessment_score_status', 'assessment_score_scaled', 'assessment_score_same',
        'assessment_score_no_points', 'assessment_score_ungraded', 'assessment_score_inconsistent',
        'assessment_score_formula', 'assessment_content', 'assessment_grading', 'assessment_pending_count',
        'assessment_no_quizzes', 'assessment_no_quizzes_count', 'assessment_no_quizzes_course',
        'assessment_no_assignments', 'assessment_no_assignments_count', 'assessment_no_assignments_course',
        'assessment_no_missing_courses', 'assessment_no_assessments_count', 'assessment_no_assessments_course',
        'assessment_no_assessments', 'assessment_type_none', 'assessment_no_instructions',
        'assessment_no_assessment_rows', 'assessment_pending_view', 'assessment_pending_title',
        'assessment_pending_close', 'assessment_pending_search', 'assessment_pending_student',
        'assessment_pending_submission', 'assessment_pending_reason', 'assessment_pending_summary',
        'assessment_pending_help', 'assessment_pending_empty', 'assessment_pending_no_matches',
        'assessment_pending_permission', 'assessment_pending_anonymous', 'assessment_pending_groups',
        'assessment_pending_no_members', 'assessment_pending_default_group', 'assessment_pending_attempt',
        'assessment_pending_age', 'assessment_pending_ungraded', 'assessment_pending_resubmitted',
        'assessment_pending_workflow', 'assessment_pending_evaluation', 'assessment_pending_attempt_total',
        'assessment_pending_open', 'assessment_pending_retry', 'assessment_pending_results',
        'assessment_pending_grading', 'assessment_instructions_present', 'assessment_instructions_absent',
        'assessment_attachment_count', 'assessment_question_count', 'assessment_content_missing',
        'assessment_grading_not_started', 'assessment_grading_in_progress', 'assessment_grading_complete',
        'assessment_grading_no_submissions', 'assessment_grading_offline', 'assessment_grading_not_applicable',
        'assessment_grading_counts', 'assessment_pending_number', 'assessment_answer_backlog',
        'assessment_oldest_pending', 'assessment_unit_attempts', 'assessment_unit_submissions',
        'assessment_unit_groups', 'assessment_open_grading', 'assessment_grading_summary', 'assessment_grading_help',
        'assessment_contact_body_course', 'assessment_updated', 'assessment_teachers', 'assessment_no_teacher',
        'assessment_no_email', 'assessment_prepare_email', 'assessment_open', 'assessment_activity_link',
        'assessment_course_link', 'assessment_notice_intro_one', 'assessment_notice_intro_many',
        'assessment_notice_context_all', 'assessment_notice_context_attention', 'assessment_notice_context_empty',
        'assessment_notice_context_hidden', 'assessment_notice_context_pending',
        'assessment_notice_context_notstarted', 'assessment_notice_context_inprogress',
        'assessment_notice_context_complete', 'assessment_notice_context_nosubmissions',
        'assessment_notice_context_noassessments', 'assessment_notice_context_restricted',
        'assessment_notice_context_stealth', 'assessment_notice_context_scales', 'assessment_notice_courses_one',
        'assessment_notice_courses_many', 'assessment_notice_quizzes_one', 'assessment_notice_quizzes_many',
        'assessment_notice_assignments_one', 'assessment_notice_assignments_many', 'assessment_notice_scope_count',
        'assessment_notice_inventory', 'assessment_notice_join', 'assessment_notice_course',
        'assessment_notice_type', 'assessment_notice_missing_all', 'assessment_notice_missing_quiz',
        'assessment_notice_missing_assign', 'assessment_notice_oldest_one', 'assessment_notice_oldest_many',
        'assessment_notice_pending_one', 'assessment_notice_pending_many', 'playback_time', 'playback_missing',
        'playback_note', 'video_inventory_mode', 'video_inventory_title', 'video_inventory_page',
        'video_inventory_views', 'video_inventory_users', 'video_inventory_time', 'video_inventory_actions',
        'video_inventory_count', 'video_inventory_uncollected', 'video_inventory_open', 'video_inventory_diagnostic',
        'video_inventory_details', 'video_inventory_empty', 'video_inventory_multiple', 'video_inventory_results',
        'video_inventory_help', 'assessment_notices', 'assessment_notice_filters', 'assessment_notice_search',
        'assessment_notice_help', 'assessment_notice_recipient', 'assessment_notice_preview',
        'assessment_notice_copy_all', 'assessment_notice_greeting', 'assessment_notice_intro',
        'assessment_notice_percent', 'assessment_notice_closing', 'assessment_notice_none',
        'assessment_notice_summary', 'assessment_notice_subject', 'assessment_notice_long_email',
        'assessment_notice_email_help', 'assessment_copy_notice', 'assessment_notice_copied',
        'assessment_contact_subject', 'assessment_contact_body', 'assessment_search', 'assessment_refresh',
        'assessment_reading', 'assessment_help', 'assessment_teacher_help', 'assessment_no_matches',
        'assessment_previous', 'assessment_next', 'assessment_page', 'assessment_result_count', 'assessment_checked',
        'a_carregar', 'no_students_found', 'abaixo_meta', 'acima_meta', 'activa', 'actividade', 'activities_count',
        'activities_filtered_count', 'alerta', 'all_courses_count', 'alta', 'coverage_points_activities',
        'coverage_plan_inside', 'coverage_plan_outside', 'coverage_plan_unknown', 'coverage_plan_unverified',
        'coverage_plan_found', 'coverage_plan_outside_count', 'coverage_plan_outside_names', 'coverage_no_teacher',
        'coverage_grade_pending', 'assessable_activities', 'assessment_by_course', 'attendance_hint_course',
        'attendance_hint_descendants', 'attendance_hint_direct', 'avaliado', 'avaliados', 'aviso', 'baixa',
        'categoria_nivel', 'clear', 'conforme', 'contactar_todos', 'copiar_emails', 'copy_emails_prompt',
        'courses_filtered_count', 'critico', 'days', 'disciplina', 'doc_assign_complete', 'doc_assign_corrected',
        'doc_assign_coverage', 'doc_assign_existing', 'doc_assign_groups_help', 'doc_assign_help',
        'doc_assign_in_progress', 'doc_assign_individual', 'doc_assign_name', 'doc_assign_no_assignments',
        'doc_assign_no_submissions', 'doc_assign_not_started', 'doc_assign_offline', 'doc_assign_own',
        'doc_assign_own_header', 'doc_assign_pending', 'doc_assign_percent', 'doc_assign_progress',
        'doc_assign_received', 'doc_assign_sheet', 'doc_assign_team', 'doc_assign_title', 'doc_assign_total',
        'doc_assign_type', 'doc_assign_view', 'doc_assign_window', 'doc_course_more', 'doc_course_open',
        'doc_forum_coverage', 'doc_forum_empty', 'doc_forum_existing_topics', 'doc_forum_hidden', 'doc_forum_last',
        'doc_forum_messages', 'doc_forum_no_posts', 'doc_forum_none', 'doc_forum_open', 'doc_forum_period',
        'doc_forum_replies', 'doc_forum_topics', 'doc_forum_view', 'doc_forum_window',
        'doc_forum_with_participation', 'doc_forum_without_participation', 'doc_forums_total', 'em_dia',
        'emails_copiados', 'emails_copied_client', 'erro_carregar', 'erro_carregar_categorias', 'erro_rede',
        'estudantes_limiar', 'exportar_xlsx', 'filtered_count', 'filtered_suffix', 'inactivo',
        'invalid_json_response', 'invalid_response', 'mensagem', 'message_confirm', 'meta_ok_corrigir', 'moderada',
        'mostrar_mais', 'no_assessable_activities', 'no_course_matches', 'no_courses', 'no_courses_scope',
        'no_results', 'no_students_without_access', 'not_available', 'nunca_acedeu', 'older_than_days',
        'open_in_moodle', 'pesquisar_disciplinas', 'por_avaliar', 'records_threshold', 'refine_search',
        'requer_atencao', 'request_failed', 'request_too_long', 'retry', 'risk_no_access_record',
        'risk_scope_courses', 'risk_scope_platform', 'risk_total_range', 'risk_unit_records', 'risk_unit_students',
        'score_activities', 'score_calculation_hint', 'score_course', 'score_final', 'score_forum_posts',
        'score_graded', 'score_high', 'score_level_high', 'score_level_low', 'score_level_moderate',
        'score_level_none', 'score_maximum', 'score_moderate', 'score_period', 'score_raw', 'score_resources',
        'score_scope_note', 'score_view', 'search_course', 'search_results_for', 'select_period_first', 'sem_emails',
        'sem_submissoes', 'sem_submissoes_act', 'sempre', 'showing_courses', 'since_platform_start', 'single_list',
        'split_groups', 'attendance_split_classes', 'attendance_single_course', 'submetidos', 'todas',
        'todas_categorias', 'todas_disciplinas', 'todas_disciplinas_nivel', 'todas_neste_nivel', 'ver',
    ];

    /**
     * Opens the report shell. Must be followed by {@see self::end()}.
     *
     * @param string $page Current page key (index, acessos, cobertura, avaliacoes, risco, docentes or presenca).
     * @param string $title Page heading.
     * @param string $subtitle Optional subheading.
     * @return string HTML
     */
    public static function start(string $page, string $title, string $subtitle = ''): string {
        global $OUTPUT, $PAGE;

        $page = isset(self::PAGES[$page]) ? $page : 'index';
        $homeurl = (new moodle_url('/local/mulima_analytics/index.php'))->out(false);
        $settingsurl = (new moodle_url('/local/mulima_analytics/presenca_config.php'))->out(false);

        $items = [];
        $navitems = [];
        $reports = [];
        foreach (self::PAGES as $key => $definition) {
            $label = get_string($definition['label'], 'local_mulima_analytics');
            $navitems[$key] = ['l' => $label, 'f' => $definition['file']];
            $reports[$key] = $definition['report'];
            if (!\local_mulima_analytics\local\access::can_view($definition['report'])) {
                continue;
            }
            $items[] = [
                'url' => (new moodle_url('/local/mulima_analytics/' . $definition['file']))->out(false),
                'label' => $label,
                'sublabel' => get_string($definition['sublabel'], 'local_mulima_analytics'),
                'active' => $key === $page,
                'paths' => self::paths($definition['icon']),
            ];
        }

        $productname = get_string('pluginname', 'local_mulima_analytics');
        $sidebar = [
            'productname' => $productname,
            'homeurl' => $homeurl,
            'canconfigure' => has_capability('moodle/site:config', \context_system::instance()),
            'permissionsurl' => (new moodle_url('/local/mulima_analytics/permissoes.php'))->out(false),
            'permissionslabel' => get_string('title_permissoes', 'local_mulima_analytics'),
            'reportslabel' => get_string('nav_reports', 'local_mulima_analytics'),
            'items' => $items,
            'settingsurl' => $settingsurl,
            'settingslabel' => get_string('nav_settings', 'local_mulima_analytics'),
        ];
        $header = [
            'homeurl' => $homeurl,
            'homelabel' => get_string('title_index', 'local_mulima_analytics'),
            'showcrumb' => $page !== 'index',
            'title' => $title !== '' ? $title : $productname,
            'subtitle' => $subtitle,
            'togglelabel' => get_string('nav_reports', 'local_mulima_analytics'),
            'showrefresh' => $page === 'index',
            'refreshurl' => (new moodle_url('/local/mulima_analytics/index.php', ['t' => time()]))->out(false),
            'refreshlabel' => get_string('refresh', 'local_mulima_analytics'),
            'paths' => self::paths(self::PAGES[$page]['icon']),
            'timestamp' => userdate(time(), get_string('strftimedatetimeshort', 'langconfig')),
        ];
        $navigation = new report_navigation($page, $navitems, $reports);

        $PAGE->requires->js_call_amd('local_mulima_analytics/report_ui', 'init');

        return $OUTPUT->render_from_template('local_mulima_analytics/layout_strings', ['strings' => self::strings()]) .
            html_writer::start_div('font-sans text-slate-800', ['id' => 'die-root', 'data-la-page' => $page]) .
            html_writer::start_div('flex min-h-screen') .
            $OUTPUT->render_from_template('local_mulima_analytics/layout_sidebar', $sidebar) .
            html_writer::start_div('flex-1 min-w-0 bg-slate-50 flex flex-col') .
            $OUTPUT->render_from_template('local_mulima_analytics/layout_header', $header) .
            $OUTPUT->render_from_template('local_mulima_analytics/report_navigation', $navigation->export_for_template($OUTPUT)) .
            html_writer::start_tag('main', ['class' => 'flex-1 p-4 md:p-6']);
    }

    /**
     * Closes the regions opened by {@see self::start()}.
     *
     * @return string HTML
     */
    public static function end(): string {
        return html_writer::end_tag('main') . html_writer::end_div() . html_writer::end_div() . html_writer::end_div();
    }

    /**
     * Label and icon of a report page, for links rendered outside the sidebar.
     *
     * @param string $page Page key.
     * @return array label (string) and paths (template context for SVG paths).
     */
    public static function page_info(string $page): array {
        $definition = self::PAGES[$page] ?? self::PAGES['index'];
        return [
            'label' => get_string($definition['label'], 'local_mulima_analytics'),
            'paths' => self::paths($definition['icon']),
        ];
    }

    /**
     * Splits an icon definition into SVG path elements.
     *
     * @param string $icon Concatenated path data where each path starts with "M".
     * @return array[] Template context with a "d" attribute per path.
     */
    private static function paths(string $icon): array {
        $paths = [];
        foreach (preg_split('/\s(?=M)/', trim($icon)) as $path) {
            if (trim($path) !== '') {
                $paths[] = ['d' => trim($path)];
            }
        }
        return $paths;
    }

    /**
     * JSON payload of the language strings used by the report modules.
     *
     * @return string
     */
    private static function strings(): string {
        $strings = [];
        foreach (self::STRINGS as $key) {
            $strings[$key] = get_string($key, 'local_mulima_analytics');
        }
        $strings['module_names'] = [
            'quiz' => get_string('mod_quiz', 'local_mulima_analytics'),
            'assign' => get_string('mod_assign', 'local_mulima_analytics'),
            'resource' => get_string('activity_file', 'local_mulima_analytics'),
            'url' => get_string('activity_url', 'local_mulima_analytics'),
            'page' => get_string('activity_page', 'local_mulima_analytics'),
            'forum' => get_string('mod_forum', 'local_mulima_analytics'),
            'folder' => get_string('activity_folder', 'local_mulima_analytics'),
            'scorm' => get_string('mod_scorm', 'local_mulima_analytics'),
            'lesson' => get_string('mod_lesson', 'local_mulima_analytics'),
            'wiki' => get_string('activity_wiki', 'local_mulima_analytics'),
            'workshop' => get_string('mod_workshop', 'local_mulima_analytics'),
            'attendance' => get_string('mod_attendance', 'local_mulima_analytics'),
            'h5p' => get_string('mod_h5p', 'local_mulima_analytics'),
            'h5pactivity' => get_string('mod_h5p', 'local_mulima_analytics'),
            'glossary' => get_string('modulename', 'glossary'),
            'data' => get_string('modulename', 'data'),
            'lti' => get_string('modulename', 'lti'),
        ];
        $strings['locale'] = str_replace('_', '-', current_language());
        return json_encode($strings);
    }
}
