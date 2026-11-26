# Learning Analytics: data and privacy

This document describes release 1.4.2 of `local_mulima_analytics`. It is intended for site
administrators and for reviewers of the plugin's Privacy API implementation.

## Data inventory

### Data stored by the plugin

| Table / area | Content | Why it is stored | Retention |
| --- | --- | --- | --- |
| `local_mulima_analytics_video` | User ID, course module ID of a Page activity, Streamable video shortcode, a random browser-session token, seconds of foreground playback, creation and modification times | Playback time per student shown in the **Accesses** video inventory | Until the user, the activity or the plugin is deleted, or a privacy deletion request is processed. Included in course backups that include user data. |
| `local_mulima_analytics_views` | Generation number, course ID, course module ID, user ID, number of views, first and last access time | Access index summarising the standard log, so the **Accesses** report does not scan the log on every request | Rebuilt by the scheduled task from the standard log. A rebuild can briefly keep two generations. Not backed up: it is regenerated from the logs. |
| `local_mulima_analytics_state` | Generation counters, log cursor and timestamps of the access index | Lets the scheduled task resume the index safely | No personal data. |
| `local_mulima_analytics_erase` | User ID and a log cutoff time | Erasure markers: after a privacy deletion, the index must not rebuild deleted history from older log entries | Kept while log entries older than the cutoff may still exist. A deletion for all users stores one global cutoff instead. |
| Files API, system context, areas `logo_pdf` and `logo_excel` | Institution logo, uploader ID, file name and standard file metadata | Logo printed on attendance lists and exports | Until replaced or removed in **Settings**, or deleted by a privacy request. |

### Data read from Moodle, not copied

| Data | Purpose | Responsible component |
| --- | --- | --- |
| Names, email addresses, ID numbers, enrolments and roles | Identify people in authorised reports | The core components that own the records |
| Course access, assignment submissions and grades, quiz attempts, forum participation and activity creation | Calculate the indicators of the selected report | The source activity modules and log stores |
| Report export events (`\local_mulima_analytics\event\report_exported`) | Audit trail of who exported which report | Enabled Moodle log stores |

Generated XLSX and PDF files are created for the requesting user's download and are not stored by
the plugin. The collapsed sidebar preference is stored in the browser's local storage (`die_col`)
and contains no user ID or report data.

## External services

The plugin does not send report data to an external service and needs no API credentials.

Video statistics only work with **Streamable** embeds in Page activities. When a student opens
such a Page, the Streamable player is already embedded by the Page content and connects directly to
Streamable. The plugin only listens to the player's `player.js` messages in the browser and sends
the number of seconds played to Moodle (`local_mulima_analytics_record_playback`). It adds no user
identifier or report data to the connection with Streamable. The optional video diagnostic page
loads a test copy of the same embed for a manager and stores nothing.

## Privacy API

`classes/privacy/provider.php` implements the metadata, request and user-list interfaces.

- Metadata declares the four tables above, the Files API (`core_files`) and the log stores
  (`logstore`).
- Export returns the user's playback sessions, access index rows (all generations), erasure
  markers and the logo files the user uploaded, with their metadata.
- Deletion for one user or a list of users deletes their playback sessions, deletes their access
  index rows and records erasure markers, and deletes only logo files attributed to them.
- Deletion for all users in the system context deletes all playback sessions, clears the access
  index with one global cutoff, and deletes both logo areas through the Files API.
- Core users, courses, enrolments, submissions, grades, forum posts and logs are never deleted by
  this provider; their owning components handle their own requests.

Logos uploaded before the uploader was recorded can have no uploader ID. They are not attributed to
an arbitrary user, so they are excluded from individual export and deletion. Administrators can
review and replace them in **Settings**.

## Migration from the author's previous component

The optional transfer (`migration.php`, site administrators only) copies configuration, capability
overrides, system-context logos and playback sessions from the author's previous component. It is
explicit, runs in one transaction and does not change the source records. See
[MIGRATION.md](MIGRATION.md).

## Tests

```sh
vendor/bin/phpunit --filter local_mulima_analytics
```

`tests/privacy_provider_test.php` covers metadata, export, per-user deletion, bulk deletion and
isolation of other users' data.

## References

- [Moodle Privacy API](https://moodledev.io/docs/apis/subsystems/privacy)
- [Privacy API FAQ: logs and other subsystems](https://moodledev.io/docs/apis/subsystems/privacy/faq)
