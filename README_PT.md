# Learning Analytics

Plugin local do Moodle para acompanhar a actividade nas disciplinas, as avaliações, a inactividade dos estudantes, a participação dos docentes e as listas de presença. Usa apenas dados já guardados no Moodle.

**Versão:** 1.4.1 · **Idiomas:** inglês e português

[Instalação](#instalação) · [Relatórios](#relatórios) · [Compatibilidade e testes](#compatibilidade-e-testes) · [English](README.md)

## Requisitos

- Moodle 4.5 ou posterior.
- Cron do Moodle activo, para a tarefa agendada que prepara o índice de acessos usado no relatório **Acessos**.
- Apenas para as estatísticas de vídeo: actividades Página com um vídeo **Streamable** incorporado. O tempo de
  reprodução e o inventário de vídeos funcionam apenas com vídeos Streamable (o plugin escuta as mensagens
  `player.js` do leitor Streamable). Não é necessária conta nem credenciais da API Streamable, e nenhum dado dos
  relatórios é enviado ao Streamable ou a outro serviço externo.

## Relatórios

| Relatório | Finalidade | Página |
| --- | --- | --- |
| Painel | Visão geral da plataforma, estado das avaliações e ligações às disciplinas | `index.php` |
| Acessos | Visualizações das actividades e estudantes participantes | `acessos.php` |
| Pontuação | Pontos das avaliações, progresso da correcção e submissões pendentes | `cobertura.php` |
| Avaliações | Preparação das avaliações, correcção pendente, disciplinas sem avaliações e contacto com docentes | `avaliacoes.php` |
| Em risco | Inactividade nas disciplinas ou na plataforma; o modo plataforma conta estudantes únicos | `risco.php` |
| Docentes | Actividades, recursos, submissões, participação em fóruns e pontuação configurável | `docentes.php` |
| Presenças | Listas de presença, dados da instituição e exportação XLSX/PDF | `presenca.php` |

### Filtros e contagens

Nos relatórios com filtros, escolha o período de execução e as subcategorias pretendidas. Os seleccionadores seguem a árvore de categorias do site. Deixar uma subcategoria em branco não inclui automaticamente todos os descendentes. Uma categoria final seleccionada inclui as suas disciplinas. Os relatórios começam vazios até ser escolhido um âmbito, excepto quando há disciplinas guardadas directamente no período. O painel apresenta uma visão de toda a plataforma.

## Instalação

1. No Moodle, abra **Administração do site → Plugins → Instalar plugins** e carregue o ZIP. Para instalação manual, extraia o plugin de modo que `version.php` fique em `local/mulima_analytics/version.php`.
2. Abra **Administração do site → Notificações** e conclua a instalação.
3. Abra **Administração do site → Relatórios → Learning Analytics**.
4. Mantenha o cron do Moodle activo.

### Actualização ou migração

- **Já usa `local_mulima_analytics`?** Instale a actualização sem desinstalar o plugin e conclua em **Notificações**.
- **Usa o componente anterior do autor, `local_learning_analytics`?** Siga [MIGRATION.md](MIGRATION.md) para transferir configurações, permissões e logótipos antes de remover ou renomear o que quer que seja.

## Configurações e permissões

Em **Configurações** gere a pontuação dos docentes, os dados da instituição, os logótipos e o acesso aos relatórios.

| Acção | Capacidade necessária |
| --- | --- |
| Ver um relatório | A capacidade de sistema desse relatório |
| Exportar dados | `local/mulima_analytics:exportdata` |
| Gerir as listas de presença | `local/mulima_analytics:manageattendance` |
| Configurar o site ou executar a migração | `moodle/site:config` |

Reveja as permissões dos papéis antes de dar acesso a relatórios com dados pessoais. Consulte [PRIVACY.md](PRIVACY.md).

## Compatibilidade e testes

| Item | Detalhes |
| --- | --- |
| Componente | `local_mulima_analytics` |
| Versão | 1.4.1 (`2026113000`) |
| Moodle mínimo | 4.5 (`2024100700`) |

As cópias de segurança das disciplinas com dados de utilizadores incluem as sessões de reprodução das actividades Página; o restauro associa-as à nova actividade e aos utilizadores. O índice de acessos é reconstruído a partir do registo padrão e não é incluído nas cópias.

Os testes PHPUnit estão em `tests/`. O código JavaScript está em `amd/src` (módulos ES6) e é compilado para `amd/build` com `npx grunt amd`. O histórico de versões está em [CHANGES.md](CHANGES.md).

## Licença e apoio

Copyright © 2026 Joaquim Pascoal Mulima Junior. Distribuído sob a GNU GPL versão 3 ou posterior (`GPL-3.0-or-later`); consulte [COPYING.txt](COPYING.txt).

**Apoio:** [Email](mailto:joaquimmulima.ab@gmail.com) · [WhatsApp](https://wa.me/258842008122)
