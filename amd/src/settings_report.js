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
 * Report permissions and menu settings controller.
 *
 * @module     local_mulima_analytics/settings_report
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as Repository from 'local_mulima_analytics/settings_repository';
import * as UI from 'local_mulima_analytics/report_ui';
export const init = function(config) {
    var QAP_LANG = config.lang;
    var toastTimer = null;

    /**
     *
     * @param {*} str
     */
    function b64EncodeUtf8(str) {
        return window.btoa(unescape(encodeURIComponent(str || '')));
    }

    /**
     *
     * @param {*} str
     */
    function b64DecodeUtf8(str) {
        try {
            return decodeURIComponent(escape(window.atob(str || '')));
        } catch (e) {
            return '';
        }
    }

    /**
     *
     * @param {*} op
     * @param {Object} params
     */
    function qapPost(op, params) {
        return Repository.request(op, params);
    }

    /**
     *
     * @param {*} msg
     * @param {*} type
     */
    function qapToast(msg, type) {
        var t = document.getElementById('qap_toast');
        var ico = document.getElementById('qap_toast_ico');
        document.getElementById('qap_toast_msg').textContent = msg;
        var ok = type !== 'err';
        t.style.background = ok ? '#16a34a' : '#dc2626';
        ico.className = 'qap-toast-ico fa ' + (ok ? 'fa-check' : 'fa-times');
        ico.setAttribute('aria-hidden', 'true');
        t.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function() {
            t.classList.remove('show');
        }, 2600);
    }

    /**
     *
     */
    function loadState() {
        qapPost('state', {})
            .then(function(d) {
                document.getElementById('navlabel').value = b64DecodeUtf8(d.navlabel);
                document.getElementById('menuline_box').textContent = d.menuline || '';
                setMenuBadge(d.inmenu);
                renderRoles(d.roles);
            })
            .catch(function(e) {
                qapToast(e.message, 'err');
            });
    }

    /**
     *
     * @param {*} inmenu
     */
    function setMenuBadge(inmenu) {
        var b = document.getElementById('menu_badge');
        var btn = document.getElementById('btn_addmenu');

        if (inmenu) {
            b.textContent = QAP_LANG.menu_inmenu;
            b.className = 'qap-badge qap-badge-on';
            btn.textContent = QAP_LANG.menu_update;
        } else {
            b.textContent = QAP_LANG.menu_notinmenu;
            b.className = 'qap-badge qap-badge-off';
            var plus = document.createElement('i');
            plus.className = 'fa fa-plus';
            plus.setAttribute('aria-hidden', 'true');
            btn.replaceChildren(plus, document.createTextNode(' ' + QAP_LANG.menu_add));
        }
    }

    /**
     *
     * @param {Array} roles
     */
    function renderRoles(roles) {
        UI.renderInto(document.getElementById('roles_body'), 'local_mulima_analytics/settings_roles', {
            hasroles: roles.length > 0,
            roles: roles.map(function(r) {
                return {id: r.id, name: r.name, manager: !!r.manager, allowed: !!r.allowed};
            }),
        });
    }

    /**
     *
     * @param {HTMLElement} el
     */
    function onRoleToggle(el) {
        var roleid = el.getAttribute('data-roleid');
        var on = el.checked ? 1 : 0;
        el.disabled = true;
        qapPost('toggle_role', {
            roleid: roleid,
            on: on,
        })
            .then(function() {
                qapToast(on ? QAP_LANG.granted : QAP_LANG.removed, 'ok');
            })
            .catch(function(e) {
                el.checked = !el.checked;
                qapToast(e.message, 'err');
            })
            .finally(function() {
                el.disabled = false;
            });
    }

    /**
     *
     */
    function onNavLabel() {
        var label64 = b64EncodeUtf8(document.getElementById('navlabel').value);
        qapPost('set_nav', {
            navlabel_b64: label64,
        })
            .then(function(d) {
                qapToast(QAP_LANG.updated, 'ok');
                if (d && d.menuline) {
                    document.getElementById('menuline_box').textContent = d.menuline;
                }
            })
            .catch(function(e) {
                qapToast(e.message, 'err');
            });
    }

    /**
     *
     */
    function addToMenu() {
        var btn = document.getElementById('btn_addmenu');
        btn.disabled = true;
        var label64 = b64EncodeUtf8(document.getElementById('navlabel').value);
        qapPost('add_to_menu', {
            navlabel_b64: label64,
        })
            .then(function() {
                qapToast(QAP_LANG.menuadded, 'ok');
                setMenuBadge(true);
            })
            .catch(function(e) {
                qapToast(e.message, 'err');
            })
            .finally(function() {
                btn.disabled = false;
            });
    }

    /**
     *
     */
    function copyMenuLine() {
        var text = document.getElementById('menuline_box').textContent;
        if (!text) {
            return;
        }

        /**
         *
         */
        function done() {
            qapToast(QAP_LANG.linecopied, 'ok');
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard
                .writeText(text)
                .then(done)
                .catch(function() {
                    window.prompt(QAP_LANG.copy_prompt, text);
                });
        } else {
            window.prompt(QAP_LANG.copy_prompt, text);
        }
    }


    document.getElementById('roles_body').addEventListener('change', function(event) {
        if (event.target.matches('input[data-roleid]')) {
            onRoleToggle(event.target);
        }
    });
    document.getElementById('navlabel').addEventListener('change', onNavLabel);
    document.getElementById('btn_addmenu').addEventListener('click', addToMenu);
    document.getElementById('btn_copymenu').addEventListener('click', copyMenuLine);
    loadState();
};
