// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle. If not, see <https://www.gnu.org/licenses/>.

/**
 * Web service call that records playback time.
 *
 * @module     local_mulima_analytics/playback_repository
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Config from 'core/config';

/**
 *
 * @param {*} args
 * @param {boolean} final
 */
function record(args, final) {
    var request = {
        index: 0,
        methodname: 'local_mulima_analytics_record_playback',
        args: {
            cmid: Number(args.cmid),
            token: String(args.token),
            videoid: String(args.videoid),
            seconds: Number(args.seconds),
        },
    };

    if (!final) {
        return Promise.resolve(Ajax.call([request])[0]);
    } // Core/ajax does not expose fetch keepalive. Final delivery uses the same
    // Moodle dispatcher and service validation, never a separate plugin endpoint.

    return fetch(Config.wwwroot + '/lib/ajax/service.php?sesskey=' + encodeURIComponent(Config.sesskey), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
        },

        body: JSON.stringify([request]),
        keepalive: true,
    })
        .then(function(response) {
            if (!response.ok || response.redirected) {
                throw new Error('HTTP ' + response.status);
            }
            return response.json();
        })
        .then(function(response) {
            if (!Array.isArray(response) || !response[0] || response[0].error) {
                throw new Error(
                    (response[0] && response[0].exception && response[0].exception.message) || 'Playback service failed'
                );
            }
            return response[0].data;
        });
}
export {record};
