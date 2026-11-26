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
 * Portuguese language strings.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['ajax_error'] = 'Não foi possível concluir a operação. Tente novamente ou contacte o administrador.';
$string['eventreportexported'] = 'Relatório Learning Analytics exportado';
$string['mulima_analytics:exportdata'] = 'Exportar dados dos relatórios Learning Analytics';
$string['mulima_analytics:manageattendance'] = 'Configurar listas de presença';
$string['mulima_analytics:view'] = 'Ver os relatórios Learning Analytics (permissão legada)';
$string['mulima_analytics:viewaccesses'] = 'Ver o relatório de acessos';
$string['mulima_analytics:viewattendance'] = 'Ver listas de presença';
$string['mulima_analytics:viewcoverage'] = 'Ver o relatório de pontuação de avaliação';
$string['mulima_analytics:viewdashboard'] = 'Ver o painel geral Learning Analytics';
$string['mulima_analytics:viewrisk'] = 'Ver estudantes em risco';
$string['mulima_analytics:viewteachers'] = 'Ver a actividade dos docentes';
$string['pagetitle'] = 'Learning Analytics';
$string['pluginname'] = 'Learning Analytics';

// ── Settings ──────────────────────────────────────────────────
$string['maxpoints'] = 'Pontuação máxima da frequência';
$string['maxpoints_desc'] = 'Valor padrão para a pontuação máxima da frequência (Plano de Avaliação).';
$string['viewheading'] = 'Quem pode ver o relatório';
$string['viewheading_desc'] = 'O arquétipo Gestor tem sempre acesso e não aparece na lista abaixo. Escolha aqui outros perfis que também devem poder ver o Learning Analytics inteiro. A alteração aplica-se de imediato a todo o site.';
$string['allowedroles'] = 'Perfis com acesso ao relatório';
$string['allowedroles_desc'] = 'Marque os perfis que devem poder aceder a todas as páginas do Learning Analytics (Painel, Acessos, Pontuação, Em Risco, Docentes, Presenças).';
$string['navheading'] = 'Separador na barra de navegação';
$string['navheading_desc'] = 'Nome usado no Menu Personalizado do tema (Aparência → Definições do tema), a forma suportada pelo Moodle 4+ de ter um separador junto a "Página principal", "Minhas disciplinas", etc. Configura-se de forma mais rápida no painel de acesso rápido (engrenagem no topo da barra lateral).';
$string['navlabel'] = 'Nome do separador';
$string['navlabel_desc'] = 'Texto exibido no separador. Deixe em branco para usar "Learning Analytics".';
$string['categoria_nivel'] = 'Categoria {$a}';
$string['todas_neste_nivel'] = 'Todas neste nível';
$string['todas_disciplinas_nivel'] = 'Todas as disciplinas';

// ── Sidebar navigation ───────────────────────────────────
$string['nav_reports'] = 'Relatórios';
$string['nav_index_l'] = 'Painel';
$string['nav_index_s'] = 'Visão geral';
$string['nav_acessos_l'] = 'Acessos';
$string['nav_acessos_s'] = 'Actividades';
$string['nav_cobertura_l'] = 'Pontuação';
$string['nav_cobertura_s'] = 'Conformidade';
$string['nav_risco_l'] = 'Em Risco';
$string['nav_risco_s'] = 'Alertas';
$string['nav_docentes_l'] = 'Docentes';
$string['nav_docentes_s'] = 'Actividade';
$string['nav_presenca_l'] = 'Presenças';
$string['nav_presenca_s'] = 'Listas';
$string['nav_settings'] = 'Configurações';

// ── Page titles and subtitles ─────────────────────────────
$string['title_index'] = 'Painel de Avaliações';
$string['subtitle_index'] = 'Panorama de avaliações e estudantes inscritos nas disciplinas da plataforma';
$string['title_acessos'] = 'Acessos a Actividades';
$string['subtitle_acessos'] = 'Histórico de visualizações por estudante nos logs conservados e processados';
$string['title_cobertura'] = 'Pontuação de Avaliação';
$string['subtitle_cobertura'] = 'Pontuação das disciplinas face à meta e correcções pendentes por actividade';
$string['title_risco'] = 'Estudantes sem acesso';
$string['subtitle_risco'] = 'Indicadores de inactividade dos estudantes para a gestão da plataforma';
$string['title_docentes'] = 'Actividade dos Docentes';
$string['subtitle_docentes'] = 'Publicações, correcções e interacções por docente e período';
$string['title_presenca'] = 'Listas de Presença';
$string['subtitle_presenca'] = 'Geração de listas de presença para exames - PDF e Excel';
$string['title_permissoes'] = 'Acesso Rápido';

// ── Shared filters ──────────────────────────────
$string['filtros'] = 'Filtros';
$string['periodo_execucao'] = 'Período de Execução';
$string['subcategoria'] = 'Sub-categoria';
$string['disciplina'] = 'Disciplina';
$string['todas_categorias'] = '- Todas as categorias -';
$string['todas'] = '- Todas -';
$string['seleccione'] = '- Seleccione -';
$string['pesquisar_disciplinas'] = 'Pesquisar entre {$a} disciplinas...';
$string['todas_disciplinas'] = '- Todas as disciplinas -';
$string['a_carregar'] = 'A carregar...';
$string['erro_carregar_categorias'] = 'Erro ao carregar categorias';
$string['erro_carregar'] = 'Erro ao carregar';

// ── Common buttons and actions ────────────────────────────────────────
$string['ver'] = 'Ver';
$string['voltar'] = 'Voltar';
$string['exportar_xlsx'] = 'Exportar XLSX';
$string['descarregar_pdf'] = 'Descarregar PDF';
$string['mensagem'] = 'Mensagem';
$string['contactar_todos'] = 'Contactar todos';
$string['copiar_emails'] = 'Copiar emails';
$string['emails_copiados'] = '{$a} email(s) copiados';
$string['sem_emails'] = 'Sem emails para copiar';
$string['mostrar_mais'] = 'Mostrar mais ({$a} restantes)';
$string['erro_rede'] = 'Erro de rede';

// ── Common status badges ──────────────────────────────────────────
$string['critico'] = 'Crítico';
$string['alerta'] = 'Alerta';
$string['aviso'] = 'Aviso';
$string['nunca_acedeu'] = 'Nunca acedeu';
$string['sempre'] = 'Sempre';
$string['conforme'] = 'Conforme';
$string['abaixo_meta'] = 'Abaixo da meta';
$string['acima_meta'] = 'Acima da meta';
$string['requer_atencao'] = 'Requer atenção';
$string['avaliado'] = 'Avaliado';
$string['por_avaliar'] = 'Por avaliar';
$string['em_dia'] = 'Em dia';
$string['sem_submissoes'] = 'Sem submissões';
$string['activa'] = 'Alta actividade';
$string['moderada'] = 'Moderada';
$string['baixa'] = 'Baixa';
$string['inactivo'] = 'Inactivo';

