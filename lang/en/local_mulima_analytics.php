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
 * English language strings.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['ajax_error'] = 'The operation could not be completed. Try again or contact the administrator.';
$string['eventreportexported'] = 'Learning Analytics report exported';
$string['mulima_analytics:exportdata'] = 'Export Learning Analytics report data';
$string['mulima_analytics:manageattendance'] = 'Configure attendance lists';
$string['mulima_analytics:view'] = 'View Learning Analytics reports (legacy capability)';
$string['mulima_analytics:viewaccesses'] = 'View the access report';
$string['mulima_analytics:viewattendance'] = 'View attendance lists';
$string['mulima_analytics:viewcoverage'] = 'View the assessment assessment scores report';
$string['mulima_analytics:viewdashboard'] = 'View the Learning Analytics dashboard';
$string['mulima_analytics:viewrisk'] = 'View students at risk';
$string['mulima_analytics:viewteachers'] = 'View teacher activity';
$string['pagetitle'] = 'Learning Analytics';
$string['pluginname'] = 'Learning Analytics';

// ── Settings ────────────────────────────────────────────────────
$string['maxpoints'] = 'Maximum frequency score';
$string['maxpoints_desc'] = 'Default value for frequency maximum score (Assessment Plan).';
$string['viewheading'] = 'Who can view the report';
$string['viewheading_desc'] = 'The Manager archetype always has access and is not listed below. Choose other roles that should also be able to view the complete Learning Analytics suite.';
$string['allowedroles'] = 'Roles with access to the report';
$string['allowedroles_desc'] = 'Tick the roles that should be able to access every Learning Analytics page (Dashboard, Access, Scores, At Risk, Teachers, Attendance).';
$string['navheading'] = 'Navigation bar tab';
$string['navheading_desc'] = 'Name used in the theme\'s Custom menu items (Appearance → Theme settings), the Moodle 4+ supported way to have a tab next to "Home", "My courses", etc. Faster to set from the quick-access panel (gear icon at the top of the sidebar).';
$string['navlabel'] = 'Tab label';
$string['navlabel_desc'] = 'Text shown on the tab. Leave blank to use "Learning Analytics".';
$string['categoria_nivel'] = 'Category {$a}';
$string['todas_neste_nivel'] = 'All at this level';
$string['todas_disciplinas_nivel'] = 'All courses';

// ── Sidebar (navigation) ───────────────────────────────────────
$string['nav_reports'] = 'Reports';
$string['nav_index_l'] = 'Dashboard';
$string['nav_index_s'] = 'Overview';
$string['nav_acessos_l'] = 'Access';
$string['nav_acessos_s'] = 'Activities';
$string['nav_cobertura_l'] = 'Scores';
$string['nav_cobertura_s'] = 'Compliance';
$string['nav_risco_l'] = 'At Risk';
$string['nav_risco_s'] = 'Alerts';
$string['nav_docentes_l'] = 'Teachers';
$string['nav_docentes_s'] = 'Activity';
$string['nav_presenca_l'] = 'Attendance';
$string['nav_presenca_s'] = 'Lists';
$string['nav_settings'] = 'Settings';

// ── Page titles and subtitles ────────────────────────────────────
$string['title_index'] = 'Assessment Dashboard';
$string['subtitle_index'] = 'Overview of assessments and enrolled students across the platform';
$string['title_acessos'] = 'Activity Access';
$string['subtitle_acessos'] = 'Student viewing history from retained, processed logs';
$string['title_cobertura'] = 'Assessment Scores';
$string['subtitle_cobertura'] = 'Course scores against the target, and pending corrections per activity';
$string['title_risco'] = 'Students without recent access';
$string['subtitle_risco'] = 'Student inactivity indicators for platform management';
$string['title_docentes'] = 'Teacher Activity';
$string['subtitle_docentes'] = 'Posts, corrections and interactions per teacher and period';
$string['title_presenca'] = 'Attendance Lists';
$string['subtitle_presenca'] = 'Generate exam attendance lists - PDF and Excel';
$string['title_permissoes'] = 'Quick Access';

// ── Filters (shared across pages) ─────────────────────────────────
$string['filtros'] = 'Filters';
$string['periodo_execucao'] = 'Execution Period';
$string['subcategoria'] = 'Sub-category';
$string['disciplina'] = 'Course';
$string['todas_categorias'] = '- All categories -';
$string['todas'] = '- All -';
$string['seleccione'] = '- Select -';
$string['pesquisar_disciplinas'] = 'Search among {$a} courses...';
$string['todas_disciplinas'] = '- All courses -';
$string['a_carregar'] = 'Loading...';
$string['erro_carregar_categorias'] = 'Error loading categories';
$string['erro_carregar'] = 'Error loading';

// ── Common buttons and actions ─────────────────────────────────────
$string['ver'] = 'View';
$string['voltar'] = 'Back';
$string['exportar_xlsx'] = 'Export XLSX';
$string['descarregar_pdf'] = 'Download PDF';
$string['mensagem'] = 'Message';
$string['contactar_todos'] = 'Contact all';
$string['copiar_emails'] = 'Copy emails';
$string['emails_copiados'] = '{$a} email(s) copied';
$string['sem_emails'] = 'No emails to copy';
$string['mostrar_mais'] = 'Show more ({$a} remaining)';
$string['erro_rede'] = 'Network error';

// ── Common status pills ─────────────────────────────────────────────
$string['critico'] = 'Critical';
$string['alerta'] = 'Alert';
$string['aviso'] = 'Warning';
$string['nunca_acedeu'] = 'Never accessed';
$string['sempre'] = 'Always';
$string['conforme'] = 'Compliant';
$string['abaixo_meta'] = 'Below target';
$string['acima_meta'] = 'Above target';
$string['requer_atencao'] = 'Needs attention';
$string['avaliado'] = 'Graded';
$string['por_avaliar'] = 'Pending grading';
$string['em_dia'] = 'Up to date';
$string['sem_submissoes'] = 'No submissions';
$string['activa'] = 'High activity';
$string['moderada'] = 'Moderate';
$string['baixa'] = 'Low';
$string['inactivo'] = 'Inactive';

