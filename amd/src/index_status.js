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
 * Shows the preparation status of the activity access index.
 *
 * @module     local_mulima_analytics/index_status
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as Repository from 'local_mulima_analytics/access_repository';
export const init = function(errorMessage) {
    var message = document.getElementById('la-index-message');
    var refresh = document.getElementById('la-index-refresh');

    if (!message || !refresh) {
        return;
    }

    var pending = false;
    var stopped = false;
    var controller;

    var update = async function() {
        if (pending || document.hidden || stopped) {
            return;
        }

        pending = true;
        controller = new AbortController();
        var timeout = setTimeout(function() {
            controller.abort();
        }, 10000);

        try {
            var data = await Repository.request('indexstatus', {}, controller.signal);

            if (!data.ok || !data.index || typeof data.index.message !== 'string') {
                throw new Error('Data');
            }

            if (!stopped) {
                message.textContent = data.index.message;
            }
        } catch (error) {
            if (!stopped) {
                message.textContent = errorMessage;
            }
        } finally {
            clearTimeout(timeout);
            pending = false;
        }
    };

    refresh.addEventListener('click', function() {
        window.location.reload();
    });
    var timer = setInterval(update, 15000);
    window.addEventListener('pagehide', function() {
        stopped = true;
        clearInterval(timer);

        if (controller) {
            controller.abort();
        }
    });
    update();
};