// ── Quick access (permissoes.php) ────────────────────────────────
$string['qap_back'] = 'Voltar ao Learning Analytics';
$string['qap_menu_title'] = 'Separador no topo do site';
$string['qap_menu_desc'] = 'Adiciona o relatório ao Menu Personalizado do tema - a forma oficialmente suportada pelo Moodle 4+ de ter um separador junto a "Página principal", "Minhas disciplinas", etc.';
$string['qap_menu_name'] = 'Nome';
$string['qap_menu_add'] = 'Adicionar automaticamente';
$string['qap_menu_update'] = 'Actualizar no menu';
$string['qap_menu_copy'] = 'Copiar linha';
$string['qap_menu_inmenu'] = '✓ No menu';
$string['qap_menu_notinmenu'] = 'Não adicionado';
$string['qap_menu_added'] = 'Adicionado ao menu do tema!';
$string['qap_menu_hint'] = 'O botão escreve directamente na configuração do tema - não precisas de sair desta página. Se preferires fazer manualmente, copia a linha e cola em {$a}.';
$string['qap_menu_hint_link'] = 'Definições do tema → Menu personalizado';
$string['qap_roles_title'] = 'Quem pode ver o relatório';
$string['qap_roles_loading'] = 'A carregar perfis...';
$string['qap_roles_none'] = 'Nenhum perfil disponível.';
$string['qap_role_protected'] = 'Arquétipo protegido - tem sempre acesso';
$string['qap_access_granted'] = 'Acesso concedido';
$string['qap_access_removed'] = 'Acesso removido';
$string['qap_name_updated'] = 'Nome actualizado';
$string['qap_line_copied'] = 'Linha copiada!';
$string['qap_advanced'] = 'Definições avançadas (pontuação, época de exame, etc.)';
$string['qap_verifying'] = 'A verificar...';
$string['qap_generating'] = 'A gerar...';
$string['meta_ok_corrigir'] = 'Meta OK · corrigir';
$string['sem_submissoes_act'] = 'Sem submissões nesta actividade.';
$string['alta'] = 'Alta';
$string['todos'] = 'Todos';
$string['na_meta'] = 'Na meta';
$string['fora_meta'] = 'Fora da meta';
$string['com_pendentes'] = 'Com pendentes';
$string['com_actividade'] = 'Com actividade';
$string['sem_actividade'] = 'Sem actividade';
$string['disciplinas'] = 'Disciplinas';
$string['por_corrigir'] = 'Por corrigir';
$string['trabalhos_corrigidos'] = 'Trabalhos corrigidos';
$string['estudantes'] = 'Estudantes';
$string['docentes_lbl'] = 'Docentes';
$string['total_em_risco'] = 'Total em risco';
$string['estudante'] = 'Estudante';
$string['categoria'] = 'Categoria';
$string['ultimo_acesso'] = 'Último acesso';
$string['sem_acesso'] = 'Sem acesso';
$string['nivel'] = 'Nível';
$string['accao'] = 'Acção';
$string['docente'] = 'Docente';
$string['actividades_criadas'] = 'Actividades criadas';
$string['recursos_publicados'] = 'Recursos publicados';
$string['forum_mensagens'] = 'Fórum · mensagens';
$string['pontuacao'] = 'Pontuação';
$string['actividade'] = 'Actividade';
$string['avaliaveis'] = 'Avaliáveis';
$string['avaliados'] = 'Avaliados';
$string['submetidos'] = 'Submetidos';
$string['tipo'] = 'Tipo';
$string['pontos'] = 'Pontos';
$string['estado'] = 'Estado';
$string['contacto'] = 'Contacto';
$string['submetido_em'] = 'Submetido em';
$string['nota'] = 'Nota';
$string['disciplinas_s'] = 'Disciplina(s)';
$string['actividades'] = 'Actividades';
$string['criadas'] = 'criadas';
$string['recursos'] = 'Recursos';
$string['publicados'] = 'publicados';
$string['trabalhos'] = 'Trabalhos';
$string['corrigidos'] = 'corrigidos';
$string['forum'] = 'Fórum';
$string['mensagens'] = 'mensagens';
$string['critico_dias'] = 'Crítico: mais de 30 dias sem acesso';
$string['alerta_dias'] = 'Alerta: 16 a 30 dias sem acesso';
$string['aviso_dias'] = 'Aviso: até 15 dias sem acesso';
$string['distribuicao_nivel_risco'] = 'Distribuição por nível de risco';
$string['estudantes_sem_acesso'] = 'Estudantes sem acesso';
$string['estudantes_limiar'] = '{$a->n} estudantes · limiar {$a->d} dias';
$string['corrigidas_de'] = 'Corrigidas / {$a} avaliações';
$string['pendentes'] = 'Pendentes';
$string['top_disciplinas_avaliacoes'] = 'Top Disciplinas - Avaliações';
$string['sem_dados'] = 'Sem dados';
$string['estado_avaliacoes'] = 'Estado das Avaliações';
$string['corrigidas'] = 'corrigidas';
$string['sem_submissao'] = 'Sem submissão';
$string['pct_do_total'] = '% do total';
$string['avaliacoes'] = 'avaliações';
$string['avaliacoes_por_categoria'] = 'Avaliações por Categoria';
$string['requer_atencao_titulo'] = 'Requer Atenção';
$string['maximo_configurado'] = 'Máximo configurado: {$a} pts';
$string['soma_pa'] = 'Soma PA';
$string['estado_ok'] = 'OK';
$string['diverge_pendentes'] = 'Diverge + Pendentes';
$string['soma_diverge'] = 'Soma diverge';
$string['qa_acessos_sub'] = 'Visualizações por estudante e actividade';
$string['qa_risco_sub'] = 'Sem acesso nos últimos dias';
$string['qa_docentes_sub'] = 'Publicações, correcções e interacções';
$string['actualizado_em'] = 'Actualizado em {$a}';
$string['sem_categoria_abr'] = 'Sem cat.';
$string['voltar_relatorio'] = 'Voltar ao relatório';
$string['soma_maximos'] = 'Soma máximos';
$string['maximo_esperado'] = 'Máximo esperado';
$string['diferenca'] = 'Diferença';
$string['nota_maxima'] = 'Nota Máxima';
$string['sem_nota'] = 'Sem Nota';
$string['progresso'] = 'Progresso';
$string['sem_nome'] = '(sem nome)';
$string['avaliacao'] = 'Avaliação';
$string['mod_quiz'] = 'Teste';
$string['mod_assign'] = 'Trabalho';
$string['mod_forum'] = 'Fórum';
$string['mod_lesson'] = 'Lição';
$string['mod_workshop'] = 'Workshop';
$string['mod_attendance'] = 'Assiduidade';
$string['mod_scorm'] = 'SCORM';
$string['mod_h5p'] = 'H5P';
$string['voltar_a'] = 'Voltar a {$a}';
$string['nota_maxima_valor'] = 'Nota máxima: {$a}';
$string['total_estudantes'] = 'Total estudantes';
$string['submeteram_sem_nota'] = 'Submeteram sem nota';
$string['submeteram_nao_avaliados'] = 'Submeteram mas não foram avaliados';
$string['nenhum_estudante_inscrito'] = 'Nenhum estudante inscrito nesta disciplina.';
$string['email'] = 'Email';
$string['cfg_sub'] = 'Configurações do plugin';
$string['cfg_page_title'] = 'Configurações dos relatórios';
$string['cfg_page_subtitle'] = 'Personalize a identidade, a pontuação e o conteúdo das listas de presença.';
$string['cfg_permissions_subtitle'] = 'Defina o acesso aos relatórios e a presença do plugin no menu principal do Moodle.';
$string['cfg_advanced_subtitle'] = 'Ajuste as opções técnicas do plugin e as capacidades associadas aos perfis.';
$string['cfg_eyebrow'] = 'Learning Analytics';
$string['cfg_tab_general'] = 'Geral';
$string['cfg_tab_permissions'] = 'Permissões';
$string['cfg_tab_advanced'] = 'Avançadas';
$string['cfg_tab_lists'] = 'Listas';
$string['cfg_tab_listas'] = 'Listas';
$string['cfg_tab_config'] = 'Configurações';
$string['cfg_section_identidade'] = 'Identidade Institucional';
$string['cfg_nome_instituicao'] = 'Nome da instituição';
$string['cfg_sigla'] = 'Sigla';
$string['cfg_periodo_lectivo'] = 'Período Lectivo';
$string['cfg_periodo_placeholder'] = 'Ex: 2026 > 1o Semestre > DTC';
$string['cfg_logo_pdf'] = 'Logótipo institucional';
$string['cfg_logo_hint'] = 'PNG ou JPG recomendado, 200×80 px no mínimo. É utilizado na pré-visualização e no PDF.';
$string['cfg_current_logo'] = 'Logótipo atual';
$string['cfg_remove_logo'] = 'Remover o logótipo atual';
$string['cfg_no_logo'] = 'Ainda não foi carregado nenhum logótipo.';
$string['cfg_section_avaliacao'] = 'Regras de Avaliação';
$string['cfg_section_reports'] = 'Pontuação dos relatórios';
$string['cfg_nota_aprovacao'] = 'Nota de aprovação';
$string['cfg_limiar_exame'] = 'Limiar do exame (%)';
$string['cfg_palavras_fraude'] = 'Palavras-chave de fraude';
$string['cfg_palavras_fraude_hint'] = 'Separadas por vírgula. Ex: FR,FRAUDE,FRAUD';
$string['cfg_activar_especial'] = 'Activar Exame Especial';
$string['cfg_incluir_fr'] = 'Incluir estudantes com FR';
$string['cfg_section_colunas'] = 'Colunas da Lista';
$string['cfg_codigo_estudante'] = 'Código do estudante';
$string['cfg_email_estudante'] = 'Email do estudante';
$string['cfg_observacoes'] = 'Observações';
$string['cfg_assinatura'] = 'Assinatura';
$string['cfg_section_header_fields'] = 'Campos do cabeçalho';
$string['cfg_show_discipline'] = 'Disciplina';
$string['cfg_show_period'] = 'Período letivo';
$string['cfg_show_teacher'] = 'Docente';
$string['cfg_show_count'] = 'Número de inscritos';
$string['cfg_show_group'] = 'Turma';
$string['cfg_show_date'] = 'Data e hora';
$string['cfg_section_rodape'] = 'Rodapé';
$string['cfg_assinatura_esq'] = 'Assinatura esquerda';
$string['cfg_assinatura_dir'] = 'Assinatura direita';
$string['cfg_footer_note'] = 'Nota do rodapé';
$string['cfg_footer_note_hint'] = 'Texto opcional apresentado no rodapé das listas.';
$string['cfg_open_unified'] = 'Abrir configurações dos relatórios';
$string['cfg_cancelar'] = 'Cancelar';
$string['cfg_guardar'] = 'Guardar Alterações';
$string['cfg_saved_msg'] = 'Configurações guardadas com sucesso.';
$string['exame_normal'] = 'Exame Normal';
$string['exame_recorrencia'] = 'Exame de Recorrência';
$string['exame_especial'] = 'Exame Especial';
$string['exame'] = 'Exame';
$string['listas_count'] = '{$a} lista(s)';
$string['imprimir'] = 'Imprimir';
$string['lp_disciplina'] = 'DISCIPLINA';
$string['lp_periodo'] = 'PERÍODO';
$string['lp_docente'] = 'DOCENTE';
$string['lp_inscritos'] = 'INSCRITOS';
$string['lp_inscritos_n'] = '{$a} estudantes';
$string['lp_turma'] = 'TURMA';
$string['lp_data'] = 'DATA';
$string['lp_sem_turma'] = 'Sem turma';
$string['lp_numero'] = 'N.';
$string['lp_codigo'] = 'Código';
$string['lp_nome_completo'] = 'Nome Completo';
$string['acesso_rapido_2cliques'] = '⚡ Acesso rápido (2 cliques)';
$string['relatorio_actividade_docentes'] = 'Relatório de Actividade dos Docentes';
$string['ultimos_x_dias'] = 'Últimos {$a} dias';
$string['mensagens_forum'] = 'Mensagens fórum';
$string['doc_forum_title'] = 'Participação nos fóruns';
$string['doc_forum_help'] = 'Inclui todos os fóruns existentes nas disciplinas do docente, mesmo sem tópicos, ocultos ou criados por outras pessoas. Os tópicos existentes são contados sem limite de data. A participação conta apenas as mensagens publicadas pelo próprio docente no período seleccionado.';
$string['doc_forum_window'] = 'Participação nos últimos {$a} dias. Mensagens = tópicos iniciados + respostas. A existência de um fórum, por si só, não atribui pontuação ao docente.';
$string['doc_forum_messages'] = 'Mensagens do docente';
$string['doc_forum_coverage'] = '{$a->participated} de {$a->total} fóruns com participação';
$string['doc_forum_topics'] = 'Tópicos iniciados';
$string['doc_forum_replies'] = 'Respostas';
$string['doc_forum_last'] = 'Última mensagem no período';
$string['doc_forum_none'] = 'Sem fóruns nestas disciplinas';
$string['doc_forum_no_posts'] = 'Sem publicações no período';
$string['doc_forums_total'] = 'Fóruns existentes';
$string['doc_forums_participated'] = 'Fóruns com participação';
$string['doc_score_formula'] = 'Pontuação = actividades×3 + recursos×2 + correcções×4 + mensagens do docente×1';
$string['relatorio_risco_abandono'] = 'Relatório de inactividade dos estudantes';
$string['sem_acesso_ha_mais'] = 'Sem acesso há mais de {$a} dias';
$string['dias_sem_acesso'] = 'Dias sem acesso';
$string['nunca'] = 'Nunca';
$string['x_dias'] = '{$a} dias';
$string['cobertura_avaliacao_disciplinas'] = 'Pontuação de Avaliação das Disciplinas';
$string['meta_gerado_via'] = 'Meta: {$a->target} pontos · Gerado em {$a->date} via Learning Analytics';
$string['codigo'] = 'Código';
$string['meta'] = 'Meta';
$string['relatorio_acessos_actividades'] = 'Relatório de Acessos a Actividades';
$string['gerado_x'] = 'Gerado: {$a}';
$string['seccao'] = 'Secção';
$string['utilizadores_unicos'] = 'Utilizadores Únicos';
$string['total_visualizacoes'] = 'Total Visualizações';
$string['relatorio_acessos_detalhe'] = 'Relatório de Acessos - Detalhe por Estudante';
$string['nome_estudante'] = 'Nome do Estudante';
$string['visualizacoes'] = 'Visualizações';
$string['primeiro_acesso'] = 'Primeiro Acesso';
$string['relatorio_acessos_todas'] = 'Relatório de Acessos - Todas as Disciplinas';
$string['estudantes_com_acesso'] = 'Estudantes c/ Acesso';
$string['inscritos'] = 'Inscritos';
$string['cobertura_pct'] = 'Cobertura %';

