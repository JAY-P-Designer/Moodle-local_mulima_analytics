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
 * Metrics for precisely the activities returned in the course report.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Access metrics for the activities returned in the course report.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access_metrics {
    /**
     * Count each viewer once across the displayed activities, not across the whole course.
     */
    public static function unique_users(int $courseid, int $generation, array $cmids): int {
        global $DB;
        $cmids = array_values(array_unique(array_filter(array_map('intval', $cmids), function ($id) {
            return $id > 0;
        })));
        if (!$cmids) {
            return 0;
        }
        [$insql, $params] = $DB->get_in_or_equal($cmids, SQL_PARAMS_NAMED, 'metriccm');
        $params['metriccourse'] = $courseid;
        $params['metricgeneration'] = $generation;
        $rows = $DB->get_records_sql("SELECT COUNT(DISTINCT userid) AS total
            FROM {local_mulima_analytics_views}
            WHERE courseid = :metriccourse AND generation = :metricgeneration AND cmid $insql", $params);
        return (int)reset($rows)->total;
    }
}