// ── Quick Access (permissoes.php) ─────────────────────────────────
$string['qap_back'] = 'Back to Learning Analytics';
$string['qap_menu_title'] = 'Tab at the top of the site';
$string['qap_menu_desc'] = 'Adds the report to the theme\'s Custom Menu - the officially supported Moodle 4+ way to have a tab next to "Home", "My courses", etc.';
$string['qap_menu_name'] = 'Name';
$string['qap_menu_add'] = 'Add automatically';
$string['qap_menu_update'] = 'Update in menu';
$string['qap_menu_copy'] = 'Copy line';
$string['qap_menu_inmenu'] = '✓ In menu';
$string['qap_menu_notinmenu'] = 'Not added';
$string['qap_menu_added'] = 'Added to the theme menu!';
$string['qap_menu_hint'] = 'The button writes straight into the theme configuration - no need to leave this page. If you\'d rather do it manually, copy the line and paste it in {$a}.';
$string['qap_menu_hint_link'] = 'Theme settings → Custom menu';
$string['qap_roles_title'] = 'Who can view the report';
$string['qap_roles_loading'] = 'Loading roles...';
$string['qap_roles_none'] = 'No roles available.';
$string['qap_role_protected'] = 'Protected archetype - always has access';
$string['qap_access_granted'] = 'Access granted';
$string['qap_access_removed'] = 'Access removed';
$string['qap_name_updated'] = 'Name updated';
$string['qap_line_copied'] = 'Line copied!';
$string['qap_advanced'] = 'Advanced settings (score, exam session, etc.)';
$string['qap_verifying'] = 'Checking...';
$string['qap_generating'] = 'Generating...';
$string['meta_ok_corrigir'] = 'Target OK · needs grading';
$string['sem_submissoes_act'] = 'No submissions for this activity.';
$string['alta'] = 'High';
$string['todos'] = 'All';
$string['na_meta'] = 'On target';
$string['fora_meta'] = 'Off target';
$string['com_pendentes'] = 'With pending';
$string['com_actividade'] = 'With activity';
$string['sem_actividade'] = 'No activity';
$string['disciplinas'] = 'Courses';
$string['por_corrigir'] = 'Pending grading';
$string['trabalhos_corrigidos'] = 'Assignments graded';
$string['estudantes'] = 'Students';
$string['docentes_lbl'] = 'Teachers';
$string['total_em_risco'] = 'Total at risk';
$string['estudante'] = 'Student';
$string['categoria'] = 'Category';
$string['ultimo_acesso'] = 'Last access';
$string['sem_acesso'] = 'No access';
$string['nivel'] = 'Level';
$string['accao'] = 'Action';
$string['docente'] = 'Teacher';
$string['actividades_criadas'] = 'Activities created';
$string['recursos_publicados'] = 'Resources published';
$string['forum_mensagens'] = 'Forum · posts';
$string['pontuacao'] = 'Score';
$string['actividade'] = 'Activity';
$string['avaliaveis'] = 'Gradable';
$string['avaliados'] = 'Graded';
$string['submetidos'] = 'Submitted';
$string['tipo'] = 'Type';
$string['pontos'] = 'Points';
$string['estado'] = 'Status';
$string['contacto'] = 'Contact';
$string['submetido_em'] = 'Submitted on';
$string['nota'] = 'Grade';
$string['disciplinas_s'] = 'Course(s)';
$string['actividades'] = 'Activities';
$string['criadas'] = 'created';
$string['recursos'] = 'Resources';
$string['publicados'] = 'published';
$string['trabalhos'] = 'Assignments';
$string['corrigidos'] = 'graded';
$string['forum'] = 'Forum';
$string['mensagens'] = 'posts';
$string['critico_dias'] = 'Critical: over 30 days without access';
$string['alerta_dias'] = 'Alert: 16 to 30 days without access';
$string['aviso_dias'] = 'Warning: up to 15 days without access';
$string['distribuicao_nivel_risco'] = 'Distribution by risk level';
$string['estudantes_sem_acesso'] = 'Students without access';
$string['estudantes_limiar'] = '{$a->n} students · {$a->d}-day threshold';
$string['corrigidas_de'] = 'Graded / {$a} assessments';
$string['pendentes'] = 'Pending';
$string['top_disciplinas_avaliacoes'] = 'Top Courses - Assessments';
$string['sem_dados'] = 'No data';
$string['estado_avaliacoes'] = 'Assessment Status';
$string['corrigidas'] = 'graded';
$string['sem_submissao'] = 'No submission';
$string['pct_do_total'] = '% of total';
$string['avaliacoes'] = 'assessments';
$string['avaliacoes_por_categoria'] = 'Assessments by Category';
$string['requer_atencao_titulo'] = 'Needs Attention';
$string['maximo_configurado'] = 'Configured maximum: {$a} pts';
$string['soma_pa'] = 'Plan Sum';
$string['estado_ok'] = 'OK';
$string['diverge_pendentes'] = 'Mismatch + Pending';
$string['soma_diverge'] = 'Sum mismatch';
$string['qa_acessos_sub'] = 'Views per student and activity';
$string['qa_risco_sub'] = 'No access in the last few days';
$string['qa_docentes_sub'] = 'Posts, corrections and interactions';
$string['actualizado_em'] = 'Updated on {$a}';
$string['sem_categoria_abr'] = 'No cat.';
$string['voltar_relatorio'] = 'Back to report';
$string['soma_maximos'] = 'Sum of maximums';
$string['maximo_esperado'] = 'Expected maximum';
$string['diferenca'] = 'Difference';
$string['nota_maxima'] = 'Max Grade';
$string['sem_nota'] = 'No Grade';
$string['progresso'] = 'Progress';
$string['sem_nome'] = '(no name)';
$string['avaliacao'] = 'Assessment';
$string['mod_quiz'] = 'Quiz';
$string['mod_assign'] = 'Assignment';
$string['mod_forum'] = 'Forum';
$string['mod_lesson'] = 'Lesson';
$string['mod_workshop'] = 'Workshop';
$string['mod_attendance'] = 'Attendance';
$string['mod_scorm'] = 'SCORM';
$string['mod_h5p'] = 'H5P';
$string['voltar_a'] = 'Back to {$a}';
$string['nota_maxima_valor'] = 'Max grade: {$a}';
$string['total_estudantes'] = 'Total students';
$string['submeteram_sem_nota'] = 'Submitted without grade';
$string['submeteram_nao_avaliados'] = 'Submitted but not graded';
$string['nenhum_estudante_inscrito'] = 'No students enrolled in this course.';
$string['email'] = 'Email';
$string['cfg_sub'] = 'Plugin settings';
$string['cfg_page_title'] = 'Report settings';
$string['cfg_page_subtitle'] = 'Customise the identity, scoring and content of attendance lists.';
$string['cfg_permissions_subtitle'] = 'Control access to reports and how the plugin appears in the main Moodle menu.';
$string['cfg_advanced_subtitle'] = 'Adjust technical plugin options and role capabilities.';
$string['cfg_eyebrow'] = 'Learning Analytics';
$string['cfg_tab_general'] = 'General';
$string['cfg_tab_permissions'] = 'Permissions';
$string['cfg_tab_advanced'] = 'Advanced';
$string['cfg_tab_lists'] = 'Lists';
$string['cfg_tab_listas'] = 'Lists';
$string['cfg_tab_config'] = 'Settings';
$string['cfg_section_identidade'] = 'Institutional Identity';
$string['cfg_nome_instituicao'] = 'Institution name';
$string['cfg_sigla'] = 'Acronym';
$string['cfg_periodo_lectivo'] = 'Academic Period';
$string['cfg_periodo_placeholder'] = 'E.g.: 2026 > 1st Semester > DTC';
$string['cfg_logo_pdf'] = 'Institution logo';
$string['cfg_logo_hint'] = 'PNG or JPG recommended, at least 200×80 px. Used in the preview and PDF.';
$string['cfg_current_logo'] = 'Current logo';
$string['cfg_remove_logo'] = 'Remove current logo';
$string['cfg_no_logo'] = 'No logo has been uploaded yet.';
$string['cfg_section_avaliacao'] = 'Assessment Rules';
$string['cfg_section_reports'] = 'Report scoring';
$string['cfg_nota_aprovacao'] = 'Pass grade';
$string['cfg_limiar_exame'] = 'Exam threshold (%)';
$string['cfg_palavras_fraude'] = 'Fraud keywords';
$string['cfg_palavras_fraude_hint'] = 'Comma-separated. E.g.: FR,FRAUDE,FRAUD';
$string['cfg_activar_especial'] = 'Enable Special Exam';
$string['cfg_incluir_fr'] = 'Include students with FR';
$string['cfg_section_colunas'] = 'List Columns';
$string['cfg_codigo_estudante'] = 'Student code';
$string['cfg_email_estudante'] = 'Student email';
$string['cfg_observacoes'] = 'Notes';
$string['cfg_assinatura'] = 'Signature';
$string['cfg_section_header_fields'] = 'Header fields';
$string['cfg_show_discipline'] = 'Course';
$string['cfg_show_period'] = 'Academic period';
$string['cfg_show_teacher'] = 'Teacher';
$string['cfg_show_count'] = 'Enrolled count';
$string['cfg_show_group'] = 'Class';
$string['cfg_show_date'] = 'Date and time';
$string['cfg_section_rodape'] = 'Footer';
$string['cfg_assinatura_esq'] = 'Left signature';
$string['cfg_assinatura_dir'] = 'Right signature';
$string['cfg_footer_note'] = 'Footer note';
$string['cfg_footer_note_hint'] = 'Optional text displayed in the list footer.';
$string['cfg_open_unified'] = 'Open report settings';
$string['cfg_cancelar'] = 'Cancel';
$string['cfg_guardar'] = 'Save Changes';
$string['cfg_saved_msg'] = 'Settings saved successfully.';
$string['exame_normal'] = 'Normal Exam';
$string['exame_recorrencia'] = 'Resit Exam';
$string['exame_especial'] = 'Special Exam';
$string['exame'] = 'Exam';
$string['listas_count'] = '{$a} list(s)';
$string['imprimir'] = 'Print';
$string['lp_disciplina'] = 'COURSE';
$string['lp_periodo'] = 'PERIOD';
$string['lp_docente'] = 'TEACHER';
$string['lp_inscritos'] = 'ENROLLED';
$string['lp_inscritos_n'] = '{$a} students';
$string['lp_turma'] = 'CLASS';
$string['lp_data'] = 'DATE';
$string['lp_sem_turma'] = 'No class';
$string['lp_numero'] = 'No.';
$string['lp_codigo'] = 'Code';
$string['lp_nome_completo'] = 'Full Name';
$string['acesso_rapido_2cliques'] = '⚡ Quick access (2 clicks)';
$string['relatorio_actividade_docentes'] = 'Teacher Activity Report';
$string['ultimos_x_dias'] = 'Last {$a} days';
$string['mensagens_forum'] = 'Forum posts';
$string['doc_forum_title'] = 'Forum participation';
$string['doc_forum_help'] = 'Includes all existing forums in the teacher\'s courses, even with no discussions, hidden or created by other people. Existing discussions are counted without a date limit. Participation counts only posts written by the teacher in the selected period.';
$string['doc_forum_window'] = 'Participation in the last {$a} days. Posts = discussions started + replies. The existence of a forum alone does not add to the teacher\'s score.';
$string['doc_forum_messages'] = 'Teacher posts';
$string['doc_forum_coverage'] = 'Participation in {$a->participated} of {$a->total} forums';
$string['doc_forum_topics'] = 'Discussions started';
$string['doc_forum_replies'] = 'Replies';
$string['doc_forum_last'] = 'Last post in the period';
$string['doc_forum_none'] = 'No forums in these courses';
$string['doc_forum_no_posts'] = 'No posts in the period';
$string['doc_forums_total'] = 'Existing forums';
$string['doc_forums_participated'] = 'Forums with participation';
$string['doc_score_formula'] = 'Score = activities×3 + resources×2 + grading×4 + teacher posts×1';
$string['relatorio_risco_abandono'] = 'Student inactivity report';
$string['sem_acesso_ha_mais'] = 'No access for more than {$a} days';
$string['dias_sem_acesso'] = 'Days without access';
$string['nunca'] = 'Never';
$string['x_dias'] = '{$a} days';
$string['cobertura_avaliacao_disciplinas'] = 'Course Assessment Scores';
$string['meta_gerado_via'] = 'Target: {$a->target} points · Generated on {$a->date} via Learning Analytics';
$string['codigo'] = 'Code';
$string['meta'] = 'Target';
$string['relatorio_acessos_actividades'] = 'Activity Access Report';
$string['gerado_x'] = 'Generated: {$a}';
$string['seccao'] = 'Section';
$string['utilizadores_unicos'] = 'Unique Users';
$string['total_visualizacoes'] = 'Total Views';
$string['relatorio_acessos_detalhe'] = 'Access Report - Detail per Student';
$string['nome_estudante'] = 'Student Name';
$string['visualizacoes'] = 'Views';
$string['primeiro_acesso'] = 'First Access';
$string['relatorio_acessos_todas'] = 'Access Report - All Courses';
$string['estudantes_com_acesso'] = 'Students w/ Access';
$string['inscritos'] = 'Enrolled';
$string['cobertura_pct'] = 'Coverage %';