$string['scope_platform'] = 'Plataforma em geral';

// Additional interface strings also used by the filter JavaScript.
$string['reports'] = 'Relatórios';
$string['refresh'] = 'Actualizar';
$string['retry'] = 'Tentar novamente';
$string['clear'] = 'Limpar';
$string['select_period_first'] = 'Seleccione primeiro um período de execução';
$string['no_courses'] = 'Sem disciplinas';
$string['all_courses_count'] = 'Todas as disciplinas ({$a})';
$string['search_results_for'] = 'Resultados para "{$a}"';
$string['no_course_matches'] = 'Nenhuma disciplina corresponde a "{$a}"';
$string['showing_courses'] = 'A mostrar {$a->shown} de {$a->total} resultados - continue a escrever';
$string['no_results'] = 'Nenhum resultado';
$string['refine_search'] = 'Refine a pesquisa para ver mais...';
$string['scope_access_label'] = 'Âmbito de acesso';
$string['scope_platform_label'] = 'Plataforma em geral';
$string['scope_courses_label'] = 'Por disciplinas';
$string['no_access_more_than'] = 'Sem acesso há mais de';
$string['days'] = 'dias';
$string['courses_count'] = '{$a} disciplinas';
$string['activities_count'] = '{$a} actividades';
$string['filtered_count'] = '· {$a->shown} de {$a->total}';
$string['since_platform_start'] = 'Visualizações nos logs conservados e processados';
$string['last'] = 'Último';
$string['average_per_student'] = 'Média/estudante';
$string['no_view_data_period'] = 'Sem dados de visualização neste período.';
$string['no_view_data'] = 'Sem dados de visualização';
$string['no_interaction_log'] = 'Nenhuma interacção registada. Verifique se o Standard Logstore está activo.';
$string['activity_questionnaires'] = 'Questionários';
$string['activity_forums'] = 'Fóruns';
$string['activity_pages'] = 'Páginas';
$string['activity_quiz'] = 'Questionário';
$string['activity_assignment'] = 'Trabalho';
$string['activity_file'] = 'Ficheiro';
$string['activity_url'] = 'URL';
$string['activity_page'] = 'Página';
$string['activity_forum'] = 'Fórum';
$string['activity_folder'] = 'Pasta';
$string['activity_lesson'] = 'Lição';
$string['activity_wiki'] = 'Wiki';
$string['open_moodle_grade'] = 'Abrir no Moodle para corrigir';
$string['course_not_found'] = 'Disciplina não encontrada';
$string['section_n'] = 'Secção {$a}';
$string['invalid_operation'] = 'Operação inválida';
$string['request_failed'] = 'Não foi possível carregar os dados. Verifique a sessão e a ligação.';
$string['invalid_response'] = 'Resposta inválida do servidor.';
$string['invalid_json_response'] = 'A resposta não contém dados válidos. Verifique se a sessão ainda está activa.';
$string['request_too_long'] = 'O pedido demorou demasiado. Pode tentar novamente.';
$string['no_emails_copy'] = 'Sem emails para copiar';
$string['emails_copied_client'] = '{$a} email(s) copiados - cole no seu cliente de email';
$string['copy_emails_prompt'] = 'Copie os emails:';
$string['message_confirm'] = 'Abrir a página de mensagem para {$a} estudante(s)? Será aberto o primeiro; para contacto em massa use as Mensagens do Moodle.';
$string['all_students_recent'] = 'Todos os estudantes têm acesso recente!';
$string['no_students_without_access'] = 'Nenhum estudante sem acesso nos últimos {$a} dias.';
$string['show_more_remaining'] = 'Mostrar mais ({$a} restantes)';
$string['search_student_course'] = 'Estudante, disciplina...';
$string['search_teacher_course'] = 'Docente, disciplina...';
$string['score_target'] = 'Meta de pontuação';
$string['assessment_by_course'] = 'Avaliação por disciplina';
$string['no_courses_scope'] = 'Nenhuma disciplina encontrada neste âmbito.';
$string['loading_submissions'] = 'A carregar submissões...';
$string['no_submissions_activity'] = 'Sem submissões nesta actividade.';
$string['assessable_activities'] = 'Actividades avaliáveis';
$string['no_assessable_activities'] = 'Esta disciplina não tem actividades avaliáveis.';
$string['assessment_by_course_short'] = 'Avaliação por disciplina';
$string['attention_required'] = 'Requer atenção';
$string['up_to_date'] = 'Em dia';
$string['open_in_moodle'] = 'Abrir no Moodle';
$string['submitted'] = 'Submetidos';
$string['graded_short'] = 'Avaliados';
$string['pending_short'] = 'Por avaliar';
$string['older_than_days'] = 'Há mais de 7 dias';
$string['category_subcategory'] = 'Sub-categoria';
$string['period_days'] = 'Período (dias)';
$string['last_days'] = 'Últimos {$a} dias';
$string['no_teachers_scope'] = 'Nenhum docente encontrado neste âmbito.';
$string['high_activity'] = 'Alta actividade';
$string['moderate_activity'] = 'Actividade moderada';
$string['low_activity'] = 'Baixa actividade';
$string['exam_period'] = 'Época de exame';
$string['settings'] = 'Configurações';
$string['normal_all_admitted'] = 'Todos os admitidos';
$string['recurrence_failed_average'] = 'Reprovados na média';
$string['special_failed_both'] = 'Reprovados em ambos';
$string['scope_and_export'] = 'Âmbito e exportação';
$string['class'] = 'Turma';
$string['single_list'] = 'Lista única';
$string['split_groups'] = 'Dividir por turmas ({$a})';
$string['attendance_hint_start'] = 'Seleccione o período de execução para começar. Sem disciplina seleccionada, gera listas de todas as disciplinas do âmbito (uma folha/página por disciplina, divididas por turma quando existam).';
$string['attendance_hint_course'] = 'Lista de "{$a}" - escolha "Lista única", "Dividir por turmas" ou uma turma específica.';
$string['attendance_hint_descendants'] = 'Gera listas das disciplinas do nível escolhido, incluindo as subcategorias.';
$string['attendance_hint_direct'] = 'Gera listas das disciplinas directamente associadas à categoria escolhida.';
$string['download_pdf'] = 'Descarregar PDF';
$string['export_excel'] = 'Exportar Excel';

// Inactivity indicators for platform management.
$string['risk_management_title'] = 'Acompanhamento pela gestão da plataforma';
$string['risk_management_help'] = 'Indicadores de estudantes sem acesso, para a gestão definir prioridades de acompanhamento.';
$string['risk_scope_platform'] = 'Acesso à plataforma em geral. Cada estudante é contado uma única vez.';
$string['risk_scope_courses'] = 'Acesso às disciplinas seleccionadas. O mesmo estudante pode ser contado em várias disciplinas.';
$string['risk_unit_students'] = 'estudantes';
$string['risk_unit_records'] = 'registos estudante/disciplina';
$string['risk_critical_label'] = 'Inactividade crítica';
$string['risk_alert_label'] = 'Alerta de inactividade';
$string['risk_warn_label'] = 'Aviso de inactividade';
$string['risk_critical_range'] = 'Mais de 30 dias sem acesso ou sem acesso registado.';
$string['risk_alert_range'] = '16 a 30 dias sem acesso.';
$string['risk_warn_range'] = 'Até 15 dias sem acesso.';
$string['risk_total_label'] = 'Total a acompanhar';
$string['risk_total_range'] = 'Sem acesso há mais de {$a} dias, ou sem acesso registado.';
$string['risk_no_access_record'] = 'Sem acesso registado';
$string['risk_level'] = 'Nível de inactividade';

