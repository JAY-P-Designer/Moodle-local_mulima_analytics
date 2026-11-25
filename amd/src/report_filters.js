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
 * Category and course filters shared by the reports.
 *
 * @module     local_mulima_analytics/report_filters
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as UI from 'local_mulima_analytics/report_ui';
import * as DieCourseSearch from 'local_mulima_analytics/course_picker';

/**
 *
 * @param {Object} options
 */
function create(options) {
    var DIE_LANG = UI.language();
    if (typeof options.transport !== 'function') {
        throw new Error('A Moodle service transport is required');
    }
    var period = document.getElementById('flt_period'),
        category = document.getElementById('flt_cat');
    var tree = document.getElementById('flt_cat_tree'),
        requests = {},
        errors = {},
        timer = null,
        ready = false,
        descendants = 0;
    var zone = document.createElement('div');
    zone.id = 'la_filter_errors';
    tree.closest('.die-filters').insertAdjacentElement('afterend', zone);

    /**
     *
     * @param {*} key
     */
    function clearError(key) {
        if (errors[key]) {
            errors[key].remove();
            delete errors[key];
        }
    }

    /**
     *
     * @param {*} key
     */
    function cancel(key) {
        var previous = requests[key];
        delete requests[key];
        clearError(key);

        if (previous) {
            clearTimeout(previous.timer);
            previous.controller.abort();
        }
    }

    /**
     *
     * @param {*} key
     * @param {*} op
     * @param {Object} params
     * @param {*} done
     * @param {*} fail
     * @param {*} config
     */
    function request(key, op, params, done, fail, config) {
        cancel(key);
        config = config || {};
        var pending = {
            controller: new AbortController(),
            timedout: false,
        };

        requests[key] = pending;
        pending.timer = setTimeout(function() {
            pending.timedout = true;
            pending.controller.abort();
        }, 60000);
        var transport = Promise.resolve().then(function() {
            return options.transport(op, params, pending.controller.signal);
        });
        Promise.resolve(transport)
            .then(function(data) {
                if (requests[key] !== pending) {
                    return;
                }
                if (!data || data.ok !== true) {
                    throw new Error((data && data.error) || DIE_LANG.invalid_response);
                }
                done(data);
            })
            .catch(function(error) {
                if (requests[key] !== pending) {
                    return;
                }
                if (fail) {
                    fail();
                }
                var message = pending.timedout
                    ? DIE_LANG.request_too_long
                    : error instanceof SyntaxError
                      ? DIE_LANG.invalid_json_response
                      : error.message;
                var alert = document.createElement('div');
                alert.className = 'la-filter-error';
                alert.setAttribute('role', 'alert');
                alert.dataset.request = key;
                var text = document.createElement('span');
                text.textContent = message;
                alert.appendChild(text);
                var retry = document.createElement('button');
                retry.type = 'button';
                retry.className = 'btn btn-secondary btn-sm';
                retry.textContent = DIE_LANG.retry;

                retry.onclick = function() {
                    request(key, op, params, done, fail, config);
                };

                alert.appendChild(retry);
                (config.errorHost ? document.getElementById(config.errorHost) : zone).appendChild(alert);
                errors[key] = alert;
            })
            .finally(function() {
                clearTimeout(pending.timer);
                if (requests[key] === pending) {
                    delete requests[key];
                }
            });
    }

    /**
     *
     */
    function scope() {
        return {
            period: period.value,
            catid: category.value || '',
            descendants: descendants,
            courseid: options.withCourses ? DieCourseSearch.getSelectedId() || '' : '',
        };
    }

    /**
     *
     */
    function reset() {
        clearTimeout(timer);
        cancel('report');
        cancel('detail');
        options.onReset();
    }

    /**
     *
     */
    function refresh() {
        reset();
        if (!period.value || !ready) {
            return;
        }
        if (options.onLoading) {
            options.onLoading();
        }
        timer = setTimeout(function() {
            options.onChange(scope());
        }, 180);
    }

    /**
     *
     * @param {number} level
     * @param {*} text
     */
    function box(level, text) {
        var wrap = document.createElement('div');
        wrap.className = 'la-category-level';
        var label = document.createElement('label'),
            select = document.createElement('select');
        select.id = 'report_category_' + (level + 1);
        select.className = 'die-select';
        select.disabled = true;
        label.htmlFor = select.id;
        label.textContent = DIE_LANG.categoria_nivel.replace('{$a}', level + 1);
        select.add(new Option(text, ''));
        wrap.appendChild(label);
        wrap.appendChild(select);
        tree.appendChild(wrap);
        return wrap;
    }

    /**
     *
     * @param {number} parent
     * @param {number} level
     * @param {number} pid
     * @param {boolean} restore
     */
    function loadCategories(parent, level, pid, restore) {
        var wrap = box(level, DIE_LANG.a_carregar),
            select = wrap.querySelector('select');
        request(
            'categories',
            'cats',
            {
                period: pid,
                parent: parent,
            },

            function(data) {
                var cats = data.cats || [];

                if (!cats.length) {
                    if (level) {
                        wrap.remove();
                    } else {
                        select.options[0].textContent = '';
                    }
                    if (restore) {
                        loadCourses();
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

                /**
                 *
                 * @param {boolean} restoring
                 */
                function choose(restoring) {
                    cancel('categories');

                    while (wrap.nextSibling) {
                        wrap.nextSibling.remove();
                    }

                    var chosen = select.value || String(parent);
                    category.value = chosen === String(pid) ? '' : chosen;
                    descendants = select.value === String(parent) ? 1 : 0;
                    var child = cats.find(function(c) {
                        return String(c.id) === select.value;
                    });

                    if (restoring) {
                        if (child && child.haschildren !== false) {
                            loadCategories(child.id, level + 1, pid, restore);
                        } else {
                            loadCourses();
                        }
                    } else {
                        categoryChanged();
                        if (child && child.haschildren !== false) {
                            loadCategories(child.id, level + 1, pid);
                        }
                    }
                }

                select.onchange = function() {
                    choose(false);
                };

                if (restore) {
                    var desired = restore[level];

                    if (
                        desired &&
                        Array.from(select.options).some(function(o) {
                            return o.value === desired;
                        })
                    ) {
                        select.value = desired;
                        choose(true);
                    } else {
                        loadCourses();
                    }
                }
            },
            function() {
                select.options[0].textContent = DIE_LANG.erro_carregar;
            }
        );
    }

    /**
     *
     */
    function loadCourses() {
        ready = false;
        if (options.withCourses) {
            DieCourseSearch.setLoading();
        }
        var selected = scope();
        request(
            'courses',
            'courses',
            {
                period: selected.period,
                catid: selected.catid,
                descendants: selected.descendants,
            },

            function(data) {
                var list = data.courses || [];
                ready = list.length > 0;

                if (!ready) {
                    if (options.withCourses) {
                        DieCourseSearch.disable('');
                    }
                    if (options.onNoCourses) {
                        options.onNoCourses();
                    }
                    return;
                } // The existing picker invokes onAll exactly once for a non-empty list.

                if (options.withCourses) {
                    DieCourseSearch.setList(list);
                } else {
                    refresh();
                }
            },
            function() {
                if (options.withCourses) {
                    DieCourseSearch.disable(DIE_LANG.erro_carregar);
                }
            }
        );
    }

    /**
     *
     */
    function categoryChanged() {
        cancel('courses');
        reset();
        if (!period.value) {
            return;
        }
        if (options.onScope) {
            options.onScope();
        }
        loadCourses();
    }

    /**
     *
     */
    function periodChanged() {
        cancel('categories');
        cancel('courses');
        reset();
        ready = false;
        descendants = 0;
        category.value = '';
        tree.replaceChildren();
        if (options.withCourses) {
            DieCourseSearch.disable('');
        }
        if (options.onScope) {
            options.onScope();
        }

        if (!period.value) {
            box(0, '');
            return;
        }

        loadCategories(period.value, 0, period.value);
        loadCourses();
    }

    if (options.withCourses) {
        DieCourseSearch.mount('dcs_container', {
            onSelect: refresh,
            onAll: refresh,
        });

        document.getElementById('dcs_inp').setAttribute('aria-label', DIE_LANG.disciplina);
    }

    /**
     *
     * @param {boolean} saved
     */
    function start(saved) {
        if (
            !saved ||
            !Array.from(period.options).some(function(o) {
                return o.value === saved.period && o.value !== '';
            })
        ) {
            periodChanged();
            return;
        }

        period.value = saved.period;
        cancel('categories');
        cancel('courses');
        reset();
        ready = false;
        descendants = 0;
        category.value = '';
        tree.replaceChildren();
        loadCategories(period.value, 0, period.value, Array.isArray(saved.categories) ? saved.categories : []);
    }

    return {
        start: start,
        periodChanged: periodChanged,
        categoryChanged: categoryChanged,
        refresh: refresh,
        scope: scope,
        request: request,
        cancel: cancel,
        isReady: function() {
            return ready;
        },
    };
}

export {
    create,
};