$string['scope_platform'] = 'Platform overall';

// Additional interface strings kept in the language pack so the report UI
// never falls back to Portuguese when the site language is English.
$string['reports'] = 'Reports';
$string['refresh'] = 'Refresh';
$string['retry'] = 'Try again';
$string['clear'] = 'Clear';
$string['select_period_first'] = 'Select an execution period first';
$string['no_courses'] = 'No courses';
$string['all_courses_count'] = 'All courses ({$a})';
$string['search_results_for'] = 'Results for "{$a}"';
$string['no_course_matches'] = 'No course matches "{$a}"';
$string['showing_courses'] = 'Showing {$a->shown} of {$a->total} results - keep typing';
$string['no_results'] = 'No results';
$string['refine_search'] = 'Refine the search to see more...';
$string['scope_access_label'] = 'Access scope';
$string['scope_platform_label'] = 'Platform overall';
$string['scope_courses_label'] = 'By course';
$string['no_access_more_than'] = 'No access for more than';
$string['days'] = 'days';
$string['courses_count'] = '{$a} courses';
$string['activities_count'] = '{$a} activities';
$string['filtered_count'] = '· {$a->shown} of {$a->total}';
$string['since_platform_start'] = 'Views from retained, processed logs';
$string['last'] = 'Last';
$string['average_per_student'] = 'Average/student';
$string['no_view_data_period'] = 'No view data for this period.';
$string['no_view_data'] = 'No view data';
$string['no_interaction_log'] = 'No interaction recorded. Check that the Standard Logstore is enabled.';
$string['activity_questionnaires'] = 'Quizzes';
$string['activity_forums'] = 'Forums';
$string['activity_pages'] = 'Pages';
$string['activity_quiz'] = 'Quiz';
$string['activity_assignment'] = 'Assignment';
$string['activity_file'] = 'File';
$string['activity_url'] = 'URL';
$string['activity_page'] = 'Page';
$string['activity_forum'] = 'Forum';
$string['activity_folder'] = 'Folder';
$string['activity_lesson'] = 'Lesson';
$string['activity_wiki'] = 'Wiki';
$string['open_moodle_grade'] = 'Open in Moodle for grading';
$string['course_not_found'] = 'Course not found';
$string['section_n'] = 'Section {$a}';
$string['invalid_operation'] = 'Invalid operation';
$string['request_failed'] = 'Could not load the data. Check your session and connection.';
$string['invalid_response'] = 'Invalid server response.';
$string['invalid_json_response'] = 'The response does not contain valid data. Check whether your session is still active.';
$string['request_too_long'] = 'The request took too long. Try again.';
$string['no_emails_copy'] = 'No emails to copy';
$string['emails_copied_client'] = '{$a} email(s) copied - paste them into your email client';
$string['copy_emails_prompt'] = 'Copy the emails:';
$string['message_confirm'] = 'Open the message page for {$a} student(s)? It will open the first one; use Moodle Messages for bulk contact.';
$string['all_students_recent'] = 'All students have accessed recently!';
$string['no_students_without_access'] = 'No students without access in the last {$a} days.';
$string['show_more_remaining'] = 'Show more ({$a} remaining)';
$string['search_student_course'] = 'Student, course...';
$string['search_teacher_course'] = 'Teacher, course...';
$string['score_target'] = 'Score target';
$string['assessment_by_course'] = 'Assessment by course';
$string['no_courses_scope'] = 'No courses found in this scope.';
$string['loading_submissions'] = 'Loading submissions...';
$string['no_submissions_activity'] = 'No submissions for this activity.';
$string['assessable_activities'] = 'Assessable activities';
$string['no_assessable_activities'] = 'This course has no assessable activities.';
$string['assessment_by_course_short'] = 'Assessment by course';
$string['attention_required'] = 'Needs attention';
$string['up_to_date'] = 'Up to date';
$string['open_in_moodle'] = 'Open in Moodle';
$string['submitted'] = 'Submitted';
$string['graded_short'] = 'Graded';
$string['pending_short'] = 'Pending grading';
$string['older_than_days'] = 'Over 7 days';
$string['category_subcategory'] = 'Sub-category';
$string['period_days'] = 'Period (days)';
$string['last_days'] = 'Last {$a} days';
$string['no_teachers_scope'] = 'No teachers found in this scope.';
$string['high_activity'] = 'High activity';
$string['moderate_activity'] = 'Moderate activity';
$string['low_activity'] = 'Low activity';
$string['exam_period'] = 'Exam session';
$string['settings'] = 'Settings';
$string['normal_all_admitted'] = 'All eligible students';
$string['recurrence_failed_average'] = 'Students who failed the average';
$string['special_failed_both'] = 'Students who failed both';
$string['scope_and_export'] = 'Scope and export';
$string['class'] = 'Class';
$string['single_list'] = 'Single list';
$string['split_groups'] = 'Split by classes ({$a})';
$string['attendance_hint_start'] = 'Select an execution period to begin. Without a course selected, lists are generated for all courses in the scope (one sheet/page per course, split by class when available).';
$string['attendance_hint_course'] = 'List for "{$a}" - choose "Single list", "Split by classes" or a specific class.';
$string['attendance_hint_descendants'] = 'Generates lists for courses at the selected level, including sub-categories.';
$string['attendance_hint_direct'] = 'Generates lists for courses directly associated with the selected category.';
$string['download_pdf'] = 'Download PDF';
$string['export_excel'] = 'Export Excel';