// Assignment inventory and grading progress.
$string['doc_assign_title'] = 'Como ler a correcção dos trabalhos';
$string['doc_assign_progress'] = 'Nível de correcção';
$string['doc_assign_help'] = 'Inclui todos os trabalhos das disciplinas, independentemente do autor. O nível corresponde às submissões corrigidas a dividir pelas recebidas. Mostra a tentativa actual e mantém as pendências antigas. Um trabalho sem submissões não é considerado concluído.';
$string['doc_assign_groups_help'] = 'Uma entrega em grupo conta uma vez e fica corrigida quando todos os membros elegíveis têm avaliação. O cartão geral conta cada trabalho uma vez, mesmo com vários docentes na disciplina.';
$string['doc_assign_window'] = 'As avaliações atribuídas ao próprio docente e a sua pontuação referem-se aos últimos {$a} dias. O nível de correcção apresenta a situação actual de todas as submissões das disciplinas.';
$string['doc_assign_existing'] = 'trabalhos existentes';
$string['doc_assign_total'] = 'Trabalhos existentes';
$string['doc_assign_received'] = 'Submissões recebidas';
$string['doc_assign_corrected'] = 'Submissões corrigidas';
$string['doc_assign_pending'] = 'Por corrigir';
$string['doc_assign_coverage'] = '{$a->corrected} de {$a->submitted} submissões corrigidas';
$string['doc_assign_no_assignments'] = 'Sem trabalhos nestas disciplinas';
$string['doc_assign_no_submissions'] = 'Sem submissões';
$string['doc_assign_not_started'] = 'Por iniciar';
$string['doc_assign_in_progress'] = 'Em curso';
$string['doc_assign_complete'] = 'Concluído';
$string['doc_assign_own'] = 'Avaliações pelo docente ({$a} dias)';
$string['doc_assign_own_header'] = 'Avaliações pelo docente no período';
$string['doc_assign_view'] = 'Ver trabalhos';
$string['doc_assign_team'] = 'Em grupo';
$string['doc_assign_individual'] = 'Individual';
$string['doc_assign_offline'] = 'Sem submissão online';
$string['doc_assign_percent'] = 'Correcção (%)';
$string['doc_assign_type'] = 'Tipo de entrega';
$string['doc_assign_sheet'] = 'Trabalhos';
$string['doc_assign_name'] = 'Trabalho';
$string['doc_course_open'] = 'Abrir {$a} num novo separador';
$string['doc_course_more'] = 'Ver mais disciplinas ({$a})';
$string['doc_forum_view'] = 'Ver fóruns';
$string['doc_forum_name'] = 'Fórum';
$string['doc_forum_sheet'] = 'Fóruns';
$string['doc_forum_existing_topics'] = 'Tópicos existentes';
$string['doc_forum_empty'] = 'Sem tópicos';
$string['doc_forum_with_participation'] = 'Com participação no período';
$string['doc_forum_without_participation'] = 'Sem participação no período';
$string['doc_forum_participation'] = 'Participação do docente';
$string['doc_forum_period'] = 'Participação nos últimos {$a} dias';
$string['doc_forum_open'] = 'Abrir o fórum {$a} num novo separador';
$string['doc_forum_visibility'] = 'Visibilidade da actividade';
$string['doc_forum_visible'] = 'Actividade visível';
$string['doc_forum_hidden'] = 'Actividade oculta';
$string['score_section'] = 'Pontuação dos docentes';
$string['score_settings_help'] = 'Defina os pontos por acção, o limite máximo e os níveis de pontuação. As regras aplicam-se a todas as disciplinas e aos relatórios gerados após guardar.';
$string['score_weight_activities'] = 'Pontos por actividade criada';
$string['score_weight_resources'] = 'Pontos por recurso publicado';
$string['score_weight_grading'] = 'Pontos por avaliação atribuída ao docente';
$string['score_weight_forums'] = 'Pontos por mensagem do docente em fóruns';
$string['score_maximum'] = 'Limite máximo de pontos';
$string['score_moderate'] = 'Nível moderado a partir de';
$string['score_high'] = 'Nível alto a partir de';
$string['score_weight_hint'] = 'Valor inteiro de 0 a 100. Use 0 para não atribuir pontos a este critério.';
$string['score_threshold_hint'] = 'O nível moderado deve ser menor que o nível alto, e o nível alto não pode ultrapassar o limite máximo.';
$string['score_error_weight'] = 'Introduza um número inteiro entre 0 e 100.';
$string['score_error_maximum'] = 'Introduza um limite inteiro entre 2 e 100000.';
$string['score_error_threshold'] = 'Introduza um limiar inteiro entre 1 e 100000.';
$string['score_error_order'] = 'Os limiares devem respeitar: 1 ≤ moderado < alto ≤ limite máximo.';
$string['score_correct_errors'] = 'Corrija os valores assinalados. As configurações de pontuação ainda não foram guardadas.';
$string['score_rules_help'] = 'Cada actividade ou recurso criado pelo docente conta uma vez no período. Edições repetidas não acrescentam pontos e um recurso não é contado também como actividade. Avaliações e mensagens contam apenas para o docente a quem estão atribuídas.';
$string['score_logs_help'] = 'A criação de actividades e recursos depende dos registos de eventos ainda disponíveis no Moodle. Aceder à disciplina não atribui pontos. Um critério com peso zero continua visível nas contagens de actividade.';
$string['score_configure'] = 'Configurar pontuação';
$string['score_progress'] = 'Face ao limite';
$string['score_view'] = 'Ver cálculo por disciplina';
$string['score_dialog_title'] = 'Cálculo da pontuação por disciplina';
$string['score_close'] = 'Fechar';
$string['score_period'] = 'Acções contabilizadas nos últimos {$a} dias';
$string['score_course'] = 'Disciplina';
$string['score_activities'] = 'Actividades criadas';
$string['score_resources'] = 'Recursos publicados';
$string['score_graded'] = 'Avaliações pelo docente';
$string['score_forum_posts'] = 'Mensagens em fóruns';
$string['score_raw'] = 'Pontos calculados';
$string['score_final'] = 'Pontuação final';
$string['score_count'] = 'Quantidade';
$string['score_weight'] = 'Peso';
$string['score_points'] = 'Pontos';
$string['score_calculation_hint'] = 'Em cada critério: quantidade × peso = pontos. Os valores zero mostram a ausência de acções contabilizadas ou um peso definido como zero.';
$string['score_scope_note'] = 'A pontuação de cada disciplina aplica o limite aos seus pontos calculados. O total do docente soma os pontos calculados de todas as disciplinas seleccionadas e aplica o limite uma única vez.';
$string['score_level_none'] = 'Sem pontuação';
$string['score_level_low'] = 'Baixa';
$string['score_level_moderate'] = 'Moderada';
$string['score_level_high'] = 'Alta';
$string['score_sheet'] = 'Pontuação por disciplina';

// Privacy API: stored files and Moodle export audit events.
$string['privacy:metadata:files'] = 'Os logótipos da instituição são guardados na Files API do Moodle, com o ID de quem os enviou e os metadados do ficheiro. Os logótipos enviados antes da versão 1.5.2 podem não ter proprietário registado.';
$string['privacy:metadata:files:userid'] = 'O ID do utilizador que enviou o logótipo.';
$string['privacy:metadata:files:filename'] = 'O nome indicado para o ficheiro do logótipo enviado.';
$string['privacy:metadata:files:content'] = 'O conteúdo do logótipo da instituição enviado.';
$string['privacy:metadata:files:timecreated'] = 'A data de criação do ficheiro do logótipo.';
$string['privacy:metadata:files:timemodified'] = 'A data da última alteração do ficheiro do logótipo.';
$string['privacy:metadata:logs'] = 'Os eventos de exportação de relatórios são enviados aos sistemas de logs activos do Moodle. A exportação, eliminação e retenção destes eventos são geridas por esses sistemas.';
$string['privacy:metadata:logs:userid'] = 'O ID do utilizador que pediu a exportação do relatório.';
$string['privacy:metadata:logs:timecreated'] = 'A data do evento de exportação do relatório.';
$string['privacy:metadata:logs:ip'] = 'O endereço IP registado pelo sistema de eventos e logs do Moodle, quando activo.';
$string['privacy:metadata:logs:other'] = 'O tipo de relatório e o nome do ficheiro que processa a exportação. Este evento não inclui linhas do relatório nem valores dos filtros.';
$string['privacy:export:logos'] = 'Logótipos da instituição enviados';
$string['close'] = 'Fechar';
$string['search_course'] = 'Pesquisar disciplina...';
$string['search'] = 'Pesquisar...';
$string['filter'] = 'Filtrar...';
$string['search_course_category'] = 'Disciplina, docente, categoria...';
$string['search_student'] = 'Pesquisar estudante...';
$string['all_types'] = 'Todos os tipos';
$string['activity_files'] = 'Ficheiros';
$string['access_enrolled'] = 'Acesso / Inscritos';
$string['users'] = 'Utilizadores';
$string['bar'] = 'Barra';
$string['coverage_short'] = 'Pontuação';
$string['first'] = 'Primeiro';
$string['no_activity_access'] = 'Nenhum utilizador acedeu a esta actividade.';
$string['export'] = 'Exportar';
$string['loading_all_courses'] = 'A carregar todas as disciplinas...';
$string['courses_filtered_count'] = '{$a->shown} de {$a->total} disciplinas';
$string['activities_filtered_count'] = '{$a->shown} de {$a->total} actividades';
$string['filtered_suffix'] = ' (filtradas)';
$string['calculating'] = 'A calcular...';
$string['loading_risk'] = 'A identificar estudantes sem acesso recente...';
$string['loading_teachers'] = 'A calcular actividade dos docentes...';
$string['records_threshold'] = '{$a->n} registos por disciplina · limiar {$a->d} dias';
$string['not_available'] = 'N/D';
$string['detail'] = 'Detalhe';
$string['lp_signature_teacher'] = 'O Docente';
$string['lp_signature_head'] = 'O Chefe de Departamento';
$string['page_number'] = 'Página {$a}';
$string['unsupported_format'] = 'Formato não suportado.';
$string['no_students_found'] = 'Nenhum estudante encontrado.';
$string['attendance_list'] = 'Lista de Presença';
$string['attendance_filename'] = 'ListaPresenca';
$string['has_quiz'] = 'Tem questionário?';
$string['participating_students'] = 'Estudantes participativos';
$string['fraud'] = 'Fraude';
$string['dashboard_chart_counts'] = '{$a->assessments} avaliações · {$a->graded} com notas';

