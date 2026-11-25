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
 * Upgrade steps for this component; importing the previous component is explicit.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade this component without replaying the previous component's role grants.
 *
 * @param int $oldversion Installed version.
 * @return bool
 */
function xmldb_local_mulima_analytics_upgrade($oldversion) {
    global $DB;
    if ($oldversion < 2026100206) {
        upgrade_plugin_savepoint(true, 2026100206, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102100) {
        // No schema change; Moodle registers the new report capability.
        upgrade_plugin_savepoint(true, 2026102100, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102101) {
        upgrade_plugin_savepoint(true, 2026102101, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102102) {
        // Presentation-only release; no schema or capability changes.
        upgrade_plugin_savepoint(true, 2026102102, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102103) {
        // Expanded read-only assessment monitoring; no database schema changes.
        upgrade_plugin_savepoint(true, 2026102103, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102200) {
        // Read-only pending-student drilldown; no schema or capability changes.
        upgrade_plugin_savepoint(true, 2026102200, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102300) {
        // Consolidated notices; no schema or capability changes.
        upgrade_plugin_savepoint(true, 2026102300, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102301) {
        // Filter-matched notices; no schema changes.
        upgrade_plugin_savepoint(true, 2026102301, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102600) {
        // Institutional notice wording; no schema changes.
        upgrade_plugin_savepoint(true, 2026102600, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102601) {
        // Remove the author footer; no schema changes.
        upgrade_plugin_savepoint(true, 2026102601, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102602) {
        // Assessment absence by course and type; no schema changes.
        upgrade_plugin_savepoint(true, 2026102602, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102603) {
        // Remove grading action from the management table; no schema changes.
        upgrade_plugin_savepoint(true, 2026102603, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102604) {
        // Read-only quiz scoring information; no schema changes.
        upgrade_plugin_savepoint(true, 2026102604, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102605) {
        // Context-specific teacher notices; no schema changes.
        upgrade_plugin_savepoint(true, 2026102605, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102606) {
        // Concise teacher notices; no schema changes.
        upgrade_plugin_savepoint(true, 2026102606, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102607) {
        // Read-only Streamable pilot diagnostic; no schema changes.
        upgrade_plugin_savepoint(true, 2026102607, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102700) {
        // Automatic Streamable discovery; no schema changes.
        upgrade_plugin_savepoint(true, 2026102700, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102800) {
        $dbman = $DB->get_manager();
        if (!$dbman->table_exists('local_mulima_analytics_video')) {
            $schema = new xmldb_file(__DIR__ . '/install.xml');
            $schema->loadXMLStructure();
            $dbman->create_table($schema->getStructure()->getTable('local_mulima_analytics_video'));
        }
        upgrade_plugin_savepoint(true, 2026102800, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102801) {
        upgrade_plugin_savepoint(true, 2026102801, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102802) {
        upgrade_plugin_savepoint(true, 2026102802, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102803) {
        $dbman = $DB->get_manager();
        if (!$dbman->table_exists('local_mulima_analytics_video')) {
            $schema = new xmldb_file(__DIR__ . '/install.xml');
            $schema->loadXMLStructure();
            $dbman->create_table($schema->getStructure()->getTable('local_mulima_analytics_video'));
        }
        upgrade_plugin_savepoint(true, 2026102803, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102804) {
        // Query and report-source changes only; no schema changes.
        upgrade_plugin_savepoint(true, 2026102804, 'local', 'mulima_analytics');
    }
    if ($oldversion < 2026102805) {
        $schema = new xmldb_file(__DIR__ . '/install.xml');
        $schema->loadXMLStructure();
        $dbman = $DB->get_manager();
        foreach (['views', 'state', 'erase'] as $suffix) {
            $table = $schema->getStructure()->getTable('local_mulima_analytics_' . $suffix);
            if (!$dbman->table_exists($table)) {
                $dbman->create_table($table);
            }
        }
        upgrade_plugin_savepoint(true, 2026102805, 'local', 'mulima_analytics');
    }
    return true;
}