// Inactivity indicators for platform management.
$string['risk_management_title'] = 'Follow-up by platform management';
$string['risk_management_help'] = 'Indicators of students without recent access, to help management prioritise follow-up.';
$string['risk_scope_platform'] = 'Access to the platform overall. Each student is counted once.';
$string['risk_scope_courses'] = 'Access to the selected courses. The same student may be counted in several courses.';
$string['risk_unit_students'] = 'students';
$string['risk_unit_records'] = 'student/course records';
$string['risk_critical_label'] = 'Critical inactivity';
$string['risk_alert_label'] = 'Inactivity alert';
$string['risk_warn_label'] = 'Inactivity warning';
$string['risk_critical_range'] = 'Over 30 days without access, or no recorded access.';
$string['risk_alert_range'] = '16 to 30 days without access.';
$string['risk_warn_range'] = 'Up to 15 days without access.';
$string['risk_total_label'] = 'Total to follow up';
$string['risk_total_range'] = 'No access for over {$a} days, or no recorded access.';
$string['risk_no_access_record'] = 'No recorded access';
$string['risk_level'] = 'Inactivity level';

// Assignment inventory and grading progress.
$string['doc_assign_title'] = 'Understanding assignment grading';
$string['doc_assign_progress'] = 'Grading progress';
$string['doc_assign_help'] = 'Includes every assignment in the courses, whoever created it. Progress is graded submissions divided by received submissions. Only the current attempt is counted, and older pending work remains visible. An assignment with no submissions is not considered complete.';
$string['doc_assign_groups_help'] = 'A team submission counts once and is graded when all eligible members have been assessed. The overall card counts each assignment once, even when several teachers share a course.';
$string['doc_assign_window'] = 'The teacher\'s own recorded assessments and score refer to the last {$a} days. Grading progress shows the current state of all submissions in the courses.';
$string['doc_assign_existing'] = 'existing assignments';
$string['doc_assign_total'] = 'Existing assignments';
$string['doc_assign_received'] = 'Received submissions';
$string['doc_assign_corrected'] = 'Graded submissions';
$string['doc_assign_pending'] = 'Pending grading';
$string['doc_assign_coverage'] = '{$a->corrected} of {$a->submitted} submissions graded';
$string['doc_assign_no_assignments'] = 'No assignments in these courses';
$string['doc_assign_no_submissions'] = 'No submissions';
$string['doc_assign_not_started'] = 'Not started';
$string['doc_assign_in_progress'] = 'In progress';
$string['doc_assign_complete'] = 'Complete';
$string['doc_assign_own'] = 'Teacher assessments ({$a} days)';
$string['doc_assign_own_header'] = 'Teacher assessments in the period';
$string['doc_assign_view'] = 'View assignments';
$string['doc_assign_team'] = 'Team';
$string['doc_assign_individual'] = 'Individual';
$string['doc_assign_offline'] = 'No online submission';
$string['doc_assign_percent'] = 'Grading (%)';
$string['doc_assign_type'] = 'Submission type';
$string['doc_assign_sheet'] = 'Assignments';
$string['doc_assign_name'] = 'Assignment';
$string['doc_course_open'] = 'Open {$a} in a new tab';
$string['doc_course_more'] = 'View more courses ({$a})';
$string['doc_forum_view'] = 'View forums';
$string['doc_forum_name'] = 'Forum';
$string['doc_forum_sheet'] = 'Forums';
$string['doc_forum_existing_topics'] = 'Existing discussions';
$string['doc_forum_empty'] = 'No discussions';
$string['doc_forum_with_participation'] = 'Participated in the period';
$string['doc_forum_without_participation'] = 'No participation in the period';
$string['doc_forum_participation'] = 'Teacher participation';
$string['doc_forum_period'] = 'Participation in the last {$a} days';
$string['doc_forum_open'] = 'Open forum {$a} in a new tab';
$string['doc_forum_visibility'] = 'Activity visibility';
$string['doc_forum_visible'] = 'Visible activity';
$string['doc_forum_hidden'] = 'Hidden activity';
$string['score_section'] = 'Teacher scoring';
$string['score_settings_help'] = 'Set points per action, the maximum score and score levels. The rules apply to all courses and reports generated after saving.';
$string['score_weight_activities'] = 'Points per activity created';
$string['score_weight_resources'] = 'Points per resource published';
$string['score_weight_grading'] = 'Points per assessment attributed to the teacher';
$string['score_weight_forums'] = 'Points per teacher forum post';
$string['score_maximum'] = 'Maximum score';
$string['score_moderate'] = 'Moderate level starts at';
$string['score_high'] = 'High level starts at';
$string['score_weight_hint'] = 'Whole number from 0 to 100. Use 0 to award no points for this criterion.';
$string['score_threshold_hint'] = 'The moderate threshold must be lower than the high threshold, and the high threshold must not exceed the maximum score.';
$string['score_error_weight'] = 'Enter a whole number between 0 and 100.';
$string['score_error_maximum'] = 'Enter a whole-number maximum between 2 and 100000.';
$string['score_error_threshold'] = 'Enter a whole-number threshold between 1 and 100000.';
$string['score_error_order'] = 'Thresholds must satisfy: 1 ≤ moderate < high ≤ maximum score.';
$string['score_correct_errors'] = 'Correct the highlighted values. Scoring settings have not been saved.';
$string['score_rules_help'] = 'Each activity or resource created by the teacher counts once in the period. Repeated edits add no points and a resource is not also counted as an activity. Assessments and posts count only for the teacher to whom they are attributed.';
$string['score_logs_help'] = 'Activity and resource creation depends on event records still available in Moodle. Visiting a course awards no points. A criterion with zero weight remains visible in activity counts.';
$string['score_configure'] = 'Configure scoring';
$string['score_progress'] = 'Against maximum';
$string['score_view'] = 'View calculation by course';
$string['score_dialog_title'] = 'Score calculation by course';
$string['score_close'] = 'Close';
$string['score_period'] = 'Actions counted in the last {$a} days';
$string['score_course'] = 'Course';
$string['score_activities'] = 'Activities created';
$string['score_resources'] = 'Resources published';
$string['score_graded'] = 'Teacher assessments';
$string['score_forum_posts'] = 'Forum posts';
$string['score_raw'] = 'Calculated points';
$string['score_final'] = 'Final score';
$string['score_count'] = 'Count';
$string['score_weight'] = 'Weight';
$string['score_points'] = 'Points';
$string['score_calculation_hint'] = 'For each criterion: count × weight = points. Zero values indicate no counted actions or a weight set to zero.';
$string['score_scope_note'] = 'Each course score applies the maximum to its calculated points. The teacher total sums calculated points across the selected courses and applies the maximum once.';
$string['score_level_none'] = 'No score';
$string['score_level_low'] = 'Low';
$string['score_level_moderate'] = 'Moderate';
$string['score_level_high'] = 'High';
$string['score_sheet'] = 'Score by course';