// Dashboard display: counts refer to assessments rather than individual graded submissions.
$string['dashboard_overview'] = 'Resumo geral';
$string['dashboard_scope'] = 'Todas as disciplinas da plataforma. Abra um relatório abaixo para filtrar por período lectivo e categoria.';
$string['dashboard_target'] = 'Meta de avaliação: {$a} pontos';
$string['dashboard_courses_hint'] = 'Exclui a disciplina da página inicial do site';
$string['dashboard_students_hint'] = 'Cada estudante contado uma vez';
$string['dashboard_with_grades'] = 'Avaliações com notas';
$string['dashboard_without_grades'] = 'Avaliações sem notas';
$string['dashboard_assessment_share'] = '{$a->percent}% de {$a->total} avaliações';
$string['dashboard_top_hint'] = 'As oito disciplinas com mais avaliações. Seleccione o nome para abrir a disciplina.';
$string['dashboard_status_hint'] = 'Com base nas notas registadas na pauta';
$string['dashboard_grades_help'] = 'Uma avaliação é contabilizada como tendo notas quando existe pelo menos uma nota registada. Isso não significa que todas as submissões estejam corrigidas. Uma avaliação sem notas pode ainda não ter submissões.';
$string['dashboard_categories_hint'] = 'As cinco categorias com mais avaliações, considerando a categoria onde cada disciplina está guardada.';
$string['dashboard_review_title'] = 'Disciplinas a rever';
$string['dashboard_review_hint'] = 'Disciplinas com avaliações sem notas ou com uma soma do plano de avaliação diferente da meta.';
$string['dashboard_showing'] = 'A mostrar {$a->shown} de {$a->total}';
$string['dashboard_no_review'] = 'Nenhuma disciplina requer revisão segundo estes critérios.';
$string['dashboard_no_teacher'] = 'Sem docente atribuído directamente à disciplina';
$string['dashboard_state_both'] = 'Meta diferente · sem notas';
$string['dashboard_state_score'] = 'Meta diferente';
$string['dashboard_reports_title'] = 'Abrir um relatório';
$string['dashboard_coverage_sub'] = 'Pontuação das avaliações e progresso da correcção';
$string['dashboard_assessments_sub'] = 'Conteúdo, progresso da correcção e contactos dos docentes';
$string['dashboard_attendance_sub'] = 'Listas de presença para exames em PDF e Excel';
$string['dashboard_empty_title'] = 'Ainda não existem disciplinas para apresentar';
$string['dashboard_empty_description'] = 'O painel apresentará os dados quando existirem disciplinas na plataforma. A disciplina da página inicial do site é excluída.';
$string['logo_invalid'] = 'A logo deve ser uma imagem PNG ou JPEG.';

// Transfer from the author's previous component.
$string['migration_title'] = 'Transferir definições anteriores';
$string['migration_help'] = 'Instale este componente ao lado da versão anterior antes de transferir as definições. As definições e áreas de logótipos já existentes na nova instalação são mantidas. A instalação anterior continua disponível até verificar a transferência.';
$string['migration_complete_help'] = 'A transferência foi concluída. Verifique os relatórios, definições, permissões e logótipos nesta instalação antes de desinstalar o componente anterior. Os registos históricos de exportação continuam no Moodle; os favoritos antigos devem ser actualizados.';
$string['migration_permissions_help'] = 'Esta transferência substitui todas as permissões do novo componente pelas anteriores, incluindo restrições de acesso e excepções por contexto. As permissões iniciais que não existiam na instalação anterior são removidas. Apenas as ligações do menu personalizado deste site para o componente anterior são actualizadas.';
$string['migration_counts'] = 'Resumo da transferência (a contagem de logótipos inclui registos de directórios)';
$string['migration_item'] = 'Elemento';
$string['migration_count'] = 'Quantidade';
$string['migration_settingscopied'] = 'Definições a copiar / copiadas';
$string['migration_settingskept'] = 'Definições existentes mantidas';
$string['migration_permissions'] = 'Registos de permissões a transferir / transferidos';
$string['migration_filescopied'] = 'Registos de ficheiros e directórios de logótipos a copiar / copiados';
$string['migration_fileskept'] = 'Registos de logótipos antigos ignorados (destino mantido)';
$string['migration_menulinks'] = 'Ligações do menu personalizado a actualizar / actualizadas';
$string['migration_action'] = 'Transferir definições e permissões';
$string['migration_review'] = 'Rever transferência';
$string['migration_back'] = 'Voltar às configurações';
$string['migration_success'] = 'As definições, permissões e logótipos anteriores foram transferidos com sucesso.';
$string['migration_unavailable'] = 'Não foi encontrada uma instalação anterior compatível do Learning Analytics de Joaquim Mulima. Esta ferramenta não importa o outro plugin público que usa o nome do componente anterior. Uma instalação nova pode ser configurada normalmente.';
$string['migration_busy'] = 'Está em curso outra transferência. Tente novamente depois de terminar.';
$string['migration_failed'] = 'Não foi possível concluir a transferência. As alterações na base de dados foram revertidas. Consulte os registos do Moodle e tente novamente.';

// Assessment readiness report, added in 1.1.0.
$string['mulima_analytics:viewassessments'] = 'Ver a preparação das avaliações e os contactos docentes';
$string['nav_avaliacoes_l'] = 'Avaliações';
$string['nav_avaliacoes_s'] = 'Conteúdo e correcção';
$string['assessment_title'] = 'Acompanhamento de Avaliações';
$string['assessment_subtitle'] = 'Enunciados, progresso da correcção, disciplinas sem avaliações e contactos dos docentes';
$string['assessment_name'] = 'Avaliação';
$string['assessment_choose_scope'] = 'Seleccione o período de execução e a categoria para verificar as avaliações desse âmbito.';
$string['assessment_scope_totals'] = 'Totais do âmbito de categorias e disciplinas seleccionado.';
$string['assessment_total'] = 'Avaliações';
$string['assessment_empty_count'] = 'Conteúdo em falta';
$string['assessment_hidden_count'] = 'Avaliações ocultas';
$string['assessment_attention'] = 'Registos a rever';
$string['assessment_all'] = 'Todos os registos';
$string['assessment_all_types'] = 'Todos os tipos';
$string['assessment_type_quiz'] = 'Teste / questionário';
$string['assessment_type_assign'] = 'Trabalho';
$string['assessment_questions'] = 'Questões';
$string['assessment_not_applicable'] = 'N/A';
$string['assessment_findings'] = 'Verificação e visibilidade';
$string['assessment_no_questions'] = 'Sem questões adicionadas';
$string['assessment_hidden_activity'] = 'Actividade oculta';
$string['assessment_hidden_section'] = 'Secção oculta';
$string['assessment_hidden_course'] = 'Disciplina oculta';
$string['assessment_hidden_category'] = 'Categoria oculta';
$string['assessment_disabled_module'] = 'Tipo de actividade desactivado';
$string['assessment_visible'] = 'Visível na página da disciplina';
$string['assessment_restricted'] = 'Com restrições de acesso';
$string['assessment_stealth'] = 'Disponível por ligação directa';
$string['assessment_dates'] = 'Datas';
$string['assessment_opens'] = 'Abertura';
$string['assessment_deadline'] = 'Prazo / fim';
$string['assessment_closes'] = 'Limite de acesso / submissão';
$string['assessment_no_dates'] = 'Sem datas configuradas';
$string['assessment_scheduled'] = 'Agendada para mais tarde';
$string['assessment_closed'] = 'Data de fecho ultrapassada';
$string['assessment_updated'] = 'Última alteração';
$string['assessment_teachers'] = 'Docentes da disciplina';
$string['assessment_no_teacher'] = 'Sem função docente identificada';
$string['assessment_no_email'] = 'Sem e-mail válido disponível';
$string['assessment_prepare_email'] = 'Preparar e-mail';
$string['assessment_open'] = 'Abrir avaliação';
$string['assessment_activity_link'] = 'Ligação da avaliação';
$string['assessment_course_link'] = 'Ligação da disciplina';
$string['assessment_copy_notice'] = 'Copiar aviso';
$string['assessment_notice_copied'] = 'Aviso copiado.';
$string['assessment_contact_subject'] = 'Verificação de avaliação: {$a}';
$string['assessment_contact_body'] = 'Caro(a) docente,

Na verificação da disciplina {$a->course}, identificámos o seguinte na avaliação "{$a->name}":
{$a->findings}

Pedimos que confirme se esta configuração está de acordo com o plano de avaliação e efectue os ajustes necessários.

