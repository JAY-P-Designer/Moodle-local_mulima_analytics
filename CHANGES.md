# Changes

## 1.4.2

The Scores report offers two spreadsheet exports. The simple export has one row per assessment with the course,
category, assessment, type, findings and visibility, course teachers, and a new column listing every assessment
of the course that still has pending grading with the number of students waiting (groups for group
assignments). The full export keeps all detail columns.

## 1.4.1

Teachers are the participants of a course with a teaching role: an editing or non-editing teacher (or a
custom role based on them) assigned in the course itself, with an active enrolment in that course. Site and
category roles based on the teacher archetype (for example, support staff roles) and users who are not enrolled
in the course are no longer listed as its teachers. The rule is shared by the Dashboard, Scores, Teachers and
Attendance reports and their exports. Attendance lists now include non-editing teachers enrolled in the course.

## 1.4.0

Plugin review remediation. No report calculation, permission model or stored data format changes.

- JavaScript modules are ES6 modules in `amd/src`, built with Moodle's `grunt amd` (minified, with source maps).
  The printable attendance preview uses an AMD module instead of a standalone script, and no report module
  publishes functions on `window`.
- Report tables, the course picker, the teacher score dialog and the role list are rendered with Mustache
  templates from JavaScript (`core/templates`). The report shell (sidebar, header, navigation) is rendered
  through the Output API and templates; the product name comes from the `pluginname` language string.
- The migration page, the video diagnostic and the printable attendance preview use templates.
- Playback callbacks use the Hooks API (`db/hooks.php`) instead of the legacy `before_footer` and
  `before_standard_html_head` callbacks.
- External functions import `core_external` classes directly; the compatibility layer is removed.
- Course backups that include user data now contain the playback sessions of Page activities, and restore
  maps them to the new course module and users.
- The dashboard export, the attendance preview/export and the attendance availability service read course,
  student, group, teacher and grade data with grouped queries instead of queries per course or item.
- All source files carry the standard Moodle boilerplate.
- Release notes are consolidated in this file; internal review notes and standalone regression scripts are no
  longer part of the release package.

## 1.3.14

Scores identifies assessable activities inside or outside the gradebook category Plano de Avaliação (or Assessment plan), including descendants of that category. The overview and Excel include an outside-plan count and Excel lists the activity names. Activity detail shows placement and the immediate grade category. Missing or ambiguous plan categories and broken hierarchies are not labelled outside without evidence. Existing point totals and grade data remain unchanged.

## 1.3.13

The Scores report (formerly Coverage) lists assigned teachers for every course in both the table and Excel. Teacher names can be searched and sorted. Teaching roles include custom roles derived from Moodle teacher archetypes, exclude deleted users and are deduplicated by user ID. Courses without an assigned teacher are labelled explicitly. The change does not alter point or grading calculations.

## 1.3.12

Attendance PDF pagination measures row and footer heights before printing. Where possible, a small reduction in row spacing keeps the complete list on one page without shrinking the font. Longer lists move the final student rows together with the signature block. The printable HTML preview groups its final rows with the footer.

## 1.3.11

Attendance can include students without a Moodle group in a matching class using the custom profile field Curso (or Course). A match is accepted only when actual student memberships in that discipline identify exactly one class for the same profile value. Existing memberships take precedence. Missing, unmatched or ambiguous values remain in the separate No class list. Both a selected class and all-class exports use the same matching rule; Moodle group records are never modified.

## 1.3.10

Attendance excludes hidden courses from its course selector, category course counts, class lookup, student availability checks and all print/PDF/Excel selections. Direct export requests for hidden courses produce no attendance list. Visibility rules in other management reports are unchanged.

## 1.3.9

When all courses in a selected category scope are used, Attendance now exposes a Print layout selector: one list per class (default), or a single list per course. PDF, Excel and printable preview receive the selected mode. Class lists retain Moodle group names and keep ungrouped students in a separate list.

## 1.3.8

Attendance uses Moodle groups as classes. When a selected course has classes, the default is now one attendance sheet per class, preserving class names. A specific class or an explicit single list can still be selected. English attendance labels use Class instead of Group; Portuguese labels use Turma. The PDF, Excel and printable preview continue to use the real Moodle group names.

## 1.3.7

The Portuguese exam attendance sheet labels the student identifier column “CÓDIGO”. The print preview, PDF and Excel omit the automatic generation footer and retain the configured footer note. The Coverage navigation changes in 1.3.6 are included.

## 1.3.6

In Coverage, the browser's Back and Forward buttons now move between the course list, course activities and the submission window. Returning to a view restores its category selection, score target, search, list filters, ordering and scroll position. Refresh still restores the current view. Attendance and teacher scoring are unchanged.

