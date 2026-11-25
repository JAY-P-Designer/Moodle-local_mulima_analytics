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
 * Report shell behaviour and localised string helpers.
 *
 * @module     local_mulima_analytics/report_ui
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Templates from 'core/templates';
import Notification from 'core/notification';

var dictionary = null,
    initialized = false;

/**
 *
 */
function language() {
    if (!dictionary) {
        var node = document.getElementById('la-ui-strings');
        dictionary = node ? JSON.parse(node.dataset.strings) : null;
    }

    return dictionary || {};
}

/**
 *
 */
function toggleSidebar() {
    var sidebar = document.getElementById('die-sidebar'),
        overlay = document.getElementById('die-overlay');
    if (!sidebar) {
        return;
    }

    if (window.innerWidth < 768) {
        var opening = !sidebar.classList.contains('mobile-open');
        sidebar.classList.toggle('mobile-open');
        if (overlay) {
            overlay.style.display = opening ? 'block' : 'none';
        }
    } else {
        sidebar.classList.toggle('collapsed');

        try {
            localStorage.setItem('die_col', sidebar.classList.contains('collapsed') ? '1' : '');
        } catch (ignore) {
            // Storage may be unavailable (private mode); the default layout is used.
        }
    }
}

/**
 *
 */
function closeSidebar() {
    var sidebar = document.getElementById('die-sidebar'),
        overlay = document.getElementById('die-overlay');
    if (sidebar) {
        sidebar.classList.remove('mobile-open');
    }
    if (overlay) {
        overlay.style.display = 'none';
    }
}

/**
 *
 */
function init() {
    if (initialized) {
        return;
    }
    initialized = true;
    language();
    var button = document.getElementById('la-sidebar-toggle'),
        overlay = document.getElementById('die-overlay'),
        sidebar = document.getElementById('die-sidebar');
    if (button) {
        button.addEventListener('click', toggleSidebar);
    }
    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }

    try {
        if (sidebar && localStorage.getItem('die_col') === '1' && window.innerWidth >= 768) {
            sidebar.classList.add('collapsed');
        }
    } catch (ignore) {
            // Storage may be unavailable (private mode); the default layout is used.
        }
}

/**
 *
 * @param {*} key
 * @param {Object} values
 */
function dieText(key, values) {
    var template = language()[key] || '';

    if (values && typeof values === 'object') {
        return template.replace(/\{\$a->([a-zA-Z_][a-zA-Z_0-9]*)\}/g, function(match, field) {
            return values[field] === undefined ? match : String(values[field]);
        });
    }

    return template.replace(/\{\$a\}/g, function() {
        return values === undefined ? '' : String(values);
    });
}

/**
 *
 * @param {number} n
 */
function dieMostrarMais(n) {
    return dieText('mostrar_mais', n);
}

/**
 *
 * @param {number} n
 */
function dieEmailsCopiados(n) {
    return dieText('emails_copiados', n);
}

/**
 *
 * @param {number} n
 * @param {Object} d
 */
function dieEstudantesLimiar(n, d) {
    return dieText('estudantes_limiar', {
        n: n,
        d: d,
    });
}
/**
 * Renders a template into a container, ignoring results superseded by a later call for the same container.
 *
 * @param {HTMLElement} node Container whose content is replaced.
 * @param {string} template Template name.
 * @param {Object} context Template context.
 * @returns {Promise}
 */
function renderInto(node, template, context) {
    if (!node) {
        return Promise.resolve();
    }
    var token = String((Number(node.dataset.laRender) || 0) + 1);
    node.dataset.laRender = token;
    return Templates.renderForPromise(template, context)
        .then(function(result) {
            if (node.dataset.laRender === token) {
                Templates.replaceNodeContents(node, result.html, result.js);
            }
            return node;
        })
        .catch(Notification.exception);
}

export {
    init,
    renderInto,
    language,
    dieText as text,
    dieMostrarMais as more,
    dieEmailsCopiados as emailsCopied,
    dieEstudantesLimiar as threshold,
};