Avaliação: {$a->url}
Disciplina: {$a->courseurl}

Obrigado(a).';
$string['assessment_search'] = 'Pesquisar avaliação, disciplina ou docente';
$string['assessment_refresh'] = 'Actualizar';
$string['assessment_reading'] = 'Como interpretar este relatório';
$string['assessment_help'] = 'Os testes precisam de questões adicionadas ao teste, incluindo as aleatórias. Uma descrição ou um anexo não substitui as questões do teste. Nos trabalhos, basta existir uma instrução, um anexo do enunciado ou ambos. São verificadas a descrição e as instruções da actividade; as submissões dos estudantes e os ficheiros de feedback não contam como anexos do enunciado. A formatação vazia do editor é ignorada. O filtro de disciplinas sem avaliações respeita o tipo seleccionado: Teste / questionário identifica disciplinas sem testes; Trabalho identifica disciplinas sem trabalhos; Todos os tipos identifica disciplinas sem testes nem trabalhos. Fóruns, recursos e itens manuais da pauta não substituem testes ou trabalhos nesta verificação. Testes de qualquer tipo de questão, ocultos ou sem questões, e trabalhos sem enunciado contam como actividades existentes; o conteúdo em falta é analisado separadamente. A visibilidade, as datas e as restrições são apresentadas separadamente; o agendamento e a ligação directa não são falhas por si só. Não se verifica o acesso individual, a qualidade do banco de questões nem as excepções de datas por utilizador ou grupo.';
$string['assessment_teacher_help'] = 'Os docentes apresentados estão inscritos na disciplina com uma função de professor (editor ou não editor) atribuída na própria disciplina, e podem não ser os autores da avaliação. Preparar e-mail abre um rascunho no seu programa de correio. Nenhuma mensagem é enviada automaticamente.';
$string['assessment_no_matches'] = 'Nenhum registo corresponde aos filtros. Seleccione Todos os registos para consultar o inventário completo.';
$string['assessment_previous'] = 'Anterior';
$string['assessment_next'] = 'Seguinte';
$string['assessment_page'] = 'Página {$a->page} de {$a->pages}';
$string['assessment_result_count'] = '{$a->shown} de {$a->total} registos';
$string['assessment_checked'] = 'Verificado em:';

$string['component_name_conflict'] = 'O componente de origem pertence a outro plugin. Esta suite de relatórios não pode importar esse produto.';

// Expanded assessment monitoring, 1.2.0.
$string['assessment_content'] = 'Conteúdo / enunciado';
$string['assessment_grading'] = 'Nível de correcção';
$string['assessment_pending_count'] = 'Avaliações por corrigir';
$string['assessment_type_none'] = 'Disciplina';
$string['assessment_no_instructions'] = 'Sem instruções nem anexo do enunciado';
$string['assessment_pending_grading'] = 'Submissões por corrigir';
$string['assessment_instructions_present'] = 'Instruções presentes';
$string['assessment_instructions_absent'] = 'Sem instruções preenchidas';
$string['assessment_attachment_count'] = 'Anexos do enunciado: {$a}';
$string['assessment_question_count'] = 'Questões adicionadas: {$a}';
$string['assessment_content_missing'] = 'Conteúdo em falta';
$string['assessment_grading_not_started'] = 'Correcção não iniciada';
$string['assessment_grading_in_progress'] = 'Correcção em curso';
$string['assessment_grading_complete'] = 'Correcção concluída';
$string['assessment_grading_no_submissions'] = 'Sem submissões recebidas';
$string['assessment_grading_offline'] = 'Trabalho offline';
$string['assessment_grading_not_applicable'] = 'Não aplicável';
$string['assessment_grading_counts'] = 'Corrigidas: {$a->corrected} de {$a->submitted}';
$string['assessment_pending_number'] = 'Avaliações por corrigir: {$a}';
$string['assessment_answer_backlog'] = 'Respostas por corrigir: {$a->pending} de {$a->total}';
$string['assessment_oldest_pending'] = 'Pendência mais antiga: {$a} dias';
$string['assessment_unit_attempts'] = 'Tentativas concluídas do teste';
$string['assessment_unit_submissions'] = 'Submissões actuais entregues';
$string['assessment_unit_groups'] = 'Submissões de grupo entregues';
$string['assessment_open_grading'] = 'Abrir correcção';
$string['assessment_grading_summary'] = 'Corrigidas: {$a->corrected} de {$a->submitted} ({$a->unit}), {$a->percent}%; por corrigir: {$a->pending}';
$string['assessment_grading_help'] = 'A percentagem corresponde às entregas corrigidas a dividir pelas recebidas. Nos testes, contam as tentativas concluídas que não sejam pré-visualizações; a correcção automática conta, mas as respostas ainda por avaliar mantêm a tentativa pendente. Várias tentativas do mesmo estudante contam separadamente. Nos trabalhos, usa-se a tentativa actual entregue, incluindo pendências antigas; os rascunhos e tentativas reabertas são excluídos. Uma submissão de grupo conta uma vez e fica concluída quando os membros elegíveis estão avaliados. A nota zero é válida. Sem submissões e nos trabalhos offline não se apresenta uma percentagem de conclusão fictícia. Correcção concluída não significa que as notas estejam publicadas. A idade da pendência conta desde a actualização da submissão ou conclusão do teste, não desde a data limite do trabalho.';
$string['assessment_contact_body_course'] = 'Caro(a) docente,

Durante a revisão da disciplina {$a->course}, não foram identificadas avaliações. Pedimos que confirme o plano de avaliação e adicione ou configure as actividades necessárias.

Disciplina: {$a->courseurl}

Obrigado(a).';
$string['assessment_instructions'] = 'Instruções';
$string['assessment_attachments'] = 'Anexos do enunciado';
$string['assessment_received'] = 'Recebidas';
$string['assessment_corrected'] = 'Corrigidas';
$string['assessment_pending_total'] = 'Por corrigir';
$string['assessment_grading_percent'] = 'Correcção (%)';
$string['assessment_unit'] = 'Unidade de contagem';
$string['assessment_pending_days'] = 'Pendência mais antiga (dias)';

// Pending assessment student details.
$string['assessment_pending_view'] = 'Ver estudantes por avaliar';
$string['assessment_pending_title'] = 'Avaliações por corrigir';
$string['assessment_pending_close'] = 'Fechar';
$string['assessment_pending_search'] = 'Pesquisar pelo nome do estudante';
$string['assessment_pending_student'] = 'Estudante';
$string['assessment_pending_submission'] = 'Submissão';
$string['assessment_pending_reason'] = 'Motivo da pendência';
$string['assessment_pending_summary'] = '{$a->students} estudantes; {$a->units} avaliações por corrigir ({$a->unit}).';
$string['assessment_pending_help'] = 'Cada avaliação pendente corresponde a uma tentativa de teste ou trabalho submetido, e não a uma questão individual. As submissões actuais aparecem das mais antigas para as mais recentes. Um estudante pode ter várias tentativas. Nos trabalhos de grupo, aparecem apenas os membros por avaliar; grupos sem membros elegíveis são assinalados separadamente.';
$string['assessment_pending_empty'] = 'Não foram encontradas avaliações por corrigir. A correcção pode ter mudado desde o carregamento do relatório. Actualize o relatório para actualizar os totais.';
$string['assessment_pending_no_matches'] = 'Nenhum estudante corresponde à pesquisa.';
$string['assessment_pending_permission'] = 'Precisa de permissão para consultar a correcção nesta actividade para ver os estudantes.';
$string['assessment_pending_anonymous'] = 'As identidades dos estudantes estão protegidas pela avaliação anónima. Esta lista requer permissão para consultar essas identidades.';
$string['assessment_pending_groups'] = 'O seu acesso está limitado a grupos separados. Abra a página de correcção do Moodle para consultar os grupos a que tem acesso.';
$string['assessment_pending_no_members'] = 'Sem estudantes elegíveis neste grupo de submissão';
$string['assessment_pending_default_group'] = 'Grupo de submissão predefinido';
$string['assessment_pending_attempt'] = 'Tentativa {$a}';
$string['assessment_pending_age'] = 'Submetido há {$a} dias';
$string['assessment_pending_ungraded'] = 'Sem avaliação válida registada';
$string['assessment_pending_resubmitted'] = 'Submissão actualizada após a correcção';
$string['assessment_pending_workflow'] = 'Fluxo de correcção ainda não concluído';
$string['assessment_pending_evaluation'] = 'Avaliação por corrigir';
$string['assessment_pending_attempt_total'] = 'Total da avaliação ainda não calculado';
$string['assessment_pending_open'] = 'Abrir para verificar';
$string['assessment_pending_retry'] = 'Tentar novamente';
$string['assessment_pending_results'] = '{$a->total} registos; página {$a->page} de {$a->pages}';

// Consolidated teacher notices, 1.2.2.
$string['assessment_notices'] = 'Avisos por docente';
$string['assessment_notice_recipient'] = 'Destinatário';
$string['assessment_notice_preview'] = 'Mensagem para o docente';
$string['assessment_notice_copy_all'] = 'Copiar aviso completo';
$string['assessment_notice_greeting'] = 'Caro(a) docente {$a},';
$string['assessment_notice_percent'] = 'Nível de correcção: {$a}%';
$string['assessment_notice_long_email'] = 'Mensagem extensa: copie o aviso completo. Preparar e-mail abre apenas o destinatário e o assunto; cole a mensagem no corpo do e-mail.';
$string['assessment_notice_email_help'] = 'Preparar e-mail abre um rascunho no seu programa de correio.';

