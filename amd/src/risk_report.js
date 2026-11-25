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
 * Students at risk report controller.
 *
 * @module     local_mulima_analytics/risk_report
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as UI from 'local_mulima_analytics/report_ui';
import * as Repository from 'local_mulima_analytics/risk_repository';
import * as DieCourseSearch from 'local_mulima_analytics/course_picker';
import * as Filters from 'local_mulima_analytics/report_filters';
import {toast} from 'local_mulima_analytics/common';
export const init = function(config) {
    UI.init();
    var DIE_LANG = UI.language(),
        dieText = UI.text,
        dieMostrarMais = UI.more,
        dieEstudantesLimiar = UI.threshold;
    var AX = '';
    var SK = config.sesskey;
    var XLS = config.exporturl;
    var MSG = config.messageurl;
    var _msgIds = [];
    var filters;

    /**
     *
     * @param {*} id
     */
    function byId(id) {
        return document.getElementById(id);
    }

    /**
     *
     */
    function onPeriod() {
        filters.periodChanged();
    }


    /**
     *
     */
    function onFilter() {
        byId('flt_days').value = Math.max(1, Math.min(365, parseInt(byId('flt_days').value) || 7));
        filters.refresh();
    }

    /**
     *
     */
    function resetData() {
        _STUDENTS = [];
        _msgIds = [];
        [
            'rsk_results',
            'rsk_stats',
            'rsk_dist',
            'btn_xls',
            'btn_msg_all',
            'btn_emails',
            'rsk_chips',
            'rsk_table_wrap',
        ].forEach(function(id) {
            byId(id).style.display = 'none';
        });
        byId('rsk_tbody').replaceChildren();
    }

    /**
     *
     * @param {boolean} selected
     */
    function loadRisk(selected) {
        var days = Math.max(1, Math.min(365, parseInt(byId('flt_days').value) || 7));
        byId('flt_days').value = days;
        showLoading();
        filters.request(
            'report',
            'risk',
            {
                period: selected.period,
                catid: selected.catid,
                descendants: selected.descendants,
                courseid: selected.courseid,
                days: days,
                scope: byId('flt_scope').value,
            },

            function(d) {
                hideLoading();
                renderRisk(d.students || [], d.stats, days);
            },
            hideLoading,
            {
                post: true,
            }
        );
    }

    var _STUDENTS = [],
        _LVL = '',
        _SHOWN = 100;

    /**
     *
     * @param {Array} students
     * @param {Object} stats
     * @param {*} days
     */
    function renderRisk(students, stats, days) {
        _STUDENTS = students;
        _LVL = '';
        _SHOWN = 100;
        var srch = byId('srch_rsk');
        if (srch) {
            srch.value = '';
        }
        var total = students.length; // Stat cards + percentages

        byId('rsk_stats').style.display = 'block';
        byId('st_critical').textContent = stats.critical;
        byId('st_alert').textContent = stats.alert;
        byId('st_warn').textContent = stats.warn;
        byId('st_total').textContent = total;
        var courseScope = byId('flt_scope').value === 'courses';
        var unit = courseScope ? DIE_LANG.risk_unit_records : DIE_LANG.risk_unit_students;
        document.querySelectorAll('#rsk_stats .rk-count-unit').forEach(function(el) {
            el.textContent = unit;
        });
        byId('rsk_scope_note').textContent = courseScope ? DIE_LANG.risk_scope_courses : DIE_LANG.risk_scope_platform;
        byId('st_total_detail').textContent = DIE_LANG.risk_total_range.replace('{$a}', days); // Distribution bar

        var dist = byId('rsk_dist');

        if (dist) {
            dist.style.display = total ? 'block' : 'none';

            if (total) {
                var pc = Math.round((stats.critical / total) * 100),
                    pa = Math.round((stats.alert / total) * 100),
                    pw = 100 - pc - pa;
                byId('db_c').style.width = pc + '%';
                byId('db_a').style.width = pa + '%';
                byId('db_w').style.width = pw + '%';
                byId('dl_c').textContent = stats.critical + ' (' + pc + '%)';
                byId('dl_a').textContent = stats.alert + ' (' + pa + '%)';
                byId('dl_w').textContent = stats.warn + ' (' + Math.max(0, pw) + '%)';
                byId('rsk_dist_lbl').textContent =
                    byId('flt_scope').value === 'courses'
                        ? dieText('records_threshold', {
                              n: total,
                              d: days,
                          })
                        : dieEstudantesLimiar(total, days);
            }
        }

        byId('rsk_results').style.display = 'block';
        byId('btn_xls').style.display = total ? 'inline-flex' : 'none';
        byId('btn_msg_all').style.display = total ? 'inline-flex' : 'none';
        byId('btn_emails').style.display = total ? 'inline-flex' : 'none';
        _msgIds = students.map(function(s) {
            return s.userid;
        });

        if (!total) {
            byId('rsk_good').style.display = 'block';
            byId('good_days').textContent = dieText('no_students_without_access', days);
            byId('rsk_table_wrap').style.display = 'none';
            byId('rsk_chips').style.display = 'none';
            return;
        }

        byId('rsk_good').style.display = 'none';
        byId('rsk_chips').style.display = 'flex';
        byId('ch_t').textContent = total;
        byId('ch_c').textContent = stats.critical;
        byId('ch_a').textContent = stats.alert;
        byId('ch_w').textContent = stats.warn;
        byId('rsk_table_wrap').style.display = 'block';
        renderTable();
    }

    /**
     *
     * @param {*} s
     */
    function lvlOf(s) {
        return s.days_since > 30 ? 'c' : s.days_since > 15 ? 'a' : 'w';
    }

    /**
     *
     * @param {HTMLElement} el
     */
    function setLvl(el) {
        _LVL = el.getAttribute('data-lvl');
        _SHOWN = 100;
        document.querySelectorAll('#rsk .rk-chip').forEach(function(x) {
            x.classList.remove('on');
        });
        el.classList.add('on');
        renderTable();
    }

    /**
     *
     * @param {*} name
     */
    function avatarClass(name) {
        var h = 0;
        name = name || '?';

        for (var i = 0; i < name.length; i++) {
            h = (h * 31 + name.charCodeAt(i)) % 4294967296;
        }

        return 'rk-avatar-' + (h % 8);
    }

    /**
     *
     */
    function renderTable() {
        var q = (byId('srch_rsk') ? byId('srch_rsk').value : '').toLowerCase().trim();

        var rows = _STUDENTS.filter(function(s) {
            if (_LVL && lvlOf(s) !== _LVL) {
                return false;
            }
            if (
                q &&
                (s.fullname + ' ' + s.email + ' ' + (s.phone || '') + ' ' + s.coursename + ' ' + (s.catname || ''))
                    .toLowerCase()
                    .indexOf(q) < 0
            ) {
                return false;
            }
            return true;
        });

        byId('rsk_count').textContent =
            q || _LVL
                ? dieText('filtered_count', {
                      shown: rows.length,
                      total: _STUDENTS.length,
                  })
                : '· ' + _STUDENTS.length;
        var levels = {
            c: {cls: 'rk-lvl-c', label: DIE_LANG.critico},
            a: {cls: 'rk-lvl-a', label: DIE_LANG.alerta},
            w: {cls: 'rk-lvl-w', label: DIE_LANG.aviso},
        };
        var context = rows.slice(0, _SHOWN).map(function(s, i) {
            var lv = lvlOf(s);
            var level = levels[lv] || levels.w;
            return {
                index: i + 1,
                userid: s.userid,
                avatar: avatarClass(s.fullname),
                initials: (s.fullname || '?')
                    .split(' ')
                    .map(function(w) {
                        return w[0];
                    })
                    .join('')
                    .substring(0, 2)
                    .toUpperCase(),
                fullname: s.fullname,
                email: s.email,
                course: s.coursename,
                category: s.catname,
                phone: s.phone || '',
                lastaccess: s.last_access || '',
                level: lv,
                levelclass: level.cls,
                levellabel: level.label,
                hasdays: s.days_since < 9999,
                days: s.days_since,
            };
        });
        UI.renderInto(byId('rsk_tbody'), 'local_mulima_analytics/risk_rows', {rows: context});

        // "Show more" control.

        var wrap = byId('rsk_table_wrap');
        var more = byId('rsk_more');
        if (more) {
            more.remove();
        }

        if (rows.length > _SHOWN) {
            more = document.createElement('button');
            more.id = 'rsk_more';
            more.className = 'rk-more';
            more.textContent = dieMostrarMais(rows.length - _SHOWN);

            more.onclick = function() {
                _SHOWN += 100;
                renderTable();
            };

            wrap.appendChild(more);
        }
    } // Delegated click for message buttons (avoids quote-escaping in names)

    document.addEventListener('click', function(e) {
        var b = e.target.closest('.rk-msg-btn');
        if (b) {
            msgUser(+b.getAttribute('data-uid'));
        }
    });

    /**
     *
     */
    function copyEmails() {
        var q = (byId('srch_rsk') ? byId('srch_rsk').value : '').toLowerCase().trim();
        var emails = {};

        _STUDENTS.forEach(function(s) {
            if (_LVL && lvlOf(s) !== _LVL) {
                return;
            }
            if (q && (s.fullname + ' ' + s.email + ' ' + s.coursename).toLowerCase().indexOf(q) < 0) {
                return;
            }
            emails[s.email] = 1;
        });

        var list = Object.keys(emails).join('; ');

        if (!list) {
            toast(DIE_LANG.sem_emails, 'info');
            return;
        }

        /**
         *
         */
        function done() {
            toast(dieText('emails_copied_client', Object.keys(emails).length), 'ok');
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard
                .writeText(list)
                .then(done)
                .catch(function() {
                    window.prompt(DIE_LANG.copy_emails_prompt, list);
                });
        } else {
            window.prompt(DIE_LANG.copy_emails_prompt, list);
        }
    }

    /**
     *
     * @param {number} userid
     */
    function msgUser(userid) {
        window.open(MSG + '?id=' + userid, '_blank');
    }

    /**
     *
     */
    function msgAll() {
        if (!_msgIds.length) {
            return;
        } // Open message page for first user - Moodle doesn't support bulk message from URL
        // but we can open multiple in sequence or show a list

        if (confirm(dieText('message_confirm', _msgIds.length))) {
            window.open(MSG + '?id=' + _msgIds[0], '_blank');
        }
    }

    /**
     *
     */
    function exportXls() {
        var pid = byId('flt_period') ? byId('flt_period').value : '';
        var catid = byId('flt_cat') ? byId('flt_cat').value : '';
        var cid = (DieCourseSearch && DieCourseSearch.getSelectedId()) || '';
        var days = byId('flt_days') ? byId('flt_days').value : '7';
        window.open(
            XLS +
                '?sesskey=' +
                SK +
                '&period=' +
                pid +
                '&catid=' +
                catid +
                '&courseid=' +
                cid +
                '&days=' +
                days +
                '&scope=' +
                encodeURIComponent(byId('flt_scope').value) +
                '&descendants=' +
                filters.scope().descendants,
            '_blank'
        );
    }

    /**
     *
     */
    function showLoading() {
        document.getElementById('rsk_results').style.display = 'block';
        document.getElementById('rsk_loading').style.display = 'block';
        document.getElementById('rsk_good').style.display = 'none';
        document.getElementById('rsk_table_wrap').style.display = 'none';
        document.getElementById('rsk_stats').style.display = 'none';
    }

    /**
     *
     */
    function hideLoading() {
        document.getElementById('rsk_loading').style.display = 'none';
    }


    filters = Filters.create({
        transport: Repository.request,
        url: AX,
        sesskey: SK,
        withCourses: true,
        onReset: resetData,
        onChange: loadRisk,
        onLoading: showLoading,
        onEmpty: function() {
            hideLoading();
            renderRisk(
                [],
                {
                    critical: 0,
                    alert: 0,
                    warn: 0,
                },

                Math.max(1, parseInt(byId('flt_days').value) || 7)
            );
        },
    });

    byId('flt_period').addEventListener('change', onPeriod);
    byId('flt_scope').addEventListener('change', onFilter);
    byId('flt_days').addEventListener('change', onFilter);
    byId('srch_rsk').addEventListener('input', renderTable);
    byId('btn_emails').addEventListener('click', copyEmails);
    byId('btn_xls').addEventListener('click', exportXls);
    byId('btn_msg_all').addEventListener('click', msgAll);
    document.querySelectorAll('#rsk .rk-chip').forEach(function(el) {
        el.addEventListener('click', function() {
            setLvl(el);
        });
    });
    filters.start();
};