## 1.3.5

Exam attendance sheets show the maximum exam grade, defaulting to 1200 when no positive value is configured. A value saved in attendance settings is retained. This setting does not change Moodle grades. The sheet layout changes described in 1.3.4 are included.

## 1.3.4

Exam attendance sheets omit the TP column. Date and Time appear in separate fields. The two lines under “Supervised by” have no role labels. These changes apply to the printable preview, PDF and Excel. Configurable exam points, attendance eligibility rules and optional header fields remain unchanged.

## 1.3.3



## 1.3.2



## 1.3.1



## 1.3.0



## 1.2.59

- Moved static presentation from the remaining report templates, shared shell, video diagnostic and selected AMD elements into scoped rules in `styles.css`. Runtime display and progress updates are retained. - Translated the remaining Portuguese code comments identified in the audit. Interface strings are unchanged. - Updated both READMEs to identify the current release and link to these notes.

## 1.2.58



## 1.2.57



## 1.2.56



## 1.2.55



## 1.2.54



## 1.2.53



## 1.2.52



## 1.2.51



## 1.2.50



## 1.2.49



## 1.2.48



## 1.2.47



## 1.2.46



## 1.2.45



## 1.2.44



## 1.2.43



## 1.2.42



## 1.2.41

Component: local_mulima_analytics. Build: 2026110318.

## 1.2.40

Component: local_mulima_analytics. Build: 2026110317.

## 1.2.39

Component: local_mulima_analytics. Build: 2026110316.

## 1.2.38

Component: local_mulima_analytics. Build: 2026110315.

## 1.2.23

Component: `local_mulima_analytics`. Internal version: `2026110300`.

## 1.2.22

Component: `local_mulima_analytics`. Internal version: `2026102903`.

## 1.2.21

Component: `local_mulima_analytics`. Internal version: `2026102902`.

## 1.2.20

Component: `local_mulima_analytics`. Internal version: `2026102901`.

## 1.2.19

Component: local_mulima_analytics. Internal version: 2026102900.

## 1.2.18

Component: `local_mulima_analytics`. Internal version: `2026102805`.

## 1.2.17

Internal version 2026102804. Component local_mulima_analytics. Phase 2A of review remediation.

## 1.2.16

Internal version: 2026102803. Minimum declared Moodle: 4.0.

## 1.2.15

Marketplace remediation, phase 1. Component: local_learning_analytics.

## 1.2.14

Internal version 2026102801. No schema changes.

## 1.2.13

Version 2026102800. New local_la_video table, installed on upgrade.

## 1.2.12

Internal version: `2026102700`. No database schema changes.

## 1.2.11

Internal version: `2026102607`. Read-only Streamable pilot. No schema changes.

## 1.2.10

Internal version: `2026102606`. No schema changes.

## 1.2.9

Internal version: `2026102605`. No schema changes.

## 1.2.8

Internal version: `2026102604`. Component: `local_learning_analytics`.

## 1.2.7

Internal version: `2026102603`. Component: `local_learning_analytics`.

## 1.2.6

Internal version: `2026102602`. Component: `local_learning_analytics`.

## 1.2.5

Internal version: `2026102601`. Component: `local_learning_analytics`.

## 1.2.4

Internal version: `2026102600`. Component: `local_learning_analytics`.

## 1.2.3

Internal version: `2026102301`. Component: `local_learning_analytics`.

## 1.2.2

Internal version: `2026102300`. Component: `local_learning_analytics`.

## 1.2.1

22 October 2026. Component `local_learning_analytics`; version `2026102200`. Declared minimum Moodle 4.0 (`2022041900`).

## 1.2.0

- Release date: 21 October 2026. - Component: `local_learning_analytics`. - Directory: `local/learning_analytics`. - Internal version: `2026102103`. - Declared minimum Moodle version: 4.0 (`2022041900`).

## 1.1.2

- Release date: 21 October 2026. - Component: `local_learning_analytics`. - Directory: `local/learning_analytics`. - Internal version: `2026102102`. - Declared minimum Moodle version: 4.0 (`2022041900`).

## 1.1.1

- Release date: 21 October 2026. - Component: `local_learning_analytics`. - Directory: `local/learning_analytics`. - Internal version: `2026102101`. - Declared minimum Moodle version: 4.0 (`2022041900`).

## 1.0.1

- New technical component: `local_learning_analytics`. - Directory: `local/learning_analytics`. - Internal upgrade version: `2026100206`. - Minimum declared Moodle version: 4.0 (`2022041900`). - Visible product name remains Learning Analytics.