// Filter-matched factual notices, 1.2.3.
$string['assessment_notice_help'] = 'Inclui apenas os registos que correspondem aos filtros activos de categorias, disciplina, estado, tipo e pesquisa, em todas as páginas. O texto apresenta os dados do estado seleccionado. Reveja a mensagem antes de a partilhar. Nenhuma mensagem é enviada automaticamente.';
$string['assessment_notice_intro'] = 'No âmbito do acompanhamento pedagógico, a equipa realizou uma verificação das avaliações nas disciplinas abaixo indicadas. Partilhamos as constatações registadas na plataforma para a sua apreciação.';
$string['assessment_notice_closing'] = 'Agradecemos a sua atenção e colaboração no acompanhamento destas informações.

Com os melhores cumprimentos,
A equipa de acompanhamento pedagógico';
$string['assessment_notice_none'] = 'Sem registos com docente identificado nos filtros activos.';
$string['assessment_notice_summary'] = '{$a->records} registos seleccionados em {$a->courses} disciplinas.';
$string['assessment_notice_subject'] = 'Acompanhamento pedagógico: verificação de avaliações';
$string['assessment_notice_filters'] = 'Âmbito da verificação: {$a->status}.
Tipo de avaliação: {$a->type}.';
$string['assessment_notice_search'] = 'Pesquisa: {$a}';
$string['assessment_no_assessments'] = 'Sem testes nem trabalhos';
$string['assessment_no_assessments_count'] = 'Disciplinas sem testes nem trabalhos';
$string['assessment_no_assessments_course'] = 'Nenhum teste ou trabalho identificado nesta disciplina';
$string['assessment_no_quizzes'] = 'Sem testes / questionários';
$string['assessment_no_quizzes_count'] = 'Disciplinas sem testes';
$string['assessment_no_quizzes_course'] = 'Nenhum teste / questionário identificado nesta disciplina';
$string['assessment_no_assignments'] = 'Sem trabalhos';
$string['assessment_no_assignments_count'] = 'Disciplinas sem trabalhos';
$string['assessment_no_assignments_course'] = 'Nenhum trabalho identificado nesta disciplina';
$string['assessment_no_missing_courses'] = 'Todas as disciplinas deste âmbito possuem pelo menos uma avaliação do tipo seleccionado.';
$string['assessment_no_assessment_rows'] = 'Sem testes ou trabalhos para detalhar neste âmbito.';

// Quiz grading scales, 1.2.8.
$string['assessment_score_filter'] = 'Escalas de pontuação diferentes';
$string['assessment_score_maximum'] = 'Nota máxima do teste';
$string['assessment_score_questions'] = 'Total de pontos das questões';
$string['assessment_score_recorded'] = 'Total registado pelo Moodle';
$string['assessment_score_status'] = 'Escala de pontuação';
$string['assessment_score_scaled'] = 'Conversão proporcional para a nota máxima. A diferença entre as escalas não significa falta de pontos.';
$string['assessment_score_same'] = 'A nota máxima e o total de pontos das questões coincidem.';
$string['assessment_score_no_points'] = 'Não existem pontos nas questões para calcular a conversão.';
$string['assessment_score_ungraded'] = 'A nota máxima do teste é zero; o teste não atribui uma nota final positiva.';
$string['assessment_score_inconsistent'] = 'O total das questões difere do total registado pelo Moodle. Não é apresentada uma conversão com estes valores.';
$string['assessment_score_formula'] = 'Nota final = (pontos obtidos / {$a->questions}) × {$a->maximum}.';

// Context-specific, counted teacher notices, 1.2.9.
$string['assessment_notice_intro_one'] = 'No âmbito do acompanhamento pedagógico, a equipa realizou uma verificação na disciplina abaixo indicada. Partilhamos os resultados para a sua apreciação.';
$string['assessment_notice_intro_many'] = 'No âmbito do acompanhamento pedagógico, a equipa realizou uma verificação nas {$a} disciplinas abaixo indicadas. Partilhamos os resultados para a sua apreciação.';
$string['assessment_notice_context_all'] = 'Este relatório apresenta os testes e trabalhos abrangidos pelos filtros seleccionados, com os dados de conteúdo, disponibilidade e correcção registados na plataforma.';
$string['assessment_notice_context_attention'] = 'Este relatório reúne as situações assinaladas para acompanhamento pelos filtros seleccionados. Em cada disciplina, descrevemos os dados encontrados, incluindo a ausência de testes ou trabalhos quando aplicável.';
$string['assessment_notice_context_empty'] = 'A verificação incide sobre conteúdo em falta: testes sem questões ou trabalhos sem instruções e sem anexos de enunciado. Os detalhes abaixo indicam o que foi encontrado em cada avaliação.';
$string['assessment_notice_context_hidden'] = 'A verificação incide sobre avaliações ocultas ou cuja disponibilidade é afectada pela secção, disciplina, categoria ou módulo. Os detalhes abaixo identificam a condição registada em cada caso.';
$string['assessment_notice_context_pending'] = 'Foram identificadas avaliações com submissões ou tentativas concluídas que ainda aguardam correcção. Para apoiar o acompanhamento, apresentamos as quantidades recebidas, corrigidas e por corrigir em cada avaliação.';
$string['assessment_notice_context_notstarted'] = 'Nas avaliações abaixo, existem submissões ou tentativas concluídas, mas nenhuma consta como totalmente corrigida. Os detalhes apresentam as quantidades que aguardam correcção.';
$string['assessment_notice_context_inprogress'] = 'Nas avaliações abaixo, parte das submissões ou tentativas concluídas está corrigida e parte continua por corrigir. Apresentamos o progresso registado em cada avaliação.';
$string['assessment_notice_context_complete'] = 'As submissões ou tentativas concluídas contabilizadas nas avaliações abaixo constam como corrigidas. Este estado refere-se à correcção e não confirma a publicação das notas.';
$string['assessment_notice_context_nosubmissions'] = 'Nas avaliações abaixo, não foram contabilizadas submissões entregues nem tentativas concluídas. Este resultado não permite concluir que não existam rascunhos ou tentativas em curso.';
$string['assessment_notice_context_noassessments'] = 'A verificação incidiu na existência de avaliações. Indicamos abaixo o tipo de avaliação que não foi identificado na plataforma, de acordo com os filtros seleccionados.';
$string['assessment_notice_context_restricted'] = 'As avaliações abaixo possuem condições de acesso configuradas. Os detalhes registam essa configuração, sem concluir que o acesso esteja impedido para todos os estudantes.';
$string['assessment_notice_context_stealth'] = 'As avaliações abaixo estão disponíveis por ligação directa, mas não aparecem na página da disciplina.';
$string['assessment_notice_context_scales'] = 'Nos testes abaixo, a nota máxima difere do total de pontos das questões. Apresentamos os valores e a informação de conversão disponível; esta diferença, por si só, não indica um erro.';
$string['assessment_notice_courses_one'] = '{$a} disciplina';
$string['assessment_notice_courses_many'] = '{$a} disciplinas';
$string['assessment_notice_quizzes_one'] = '{$a} teste';
$string['assessment_notice_quizzes_many'] = '{$a} testes';
$string['assessment_notice_assignments_one'] = '{$a} trabalho';
$string['assessment_notice_assignments_many'] = '{$a} trabalhos';
$string['assessment_notice_scope_count'] = 'Âmbito da mensagem: {$a}.';
$string['assessment_notice_inventory'] = 'Avaliações incluídas nesta mensagem: {$a}.';
$string['assessment_notice_join'] = ' e ';
$string['assessment_notice_course'] = 'Disciplina: {$a}';
$string['assessment_notice_type'] = 'Tipo de avaliação: {$a}.';
$string['assessment_notice_missing_all'] = 'Não foram identificados testes nem trabalhos nesta disciplina. Total identificado: 0 testes e 0 trabalhos.';
$string['assessment_notice_missing_quiz'] = 'Não foram identificados testes nesta disciplina. Total identificado: 0 testes. Esta verificação não abrange trabalhos.';
$string['assessment_notice_missing_assign'] = 'Não foram identificados trabalhos nesta disciplina. Total identificado: 0 trabalhos. Esta verificação não abrange testes.';
$string['assessment_notice_oldest_one'] = 'Pendência mais antiga: {$a} dia';
$string['assessment_notice_oldest_many'] = 'Pendência mais antiga: {$a} dias';
$string['assessment_notice_pending_one'] = 'Avaliação por corrigir: {$a}';
$string['assessment_notice_pending_many'] = 'Avaliações por corrigir: {$a}';

