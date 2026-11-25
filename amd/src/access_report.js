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
 * Activity access report controller.
 *
 * @module     local_mulima_analytics/access_report
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as UI from 'local_mulima_analytics/report_ui';
import * as Repository from 'local_mulima_analytics/access_repository';
import * as DieCourseSearch from 'local_mulima_analytics/course_picker';
export const init = function(config) {
    UI.init();
    var DIE_LANG = UI.language(),
        dieText = UI.text;

    var MODULE_ICONS = {
        quiz: 'fa-question-circle',
        assign: 'fa-file-text',
        resource: 'fa-file-o',
        url: 'fa-globe',
        forum: 'fa-comments-o',
        page: 'fa-file-text-o',
    };
    var AX = '',
        SK = config.sesskey,
        XLS = config.exporturl;
    var CID = 0,
        CNAME = '',
        CMID = 0,
        REQUESTS = {},
        PANORAMA_TIMER = null,
        DESCENDANTS = 0,
        COURSES_READY = false;
    var ACTS = [],
        STUS = [],
        ALL_COURSES = [],
        VIDEOS = [],
        VIDEO_PAGE = 0,
        DETAIL_COURSE = 0;
    var SORT = {
            col: 'total_views',
            dir: 'desc',
        },
        MAXV = 1;
    var STATE_KEY = 'la-access-' + config.userid,
        RESTORING = false;

    /**
     *
     */
    function saveAccessState() {
        if (RESTORING) {
            return;
        }

        try {
            sessionStorage.setItem(
                STATE_KEY,
                JSON.stringify({
                    period: byId('sel_period').value,
                    categories: Array.from(byId('sel_cat_tree').querySelectorAll('select')).map(function(e) {
                        return e.value;
                    }),
                    mode: byId('access_mode').value,
                    course: CID,
                    name: CNAME,
                    cmid: CMID,
                    detailcourse: DETAIL_COURSE,
                    title: byId('m_title').textContent,
                    subtitle: byId('m_sub').textContent,
                })
            );
        } catch (ignore) {
            // Storage may be unavailable (private mode); the default layout is used.
        }
    }

    window.addEventListener('pagehide', saveAccessState);

    /**
     *
     */
    async function restoreAccessState() {
        var saved;

        try {
            saved = JSON.parse(sessionStorage.getItem(STATE_KEY));
        } catch (ignore) {
            // Storage may be unavailable (private mode); the default layout is used.
        }

        if (!saved || !saved.period) {
            return;
        }
        RESTORING = true;

        /**
         *
         * @param {Function} test
         */
        function until(test) {
            return new Promise(function(resolve, reject) {
                var start = Date.now();
                var timer = setInterval(function() {
                    if (test()) {
                        clearInterval(timer);
                        resolve();
                    } else if (Date.now() - start > 60000) {
                        clearInterval(timer);
                        reject(new Error('restore'));
                    }
                }, 100);
            });
        }

        try {
            if (
                !Array.from(byId('sel_period').options).some(function(o) {
                    return o.value === saved.period;
                })
            ) {
                return;
            }
            byId('access_mode').value = saved.mode === 'videos' ? 'videos' : 'activities';
            byId('sel_period').value = saved.period;
            onPeriod();

            for (let i = 0; i < (saved.categories || []).length; i++) {
                const value = saved.categories[i];
                const selectid = 'access_category_' + (i + 1);
                if (!value) {
                    break;
                }
                await until(() => {
                    const select = byId(selectid);
                    return select && !select.disabled;
                });
                const el = byId(selectid);
                if (!Array.from(el.options).some(o => o.value === value)) {
                    return;
                }
                el.value = value;
                el.dispatchEvent(new Event('change'));
            }

            await until(function() {
                return !REQUESTS.courses;
            });

            if (saved.course) {
                // Use validated course list; a removed or moved course must not reopen.
                if (
                    !RESTORE_COURSES.some(function(c) {
                        return +c.id === +saved.course;
                    })
                ) {
                    return;
                }
                drillCourse(+saved.course, saved.name || '');
            }

            await until(function() {
                return !REQUESTS.report && !PANORAMA_TIMER;
            });

            if (saved.cmid) {
                var activity =
                    ACTS.find(function(a) {
                        return +a.cmid === +saved.cmid;
                    }) ||
                    VIDEOS.find(function(a) {
                        return +a.cmid === +saved.cmid;
                    });
                if (activity) {
                    openDetail(+saved.cmid, activity.name, +saved.detailcourse, saved.subtitle || saved.name || '');
                }
            }
        } catch (ignore) {
            /* Existing error/retry controls remain available. */
        } finally {
            RESTORING = false;
        }
    }

    var RESTORE_COURSES = [];

    /**
     *
     * @param {*} id
     */
    function byId(id) {
        return document.getElementById(id);
    }

    /**
     *
     * @param {*} id
     * @param {Object} d
     */
    function show(id, d) {
        var e = byId(id);
        if (e) {
            e.style.display = d || 'block';
        }
    }

    /**
     *
     * @param {*} id
     */
    function hide(id) {
        var e = byId(id);
        if (e) {
            e.style.display = 'none';
        }
    }

    /**
     *
     * @param {number} n
     */
    function fmt(n) {
        return Number(n || 0).toLocaleString(DIE_LANG.locale);
    }

 // Cancelled or superseded requests must never update the current selection.

    /**
     *
     * @param {*} key
     */
    function cancelRequest(key) {
        var request = REQUESTS[key];

        if (request) {
            delete REQUESTS[key];
            clearTimeout(request.timer);
            request.controller.abort();
        }
    }

    /**
     *
     */
    function clearError() {
        ['access', 'm'].forEach(function(prefix) {
            hide(prefix + '_error');
            byId(prefix + '_retry').onclick = null;
        });
    }

    /**
     *
     * @param {*} url
     * @param {Function} cb
     * @param {Function} eb
     * @param {*} key
     */
    function gfetch(url, cb, eb, key) {
        key = key || new URL(url, window.location.href).searchParams.get('op');
        cancelRequest(key);
        var request = {
            controller: new AbortController(),
            timedout: false,
        };

        REQUESTS[key] = request;
        request.timer = setTimeout(function() {
            request.timedout = true;
            request.controller.abort();
        }, 60000);
        Repository.fromQuery(url, request.controller.signal)
            .then(function(d) {
                if (REQUESTS[key] !== request) {
                    return;
                }
                if (!d || d.ok !== true) {
                    throw new Error((d && d.error) || DIE_LANG.invalid_response);
                }
                cb(d);
            })
            .catch(function(e) {
                if (REQUESTS[key] !== request) {
                    return;
                }
                if (eb) {
                    eb();
                }
                var prefix = key === 'detail' ? 'm' : 'access';
                byId(prefix + '_error_text').textContent = request.timedout
                    ? DIE_LANG.request_too_long
                    : e instanceof SyntaxError
                      ? DIE_LANG.invalid_json_response
                      : e.message || DIE_LANG.request_failed;

                byId(prefix + '_retry').onclick = function() {
                    hide(prefix + '_error');
                    gfetch(url, cb, eb, key);
                };

                show(prefix + '_error');
            })
            .finally(function() {
                clearTimeout(request.timer);
                if (REQUESTS[key] === request) {
                    delete REQUESTS[key];
                }
            });
    } // Blank category selections show only courses stored directly at the parent.
    // Including descendants requires an explicit "Todas neste nível" selection.

    /**
     *
     * @param {number} level
     * @param {*} text
     */
    function categoryBox(level, text) {
        var box = document.createElement('div');
        box.className = 'la-category-level';
        var label = document.createElement('label'),
            select = document.createElement('select');
        select.id = 'access_category_' + (level + 1);
        select.className = 'die-select';
        select.disabled = true;
        label.htmlFor = select.id;
        label.textContent = DIE_LANG.categoria_nivel.replace('{$a}', level + 1);
        select.add(new Option(text, ''));
        box.appendChild(label);
        box.appendChild(select);
        byId('sel_cat_tree').appendChild(box);
        return box;
    }

    /**
     *
     * @param {number} parent
     * @param {number} level
     * @param {*} period
     */
    function loadCategories(parent, level, period) {
        var box = categoryBox(level, DIE_LANG.a_carregar),
            select = box.querySelector('select');
        gfetch(
            AX +
                '?op=cats&sesskey=' +
                SK +
                '&period=' +
                encodeURIComponent(period) +
                '&parent=' +
                encodeURIComponent(parent),
            function(d) {
                var cats = d.cats || [];

                if (!cats.length) {
                    if (level) {
                        box.remove();
                    } else {
                        select.options[0].textContent = '';
                    }

                    return;
                }

                select.replaceChildren();
                select.add(new Option('', ''));
                select.add(new Option(DIE_LANG.todas_neste_nivel, String(parent)));
                cats.forEach(function(c) {
                    select.add(new Option(c.name + ' (' + Number(c.count || 0) + ')', String(c.id)));
                });
                select.disabled = false;

                select.onchange = function() {
                    cancelRequest('cats');

                    while (box.nextSibling) {
                        box.nextSibling.remove();
                    }

                    var chosen = select.value || String(parent);
                    byId('sel_cat').value = chosen === String(period) ? '' : chosen;
                    DESCENDANTS = select.value === String(parent) ? 1 : 0;
                    onCat();
                    var selected = cats.find(function(c) {
                        return String(c.id) === select.value;
                    });
                    if (selected && selected.haschildren !== false) {
                        loadCategories(selected.id, level + 1, period);
                    }
                };
            },
            function() {
                select.options[0].textContent = DIE_LANG.erro_carregar;
            }
        );
    }

    /**
     *
     */
    function onPeriod() {
        cancelRequest('cats');
        cancelRequest('courses');
        clearError();
        var pid = byId('sel_period').value;
        DESCENDANTS = 0;
        COURSES_READY = false;
        byId('sel_cat').value = '';
        byId('sel_cat_tree').replaceChildren();
        DieCourseSearch.disable('');
        resetAll();

        if (!pid) {
            categoryBox(0, '');
            return;
        }

        loadCategories(pid, 0, pid);
        loadCourses(pid, '');
    }

    /**
     *
     */
    function onCat() {
        cancelRequest('courses');
        clearError();
        var pid = byId('sel_period').value,
            cat = byId('sel_cat').value;
        resetAll();
        if (pid) {
            loadCourses(pid, cat);
        }
    }

    /**
     *
     * @param {number} pid
     * @param {number} catid
     */
    function loadCourses(pid, catid) {
        COURSES_READY = false;
        DieCourseSearch.setLoading();
        gfetch(
            AX +
                '?op=courses&sesskey=' +
                SK +
                '&period=' +
                encodeURIComponent(pid) +
                '&descendants=' +
                DESCENDANTS +
                (catid ? '&catid=' + encodeURIComponent(catid) : ''),
            function(d) {
                var list = (d.courses || []).map(function(co) {
                    return {
                        id: co.id,
                        name: co.name,
                        "short": co.short || '',
                        cat: co.cat || '',
                    };
                });
                RESTORE_COURSES = list;
                COURSES_READY = list.length > 0;

                if (!COURSES_READY) {
                    DieCourseSearch.disable('');
                    return;
                } // SetList invokes onAll once for a non-empty list; do not request the report twice.

                DieCourseSearch.setList(list);
            },
            function() {
                DieCourseSearch.disable(DIE_LANG.erro_carregar);
            }
        );
    }

    /**
     *
     */
    function queuePanorama() {
        resetAll();
        var pid = byId('sel_period').value,
            cat = byId('sel_cat').value;

        if (pid && COURSES_READY) {
            show('div_courses');
            show('div_courses_loading');
            hide('div_courses_empty');
            hide('div_courses_tbl');
            PANORAMA_TIMER = setTimeout(function() {
                PANORAMA_TIMER = null;
                loadAllCourses(pid, cat);
            }, 180);
        }
    } // Streamable Pages share the existing validated category/course scope.

    /**
     *
     * @param {number} n
     */
    function playbackTime(n) {
        return [Math.floor(n / 3600), Math.floor(n / 60) % 60, n % 60]
            .map(function(v) {
                return String(v).padStart(2, '0');
            })
            .join(':');
    }

    /**
     *
     */
    function videoScope() {
        return (
            '&period=' +
            encodeURIComponent(byId('sel_period').value || '') +
            '&catid=' +
            encodeURIComponent(byId('sel_cat').value || '') +
            '&descendants=' +
            DESCENDANTS +
            '&courseid=' +
            CID
        );
    }

    /**
     *
     */
    function loadVideos() {
        ['div_courses', 'div_table', 'div_stats'].forEach(hide);
        show('video_inventory');
        show('video_loading');
        hide('video_empty');
        hide('video_table');
        VIDEOS = [];
        VIDEO_PAGE = 0;
        byId('video_body').replaceChildren();
        byId('video_count').textContent = '';
        if (byId('video_export')) {
            byId('video_export').disabled = true;
        }
        gfetch(
            AX + '?op=videos&sesskey=' + SK + videoScope(),
            function(d) {
                hide('video_loading');
                VIDEOS = d.videos || [];
                renderVideos(true);
            },
            function() {
                hide('video_loading');
            },
            'report'
        );
    }

    /**
     *
     */
    function videoRows() {
        var q = byId('video_search').value.trim().toLowerCase();
        return VIDEOS.filter(function(row) {
            return !q || [row.coursename, row.name, row.section, row.videoid].join(' ').toLowerCase().indexOf(q) >= 0;
        });
    }

    /**
     *
     * @param {boolean} reset
     */
    function renderVideos(reset) {
        if (reset) {
            VIDEO_PAGE = 0;
        }
        var rows = videoRows(),
            pages = Math.max(1, Math.ceil(rows.length / 50));
        VIDEO_PAGE = Math.min(VIDEO_PAGE, pages - 1);
        var body = byId('video_body');
        body.replaceChildren();
        rows.slice(VIDEO_PAGE * 50, VIDEO_PAGE * 50 + 50).forEach(function(row) {
            var tr = document.createElement('tr');

            /**
             *
             * @param {*} value
             */
            function cell(value) {
                var td = document.createElement('td');
                td.textContent = String(value);
                tr.appendChild(td);
                return td;
            }

            cell(row.coursename);
            var title = cell(row.name);
            var section = document.createElement('div');
            section.textContent = row.section;
            section.classList.add('la-video-section');
            title.appendChild(section);

            if (row.videocount > 1) {
                var warning = document.createElement('div');
                warning.textContent = dieText('video_inventory_multiple', row.videocount);
                title.appendChild(warning);
            }

            cell(fmt(row.views));
            cell(fmt(row.users));
            var noplayback = row.playbackseconds === null || row.playbackseconds === undefined;
            cell(noplayback ? DIE_LANG.playback_missing : playbackTime(row.playbackseconds));
            var actions = cell('');
            actions.classList.add('la-video-actions');

            /**
             *
             * @param {*} label
             * @param {*} url
             */
            function anchor(label, url) {
                var a = document.createElement('a');
                a.textContent = label;
                a.href = url;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                a.classList.add('la-video-action');
                actions.appendChild(a);
            }

            anchor(DIE_LANG.video_inventory_open, row.pageurl);
            if (row.diagnosticurl) {
                anchor(DIE_LANG.video_inventory_diagnostic, row.diagnosticurl);
            }

            if (row.views > 0) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-outline-secondary btn-sm';
                button.textContent = DIE_LANG.video_inventory_details;

                button.onclick = function() {
                    openDetail(row.cmid, row.name, row.courseid, row.coursename);
                };

                actions.appendChild(button);
            }

            body.appendChild(tr);
        });
        if (rows.length) {
            show('video_table');
        } else {
            hide('video_table');
        }
        if (rows.length) {
            hide('video_empty');
        } else {
            show('video_empty');
        }
        byId('video_count').textContent = dieText('video_inventory_results', {
            total: rows.length,
            page: VIDEO_PAGE + 1,
            pages: pages,
        });

        byId('video_previous').disabled = VIDEO_PAGE === 0;
        byId('video_next').disabled = VIDEO_PAGE >= pages - 1;
        if (byId('video_export')) {
            byId('video_export').disabled = !rows.length;
        }
    }

    byId('access_mode').addEventListener('change', function() {
        clearError();
        var id = CID,
            name = CNAME;

        if (id) {
            drillCourse(id, name);
        } else {
            queuePanorama();
        }
    });
    byId('video_search').addEventListener('input', function() {
        renderVideos(true);
    });
    byId('video_previous').addEventListener('click', function() {
        VIDEO_PAGE = Math.max(0, VIDEO_PAGE - 1);
        renderVideos(false);
    });
    byId('video_next').addEventListener('click', function() {
        VIDEO_PAGE++;
        renderVideos(false);
    });
    if (byId('video_export')) {
        byId('video_export').addEventListener('click', function() {
            window.open(
                XLS +
                    '?op=videos&sesskey=' +
                    SK +
                    videoScope() +
                    '&q=' +
                    encodeURIComponent(byId('video_search').value.trim()),
                '_blank'
            );
        });
    } // ── Panoramic ───────────────────────────────────────────────────

    /**
     *
     * @param {number} pid
     * @param {number} catid
     */
    function loadAllCourses(pid, catid) {
        if (byId('access_mode').value === 'videos') {
            loadVideos();
            return;
        }

        show('div_courses');
        show('div_courses_loading');
        ['div_courses_tbl', 'div_courses_empty', 'btn_xls_all', 'div_stats'].forEach(hide);
        hide('div_table');
        gfetch(
            AX +
                '?op=panoramic&sesskey=' +
                SK +
                '&period=' +
                encodeURIComponent(pid || '') +
                '&descendants=' +
                DESCENDANTS +
                (catid ? '&catid=' + encodeURIComponent(catid) : ''),
            function(d) {
                hide('div_courses_loading');

                if (!d.courses || !d.courses.length) {
                    show('div_courses_empty');
                    return;
                }

                ALL_COURSES = d.courses;
                renderCourses();
                show('div_courses_tbl');
                show('btn_xls_all', 'inline-flex');
            },
            function() {
                hide('div_courses_loading');
            },
            'report'
        );
    }

    /**
     *
     */
    function renderCourses() {
        var srch = (byId('srch_courses').value || '').toLowerCase();
        var list = ALL_COURSES.filter(function(c) {
            return !srch || c.name.toLowerCase().indexOf(srch) >= 0 || (c.cat || '').toLowerCase().indexOf(srch) >= 0;
        });
        var maxV =
            Math.max.apply(
                null,
                list.map(function(c) {
                    return c.views;
                })
            ) || 1;
        var rows = list.map(function(c, i) {
            var cov = c.enrolled ? Math.round((c.students / c.enrolled) * 100) : null;
            return {
                index: i + 1,
                id: c.id,
                name: c.name,
                "short": c.short || '',
                category: c.cat || '',
                students: c.students,
                enrolled: c.enrolled,
                views: fmt(c.views),
                percent: Math.round((c.views / maxV) * 100),
                hascoverage: cov !== null,
                coverage: cov,
                coveragetone: coverageTone(cov),
            };
        });
        UI.renderInto(byId('courses_body'), 'local_mulima_analytics/access_course_rows', {rows: rows});
        byId('courses_count').textContent =
            dieText('courses_filtered_count', {
                shown: list.length,
                total: ALL_COURSES.length,
            }) + (srch ? DIE_LANG.filtered_suffix : '');
    }

    /**
     *
     * @param {*} id
     * @param {*} name
     */
    function drillCourse(id, name) {
        clearError();
        resetAll();
        CID = id;
        CNAME = name;
        show('btn_back', 'inline-flex');
        loadActivities();
    }

    /**
     *
     */
    function backToAll() {
        clearError();
        DieCourseSearch.clearSilent();
        queuePanorama();
    }

    /**
     *
     */
    function setCourseBadge() {
        var b = byId('cur_course'),
            n = byId('cur_course_name');
        if (!b) {
            return;
        }

        if (CID && CNAME) {
            n.textContent = CNAME;
            b.style.display = 'inline-flex';
            b.title = CNAME;
        } else {
            b.style.display = 'none';
        }
    }

    /**
     *
     */
    function loadActivities() {
        setCourseBadge();

        if (byId('access_mode').value === 'videos') {
            loadVideos();
            return;
        }

        show('div_table');
        show('div_loading');
        ['div_tbl', 'div_empty', 'btn_xls', 'div_stats'].forEach(hide);
        hide('div_courses');
        gfetch(
            AX + '?op=activities&sesskey=' + SK + '&courseid=' + CID,
            function(d) {
                hide('div_loading');

                if (!d.activities || !d.activities.length) {
                    show('div_empty');
                    return;
                }

                ACTS = d.activities;
                MAXV =
                    Math.max.apply(
                        null,
                        ACTS.map(function(a) {
                            return a.total_views;
                        })
                    ) || 1;
                var st = d.stats || {},
                    enr = +st.enrolled || 0,
                    acc = +st.students || 0,
                    pct = enr ? Math.round((acc / enr) * 100) : 0;
                byId('st_act').textContent = ACTS.length;
                byId('st_ev').textContent = fmt(st.total_views || 0);
                byId('st_stu').textContent = acc;
                byId('st_enr').textContent = enr;
                byId('st_pct').textContent = pct + '%';
                byId('st_avg').textContent = acc ? (st.total_views / acc).toFixed(1) : '0';
                var bar = byId('st_bar');
                bar.style.width = pct + '%';
                bar.style.background = pct >= 70 ? '#16a34a' : pct >= 40 ? '#d97706' : '#dc2626';
                show('div_stats');
                renderActs();
                show('div_tbl');
                show('btn_xls', 'inline-flex');
            },
            function() {
                hide('div_loading');
            },
            'report'
        );
    }

    /**
     *
     */
    function renderActs() {
        var srch = (byId('srch_act').value || '').toLowerCase(),
            typ = byId('flt_type').value;
        var list = ACTS.filter(function(a) {
            return (
                (!srch ||
                    a.name.toLowerCase().indexOf(srch) >= 0 ||
                    modLabel(a.modname).toLowerCase().indexOf(srch) >= 0) &&
                (!typ || a.modname === typ)
            );
        });
        list.sort(function(a, b) {
            var va = +(a[SORT.col] || 0),
                vb = +(b[SORT.col] || 0);
            return SORT.dir === 'asc' ? va - vb : vb - va;
        });
        var rows = list.map(function(a, i) {
            var cov = a.enrolled ? Math.round((a.unique_students / a.enrolled) * 100) : null;
            var known = ['quiz', 'assign', 'resource', 'url', 'page', 'forum'].indexOf(a.modname) >= 0;
            var viewTone = 'la-ac-view-normal';
            if (a.total_views === 0) {
                viewTone = 'la-ac-view-zero';
            } else if (a.total_views === MAXV) {
                viewTone = 'la-ac-view-high';
            }
            return {
                index: i + 1,
                cmid: a.cmid,
                name: a.name,
                section: a.section_name || '',
                moduletone: known ? 'la-ac-mod-' + a.modname : 'la-ac-mod-other',
                moduleicon: MODULE_ICONS[a.modname] || 'fa-square-o',
                modulelabel: modLabel(a.modname),
                students: a.unique_students,
                views: fmt(a.total_views),
                viewtone: viewTone,
                hasviews: a.total_views > 0,
                percent: Math.round((a.total_views / MAXV) * 100),
                hascoverage: cov !== null,
                coverage: cov,
                coveragetone: coverageTone(cov),
            };
        });
        UI.renderInto(byId('act_body'), 'local_mulima_analytics/access_activity_rows', {rows: rows});
        byId('act_count').textContent =
            dieText('activities_filtered_count', {
                shown: list.length,
                total: ACTS.length,
            }) + (srch || typ ? DIE_LANG.filtered_suffix : '');
    }

    /**
     *
     * @param {*} th
     */
    function sortActs(th) {
        var col = th.getAttribute('data-col');
        SORT.dir = SORT.col === col ? (SORT.dir === 'asc' ? 'desc' : 'asc') : 'desc';
        SORT.col = col;
        document.querySelectorAll('.ac-th-s').forEach(function(t) {
            t.style.color = '';
        });
        th.style.color = 'var(--die-acc)';
        renderActs();
    } // ── Detail modal ────────────────────────────────────────────────

    /**
     *
     * @param {*} cmid
     * @param {*} cmname
     * @param {*} courseid
     * @param {*} coursename
     */
    function openDetail(cmid, cmname, courseid, coursename) {
        clearError();
        CMID = cmid;
        DETAIL_COURSE = courseid || CID;
        byId('m_title').textContent = cmname;
        byId('m_sub').textContent = coursename || CNAME;
        byId('m_srch').value = '';
        show('m_loading');
        hide('m_content');
        hide('m_empty');
        byId('m_info').textContent = '';
        show('modal_bg');
        document.body.style.overflow = 'hidden';
        gfetch(
            AX + '?op=detail&sesskey=' + SK + '&cmid=' + cmid + '&courseid=' + DETAIL_COURSE,
            function(d) {
                hide('m_loading');

                if (!d.students || !d.students.length) {
                    show('m_empty');
                    return;
                }

                STUS = d.students;
                var tot = d.total_views || 0,
                    avg = STUS.length ? (tot / STUS.length).toFixed(1) : '0';
                byId('m_s_stu').textContent = STUS.length;
                byId('m_s_ev').textContent = fmt(tot);
                byId('m_s_avg').textContent = avg;
                byId('m_s_first').textContent = d.first_overall || '-';
                renderStu();
                show('m_content');
                byId('m_info').textContent = DIE_LANG.playback_note;
            },
            function() {
                hide('m_loading');
            }
        );
    }

    /**
     *
     */
    function renderStu() {
        var srch = (byId('m_srch').value || '').toLowerCase();
        var list = STUS.filter(function(s) {
            return !srch || s.fullname.toLowerCase().indexOf(srch) >= 0 || s.email.toLowerCase().indexOf(srch) >= 0;
        });
        var mx =
            Math.max.apply(
                null,
                STUS.map(function(s) {
                    return s.views;
                })
            ) || 1;
        var rows = list.map(function(s, i) {
            var initials = (s.fullname || '?')
                .split(' ')
                .map(function(w) {
                    return w[0] || '';
                })
                .join('')
                .substring(0, 2)
                .toUpperCase();
            return {
                index: i + 1,
                initials: initials,
                tone: 'la-ac-student-' + (i % 8),
                fullname: s.fullname,
                email: s.email,
                views: s.views,
                percent: Math.round((s.views / mx) * 100),
                firstaccess: s.first_access,
                lastaccess: s.last_access,
                playback: s.playback || DIE_LANG.playback_missing,
            };
        });
        UI.renderInto(byId('m_body_tbl'), 'local_mulima_analytics/access_student_rows', {rows: rows});
    }

    /**
     *
     */
    function closeModal() {
        cancelRequest('detail');
        byId('modal_bg').style.display = 'none';
        document.body.style.overflow = '';
        STUS = [];
        CMID = 0;
        DETAIL_COURSE = 0;
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeModal();
        }
    }); // ── Export ──────────────────────────────────────────────────────

    /**
     *
     */
    function exportXls() {
        window.open(XLS + '?sesskey=' + SK + '&op=activities&courseid=' + CID, '_blank');
    }

    /**
     *
     */
    function exportDtl() {
        window.open(XLS + '?sesskey=' + SK + '&op=detail&cmid=' + CMID + '&courseid=' + DETAIL_COURSE, '_blank');
    }

    /**
     *
     */
    function exportXlsAll() {
        var pid = byId('sel_period').value,
            cat = byId('sel_cat').value;
        window.open(
            XLS +
                '?sesskey=' +
                SK +
                '&op=panoramic&period=' +
                encodeURIComponent(pid || '') +
                '&descendants=' +
                DESCENDANTS +
                (cat ? '&catid=' + encodeURIComponent(cat) : ''),
            '_blank'
        );
    }

    document.addEventListener('click', function(e) {
        var b = e.target.closest('.ac-ver');

        if (b) {
            var cm = +b.getAttribute('data-cmid');
            var a = null;

            for (var i = 0; i < ACTS.length; i++) {
                if (ACTS[i].cmid === cm) {
                    a = ACTS[i];
                    break;
                }
            }

            openDetail(cm, a ? a.name : '');
            return;
        }

        var cv = e.target.closest('.crs-ver');

        if (cv) {
            var id = +cv.getAttribute('data-cid');
            var co = null;

            for (var j = 0; j < ALL_COURSES.length; j++) {
                if (+ALL_COURSES[j].id === id) {
                    co = ALL_COURSES[j];
                    break;
                }
            }

            drillCourse(id, co ? co.name : '');
            return;
        }
    }); // ── Helpers ─────────────────────────────────────────────────────

    /**
     *
     */
    function resetAll() {
        cancelRequest('report');
        closeModal();
        clearTimeout(PANORAMA_TIMER);
        PANORAMA_TIMER = null;
        CID = 0;
        CNAME = '';
        ACTS = [];
        ALL_COURSES = [];
        VIDEOS = [];
        VIDEO_PAGE = 0;
        setCourseBadge();
        hide('video_inventory');
        byId('video_body').replaceChildren();
        byId('video_count').textContent = '';
        byId('video_search').value = '';
        if (byId('video_export')) {
            byId('video_export').disabled = true;
        }
        ['div_stats', 'div_courses', 'div_table', 'btn_xls', 'btn_xls_all'].forEach(hide);
        ['srch_courses', 'srch_act', 'flt_type'].forEach(function(id) {
            byId(id).value = '';
        });
        byId('courses_body').replaceChildren();
        byId('act_body').replaceChildren();
        var bb = byId('btn_back');
        if (bb) {
            bb.style.display = 'none';
        }
    }

    /**
     *
     * @param {number} m
     */
    function modLabel(m) {
        return DIE_LANG.module_names[m] || m;
    }

    /**
     * Colour class for a coverage percentage.
     *
     * @param {number|null} coverage Percentage of enrolled students.
     * @returns {string}
     */
    function coverageTone(coverage) {
        if (coverage === null) {
            return '';
        }
        if (coverage >= 70) {
            return 'la-ac-good';
        }
        return coverage >= 40 ? 'la-ac-warn' : 'la-ac-low';
    }
 // Mount inside this closure: AX and SK are deliberately private to Acessos.

    DieCourseSearch.mount('dcs_container', {
        onSelect: function(id, name) {
            drillCourse(id, name);
        },
        onAll: function() {
            queuePanorama();
        },
    });

    byId('dcs_inp').setAttribute('aria-label', DIE_LANG.disciplina);
    onPeriod();
    restoreAccessState(); // Static report controls are bound inside this module.

    document.querySelector('[data-la-bind-change="0"]').addEventListener('change', function() {
        onPeriod();
    });
    document.querySelector('[data-la-bind-input="1"]').addEventListener('input', function() {
        renderCourses();
    });
    document.querySelector('[data-la-bind-click="2"]').addEventListener('click', function() {
        exportXlsAll();
    });
    document.querySelector('[data-la-bind-click="3"]').addEventListener('click', function() {
        backToAll();
    });
    document.querySelector('[data-la-bind-input="4"]').addEventListener('input', function() {
        renderActs();
    });
    document.querySelector('[data-la-bind-change="5"]').addEventListener('change', function() {
        renderActs();
    });
    document.querySelector('[data-la-bind-click="6"]').addEventListener('click', function() {
        exportXls();
    });
    document.querySelector('[data-la-bind-click="7"]').addEventListener('click', function() {
        sortActs(this);
    });
    document.querySelector('[data-la-bind-click="8"]').addEventListener('click', function() {
        sortActs(this);
    });
    document.querySelector('[data-la-bind-click="9"]').addEventListener('click', function(event) {
        if (event.target === this) {
            closeModal();
        }
    });
    document.querySelector('[data-la-bind-click="10"]').addEventListener('click', function() {
        closeModal();
    });
    document.querySelector('[data-la-bind-input="11"]').addEventListener('input', function() {
        renderStu();
    });
    document.querySelector('[data-la-bind-click="12"]').addEventListener('click', function() {
        exportDtl();
    });
    document.querySelector('[data-la-bind-click="13"]').addEventListener('click', function() {
        closeModal();
    });
};
