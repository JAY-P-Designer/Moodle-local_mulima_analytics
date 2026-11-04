# Return to local_mulima_analytics

## Already using local_mulima_analytics

Update normally without uninstalling. Complete Site administration > Notifications
and purge caches. Component, folder, callbacks and language filenames consistently
use local_mulima_analytics. The visible name remains Learning Analytics.

## Using the author's private local_learning_analytics variant

Do this first on a staging copy, with a database, moodledata and code backup.

1. Place the site in maintenance mode so the source playback data stops changing.
2. Keep the source component installed. Install/update this ZIP in local/mulima_analytics.
3. Complete Notifications. Open /local/mulima_analytics/migration.php as administrator.
4. Review the counts and run the authenticated transfer.
5. Verify settings, logos, role restrictions, reports and playback totals in the destination.
6. Retire the old private component before leaving maintenance mode to avoid running two playback collectors.
   Never uninstall the source before transfer and verification. Update bookmarks to /local/mulima_analytics.

Settings and logos already present in the destination win. Explicit source capability
permissions, including denies and context overrides, replace the corresponding destination matrix.
Internal versions and both generations of transfer markers are excluded. A new completion
marker makes this reverse transfer independent from a previous transfer in the opposite direction.
The source is identified by this suite's capability signature. An installation with the unrelated
public plugin's view_statistics capability is refused.

Playback sessions are copied from local_la_video to local_mulima_analytics_video in the same
transaction as the configuration transfer. Existing destination sessions (user, module, token)
are retained; rerunning does not duplicate them. Source rows are not changed. The old table
can be removed by Moodle when the source component is subsequently uninstalled. Courses,
students, grades and log history remain in Moodle and are not copied. Historical plugin events
remain associated with their original component.

Custom menu links are changed only for this site's old component URLs. Labels, query strings,
foreign URLs and unrelated paths are preserved. The transfer uses an administrator POST,
session key, lock, transaction and completion marker. Failures roll back copied records.

## Português

Se já usa local_mulima_analytics, actualize sem desinstalar. Se usa a nossa variante
local_learning_analytics, faça primeiro uma cópia de segurança e teste a migração.
Durante a transferência mantenha o site em manutenção. Instale este pacote e abra
/local/mulima_analytics/migration.php. Confira a transferência das definições, permissões,
logótipos e sessões de reprodução. Só depois retire o componente antigo e reabra o site.
As definições e logótipos já existentes no destino prevalecem. O plugin homónimo de outro
fornecedor não é uma origem suportada. Não renomeie simplesmente a pasta antiga.