// Streamable pilot diagnostic, 1.2.11.
$string['video_probe_title'] = 'Diagnóstico de videoaulas';
$string['video_probe_intro'] = 'Teste piloto da comunicação com vídeos Streamable em recursos Página.';
$string['video_probe_back'] = 'Voltar a Acessos';
$string['video_probe_help'] = 'Indique o endereço de uma Página deste Moodle ou o seu ID de actividade. O diagnóstico aceita uma Página com um único vídeo Streamable e não altera o seu conteúdo.';
$string['video_probe_page'] = 'Endereço da Página ou ID da actividade';
$string['video_probe_load'] = 'Testar videoaula';
$string['video_probe_invalid'] = 'Indique um ID válido ou o endereço de uma Página deste Moodle (mod/page/view.php?id=...).';
$string['video_probe_missing'] = 'Não foi encontrado um iframe Streamable HTTPS compatível nesta Página. Confirme o código de incorporação.';
$string['video_probe_multiple'] = 'Foram encontrados vários vídeos Streamable. Este piloto requer uma Página com um único vídeo.';
$string['video_probe_steps'] = 'Inicie o vídeo, reproduza durante cerca de 15 segundos, faça pausa e retome. Depois avance no vídeo e mude de separador por alguns segundos. Copie o diagnóstico no fim. A reprodução automática está desactivada apenas nesta cópia de teste.';
$string['video_probe_no_storage'] = 'Este piloto não recolhe dados de estudantes nem guarda tempos de visualização. Os resultados ficam apenas nesta página e desaparecem ao fechá-la. O vídeo continua a ser carregado do Streamable.';
$string['video_probe_waiting'] = 'A aguardar resposta do leitor.';
$string['video_probe_timeout'] = 'Ainda não recebemos confirmação do leitor. O resultado é inconclusivo; verifique se o vídeo abre e tente reproduzi-lo.';
$string['video_probe_ready'] = 'Comunicação confirmada. Reproduza e pause o vídeo para verificar os eventos.';
$string['video_probe_signals'] = 'Recebidos sinais de reprodução, pausa, posição e duração. Copie o diagnóstico para validar a próxima fase. Isto ainda não é uma medição de tempo de visualização.';
$string['video_probe_copied'] = 'Diagnóstico copiado.';
$string['video_probe_copy_failed'] = 'Seleccione e copie o texto do diagnóstico manualmente.';
$string['video_probe_report'] = 'Resultado do diagnóstico';
$string['video_probe_copy'] = 'Copiar diagnóstico';
$string['video_probe_events'] = 'Eventos';
$string['video_probe_position'] = 'Última posição comunicada (segundos)';
$string['video_probe_duration'] = 'Duração comunicada (segundos)';
$string['video_probe_advertised'] = 'Eventos anunciados pelo leitor';
$string['video_probe_observed'] = 'Eventos efectivamente recebidos';
$string['video_probe_visibility'] = 'Visibilidade da página';
$string['video_probe_visible'] = 'Visível';
$string['video_probe_hidden'] = 'Em segundo plano';
$string['video_probe_error'] = 'O leitor comunicou um erro. Copie o diagnóstico para análise.';
$string['video_probe_js'] = 'Active JavaScript para executar este diagnóstico.';
$string['video_probe_pageid'] = 'ID da Página';

// Automatic video inventory, 1.2.12.
$string['video_inventory_mode'] = 'Tipo de análise';
$string['video_inventory_title'] = 'Videoaulas Streamable';
$string['video_inventory_page'] = 'Página / videoaula';
$string['video_inventory_views'] = 'Acessos à Página';
$string['video_inventory_users'] = 'Utilizadores distintos';
$string['video_inventory_time'] = 'Tempo de reprodução';
$string['video_inventory_actions'] = 'Acções';
$string['video_inventory_count'] = 'Vídeos na Página';
$string['video_inventory_uncollected'] = 'Ainda não recolhido';
$string['video_inventory_open'] = 'Abrir Página';
$string['video_inventory_diagnostic'] = 'Diagnóstico do vídeo';
$string['video_inventory_details'] = 'Ver acessos';
$string['video_inventory_empty'] = 'Não foram encontradas Páginas com vídeos Streamable nos filtros seleccionados.';
$string['video_inventory_multiple'] = 'Esta Página contém {$a} vídeos; o diagnóstico individual requer um único vídeo.';
$string['video_inventory_results'] = 'Páginas com vídeo: {$a->total}; página {$a->page} de {$a->pages}.';
$string['video_inventory_help'] = 'Identificação automática dos vídeos Streamable nas actividades Página visíveis do âmbito seleccionado. Os acessos vêm dos registos existentes do Moodle e podem incluir docentes ou gestores. Abrir uma Página não confirma a reprodução do vídeo. O tempo soma a reprodução registada desde a versão 1.2.13 em separadores visíveis; não comprova atenção nem inclui tempos históricos.';

$string['playback_time'] = 'Reprodução registada (hh:mm:ss)';
$string['playback_missing'] = 'Sem dados de reprodução';
$string['playback_note'] = 'Reprodução registada desde esta actualização, enquanto o vídeo avança num separador visível. As repetições voltam a contar. Não comprova atenção; os acessos antigos não permitem calcular o tempo de reprodução.';

$string['privacy:metadata:playback'] = 'Sessões de reprodução: utilizador, actividade, vídeo, identificador aleatório de sessão, segundos registados e datas de criação e actualização. Não são recolhidos endereços IP nesta tabela.';

$string['playback_status_waiting'] = 'A aguardar sinais do vídeo.';
$string['playback_status_playing'] = 'A registar reprodução';
$string['playback_status_saved'] = 'Guardado no Moodle';
$string['playback_status_error'] = 'Não foi possível guardar o tempo.';
$string['playback_status_blocked'] = 'A sessão Entrar como não regista tempos do estudante. Utilize uma sessão directa.';
$string['playback_status_missing'] = 'Não foi encontrado um único vídeo Streamable nesta Página.';
$string['playback_status_idle'] = 'A reprodução começa a ser registada quando o vídeo avança com este separador visível.';

$string['migration_playbacks'] = 'Sessões de reprodução a copiar / copiadas';

$string['course_access_source_help'] = 'O último acesso à disciplina usa o registo de acesso do Moodle; o acesso à plataforma usa o último acesso da conta. Estes registos podem ser actualizados com um pequeno atraso. A ausência de registo não prova que a pessoa nunca acedeu à disciplina.';

// Background access summaries.
$string['index_task'] = 'Preparar resumos de acessos às actividades';
$string['index_building'] = 'Preparação inicial: {$a->progress}%. Aguarde o processamento pelo cron.';
$string['index_updating'] = 'Actualização em curso: {$a->progress}%. Última conclusão: {$a->date}. Os totais podem mudar.';
$string['index_ready'] = 'Acessos processados até à actualização de {$a->date}.';
$string['index_stale'] = 'Última actualização: {$a->date}. Verifique o cron e a tarefa de resumos de acessos.';
$string['index_not_ready'] = 'Os resumos de acessos ainda estão a ser preparados. Verifique o cron e tente novamente após a conclusão.';
$string['index_error'] = 'Não foi possível consultar o estado do processamento. Tente novamente.';
$string['index_status'] = 'Estado dos dados';
$string['index_refresh'] = 'Actualizar resultados';
$string['privacy:metadata:index'] = 'Resumos de visualizações por utilizador e actividade. Após eliminação, conserva-se um identificador mínimo e o limite dos logs para impedir a reposição do histórico eliminado.';

$string['access_reload_required'] = 'Este relatório foi actualizado. Recarregue a página para continuar.';

$string['coverage_reload_required'] = 'O relatório de pontuação foi actualizado. Recarregue esta página para continuar.';

$string['risk_reload_required'] = 'O relatório de inactividade foi actualizado. Recarregue esta página para continuar.';

$string['teachers_reload_required'] = 'O relatório de docentes foi actualizado. Recarregue esta página para continuar.';

$string['assessment_reload_required'] = 'Os filtros das avaliações foram actualizados. Recarregue esta página para continuar.';

$string['attendance_reload_required'] = 'Os filtros de presenças foram actualizados. Recarregue esta página para continuar.';

$string['settings_reload_required'] = 'As configurações foram actualizadas. Recarregue esta página para continuar.';

$string['settings_copy_prompt'] = 'Copie a linha do menu:';

$string['playback_reload_required'] = 'O registo do vídeo foi actualizado. Recarregue esta página para continuar.';

$string['course_detail_title'] = 'Detalhe das avaliações da disciplina';
$string['course_detail_open'] = 'Abrir disciplina';
$string['course_detail_empty'] = 'Não há avaliações para apresentar nesta disciplina.';

$string['attendance_no_assigned_teacher'] = 'Sem docente associado';

$string['attendance_preview_pdf'] = 'Pré-visualizar PDF';

// Exam attendance sheet.
$string['attendance_exam_sheet'] = 'LISTA DE PRESENÇAS AO EXAME';
$string['attendance_student_id'] = 'CÓDIGO';
$string['attendance_student_name'] = 'Nome';
$string['attendance_date'] = 'Data';
$string['attendance_time'] = 'Hora';
$string['attendance_exam_points'] = 'Nota máxima do exame';
$string['attendance_supervised_by'] = 'Controlado por';
$string['attendance_exam_points_hint'] = 'Nota máxima apresentada na folha. Se deixar em branco, aplica-se o valor de 1200. Não altera as notas.';
$string['attendance_exam_points_invalid'] = 'Indique um número inteiro entre 1 e 99999999 ou deixe em branco para usar 1200.';

// Coverage points and grading detail.
$string['coverage_points_activities'] = 'Pontuação: {$a}';
$string['coverage_grade_pending'] = 'Sem nota final';

$string['coverage_grade_setup'] = 'Configuração do livro de notas';

$string['attendance_print_layout'] = 'Forma de impressão';
$string['attendance_split_classes'] = 'Uma lista por turma';
$string['attendance_single_course'] = 'Lista única por disciplina';

$string['coverage_teachers'] = 'Docentes';
$string['coverage_no_teacher'] = 'Sem docente associado';

$string['coverage_plan_inside'] = 'Incluída no plano';
$string['coverage_plan_outside'] = 'Fora do Plano de Avaliação';
$string['coverage_plan_unknown'] = 'Plano de Avaliação não identificado';
$string['coverage_plan_unverified'] = 'Localização não verificada';
$string['coverage_plan_found'] = 'Plano identificado';
$string['coverage_plan_outside_count'] = 'Fora do plano: {$a}';
$string['coverage_plan_outside_names'] = 'Avaliações fora do plano';
$string['assessment_export_full'] = 'Exportar XLSX completo';
$string['assessment_export_simple'] = 'Exportar XLSX simples';
$string['assessment_pending_list'] = 'Trabalhos com correções pendentes na disciplina (nº de estudantes)';
$string['assessment_pending_list_groups'] = '{$a->name}: {$a->count} grupos';
$string['assessment_pending_list_item'] = '{$a->name}: {$a->count}';
