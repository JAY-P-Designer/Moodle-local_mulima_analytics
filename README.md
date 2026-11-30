# Learning Analytics

A local Moodle plugin for monitoring course activity, assessments, student inactivity, teacher participation and attendance. It uses data already stored in Moodle.

**Release:** 1.4.1 · **Languages:** English and Portuguese

[Installation](#installation) · [Reports](#reports) · [Compatibility and testing](#compatibility-and-testing) · [Português](README_PT.md)

## Requirements

- Moodle 4.5 or later.
- Moodle cron, for the scheduled task that builds the access index used by the **Accesses** report.
- Video statistics only: Page activities that embed a **Streamable** video. Playback time and the
  video inventory work only with Streamable embeds (the plugin listens to the Streamable player's
  `player.js` messages). No Streamable account or API credentials are needed, and no report data
  is sent to Streamable or to any other external service.

## Reports

| Report | Purpose | Page |
| --- | --- | --- |
| Dashboard | Platform overview, assessment status and links to courses | `index.php` |
| Accesses | Activity views and participating students | `acessos.php` |
| Scores | Assessment points, grading progress and pending submissions | `cobertura.php` |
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

## Compatibility and testing

| Item | Details |
| --- | --- |
| Component | `local_mulima_analytics` |
| Release | 1.4.1 (`2026113000`) |
| Minimum Moodle version | 4.5 (`2024100700`) |

Course backups that include user data contain the playback sessions of Page activities; restore maps
them to the new activity and users. The access index is rebuilt from the standard log and is not
backed up.

PHPUnit tests are in `tests/`:

```sh
vendor/bin/phpunit --testsuite local_mulima_analytics_testsuite
```

JavaScript sources are ES6 modules in `amd/src`. Rebuild `amd/build` with Moodle's tooling:

```sh
npx grunt amd --root=local/mulima_analytics
```

See [CHANGES.md](CHANGES.md) for the release history and [PRIVACY.md](PRIVACY.md) for the data inventory.

## Licence and support

Copyright © 2026 Joaquim Pascoal Mulima Junior. Distributed under GNU GPL version 3 or later (`GPL-3.0-or-later`); see [COPYING.txt](COPYING.txt). This edition has no screen watermark or watermark removal offer.

**Support:** [Email](mailto:joaquimmulima.ab@gmail.com) · [WhatsApp](https://wa.me/258842008122)

