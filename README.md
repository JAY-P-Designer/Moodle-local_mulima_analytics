Learning Analytics
Learning Analytics is a local Moodle plugin with seven reports for monitoring course activity, assessments, student inactivity, teacher participation and attendance. It uses data already stored in Moodle. Filtered reports share hierarchical category selectors, while each report applies its own counting rules.
- Component: local_mulima_analytics
- Directory: local/mulima_analytics
- Release: 1.3.0 (internal version 2026110418)
- Minimum declared Moodle version: 4.0 (2022041900)
- Manually validated on: Moodle 5.2.3+ (Build 20260916)
- Languages: English and Portuguese
- Author: Joaquim Pascoal Mulima Junior
- Support: Email · WhatsApp
[Portuguese instructions](README_PT.md) · [Migration](MIGRATION.md) · [Release notes](RELEASE_1.3.0.md) · [Privacy](PRIVACY.md) · [Testing](TESTING.md)
Installation and upgrades
Install the ZIP through Site administration > Plugins > Install plugins, or extract the mulima_analytics directory into Moodle's local directory. The final path must be local/mulima_analytics/version.php. Complete the installation under Site administration > Notifications, then open Site administration > Reports > Learning Analytics.

If local_mulima_analytics is already installed, update it without uninstalling it and complete the upgrade under Notifications. For installations of the author's earlier local_learning_analytics component, follow [MIGRATION.md](MIGRATION.md) before removing or renaming anything. That component uses a separate migration path for settings, permissions and logos.

Keep Moodle cron running so the scheduled access indexing task can prepare and refresh the Accesses report.
Reports
Report	Purpose	Page
Dashboard	Platform overview, assessment status and links to courses	index.php
Accesses	Activity views and participating students	acessos.php
Coverage	Assessment points, grading progress and pending submissions	cobertura.php
Assessments	Assessment readiness, pending grading, courses without assessments and teacher contact options	avaliacoes.php
At risk	Inactivity within courses or across the platform; platform mode counts unique students	risco.php
Teachers	Activities, resources, submissions, forum participation and configurable scoring	docentes.php
Attendance	Attendance lists, institution settings and XLSX/PDF exports	presenca.php


For filtered reports, choose an execution period and the relevant child categories. Selectors follow the site's category tree. Leaving a child category blank does not automatically include all descendants. A selected leaf includes its own courses. Course selectors show full course names. Filtered reports start empty until a scope is selected, except where courses are stored directly in the selected period. The dashboard presents a platform-wide overview.

The Teachers report includes forums without discussions and forums created by other people. Participation counts the teacher's own posts. Assignment progress uses submitted, graded and pending counts separately from recent grading actions by a particular teacher. Scoring weights are configurable and the report shows the calculation by course.
Settings and access
Use Settings for general configuration, teacher scoring, institution details, logos and permissions. Site administrators can use Transfer previous settings when a compatible earlier installation is detected.

Each report has its own system-level capability. Exports also require local/mulima_analytics:exportdata, attendance settings require local/mulima_analytics:manageattendance, and site configuration and migration require moodle/site:config. Review role permissions before granting access to reports that contain personal data. See [PRIVACY.md](PRIVACY.md).
Validation
Automated checks: ZIP integrity, English and Portuguese localisation, privacy, access indexing and attendance services passed.

Manual validation of the 1.3.0 ZIP on Moodle 5.2.3+ (Build 20260916):
- Clean installation: Passed.
- Upgrade without uninstalling: Passed.
- Main reports and exports: Passed.
- Scheduled access indexing task: Ran successfully.
Moodle 4.0 is the declared installation minimum. The manual results above apply to the specific Moodle build tested. See [TESTING.md](TESTING.md) for test instructions.
Licence
Copyright © 2026 Joaquim Pascoal Mulima Junior. Learning Analytics is distributed under the GNU General Public License, version 3 or later (GPL-3.0-or-later). See [COPYING.txt](COPYING.txt). This release has no screen watermark or watermark removal offer.

Earlier release notes are available in docs/history. Use the current instructions above when installing this release.
