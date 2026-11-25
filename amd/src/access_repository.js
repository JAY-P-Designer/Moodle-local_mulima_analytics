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
 * Web service calls for the activity access report.
 *
 * @module     local_mulima_analytics/access_repository
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
var parameters = {
    cats: ['period', 'parent'],
    courses: ['period', 'catid', 'descendants'],
    panoramic: ['period', 'catid', 'descendants'],
    activities: ['courseid'],
    detail: ['courseid', 'cmid'],
    videos: ['period', 'catid', 'courseid', 'descendants'],
    indexstatus: [],
};

/** Core/ajax owns authentication, sesskey and the Moodle service endpoint. */

var request = function(op, args, signal) {
    return new Promise(function(resolve, reject) {
        if (!Object.prototype.hasOwnProperty.call(parameters, op)) {
            reject(new Error('Unknown access report operation'));
            return;
        }

        var settled = false;

        var finish = function(callback, value) {
            if (settled) {
                return;
            }

            settled = true;

            if (signal) {
                signal.removeEventListener('abort', abort);
            }

            callback(value);
        }; // Core/ajax has no public abort API. Ignore stale responses without changing server state.

        var abort = function() {
            finish(reject, new DOMException('Aborted', 'AbortError'));
        };

        if (signal && signal.aborted) {
            abort();
            return;
        }

        if (signal) {
            signal.addEventListener('abort', abort, {
                once: true,
            });
        }

        try {
            var result = Ajax.call([
                {
                    methodname: 'local_mulima_analytics_get_access_' + op,
                    args: args,
                },
            ])[0];
            Promise.resolve(result).then(
                function(data) {
                    finish(resolve, data);
                },
                function(error) {
                    finish(reject, error);
                }
            );
        } catch (error) {
            finish(reject, error);
        }
    });
};
/** Convert the page's internal filter query into explicit, typed service arguments. */

var fromQuery = function(query, signal) {
    var values = new URL(query, window.location.href).searchParams;
    var op = values.get('op');

    if (!Object.prototype.hasOwnProperty.call(parameters, op)) {
        return Promise.reject(new Error('Unknown access report operation'));
    }

    var args = {};
    parameters[op].forEach(function(key) {
        if (!values.has(key)) {
            return;
        }

        var value = values.get(key);
        args[key] = key === 'descendants' ? value === '1' || value === 'true' : Number(value);
    });
    return request(op, args, signal);
};
export {request, fromQuery};