// Privacy API: stored files and Moodle export audit events.
$string['privacy:metadata:files'] = 'Institution logos are stored in the Moodle Files API, with the uploading user ID and file metadata. Logos uploaded before version 1.5.2 may have no recorded owner.';
$string['privacy:metadata:files:userid'] = 'The ID of the user who uploaded the logo.';
$string['privacy:metadata:files:filename'] = 'The name supplied for the uploaded logo file.';
$string['privacy:metadata:files:content'] = 'The contents of the uploaded institution logo.';
$string['privacy:metadata:files:timecreated'] = 'The time the logo file was created.';
$string['privacy:metadata:files:timemodified'] = 'The time the logo file was last modified.';
$string['privacy:metadata:logs'] = 'Report export events are sent to enabled Moodle log stores. Export, deletion and retention of these events are managed by those log stores.';
$string['privacy:metadata:logs:userid'] = 'The ID of the user who requested a report export.';
$string['privacy:metadata:logs:timecreated'] = 'The time of the report export event.';
$string['privacy:metadata:logs:ip'] = 'The IP address recorded by the Moodle event and log system, where enabled.';
$string['privacy:metadata:logs:other'] = 'The report type and the export endpoint name. Report rows and filter values are not included in this event.';
$string['privacy:export:logos'] = 'Uploaded institution logos';
$string['close'] = 'Close';
$string['search_course'] = 'Search for a course...';
$string['search'] = 'Search...';
$string['filter'] = 'Filter...';
$string['search_course_category'] = 'Course, teacher, category...';
$string['search_student'] = 'Search for a student...';
$string['all_types'] = 'All types';
$string['activity_files'] = 'Files';
$string['access_enrolled'] = 'Access / Enrolled';
$string['users'] = 'Users';
$string['bar'] = 'Bar';
$string['coverage_short'] = 'Scores';
$string['first'] = 'First';
$string['no_activity_access'] = 'No user has accessed this activity.';
$string['export'] = 'Export';
$string['loading_all_courses'] = 'Loading all courses...';
$string['courses_filtered_count'] = '{$a->shown} of {$a->total} courses';
$string['activities_filtered_count'] = '{$a->shown} of {$a->total} activities';
$string['filtered_suffix'] = ' (filtered)';
$string['calculating'] = 'Calculating...';
$string['loading_risk'] = 'Identifying students without recent access...';
$string['loading_teachers'] = 'Calculating teacher activity...';
$string['records_threshold'] = '{$a->n} student/course records · {$a->d}-day threshold';
$string['not_available'] = 'N/A';
$string['detail'] = 'Detail';
$string['lp_signature_teacher'] = 'The Teacher';
$string['lp_signature_head'] = 'The Head of Department';
$string['page_number'] = 'Page {$a}';
$string['unsupported_format'] = 'Unsupported format.';
$string['no_students_found'] = 'No students found.';
$string['attendance_list'] = 'Attendance List';
$string['attendance_filename'] = 'AttendanceList';
$string['has_quiz'] = 'Has quiz?';
$string['participating_students'] = 'Participating students';
$string['fraud'] = 'Fraud';
$string['dashboard_chart_counts'] = '{$a->assessments} assessments · {$a->graded} with grades';

// Dashboard presentation; these counts describe grade items, not submission completion.
$string['dashboard_overview'] = 'Overview';
$string['dashboard_scope'] = 'All courses on the platform. Open a report below to filter by academic period and category.';
$string['dashboard_target'] = 'Assessment target: {$a} points';
$string['dashboard_courses_hint'] = 'Excludes the site home course';
$string['dashboard_students_hint'] = 'Each student counted once';
$string['dashboard_with_grades'] = 'Assessments with grades';
$string['dashboard_without_grades'] = 'Assessments without grades';
$string['dashboard_assessment_share'] = '{$a->percent}% of {$a->total} assessments';
$string['dashboard_top_hint'] = 'The eight courses with the most assessments. Select a name to open the course.';
$string['dashboard_status_hint'] = 'Based on grades recorded in the gradebook';
$string['dashboard_grades_help'] = 'An assessment counts as having grades when at least one grade has been recorded. This does not mean that every submission has been graded. An assessment without grades may have no submissions.';
$string['dashboard_categories_hint'] = 'The five categories with the most assessments, using the category where each course is stored.';
$string['dashboard_review_title'] = 'Courses to review';
$string['dashboard_review_hint'] = 'Courses with assessments without grades or an assessment plan total different from the target.';
$string['dashboard_showing'] = 'Showing {$a->shown} of {$a->total}';
$string['dashboard_no_review'] = 'No courses need review under these criteria.';
$string['dashboard_no_teacher'] = 'No teacher assigned directly to this course';
$string['dashboard_state_both'] = 'Target mismatch · no grades';
$string['dashboard_state_score'] = 'Target mismatch';
$string['dashboard_reports_title'] = 'Open a report';
$string['dashboard_coverage_sub'] = 'Assessment points and grading progress';
$string['dashboard_assessments_sub'] = 'Content, grading progress and teacher contacts';
$string['dashboard_attendance_sub'] = 'Exam attendance lists in PDF and Excel';
$string['dashboard_empty_title'] = 'No courses to display yet';
$string['dashboard_empty_description'] = 'The dashboard will show data when courses are available on the platform. The site home course is excluded.';
$string['logo_invalid'] = 'The logo must be a PNG or JPEG image.';

// Transfer from the author's previous component.
$string['migration_title'] = 'Transfer previous settings';
$string['migration_help'] = 'Install this component alongside the previous version before transferring its settings. Existing settings and logo areas in the new installation are retained. The previous installation remains available until you verify the transfer.';
$string['migration_complete_help'] = 'The transfer is complete. Verify the reports, settings, permissions and logos in this installation before uninstalling the previous component. Historical export logs remain in Moodle; old bookmarks must be updated.';
$string['migration_permissions_help'] = 'This transfer replaces all permissions of the new component with the previous permissions, including access restrictions and context overrides. Default grants absent in the previous installation are removed. Only this site\'s custom menu links to the previous component are updated.';
$string['migration_counts'] = 'Transfer summary (logo counts include directory records)';
$string['migration_item'] = 'Item';
$string['migration_count'] = 'Count';
$string['migration_settingscopied'] = 'Settings to copy / copied';
$string['migration_settingskept'] = 'Existing settings retained';
$string['migration_permissions'] = 'Permission records to transfer / transferred';
$string['migration_filescopied'] = 'Logo file and directory records to copy / copied';
$string['migration_fileskept'] = 'Legacy logo records skipped (destination retained)';
$string['migration_menulinks'] = 'Custom menu links to update / updated';
$string['migration_action'] = 'Transfer settings and permissions';
$string['migration_review'] = 'Review transfer';
$string['migration_back'] = 'Return to settings';
$string['migration_success'] = 'The previous settings, permissions and logos were transferred successfully.';
$string['migration_unavailable'] = 'No compatible previous installation of Joaquim Mulima\'s Learning Analytics was found. This transfer tool does not import the unrelated public plugin that uses the previous component name. A fresh installation can be configured normally.';
$string['migration_busy'] = 'Another transfer is in progress. Try again after it finishes.';
$string['migration_failed'] = 'The transfer could not be completed. The database changes were rolled back. Check the Moodle logs and try again.';

// Assessment readiness report, added in 1.1.0.
$string['mulima_analytics:viewassessments'] = 'View assessment readiness and teacher contacts';
$string['nav_avaliacoes_l'] = 'Assessments';
$string['nav_avaliacoes_s'] = 'Content and grading checks';
$string['assessment_title'] = 'Assessment monitoring';
$string['assessment_subtitle'] = 'Content, grading progress, courses without assessments and teacher contacts';
$string['assessment_name'] = 'Assessment';
$string['assessment_choose_scope'] = 'Choose an execution period and category to check the assessments in that scope.';
$string['assessment_scope_totals'] = 'Totals for the selected category and course scope.';
$string['assessment_total'] = 'Assessments';
$string['assessment_empty_count'] = 'Missing content';
$string['assessment_hidden_count'] = 'Hidden assessments';
$string['assessment_attention'] = 'Records to review';
$string['assessment_all'] = 'All records';
$string['assessment_all_types'] = 'All types';
$string['assessment_type_quiz'] = 'Quiz';
$string['assessment_type_assign'] = 'Assignment';
$string['assessment_questions'] = 'Questions';
$string['assessment_not_applicable'] = 'N/A';
$string['assessment_findings'] = 'Findings and visibility';
$string['assessment_no_questions'] = 'No questions added';
$string['assessment_hidden_activity'] = 'Activity hidden';
$string['assessment_hidden_section'] = 'Section hidden';
$string['assessment_hidden_course'] = 'Course hidden';
$string['assessment_hidden_category'] = 'Category hidden';
$string['assessment_disabled_module'] = 'Activity type disabled';
$string['assessment_visible'] = 'Shown on course page';
$string['assessment_restricted'] = 'Access restrictions configured';
$string['assessment_stealth'] = 'Available by direct link';
$string['assessment_dates'] = 'Dates';
$string['assessment_opens'] = 'Opens';
$string['assessment_deadline'] = 'Due / end date';
$string['assessment_closes'] = 'Access / submission cutoff';
$string['assessment_no_dates'] = 'No dates configured';
$string['assessment_scheduled'] = 'Scheduled for later';
$string['assessment_closed'] = 'Closing date passed';
$string['assessment_updated'] = 'Last updated';
$string['assessment_teachers'] = 'Course teachers';
$string['assessment_no_teacher'] = 'No teacher role found';
$string['assessment_no_email'] = 'No valid email available';
$string['assessment_prepare_email'] = 'Prepare email';
$string['assessment_open'] = 'Open assessment';
$string['assessment_activity_link'] = 'Assessment link';
$string['assessment_course_link'] = 'Course link';
$string['assessment_copy_notice'] = 'Copy notice';
$string['assessment_notice_copied'] = 'Notice copied.';
$string['assessment_contact_subject'] = 'Assessment review: {$a}';
$string['assessment_contact_body'] = 'Dear teacher,

