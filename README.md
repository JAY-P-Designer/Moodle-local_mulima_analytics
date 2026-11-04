# Learning Analytics

A local Moodle plugin for monitoring course activity, assessments, student inactivity, teacher participation and attendance. It uses data already stored in Moodle.

**Release:** 1.3.0 · **Languages:** English and Portuguese

[Installation](#installation) · [Reports](#reports) · [Marketplace review](#marketplace-review-mmr-402) · [Compatibility and testing](#compatibility-and-testing) · [Português](README_PT.md)

## Reports

| Report | Purpose | Page |
| --- | --- | --- |
| Dashboard | Platform overview, assessment status and links to courses | `index.php` |
| Accesses | Activity views and participating students | `acessos.php` |
| Coverage | Assessment points, grading progress and pending submissions | `cobertura.php` |
| Assessments | Assessment readiness, pending grading, courses without assessments and teacher contact options | `avaliacoes.php` |
| At risk | Inactivity within courses or across the platform; platform mode counts unique students | `risco.php` |
| Teachers | Activities, resources, submissions, forum participation and configurable scoring | `docentes.php` |
| Attendance | Attendance lists, institution settings and XLSX/PDF exports | `presenca.php` |

### Filters and counting

For filtered reports, choose an execution period and the relevant child categories. Selectors follow the site's category tree. Leaving a child category blank does not automatically include all descendants. A selected leaf includes its own courses. Course selectors show full course names. Filtered reports start empty until a scope is selected, except where courses are stored directly in the selected period. The dashboard presents a platform-wide overview.

The Teachers report includes forums without discussions and forums created by other people. Participation counts the teacher's own posts. Assignment progress uses submitted, graded and pending counts separately from recent grading actions by a particular teacher. Scoring weights are configurable and the report shows the calculation by course.

## Installation

1. In Moodle, go to **Site administration → Plugins → Install plugins** and upload the ZIP. For manual installation, extract the plugin so that `version.php` is at `local/mulima_analytics/version.php`.
2. Open **Site administration → Notifications** and complete the installation.
3. Go to **Site administration → Reports → Learning Analytics**.
4. Keep Moodle cron running so the scheduled task can build and refresh the access index used by the **Accesses** report.

### Upgrading or migrating

- **Already using `local_mulima_analytics`?** Install the update without uninstalling the plugin, then complete the upgrade under **Notifications**.
- **Using the author's earlier `local_learning_analytics` component?** Follow [MIGRATION.md](MIGRATION.md) to transfer settings, permissions and logos before removing or renaming anything.

## Settings and permissions

Use **Settings** to manage teacher scoring, institution details, logos and report access. Site administrators can select **Transfer previous settings** when a compatible earlier installation is detected.

| Action | Required capability |
| --- | --- |
| View a report | The system-level capability for that report |
| Export report data | `local/mulima_analytics:exportdata` |
| Manage attendance settings | `local/mulima_analytics:manageattendance` |
| Configure the site or run migration | `moodle/site:config` |

Review role permissions before granting access to reports containing personal data. See the [privacy documentation](PRIVACY.md).

## Marketplace review (MMR-402)

Version 1.3.0 addresses feedback on the original 1.0.0 submission:

- **Templates, JavaScript and CSS:** The main report screens use Mustache templates and AMD modules. Static inline styles moved to plugin stylesheets, and report styles are scoped to reduce conflicts with Moodle themes. Some dynamic report rows are still generated in JavaScript.
- **Configuration and AJAX:** Configuration uses Moodle APIs instead of direct access to `config_plugins`. The main reports and attendance availability checks use Moodle external services for AJAX requests.
- **Logs and performance:** The Teachers report and the scheduled access index use Moodle's standard log reader in bounded batches. A direct single-row lookup remains during privacy erasure to prevent deleted access summaries from being rebuilt from existing logs.
- **Component and documentation:** The component remains `local_mulima_analytics`. The Portuguese code comments identified in the review were translated into English, and the release documentation was updated.

## Compatibility and testing

| Item | Details |
| --- | --- |
| Component | `local_mulima_analytics` |
| Internal version | `2026110420` |
| Minimum declared Moodle version | 4.5 (`2024100700`) |
| Moodle version tested with plugin build `2026110420` | 4.5 |
| Moodle build tested with plugin build `2026110418` | 5.2.3+ (Build 20260916) |

On Moodle 5.2.3+ (Build 20260916), the **1.3.0 ZIP (build 2026110418)** passed clean installation, upgrade without uninstalling, and checks of the main reports and exports. The scheduled access indexing task ran successfully.

Automated checks on build `2026110418` passed for localisation, privacy, access indexing and attendance services. ZIP integrity and the Moodle 4.5 minimum were verified for build `2026110420`. The maintainer confirmed that build `2026110420` was tested and worked as expected on Moodle 4.5. See [TESTING.md](TESTING.md) and the [1.3.0 release notes](RELEASE_1.3.0.md).

## Licence and support

Copyright © 2026 Joaquim Pascoal Mulima Junior. Distributed under GNU GPL version 3 or later (`GPL-3.0-or-later`); see [COPYING.txt](COPYING.txt). This edition has no screen watermark or watermark removal offer.

**Support:** [Email](mailto:joaquimmulima.ab@gmail.com) · [WhatsApp](https://wa.me/258842008122)

Earlier release notes are available in `docs/history`.

