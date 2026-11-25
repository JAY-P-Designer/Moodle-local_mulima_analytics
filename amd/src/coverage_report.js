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
 * Assessment coverage report controller.
 *
 * @module     local_mulima_analytics/coverage_report
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as UI from 'local_mulima_analytics/report_ui';
import * as Repository from 'local_mulima_analytics/coverage_repository';
import * as Filters from 'local_mulima_analytics/report_filters';
import {toast} from 'local_mulima_analytics/common';
export const init = function(config) {
    UI.init();
    var DIE_LANG = UI.language(),
        dieText = UI.text;
    var SK = config.sesskey,
        AX = '',
        XLS = config.exporturl;

    var _COURSES = [],
        _ACTS = [],
        _CBF = '',
        _SK2 = 'pending',
        _SD = -1,
        CID = 0,
        CNAME = '',
        VIEW = 'courses',
        filters,
        DETAIL = 0;

    var STATE_KEY = 'la-coverage-' + String(config.userid || config.sesskey || '');
    var historyKey = 'learningAnalyticsCoverage',
        modalBody,
        scrollTimer,
        backView = null,
        returning = false;
    var defaultTarget = byId('flt_target').value;

    /**
     *
     * @param {Object} state
     */
    function historySnapshot(state) {
        var entry = state && state[historyKey];
        return entry && entry.owner === STATE_KEY ? entry.view : null;
    }

    var saved = historySnapshot(history.state);

    if (!saved) {
        try {
            saved = JSON.parse(sessionStorage.getItem(STATE_KEY));
        } catch (ignore) {
            // Storage may be unavailable (private mode); the default layout is used.
        }
    } else {
        backView = saved.backView;
    }

    /**
     *
     * @param {boolean} push
     * @param {number} parent
     */
    function saveState(push, parent) {
        if (saved) {
            return;
        }
        var snapshot = {
            period: byId('flt_period').value,
            categories: Array.from(byId('flt_cat_tree').querySelectorAll('select')).map(function(el) {
                return el.value;
            }),
            target: target(),
            filter: _CBF,
            sort: _SK2,
            direction: _SD,
            search: byId('srch_cb').value,
            course: CID,
            item: DETAIL,
            scroll: window.scrollY,
            modalScroll: DETAIL ? modalBody.scrollTop : 0,
            backView: push ? parent : backView,
        };

        try {
            sessionStorage.setItem(STATE_KEY, JSON.stringify(snapshot));
        } catch (ignore) {
            // Storage may be unavailable (private mode); the default layout is used.
        }

        try {
            var entry = Object.assign({}, history.state);
            entry[historyKey] = {
                owner: STATE_KEY,
                view: snapshot,
            };

            if (push) {
                history.pushState(entry, '');
                backView = parent;
            } else {
                history.replaceState(entry, '');
            }
        } catch (ignore) {
            // Storage may be unavailable (private mode); the default layout is used.
        }
    }

    /**
     *
     */
    function queueScrollSave() {
        if (saved || returning || scrollTimer) {
            return;
        }
        scrollTimer = setTimeout(function() {
            scrollTimer = null;
            saveState();
        }, 400);
    }

    /**
     *
     */
    function finishRestore() {
        if (saved) {
            window.scrollTo(0, saved.scroll || 0);
            if (DETAIL) {
                modalBody.scrollTop = saved.modalScroll || 0;
            }
            saved = null;
        }

        saveState();
    }

    /**
     *
     * @param {Object} snapshot
     */
    function restoreView(snapshot) {
        saved = snapshot;
        byId('flt_target').value =
            snapshot && Number.isFinite(snapshot.target) && snapshot.target > 0 ? snapshot.target : defaultTarget;
        filters.start(snapshot);
    }

    /**
     *
     * @param {*} view
     * @param {*} fallback
     */
    function goBackTo(view, fallback) {
        if (returning) {
            return;
        }

        if (backView === view) {
            saveState();
            returning = true;
            history.back();
        } else {
            backView = null;
            fallback();
            saveState();
        }
    }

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
    function target() {
        return Math.max(1, parseInt(byId('flt_target').value) || 800);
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
    function resetAll() {
        VIEW = 'courses';
        CID = 0;
        CNAME = '';
        _COURSES = [];
        _ACTS = [];
        closeModal();
        [
            'cb_results',
            'cb_stats',
            'cb_acts_wrap',
            'cb_table_wrap',
            'cb_chips',
            'btn_back',
            'btn_xls',
            'cur_course',
            'cb_grade_setup',
        ].forEach(function(id) {
            byId(id).style.display = 'none';
        });
        hideGradeSetup();
        byId('cb_tbody').replaceChildren();
        byId('cb_acts_tbody').replaceChildren();
        byId('cb_title').textContent = DIE_LANG.assessment_by_course;
        byId('srch_wrap').style.display = 'block';
        byId('cb_empty').textContent = DIE_LANG.no_courses_scope;
    }

    /**
     *
     */
    function loadOverview() {
        var selected = filters.scope();
        if (!selected.period) {
            return;
        }
        byId('cb_results').style.display = 'block';
        byId('cb_loading').style.display = 'block';
        ['cb_empty', 'cb_table_wrap', 'cb_chips', 'cb_stats', 'btn_xls'].forEach(function(id) {
            byId(id).style.display = 'none';
        });
        filters.request(
            'report',
            'overview',
            {
                period: selected.period,
                catid: selected.catid,
                descendants: selected.descendants,
            },

            function(d) {
                byId('cb_loading').style.display = 'none';
                _COURSES = d.courses || [];
                var restore = saved;
                _CBF = restore && ['ok', 'bad', 'pend'].includes(restore.filter) ? restore.filter : '';
                _SK2 =
                    restore &&
                    ['name', 'teachers', 'n_items', 'points', 'graded', 'submitted', 'pending'].includes(restore.sort)
                        ? restore.sort
                        : 'pending';
                _SD = restore && restore.direction === 1 ? 1 : -1;
                byId('srch_cb').value = restore && typeof restore.search === 'string' ? restore.search : '';
                document.querySelectorAll('#cb .cb-chip').forEach(function(x) {
                    x.classList.toggle('on', x.dataset.f === _CBF);
                });
                document.querySelectorAll('#cb_table_wrap th.sortable').forEach(function(x) {
                    x.classList.toggle('act', x.dataset.k === _SK2);
                    if (x.dataset.k === _SK2) {
                        x.querySelector('.arr').textContent = _SD === -1 ? '▼' : '▲';
                    }
                });

                if (!_COURSES.length) {
                    byId('cb_empty').style.display = 'block';
                    backView = null;
                    finishRestore();
                    return;
                }

                byId('btn_xls').style.display = 'inline-flex';
                byId('cb_chips').style.display = 'flex';
                byId('cb_table_wrap').style.display = 'block';
                renderCov();

                var course =
                    restore &&
                    _COURSES.find(function(c) {
                        return +c.id === +restore.course;
                    });

                if (course) {
                    drillCourse(+course.id, course.name, restore);
                } else {
                    if (restore && restore.course) {
                        backView = null;
                    }
                    finishRestore();
                }
            },
            function() {
                byId('cb_loading').style.display = 'none';
            },
            {
                post: true,
            }
        );
    }

    /**
     *
     * @param {*} co
     */
    function stOf(co) {
        return Number(co.points) === target() ? 'ok' : 'bad';
    }

    /**
     *
     * @param {HTMLElement} el
     */
    function setCbF(el) {
        _CBF = el.getAttribute('data-f');
        document.querySelectorAll('#cb .cb-chip').forEach(function(x) {
            x.classList.remove('on');
        });
        el.classList.add('on');
        renderCov();
        saveState();
    }

    /**
     *
     * @param {*} th
     */
    function sortCov(th) {
        var k = th.getAttribute('data-k');

        if (_SK2 === k) {
            _SD = -_SD;
        } else {
            _SK2 = k;
            _SD = k === 'name' || k === 'teachers' ? 1 : -1;
        }

        document.querySelectorAll('#cb_table_wrap th.sortable').forEach(function(x) {
            x.classList.remove('act');
        });
        th.classList.add('act');
        th.querySelector('.arr').textContent = _SD === -1 ? '\u25BC' : '\u25B2';
        renderCov();
        saveState();
    }

    /**
     *
     */
    function renderCov() {
        if (VIEW !== 'courses' || !_COURSES.length) {
            return;
        }
        var t = target();
        var ok = 0,
            pend = 0,
            withPend = 0;

        _COURSES.forEach(function(co) {
            if (Number(co.points) === t) {
                ok++;
            }
            pend += co.pending;
            if (co.pending > 0) {
                withPend++;
            }
        });

        byId('cb_stats').style.display = 'block';
        byId('cs_total').textContent = _COURSES.length;
        byId('cs_ok').textContent = ok;
        byId('cs_bad').textContent = _COURSES.length - ok;
        byId('cs_pend').textContent = pend;
        byId('cbc_t').textContent = _COURSES.length;
        byId('cbc_o').textContent = ok;
        byId('cbc_b').textContent = _COURSES.length - ok;
        byId('cbc_p').textContent = withPend;
        var q = (byId('srch_cb') ? byId('srch_cb').value : '').toLowerCase().trim();

        var rows = _COURSES.filter(function(co) {
            if (_CBF === 'ok' && stOf(co) !== 'ok') {
                return false;
            }
            if (_CBF === 'bad' && stOf(co) !== 'bad') {
                return false;
            }
            if (_CBF === 'pend' && co.pending <= 0) {
                return false;
            }
            if (
                q &&
                (co.name + ' ' + co.short + ' ' + (co.catname || '') + ' ' + (co.teachers || ''))
                    .toLowerCase()
                    .indexOf(q) < 0
            ) {
                return false;
            }
            return true;
        });

        rows.sort(function(a, b) {
            var x = a[_SK2],
                y = b[_SK2];
            if (typeof x === 'string') {
                return _SD * x.localeCompare(y);
            }
            return _SD * ((x || 0) - (y || 0));
        });
        byId('cb_count').textContent =
            q || _CBF
                ? dieText('filtered_count', {
                      shown: rows.length,
                      total: _COURSES.length,
                  })
                : '\u00B7 ' + _COURSES.length;
        var context = rows.map(function(co, i) {
            var st = stOf(co),
                pts = Number(co.points);
            var tone = 'cb-tone-below';
            var pillclass = 'cb-bad';
            var pilllabel = pts > target() ? DIE_LANG.acima_meta : DIE_LANG.abaixo_meta;
            if (st === 'ok') {
                tone = 'cb-tone-ok';
                pillclass = co.pending ? 'cb-mid' : 'cb-ok';
                pilllabel = co.pending ? DIE_LANG.meta_ok_corrigir : DIE_LANG.conforme;
            } else if (pts > target()) {
                tone = 'cb-tone-above';
            }
            return {
                index: i + 1,
                id: co.id,
                name: co.name,
                "short": co.short,
                teachers: co.teachers || DIE_LANG.coverage_no_teacher,
                category: co.catname,
                items: co.n_items,
                itemszero: !co.n_items,
                outside: co.outside_plan ? dieText('coverage_plan_outside_count', co.outside_plan) : '',
                planunknown: co.plan_found === false,
                points: pts,
                target: target(),
                tone: tone,
                percent: Math.max(0, Math.min(100, Math.round((pts / target()) * 100))),
                graded: co.graded,
                submitted: co.submitted,
                pending: co.pending,
                pendingzero: !co.pending,
                pillclass: pillclass,
                pilllabel: pilllabel,
            };
        });
        UI.renderInto(byId('cb_tbody'), 'local_mulima_analytics/coverage_course_rows', {rows: context});
    } // ── Level 2: activities ──────────────────────────────────────────

    /**
     *
     * @param {*} id
     * @param {*} name
     * @param {boolean} restore
     */
    function drillCourse(id, name, restore) {
        hideGradeSetup();
        filters.cancel('report');
        closeModal();
        VIEW = 'acts';
        CID = id;
        CNAME = name;
        byId('cb_table_wrap').style.display = 'none';
        byId('cb_chips').style.display = 'none';
        byId('cb_stats').style.display = 'none';
        byId('btn_back').style.display = 'inline-flex';
        byId('cb_title').textContent = DIE_LANG.assessable_activities;
        byId('cur_course_name').textContent = name;
        byId('cur_course').style.display = 'inline-flex';
        byId('cur_course').title = name;
        byId('cb_count').textContent = '';
        byId('srch_wrap').style.display = 'none';
        byId('cb_loading').style.display = 'block';
        byId('cb_acts_wrap').style.display = 'none';
        byId('cb_empty').style.display = 'none';
        filters.request(
            'report',
            'acts',
            {
                courseid: id,
            },

            function(d) {
                byId('cb_loading').style.display = 'none';

                if (!d.ok) {
                    toast(d.error || DIE_LANG.erro_carregar, 'err');
                    return;
                }

                var setup = byId('cb_grade_setup');

                if (d.grade_setup_url) {
                    setup.href = d.grade_setup_url;
                    setup.style.display = 'inline-flex';
                }

                _ACTS = d.acts || [];
                renderActs(d.summary);

                if (!_ACTS.length) {
                    byId('cb_empty').style.display = 'block';
                    byId('cb_empty').textContent = DIE_LANG.no_assessable_activities;
                } else {
                    byId('cb_acts_wrap').style.display = 'block';
                }

                if (restore && restore.item) {
                    window.scrollTo(0, restore.scroll || 0);

                    if (
                        _ACTS.some(function(act) {
                            return +act.itemid === +restore.item && (act.submitted || act.graded);
                        })
                    ) {
                        openDetail(+restore.item);
                        return;
                    }

                    backView = null;
                }

                finishRestore();
            },
            function() {
                byId('cb_loading').style.display = 'none';
            }
        );
    }

    /**
     *
     */
    function hideGradeSetup() {
        var setup = byId('cb_grade_setup');
        setup.style.display = 'none';
        setup.removeAttribute('href');
    }

    /**
     *
     */
    function backToAll() {
        hideGradeSetup();
        filters.cancel('report');
        closeModal();
        byId('cb_loading').style.display = 'none';
        VIEW = 'courses';
        CID = 0;
        CNAME = '';
        byId('cb_acts_wrap').style.display = 'none';
        byId('btn_back').style.display = 'none';
        byId('cur_course').style.display = 'none';
        byId('cb_title').textContent = DIE_LANG.assessment_by_course;
        byId('srch_wrap').style.display = 'block';
        byId('cb_empty').style.display = 'none';
        byId('cb_table_wrap').style.display = 'block';
        byId('cb_chips').style.display = 'flex';
        renderCov();
    }

    var MODNAMES = DIE_LANG.module_names;
    var CURRENT_SUMMARY = null;

    /**
     *
     * @param {Object} summary
     */
    function renderActs(summary) {
        CURRENT_SUMMARY = summary;
        byId('cb_count').textContent =
            ' · ' +
            dieText('activities_count', summary.n_items) +
            ' · ' +
            dieText('coverage_points_activities', summary.points + ' / ' + target() + ' pts');
        var plans = {
            inside: {cls: 'cb-ok', label: DIE_LANG.coverage_plan_inside},
            outside: {cls: 'cb-bad', label: DIE_LANG.coverage_plan_outside},
        };
        var context = _ACTS.map(function(a, i) {
            var plan = plans[a.plan_status] || {cls: 'cb-grey', label: DIE_LANG.coverage_plan_unverified};
            var status = {cls: 'cb-grey', label: DIE_LANG.sem_submissoes};
            if (a.pending > 0) {
                status = {cls: 'cb-bad', label: DIE_LANG.requer_atencao};
            } else if (a.submitted > 0 || a.graded > 0) {
                status = {cls: 'cb-ok', label: DIE_LANG.em_dia};
            }
            return {
                index: i + 1,
                itemid: a.itemid,
                name: a.name,
                planclass: plan.cls,
                planlabel: plan.label,
                gradecategory: a.grade_category || '',
                module: MODNAMES[a.module] || a.module,
                grademax: a.grademax,
                submitted: a.submitted,
                submittedzero: !a.submitted,
                graded: a.graded,
                gradedtone: a.graded ? 'cb-tone-ok' : 'cb-zero',
                pending: a.pending,
                pendingzero: !a.pending,
                statusclass: status.cls,
                statuslabel: status.label,
                candrill: a.submitted > 0 || a.graded > 0,
                gradeurl: a.grade_url || '',
            };
        });
        UI.renderInto(byId('cb_acts_tbody'), 'local_mulima_analytics/coverage_activity_rows', {rows: context});
    } // ── Level 3: modal with submissions ──────────────────────────────

    /**
     *
     * @param {number} itemid
     */
    function openDetail(itemid) {
        var act = null;

        for (var i = 0; i < _ACTS.length; i++) {
            if (+_ACTS[i].itemid === itemid) {
                act = _ACTS[i];
                break;
            }
        }

        if (!act) {
            return false;
        }
        DETAIL = itemid;
        byId('modal_bg').style.display = 'block';
        modalBody.scrollTop = 0;
        byId('m_title').textContent = act ? act.name : DIE_LANG.actividade;
        byId('m_sub').textContent =
            CNAME + (act ? ' \u00B7 ' + (MODNAMES[act.module] || act.module) + ' \u00B7 ' + act.grademax + ' pts' : '');
        byId('m_stats').replaceChildren();
        byId('m_tbl').style.display = 'none';
        byId('m_empty').style.display = 'none';
        byId('m_loading').style.display = 'block';
        var open = byId('m_open');

        if (act && act.grade_url) {
            open.href = act.grade_url;
            open.style.display = 'inline-flex';
        } else {
            open.style.display = 'none';
        }

        filters.request(
            'detail',
            'detail',
            {
                itemid: itemid,
            },

            function(d) {
                byId('m_loading').style.display = 'none';

                if (!d.ok) {
                    toast(d.error || DIE_LANG.erro_carregar, 'err');
                    return;
                }

                var sts = d.students || [];

                if (!sts.length) {
                    byId('m_empty').style.display = 'block';
                    finishRestore();
                    return;
                }

                var graded = sts.filter(function(s) {
                    return s.graded;
                }).length;
                var sub = sts.filter(function(s) {
                    return s.submitted;
                }).length;
                var pend = sts.filter(function(s) {
                    return s.pending;
                }).length;
                var late = sts.filter(function(s) {
                    return s.pending && s.days_wait > 7;
                }).length;
                var chips = [
                    {label: DIE_LANG.submetidos, value: sub, tone: ''},
                    {label: DIE_LANG.avaliados, value: graded, tone: 'cb-tone-ok'},
                    {label: DIE_LANG.por_avaliar, value: pend, tone: pend ? 'cb-tone-below' : 'cb-muted'},
                ];
                if (late) {
                    chips.push({label: DIE_LANG.older_than_days, value: late, tone: 'cb-tone-above'});
                }
                UI.renderInto(byId('m_stats'), 'local_mulima_analytics/coverage_detail', {chips: chips});
                var rows = sts.map(function(s, i) {
                    var pill = {cls: 'cb-grey', label: DIE_LANG.coverage_grade_pending};
                    if (s.pending) {
                        pill = s.days_wait > 7
                            ? {cls: 'cb-bad', label: DIE_LANG.requer_atencao + ' · ' + s.days_wait + 'd'}
                            : {cls: 'cb-mid', label: DIE_LANG.por_avaliar};
                    } else if (s.graded) {
                        pill = {cls: 'cb-ok', label: DIE_LANG.avaliado};
                    } else if (s.team) {
                        pill = {cls: 'cb-ok', label: DIE_LANG.em_dia};
                    }
                    return {
                        index: i + 1,
                        fullname: s.fullname,
                        email: s.email,
                        submittedat: s.submitted_at || '-',
                        graded: !!s.graded,
                        grade: s.grade === null || s.grade === undefined ? '' : String(s.grade),
                        grademax: d.grademax,
                        pillclass: pill.cls,
                        pilllabel: pill.label,
                    };
                });
                UI.renderInto(byId('m_tbody'), 'local_mulima_analytics/coverage_student_rows', {rows: rows});
                byId('m_tbl').style.display = 'table';
                finishRestore();
            },
            function() {
                byId('m_loading').style.display = 'none';
                finishRestore();
            },
            {
                errorHost: 'm_filter_errors',
            }
        );

        return true;
    }


    /**
     *
     */
    function closeModal() {
        DETAIL = 0;
        if (filters) {
            filters.cancel('detail');
        }
        byId('modal_bg').style.display = 'none';
    }

    /**
     *
     */
    function leaveModal() {
        if (DETAIL) {
            goBackTo('acts', function() {
                saved = null;
                closeModal();
            });
        }
    } // Each drill-down adds one browser history entry. Rendering a restored view never adds an entry.

    document.addEventListener('click', function(e) {
        var d = e.target.closest('.cb-drill');

        if (d) {
            var id = +d.getAttribute('data-cid');

            var co = _COURSES.find(function(course) {
                return +course.id === id;
            });

            if (co && !saved && !returning) {
                saveState();
                drillCourse(id, co.name);
                saveState(true, 'courses');
            }

            return;
        }

        var v = e.target.closest('.cb-det');

        if (v && !saved && !returning && !DETAIL) {
            saveState();
            if (openDetail(+v.getAttribute('data-item'))) {
                saveState(true, 'acts');
            }
        }
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            leaveModal();
        }
    });

    /**
     *
     */
    function exportXls() {
        var pid = byId('flt_period').value,
            cat = byId('flt_cat').value;
        window.open(
            XLS +
                '?sesskey=' +
                SK +
                '&period=' +
                pid +
                '&catid=' +
                (cat || '') +
                '&target=' +
                target() +
                '&descendants=' +
                filters.scope().descendants,
            '_blank'
        );
    }

    filters = Filters.create({
        transport: Repository.request,
        url: AX,
        sesskey: SK,
        withCourses: false,
        onReset: resetAll,
        onChange: loadOverview,
        onScope: function() {
            saved = null;
            backView = null;
            saveState();
        },
        onNoCourses: function() {
            backView = null;
            finishRestore();
        },
        onLoading: function() {
            byId('cb_results').style.display = 'block';
            byId('cb_empty').style.display = 'none';
            byId('cb_loading').style.display = 'block';
        },
    });

    byId('flt_period').addEventListener('change', onPeriod);
    byId('flt_target').addEventListener('change', function() {
        if (VIEW === 'acts' && CURRENT_SUMMARY) {
            renderActs(CURRENT_SUMMARY);
        } else {
            renderCov();
        }
        saveState();
    });
    byId('srch_cb').addEventListener('input', function() {
        renderCov();
        saveState();
    });
    byId('btn_back').addEventListener('click', function() {
        goBackTo('courses', function() {
            saved = null;
            backToAll();
        });
    });
    byId('btn_xls').addEventListener('click', exportXls);
    document.querySelectorAll('#cb .cb-chip').forEach(function(el) {
        el.addEventListener('click', function() {
            setCbF(el);
        });
    });
    document.querySelectorAll('#cb th.sortable').forEach(function(el) {
        el.addEventListener('click', function() {
            sortCov(el);
        });
    });
    byId('modal_bg').addEventListener('click', function(event) {
        if (event.target === this) {
            leaveModal();
        }
    });
    byId('cb_modal_close').addEventListener('click', leaveModal);
    modalBody = byId('m_tbl').parentElement;
    if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }
    window.addEventListener('scroll', queueScrollSave, {
        passive: true,
    });

    modalBody.addEventListener('scroll', queueScrollSave, {
        passive: true,
    });

    window.addEventListener('pagehide', function() {
        clearTimeout(scrollTimer);
        scrollTimer = null;
        saveState();
    });
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            returning = false;
        }
    });
    window.addEventListener('popstate', function(event) {
        clearTimeout(scrollTimer);
        scrollTimer = null;
        returning = false;
        var snapshot = historySnapshot(event.state);
        backView = snapshot ? snapshot.backView : null;
        restoreView(snapshot);
    });
    restoreView(saved);
};
