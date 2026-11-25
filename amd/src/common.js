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
 * Shared browser utilities for the report pages.
 *
 * @module     local_mulima_analytics/common
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

let strings = {};

/**
 * Shows a short notification in the report toast region.
 *
 * @param {string} message Text to show.
 * @param {string} type ok, err or info.
 */
export const toast = (message, type = 'info') => {
    const wrap = document.getElementById('die-toast-wrap');

    if (!wrap) {
        return;
    }

    const toastElement = document.createElement('div');
    const text = document.createElement('span');
    const close = document.createElement('button');
    toastElement.className = 'die-toast';
    toastElement.dataset.tone = type === 'ok' || type === 'err' ? type : 'info';
    text.textContent = String(message || '');
    close.type = 'button';
    close.setAttribute('aria-label', strings.close);
    close.textContent = '×';
    close.addEventListener('click', () => toastElement.remove());
    toastElement.append(text, close);
    wrap.appendChild(toastElement);
    window.setTimeout(() => toastElement.remove(), 4000);
};

/**
 * Stores the localised strings used by the notifications.
 *
 * @param {Object} localisedStrings close and invalid_response labels.
 */
export const init = localisedStrings => {
    strings = localisedStrings;
};
