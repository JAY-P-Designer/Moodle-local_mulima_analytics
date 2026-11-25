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
 * Print controls of the attendance sheet preview.
 *
 * @module     local_mulima_analytics/attendance_preview
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @var {number} Delay before the print dialog opens automatically, in milliseconds. */
const AUTOPRINT_DELAY = 800;

/**
 * Binds the print button and opens the print dialog once the sheets have loaded.
 */
export const init = () => {
    const button = document.getElementById('attendance-print');
    if (button) {
        button.addEventListener('click', () => window.print());
    }
    const print = () => window.setTimeout(() => window.print(), AUTOPRINT_DELAY);
    if (document.readyState === 'complete') {
        print();
    } else {
        window.addEventListener('load', print, {once: true});
    }
};