During the review of the course {$a->course}, we found the following in the assessment "{$a->name}":
{$a->findings}

Please confirm whether this configuration matches the assessment plan and make any necessary adjustments.

Assessment: {$a->url}
Course: {$a->courseurl}

Thank you.';
$string['assessment_search'] = 'Search assessment, course or teacher';
$string['assessment_refresh'] = 'Refresh';
$string['assessment_reading'] = 'How to read this report';
$string['assessment_help'] = 'Quizzes require questions added to the quiz, including random questions. A description or attachment does not replace quiz questions. Assignments have content when instructions, statement attachments, or both are present. The description and activity instructions are checked; student submissions and feedback files do not count as statement attachments. Empty editor formatting is ignored. The courses-without-assessments filter follows the selected type: Quiz finds courses without quizzes; Assignment finds courses without assignments; All types finds courses with neither. Forums, resources and manual gradebook items do not substitute for quizzes or assignments in this check. Quizzes of every question type, hidden activities and activities with missing content count as existing; missing content is checked separately. Visibility, dates and access restrictions are listed separately; scheduling and direct-link access are not faults by themselves. Individual access, question-bank quality and user/group date overrides are not evaluated.';
$string['assessment_teacher_help'] = 'Teachers shown are enrolled in the course with an editing or non-editing teacher role assigned in the course itself, and may not be the assessment authors. Prepare email opens a draft in your email program. No messages are sent automatically.';
$string['assessment_no_matches'] = 'No records match these filters. Choose All records to see the complete inventory.';
$string['assessment_previous'] = 'Previous';
$string['assessment_next'] = 'Next';
$string['assessment_page'] = 'Page {$a->page} of {$a->pages}';
$string['assessment_result_count'] = '{$a->shown} of {$a->total} records';
$string['assessment_checked'] = 'Checked:';

$string['component_name_conflict'] = 'The source component belongs to another plugin. This report suite cannot import that product.';

// Expanded assessment monitoring, 1.2.0.
$string['assessment_content'] = 'Content / statement';
$string['assessment_grading'] = 'Grading progress';
$string['assessment_pending_count'] = 'Assessments pending grading';
$string['assessment_type_none'] = 'Course';
$string['assessment_no_instructions'] = 'No instructions or statement attachment';
$string['assessment_pending_grading'] = 'Submitted work awaiting grading';
$string['assessment_instructions_present'] = 'Instructions present';
$string['assessment_instructions_absent'] = 'No instructions entered';
$string['assessment_attachment_count'] = 'Statement attachments: {$a}';
$string['assessment_question_count'] = 'Questions added: {$a}';
$string['assessment_content_missing'] = 'Content missing';
$string['assessment_grading_not_started'] = 'Grading not started';
$string['assessment_grading_in_progress'] = 'Grading in progress';
$string['assessment_grading_complete'] = 'Grading complete';
$string['assessment_grading_no_submissions'] = 'No submissions received';
$string['assessment_grading_offline'] = 'Offline assignment';
$string['assessment_grading_not_applicable'] = 'Not applicable';
$string['assessment_grading_counts'] = 'Corrected: {$a->corrected} of {$a->submitted}';
$string['assessment_pending_number'] = 'Assessments awaiting grading: {$a}';
$string['assessment_answer_backlog'] = 'Answers pending grading: {$a->pending} of {$a->total}';
$string['assessment_oldest_pending'] = 'Oldest pending submission: {$a} days';
$string['assessment_unit_attempts'] = 'Completed quiz attempts';
$string['assessment_unit_submissions'] = 'Current submitted assignments';
$string['assessment_unit_groups'] = 'Submitted group assignments';
$string['assessment_open_grading'] = 'Open grading';
$string['assessment_grading_summary'] = 'Corrected: {$a->corrected} of {$a->submitted} ({$a->unit}), {$a->percent}%; pending: {$a->pending}';
$string['assessment_grading_help'] = 'The percentage is corrected work divided by received work. Quizzes count completed non-preview attempts; automatic grading counts, while answers still needing grading keep an attempt pending. Multiple attempts by one student count separately. Assignments use the current submitted attempt, including old pending work; drafts and reopened attempts are excluded. A group submission counts once and is complete when its eligible members are graded. Zero is a valid mark. No submissions and offline assignments do not receive a fabricated completion percentage. Grading complete does not mean grades have been released. Pending age is counted from the submission update or quiz completion, not the assignment due date.';
$string['assessment_contact_body_course'] = 'Dear teacher,

During the review of the course {$a->course}, no assessments were identified. Please confirm the assessment plan and add or configure the required activities.

Course: {$a->courseurl}

Thank you.';
$string['assessment_instructions'] = 'Instructions';
$string['assessment_attachments'] = 'Statement attachments';
$string['assessment_received'] = 'Received';
$string['assessment_corrected'] = 'Corrected';
$string['assessment_pending_total'] = 'Pending grading';
$string['assessment_grading_percent'] = 'Corrected (%)';
$string['assessment_unit'] = 'Counting unit';
$string['assessment_pending_days'] = 'Oldest pending (days)';

// Pending assessment student details.
$string['assessment_pending_view'] = 'View students awaiting grading';
$string['assessment_pending_title'] = 'Assessments awaiting grading';
$string['assessment_pending_close'] = 'Close';
$string['assessment_pending_search'] = 'Search by student name';
$string['assessment_pending_student'] = 'Student';
$string['assessment_pending_submission'] = 'Submission';
$string['assessment_pending_reason'] = 'Reason for pending grading';
$string['assessment_pending_summary'] = '{$a->students} students; {$a->units} assessments awaiting grading ({$a->unit}).';
$string['assessment_pending_help'] = 'Each pending evaluation corresponds to a submitted attempt or assignment, not an individual question. Current submissions are listed oldest first. A student may have several quiz attempts. Group rows show only members awaiting grading; groups with no eligible members are flagged separately.';
$string['assessment_pending_empty'] = 'No pending assessments found. Grading may have changed since loading the report. Refresh the report to update its totals.';
$string['assessment_pending_no_matches'] = 'No students match this search.';
$string['assessment_pending_permission'] = 'You need permission to view grading in this activity to see student details.';
$string['assessment_pending_anonymous'] = 'Student identities are protected by anonymous marking. This list requires permission to view anonymous student identities.';
$string['assessment_pending_groups'] = 'Your access is limited to separate groups. Open Moodle grading to consult the groups available to you.';
$string['assessment_pending_no_members'] = 'No eligible students in this submission group';
$string['assessment_pending_default_group'] = 'Default submission group';
$string['assessment_pending_attempt'] = 'Attempt {$a}';
$string['assessment_pending_age'] = 'Submitted {$a} days ago';
$string['assessment_pending_ungraded'] = 'No valid grade recorded';
$string['assessment_pending_resubmitted'] = 'Submission updated after grading';
$string['assessment_pending_workflow'] = 'Grading workflow not complete';
$string['assessment_pending_evaluation'] = 'Assessment awaiting grading';
$string['assessment_pending_attempt_total'] = 'Assessment total not yet calculated';
$string['assessment_pending_open'] = 'Open for review';
$string['assessment_pending_retry'] = 'Try again';
$string['assessment_pending_results'] = '{$a->total} records; page {$a->page} of {$a->pages}';

