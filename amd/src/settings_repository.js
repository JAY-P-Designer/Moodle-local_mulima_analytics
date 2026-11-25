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
 * Web service calls for the report settings.
 *
 * @module     local_mulima_analytics/settings_repository
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
var fields = {
    state: [],
    toggle_role: ['roleid', 'on'],
    set_nav: ['navlabel_b64'],
    add_to_menu: ['navlabel_b64'],
    remove_from_menu: [],
};

/**
 *
 * @param {*} op
 * @param {*} input
 */
function request(op, input) {
    if (!Object.prototype.hasOwnProperty.call(fields, op)) {
        return Promise.reject(new Error('Invalid settings operation'));
    }
    var args = {};
    input = input || {};
    fields[op].forEach(function(key) {
        if (!Object.prototype.hasOwnProperty.call(input, key)) {
            return;
        }
        args[key] = key === 'roleid' ? Number(input[key]) : key === 'on' ? !!Number(input[key]) : String(input[key]);
    });
    return Promise.resolve(
        Ajax.call([
            {
                methodname: 'local_mulima_analytics_settings_' + op,
                args: args,
            },
        ])[0]
    );
}
export {request};
