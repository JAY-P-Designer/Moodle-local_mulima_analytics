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
 * Attendance list report controller.
 *
 * @module     local_mulima_analytics/attendance_report
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as UI from 'local_mulima_analytics/report_ui';
import * as Repository from 'local_mulima_analytics/attendance_repository';
import * as DieCourseSearch from 'local_mulima_analytics/course_picker';
import * as Filters from 'local_mulima_analytics/report_filters';
export const init = function(config) {
    UI.init();
    var DIE_LANG = UI.language(),
        dieText = UI.text;
    var SK = config.sesskey,
        AX = '',
        EXP = config.exporturl;
    var epoch = 'normal',
        CID = 0,
        CNAME = '',
        filters,
        scopeReady = false;

    /**
     *
     * @param {*} id
     */
    function byId(id) {
        return document.getElementById(id);
    }

    /**
     *
     * @param {HTMLElement} el
     */
    function pickEp(el) {
        epoch = el.getAttribute('data-ep');
        document.querySelectorAll('#lp .lp-ep').forEach(function(x) {
            x.classList.remove('on');
        });
        el.classList.add('on');
        updateButtons();
    } // The same blank, explicit category selection used by the report tabs.

    /**
     *
     */
    function onPeriod() {
        filters.periodChanged();
    }


    /**
     *
     */
    function resetScope() {
        scopeReady = false;
        clearCourse();
        byId('scope_hint').style.display = 'none';
        resetAvailability();
    }

    /**
     * Replaces the options of a select element.
     *
     * @param {HTMLSelectElement} select Select element.
     * @param {Array} options Pairs of value and label.
     */
    function setOptions(select, options) {
        select.replaceChildren.apply(
            select,
            options.map(function(option) {
                return new Option(option[1], option[0]);
            })
        );
    }

    /**
     *
     * @param {boolean} selected
     */
    function selectionReady(selected) {
        scopeReady = true;
        if (selected.courseid) {
            courseChosen(+selected.courseid, DieCourseSearch.getSelectedName());
        } else {
            clearCourse();
            var sel = byId('sel-group');
            setOptions(sel, [
                ['0', DIE_LANG.attendance_split_classes],
                ['', DIE_LANG.attendance_single_course],
            ]);
            byId('grp_wrap').style.display = 'flex';
            updateButtons();
        }
    }

    /**
     *
     */
    function clearCourse() {
        CID = 0;
        CNAME = '';
        byId('grp_wrap').style.display = 'none';
        setOptions(byId('sel-group'), [['', DIE_LANG.single_list]]);
        hintUpdate();
    }

    /**
     *
     * @param {*} id
     * @param {*} name
     */
    function courseChosen(id, name) {
        CID = id;
        CNAME = name;
        var sel = byId('sel-group');
        setOptions(sel, [['', DIE_LANG.single_list]]);
        byId('grp_wrap').style.display = 'none';
        filters.request(
            'detail',
            'groups',
            Object.assign({}, filters.scope(), {
                courseid: id,
            }),

            function(d) {
                var gs = d.groups || [];

                if (gs.length) {
                    var options = [
                        ['', DIE_LANG.single_list],
                        ['0', dieText('split_groups', gs.length)],
                    ];
                    gs.forEach(function(g) {
                        options.push([String(g.id), g.name + ' (' + g.count + ')']);
                    });
                    // Moodle groups represent attendance classes; keep their names on the sheets by default.
                    setOptions(sel, options);
                    sel.value = '0';
                    byId('grp_wrap').style.display = 'flex';
                }

                hintUpdate();
            }
        );

        updateButtons();
    }

    /**
     *
     */
    function hintUpdate() {
        var ready = filters && filters.isReady();
        byId('scope_hint').style.display = ready ? 'flex' : 'none';
        if (!ready) {
            return;
        }

        if (CID) {
            byId('scope_hint_txt').textContent = dieText('attendance_hint_course', CNAME);
        } else {
            var selected = filters.scope();
            byId('scope_hint_txt').textContent = selected.descendants
                ? DIE_LANG.attendance_hint_descendants
                : DIE_LANG.attendance_hint_direct;
        }
    }

    /**
     *
     * @param {boolean} ok
     */
    function setButtons(ok) {
        ['btn_pdf', 'btn_xls'].forEach(function(id) {
            var b = byId(id);
            b.disabled = !ok;
            b.style.opacity = ok ? '1' : '.45';
        });
    }

    /**
     *
     */
    function resetAvailability() {
        if (filters) {
            filters.cancel('availability');
        }
        setButtons(false);
        byId('attendance_availability').textContent = '';
    }

    /**
     *
     */
    function updateButtons() {
        resetAvailability();
        if (!scopeReady || !filters || !filters.isReady()) {
            return;
        }
        byId('attendance_availability').textContent = DIE_LANG.a_carregar;
        var params = Object.assign({}, filters.scope(), {
            epoch: epoch,
            groupid: CID ? Number(byId('sel-group').value) : 0,
        });

        filters.request(
            'availability',
            'availability',
            params,
            function(data) {
                setButtons(data.hasstudents === true);
                byId('attendance_availability').textContent = data.hasstudents ? '' : DIE_LANG.no_students_found;
            },
            function() {
                byId('attendance_availability').textContent = '';
            }
        );
    }

    /**
     *
     * @param {*} fmt
     */
    function exportUrl(fmt) {
        var pid = byId('flt_period').value;
        var u =
            EXP +
            '?sesskey=' +
            SK +
            '&epoch=' +
            epoch +
            '&format=' +
            fmt +
            '&descendants=' +
            filters.scope().descendants;

        if (CID) {
            var g = byId('sel-group').value;

            if (g === '') {
                u += '&scope=course&course=' + CID;
            } else {
                u += '&scope=group&course=' + CID + '&group=' + g;
            }
        } else {
            var cat = byId('flt_cat').value;
            u += '&scope=category&cat=' + (cat || pid) + '&splitclasses=' + (byId('sel-group').value === '0' ? '1' : '0');
        }

        return u;
    }

    /**
     *
     * @param {*} fmt
     */
    function go(fmt) {
        if (!filters.isReady() || byId(fmt === 'pdf' ? 'btn_pdf' : 'btn_xls').disabled) {
            return;
        }
        var u = exportUrl(fmt);

        if (fmt === 'pdf') {
            window.open(u + '&preview=1', '_blank', 'noopener');
            return;
        }

        window.location.href = u;
    } // Helpers


    filters = Filters.create({
        url: AX,
        transport: Repository.request,
        sesskey: SK,
        withCourses: true,
        onReset: resetScope,
        onChange: selectionReady,
    });

    filters.start();
    byId('flt_period').addEventListener('change', onPeriod);
    byId('sel-group').addEventListener('change', updateButtons);
    byId('btn_pdf').addEventListener('click', function() {
        go('pdf');
    });
    byId('btn_xls').addEventListener('click', function() {
        go('excel');
    });
    document.querySelectorAll('#lp .lp-ep').forEach(function(el) {
        el.addEventListener('click', function() {
            pickEp(el);
        });
    });
};