// Consolidated teacher notices, 1.2.2.
$string['assessment_notices'] = 'Notices by teacher';
$string['assessment_notice_recipient'] = 'Recipient';
$string['assessment_notice_preview'] = 'Message for the teacher';
$string['assessment_notice_copy_all'] = 'Copy complete notice';
$string['assessment_notice_greeting'] = 'Dear teacher {$a},';
$string['assessment_notice_percent'] = 'Grading progress: {$a}%';
$string['assessment_notice_long_email'] = 'Long message: copy the complete notice. Prepare email opens only the recipient and subject; paste the message into the email body.';
$string['assessment_notice_email_help'] = 'Prepare email opens a draft in your email application.';

// Filter-matched factual notices, 1.2.3.
$string['assessment_notice_help'] = 'Includes only records matching the active category, course, status, type and search filters, across all pages. The message presents the data for the selected status. Review it before sharing. No message is sent automatically.';
$string['assessment_notice_intro'] = 'As part of academic monitoring, the team reviewed the assessments in the courses listed below. We are sharing the findings recorded on the platform for your consideration.';
$string['assessment_notice_closing'] = 'Thank you for your attention and cooperation in reviewing this information.

Kind regards,
The academic monitoring team';
$string['assessment_notice_none'] = 'No records with an identified teacher match the active filters.';
$string['assessment_notice_summary'] = '{$a->records} selected records across {$a->courses} courses.';
$string['assessment_notice_subject'] = 'Academic monitoring: assessment review';
$string['assessment_notice_filters'] = 'Scope of the review: {$a->status}.
Assessment type: {$a->type}.';
$string['assessment_notice_search'] = 'Search: {$a}';
$string['assessment_no_assessments'] = 'No quizzes or assignments';
$string['assessment_no_assessments_count'] = 'Courses without quizzes or assignments';
$string['assessment_no_assessments_course'] = 'No quiz or assignment identified in this course';
$string['assessment_no_quizzes'] = 'No quizzes';
$string['assessment_no_quizzes_count'] = 'Courses without quizzes';
$string['assessment_no_quizzes_course'] = 'No quiz identified in this course';
$string['assessment_no_assignments'] = 'No assignments';
$string['assessment_no_assignments_count'] = 'Courses without assignments';
$string['assessment_no_assignments_course'] = 'No assignment identified in this course';
$string['assessment_no_missing_courses'] = 'All courses in this scope contain at least one assessment of the selected type.';
$string['assessment_no_assessment_rows'] = 'No quizzes or assignments to detail in this scope.';

// Quiz grading scales, 1.2.8.
$string['assessment_score_filter'] = 'Different scoring scales';
$string['assessment_score_maximum'] = 'Quiz maximum grade';
$string['assessment_score_questions'] = 'Total question marks';
$string['assessment_score_recorded'] = 'Total recorded by Moodle';
$string['assessment_score_status'] = 'Scoring scale';
$string['assessment_score_scaled'] = 'Proportional conversion to the maximum grade. Different scales do not mean missing marks.';
$string['assessment_score_same'] = 'The maximum grade and total question marks match.';
$string['assessment_score_no_points'] = 'There are no question marks to calculate the conversion.';
$string['assessment_score_ungraded'] = 'The quiz maximum grade is zero; the quiz does not award a positive final grade.';
$string['assessment_score_inconsistent'] = 'The question total differs from the total recorded by Moodle. No conversion is shown for these values.';
$string['assessment_score_formula'] = 'Final grade = (marks earned / {$a->questions}) × {$a->maximum}.';

// Context-specific, counted teacher notices, 1.2.9.
$string['assessment_notice_intro_one'] = 'As part of academic monitoring, the team reviewed the course listed below. We are sharing the findings for your consideration.';
$string['assessment_notice_intro_many'] = 'As part of academic monitoring, the team reviewed the {$a} courses listed below. We are sharing the findings for your consideration.';
$string['assessment_notice_context_all'] = 'This report lists the quizzes and assignments matching the selected filters, with their recorded content, availability and grading information.';
$string['assessment_notice_context_attention'] = 'This report brings together the situations flagged for follow-up by the selected filters. Each course lists the recorded findings, including the absence of quizzes or assignments where applicable.';
$string['assessment_notice_context_empty'] = 'The review covers missing content: quizzes without questions or assignments without both instructions and task attachments. The details below identify the findings for each assessment.';
$string['assessment_notice_context_hidden'] = 'The review covers assessments that are hidden or whose availability is affected by their section, course, category or module. The details below identify the recorded condition in each case.';
$string['assessment_notice_context_pending'] = 'Assessments with submissions or completed attempts awaiting grading were identified. The details below show the received, graded and pending quantities for each assessment.';
$string['assessment_notice_context_notstarted'] = 'The assessments below have submissions or completed attempts, but none are recorded as fully graded. The details show the quantities awaiting grading.';
$string['assessment_notice_context_inprogress'] = 'Some submissions or completed attempts in the assessments below are graded and others remain pending. The recorded progress is shown for each assessment.';
$string['assessment_notice_context_complete'] = 'The submissions or completed attempts counted in the assessments below are recorded as graded. This describes grading completion and does not confirm that grades have been published.';
$string['assessment_notice_context_nosubmissions'] = 'No submitted work or completed attempts were counted in the assessments below. This does not establish whether drafts or attempts in progress exist.';
$string['assessment_notice_context_noassessments'] = 'The review checked for the presence of assessments. Below we identify the assessment type not found on the platform, according to the selected filters.';
$string['assessment_notice_context_restricted'] = 'The assessments below have access conditions configured. This records the configuration without concluding that access is blocked for all students.';
$string['assessment_notice_context_stealth'] = 'The assessments below are available through a direct link but are not shown on the course page.';
$string['assessment_notice_context_scales'] = 'The maximum grade differs from the total question marks in the quizzes below. We show the values and available scaling information; this difference alone does not indicate an error.';
$string['assessment_notice_courses_one'] = '{$a} course';
$string['assessment_notice_courses_many'] = '{$a} courses';
$string['assessment_notice_quizzes_one'] = '{$a} quiz';
$string['assessment_notice_quizzes_many'] = '{$a} quizzes';
$string['assessment_notice_assignments_one'] = '{$a} assignment';
$string['assessment_notice_assignments_many'] = '{$a} assignments';
$string['assessment_notice_scope_count'] = 'Message scope: {$a}.';
$string['assessment_notice_inventory'] = 'Assessments included in this message: {$a}.';
$string['assessment_notice_join'] = ' and ';
$string['assessment_notice_course'] = 'Course: {$a}';
$string['assessment_notice_type'] = 'Assessment type: {$a}.';
$string['assessment_notice_missing_all'] = 'No quizzes or assignments were identified in this course. Identified total: 0 quizzes and 0 assignments.';
$string['assessment_notice_missing_quiz'] = 'No quizzes were identified in this course. Identified total: 0 quizzes. This check does not cover assignments.';
$string['assessment_notice_missing_assign'] = 'No assignments were identified in this course. Identified total: 0 assignments. This check does not cover quizzes.';
$string['assessment_notice_oldest_one'] = 'Oldest pending item: {$a} day';
$string['assessment_notice_oldest_many'] = 'Oldest pending item: {$a} days';
$string['assessment_notice_pending_one'] = 'Assessment awaiting grading: {$a}';
$string['assessment_notice_pending_many'] = 'Assessments awaiting grading: {$a}';

// Streamable pilot diagnostic, 1.2.11.
$string['video_probe_title'] = 'Video lesson diagnostic';
$string['video_probe_intro'] = 'Pilot test of communication with Streamable videos in Page resources.';
$string['video_probe_back'] = 'Back to Accesses';
$string['video_probe_help'] = 'Enter a Page URL from this Moodle or its course-module ID. The diagnostic accepts a Page with exactly one Streamable video and does not change its content.';
$string['video_probe_page'] = 'Page URL or course-module ID';
$string['video_probe_load'] = 'Test video lesson';
$string['video_probe_invalid'] = 'Enter a valid ID or a Page URL from this Moodle (mod/page/view.php?id=...).';
$string['video_probe_missing'] = 'No compatible HTTPS Streamable iframe was found in this Page. Check its embed code.';
$string['video_probe_multiple'] = 'Multiple Streamable videos were found. This pilot requires a Page with one video.';
$string['video_probe_steps'] = 'Start the video, play for about 15 seconds, pause and resume. Then seek forward and switch tabs for a few seconds. Copy the diagnostic when done. Autoplay is disabled only in this test copy.';
$string['video_probe_no_storage'] = 'This pilot does not collect student data or save viewing times. Results stay on this page and disappear when it is closed. The video still loads from Streamable.';
$string['video_probe_waiting'] = 'Waiting for the player to respond.';
$string['video_probe_timeout'] = 'No player confirmation received yet. The result is inconclusive; check that the video loads and try playing it.';
$string['video_probe_ready'] = 'Communication confirmed. Play and pause the video to verify its events.';
$string['video_probe_signals'] = 'Playback, pause, position and duration signals received. Copy the diagnostic to validate the next stage. This is not yet a viewing-time measurement.';
$string['video_probe_copied'] = 'Diagnostic copied.';
$string['video_probe_copy_failed'] = 'Select and copy the diagnostic text manually.';
$string['video_probe_report'] = 'Diagnostic result';
$string['video_probe_copy'] = 'Copy diagnostic';
$string['video_probe_events'] = 'Events';
$string['video_probe_position'] = 'Last reported position (seconds)';
$string['video_probe_duration'] = 'Reported duration (seconds)';
$string['video_probe_advertised'] = 'Events advertised by the player';
$string['video_probe_observed'] = 'Events actually received';
$string['video_probe_visibility'] = 'Page visibility';
$string['video_probe_visible'] = 'Visible';
$string['video_probe_hidden'] = 'In background';
$string['video_probe_error'] = 'The player reported an error. Copy the diagnostic for analysis.';
$string['video_probe_js'] = 'Enable JavaScript to run this diagnostic.';
$string['video_probe_pageid'] = 'Page ID';

// Automatic video inventory, 1.2.12.
$string['video_inventory_mode'] = 'Analysis type';
$string['video_inventory_title'] = 'Streamable video lessons';
$string['video_inventory_page'] = 'Page / video lesson';
$string['video_inventory_views'] = 'Page accesses';
$string['video_inventory_users'] = 'Distinct users';
$string['video_inventory_time'] = 'Playback time';
$string['video_inventory_actions'] = 'Actions';
$string['video_inventory_count'] = 'Videos in the Page';
$string['video_inventory_uncollected'] = 'Not collected yet';
$string['video_inventory_open'] = 'Open Page';
$string['video_inventory_diagnostic'] = 'Video diagnostic';
$string['video_inventory_details'] = 'View accesses';
$string['video_inventory_empty'] = 'No Pages with Streamable videos were found within the selected filters.';
$string['video_inventory_multiple'] = 'This Page contains {$a} videos; the individual diagnostic requires one video.';
$string['video_inventory_results'] = '{$a->total} Pages with video; page {$a->page} of {$a->pages}.';
$string['video_inventory_help'] = 'Automatic discovery of Streamable videos in visible Page activities within the selected scope. Access counts use existing Moodle logs and may include teachers or managers. Opening a Page does not confirm video playback. Time sums playback recorded since version 1.2.13 in visible tabs; it does not prove attention or include historical playback.';

$string['playback_time'] = 'Recorded playback (hh:mm:ss)';
$string['playback_missing'] = 'No playback data';
$string['playback_note'] = 'Playback recorded since this update, while the video progresses in a visible browser tab. Replays count again. This is not proof of attention; historical page views cannot supply playback time.';

$string['privacy:metadata:playback'] = 'Playback sessions: user, activity, video, random session identifier, recorded seconds and creation/update times. This table does not collect IP addresses.';

$string['playback_status_waiting'] = 'Waiting for video signals.';
$string['playback_status_playing'] = 'Recording playback';
$string['playback_status_saved'] = 'Saved in Moodle';
$string['playback_status_error'] = 'Playback time could not be saved.';
$string['playback_status_blocked'] = 'Log in as sessions do not record student playback. Use a direct session.';
$string['playback_status_missing'] = 'A single Streamable video was not found on this Page.';
$string['playback_status_idle'] = 'Playback is recorded when the video progresses in this visible tab.';

$string['migration_playbacks'] = 'Playback sessions to copy / copied';

$string['course_access_source_help'] = 'Last course access uses Moodle’s course-access record; platform access uses the account’s last access. These records can update with a short delay. Missing records mean no recorded access, not proof that a person never accessed the course.';

// Background access summaries.
$string['index_task'] = 'Prepare activity access summaries';
$string['index_building'] = 'Initial preparation: {$a->progress}%. Waiting for cron processing.';
$string['index_updating'] = 'Updating: {$a->progress}%. Last completed: {$a->date}. Totals may change.';
$string['index_ready'] = 'Accesses processed as of {$a->date}.';
$string['index_stale'] = 'Last updated: {$a->date}. Check cron and the access summary task.';
$string['index_not_ready'] = 'Access summaries are still being prepared. Check cron and try again after completion.';
$string['index_error'] = 'Could not retrieve processing status. Please try again.';
$string['index_status'] = 'Data status';
$string['index_refresh'] = 'Refresh results';
$string['privacy:metadata:index'] = 'View summaries by user and activity. After erasure, a minimal user identifier and log cutoff prevent deleted history from being restored.';

$string['access_reload_required'] = 'This report has been updated. Reload the page to continue.';

$string['coverage_reload_required'] = 'The assessment scores report has been updated. Reload this page to continue.';

$string['risk_reload_required'] = 'The inactivity report has been updated. Reload this page to continue.';

$string['teachers_reload_required'] = 'The teacher report has been updated. Reload this page to continue.';

$string['assessment_reload_required'] = 'Assessment filters have been updated. Reload this page to continue.';

$string['attendance_reload_required'] = 'Attendance filters have been updated. Reload this page to continue.';

$string['settings_reload_required'] = 'Settings have been updated. Reload this page to continue.';

$string['settings_copy_prompt'] = 'Copy the menu line:';

$string['playback_reload_required'] = 'Video recording has been updated. Reload this page to continue.';

$string['course_detail_title'] = 'Course assessment details';
$string['course_detail_open'] = 'Open course';
$string['course_detail_empty'] = 'No assessments to show for this course.';

$string['attendance_no_assigned_teacher'] = 'No teacher assigned';

$string['attendance_preview_pdf'] = 'Preview PDF';

// Exam attendance sheet.
$string['attendance_exam_sheet'] = 'EXAM ATTENDANCE LIST';
$string['attendance_student_id'] = 'Student ID';
$string['attendance_student_name'] = 'Name';
$string['attendance_date'] = 'Date';
$string['attendance_time'] = 'Time';
$string['attendance_exam_points'] = 'Maximum exam grade';
$string['attendance_supervised_by'] = 'Supervised by';
$string['attendance_exam_points_hint'] = 'Maximum exam grade printed on the sheet. Leave blank to use 1200. This does not change grades.';
$string['attendance_exam_points_invalid'] = 'Enter a whole number from 1 to 99999999 or leave blank to use 1200.';

// Coverage points and grading detail.
$string['coverage_points_activities'] = 'Points: {$a}';
$string['coverage_grade_pending'] = 'No final grade';

$string['coverage_grade_setup'] = 'Gradebook setup';

$string['attendance_print_layout'] = 'Print layout';
$string['attendance_split_classes'] = 'One list per class';
$string['attendance_single_course'] = 'Single list per course';

$string['coverage_teachers'] = 'Teachers';
$string['coverage_no_teacher'] = 'No teacher assigned';

$string['coverage_plan_inside'] = 'Included in the plan';
$string['coverage_plan_outside'] = 'Outside the assessment plan';
$string['coverage_plan_unknown'] = 'Assessment plan not identified';
$string['coverage_plan_unverified'] = 'Placement not verified';
$string['coverage_plan_found'] = 'Plan identified';
$string['coverage_plan_outside_count'] = 'Outside plan: {$a}';
$string['coverage_plan_outside_names'] = 'Activities outside the plan';
$string['assessment_export_full'] = 'Export full XLSX';
$string['assessment_export_simple'] = 'Export simple XLSX';
$string['assessment_pending_list'] = 'Assessments with pending grading in the course (students)';
$string['assessment_pending_list_groups'] = '{$a->name}: {$a->count} groups';
$string['assessment_pending_list_item'] = '{$a->name}: {$a->count}';
