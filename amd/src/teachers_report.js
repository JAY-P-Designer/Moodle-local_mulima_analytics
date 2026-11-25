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
 * Teacher activity report controller.
 *
 * @module     local_mulima_analytics/teachers_report
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as UI from 'local_mulima_analytics/report_ui';
import * as Repository from 'local_mulima_analytics/teachers_repository';
import * as DieCourseSearch from 'local_mulima_analytics/course_picker';
import * as Filters from 'local_mulima_analytics/report_filters';
import {toast} from 'local_mulima_analytics/common';
export const init = function(config) {
    UI.init();
    var DIE_LANG = UI.language(),
        dieText = UI.text,
        dieEmailsCopiados = UI.emailsCopied;
    var AX = '';
    var SK = config.sesskey;
    var XLS = config.exporturl;
    var COURSE_VIEW = config.courseurl;
    var FORUM_VIEW = config.forumurl;
    var SCORE_RULES = config.scoring;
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
        filters.refresh();
    }

    /**
     *
     */
    function resetData() {
        closeScore();
        _TEACHERS = [];
        ['doc_results', 'doc_stats', 'doc_chips', 'doc_table_wrap', 'btn_xls', 'btn_demails'].forEach(function(id) {
            byId(id).style.display = 'none';
        });

        byId('doc_tbody').replaceChildren();
    }

    /**
     *
     * @param {boolean} selected
     */
    function loadData(selected) {
        closeScore();
        show();
        loading(true);
        filters.request(
            'report',
            'teachers',
            {
                period: selected.period,
                catid: selected.catid,
                descendants: selected.descendants,
                courseid: selected.courseid,
                range: byId('flt_range').value,
            },

            function(d) {
                if (d.scoring) {
                    SCORE_RULES = d.scoring;
                }
                loading(false);
                render(d.teachers || []);
            },
            function() {
                loading(false);
            },
            {
                post: true,
            }
        );
    }

    var _TEACHERS = [],
        _DF = '',
        _SORTK = 'score',
        _SORTD = -1;

    /**
     *
     * @param {Array} teachers
     */
    function render(teachers) {
        _TEACHERS = teachers;
        _DF = '';
        _SORTK = 'score';
        _SORTD = -1;
        document.querySelectorAll('#doc .dc-fchip').forEach(function(el) {
            el.classList.toggle('on', el.getAttribute('data-f') === '');
        });
        document.querySelectorAll('#doc th.sortable').forEach(function(th) {
            th.classList.toggle('act', th.getAttribute('data-k') === 'score');
            var arrow = th.querySelector('.arr');
            if (arrow) {
                arrow.textContent = '\u25BC';
            }
        });
        var srch = byId('srch_doc');
        if (srch) {
            srch.value = '';
        }
        var n = teachers.length;
        byId('btn_xls').style.display = n ? 'inline-flex' : 'none';
        byId('btn_demails').style.display = n ? 'inline-flex' : 'none';

        if (!n) {
            byId('doc_empty').style.display = 'block';
            byId('doc_stats').style.display = 'none';
            byId('doc_chips').style.display = 'none';
            return;
        } // Summary stats

        // An assignment shared by two teachers is counted once in the overall card.
        var active = teachers.filter(hasActivity).length;

        var assignments = {};
        teachers.forEach(function(t) {
            (t.assignments || []).forEach(function(a) {
                assignments[a.id] = a;
            });
        });
        var graded = 0,
            submitted = 0;
        Object.keys(assignments).forEach(function(id) {
            graded += Number(assignments[id].corrected) || 0;
            submitted += Number(assignments[id].submitted) || 0;
        });
        byId('doc_stats').style.display = 'block';
        byId('ds_total').textContent = n;
        byId('ds_active').textContent = active;
        byId('ds_idle').textContent = n - active;
        byId('ds_graded').textContent = graded + ' / ' + submitted;
        var overallPercent = submitted
            ? graded === submitted
                ? 100
                : Math.min(99.9, Math.round((1000 * graded) / submitted) / 10)
            : null;
        byId('ds_grading_summary').textContent =
            (overallPercent === null ? DIE_LANG.doc_assign_no_submissions : overallPercent + '%') +
            ' · ' +
            DIE_LANG.doc_assign_pending +
            ': ' +
            (submitted - graded);
        byId('doc_chips').style.display = 'flex';
        byId('dch_t').textContent = n;
        byId('dch_a').textContent = active;
        byId('dch_i').textContent = n - active;
        byId('doc_score_formula').textContent = scoreFormula();
        byId('doc_score_rules').textContent =
            scoreFormula() +
            ' · ' +
            DIE_LANG.score_moderate +
            ': ' +
            SCORE_RULES.moderate +
            ' · ' +
            DIE_LANG.score_high +
            ': ' +
            SCORE_RULES.high;
        byId('doc_table_wrap').style.display = 'block';
        byId('doc_forum_window').textContent = DIE_LANG.doc_forum_window.replace('{$a}', byId('flt_range').value);
        byId('doc_assign_window').textContent = DIE_LANG.doc_assign_window.replace('{$a}', byId('flt_range').value);
        renderDoc();
    }

    /**
     *
     * @param {HTMLElement} el
     */
    function setDocF(el) {
        _DF = el.getAttribute('data-f');
        document.querySelectorAll('#doc .dc-fchip').forEach(function(x) {
            x.classList.remove('on');
        });
        el.classList.add('on');
        renderDoc();
    }

    /**
     *
     * @param {*} th
     */
    function sortDoc(th) {
        var k = th.getAttribute('data-k');

        if (_SORTK === k) {
            _SORTD = -_SORTD;
        } else {
            _SORTK = k;
            _SORTD = k === 'fullname' ? 1 : -1;
        }

        document.querySelectorAll('#doc th.sortable').forEach(function(x) {
            x.classList.remove('act');
        });
        th.classList.add('act');
        var arrow = th.querySelector('.arr');
        if (arrow) {
            arrow.textContent = _SORTD === -1 ? '\u25BC' : '\u25B2';
        }
        renderDoc();
    }

    /**
     *
     * @param {number} ts
     */
    function laCls(ts) {
        if (!ts) {
            return 'old';
        }
        var d = (Date.now() / 1000 - ts) / 86400;
        return d <= 7 ? 'ok' : d <= 30 ? 'mid' : 'old';
    }

    /**
     *
     * @param {*} t
     */
    function hasActivity(t) {
        return t.has_activity === undefined ? t.score > 0 : Boolean(t.has_activity);
    }

    /**
     *
     * @param {*} t
     */
    function scoreLevel(t) {
        return (
            t.score_level ||
            (!t.score
                ? 'none'
                : t.score >= SCORE_RULES.high
                  ? 'high'
                  : t.score >= SCORE_RULES.moderate
                    ? 'moderate'
                    : 'low')
        );
    }

    /**
     *
     */
    function scoreFormula() {
        return (
            DIE_LANG.score_activities +
            ' × ' +
            SCORE_RULES.weight_activities +
            ' + ' +
            DIE_LANG.score_resources +
            ' × ' +
            SCORE_RULES.weight_resources +
            ' + ' +
            DIE_LANG.score_graded +
            ' × ' +
            SCORE_RULES.weight_grading +
            ' + ' +
            DIE_LANG.score_forum_posts +
            ' × ' +
            SCORE_RULES.weight_forums +
            ' · ' +
            DIE_LANG.score_maximum +
            ': ' +
            SCORE_RULES.maximum
        );
    }

    /**
     *
     */
    function closeScore() {
        var dialog = byId('doc-score-dialog');
        if (dialog && dialog.open) {
            dialog.close();
        }
    }

    /**
     *
     * @param {number} userid
     */
    function openScore(userid) {
        var t = _TEACHERS.find(function(row) {
            return row.userid === Number(userid);
        });

        if (!t) {
            return;
        }
        var courses = t.course_scores || [],
            keys = ['activities', 'resources', 'graded', 'forum_posts'];
        var context = {
            fullname: t.fullname,
            period: DIE_LANG.score_period.replace('{$a}', byId('flt_range').value),
            raw: Number(t.score_raw || 0),
            maximum: Number(t.score_max || SCORE_RULES.maximum),
            "final": Number(t.score || 0),
            headers: keys.map(function(key) {
                return {label: DIE_LANG['score_' + key]};
            }),
            courses: courses.map(function(c) {
                return {
                    link: courseLink(c.courseid, c.coursename, false),
                    parts: keys.map(function(key) {
                        var part = c.score_components[key];
                        return {count: Number(part.count), weight: Number(part.weight), points: Number(part.points)};
                    }),
                    raw: Number(c.score_raw),
                    score: Number(c.score),
                    maximum: Number(c.score_max),
                    level: DIE_LANG['score_level_' + c.score_level],
                };
            }),
        };
        UI.renderInto(byId('doc-score-body'), 'local_mulima_analytics/teachers_score', context);
        byId('doc-score-dialog').showModal();
    }

    /**
     * Template context for the forum column.
     *
     * @param {Object} t Teacher row.
     * @returns {Object}
     */
    function forumContext(t) {
        var forums = Array.isArray(t.forums) ? t.forums : [],
            total = Array.isArray(t.forums) ? forums.length : Number(t.forums_total) || 0;
        if (!total) {
            return {none: true};
        }
        var posts = Number(t.forum_posts) || 0;
        return {
            none: false,
            total: total,
            posts: posts,
            postszero: !posts,
            coverage: DIE_LANG.doc_forum_coverage
                .replace('{$a->participated}', Number(t.forums_participated) || 0)
                .replace('{$a->total}', total),
            period: DIE_LANG.doc_forum_period.replace('{$a}', byId('flt_range').value),
            discussions: Number(t.forum_discussions) || 0,
            replies: Number(t.forum_replies) || 0,
            lastpost: t.forum_last_post || '',
            hasitems: forums.length > 0,
            items: forums.map(function(f) {
                var active = (Number(f.posts) || 0) > 0;
                return {
                    link: reportLink(FORUM_VIEW, f.cmid, f.name, DIE_LANG.doc_forum_open, false),
                    course: courseLink(f.courseid, f.coursename, false),
                    hidden: !f.visible,
                    topicslabel: f.topics
                        ? DIE_LANG.doc_forum_existing_topics + ': ' + f.topics
                        : DIE_LANG.doc_forum_empty,
                    active: active,
                    statuslabel: active
                        ? DIE_LANG.doc_forum_with_participation
                        : DIE_LANG.doc_forum_without_participation,
                    posts: Number(f.posts) || 0,
                    discussions: Number(f.discussions) || 0,
                    replies: Number(f.replies) || 0,
                    lastpost: f.last_post || '',
                };
            }),
        };
    }

    /**
     * Template context for a course link.
     *
     * @param {number} id Course ID.
     * @param {string} name Course name.
     * @param {boolean} chip Whether the link is shown as a chip.
     * @returns {Object}
     */
    function courseLink(id, name, chip) {
        return reportLink(COURSE_VIEW, id, name, DIE_LANG.doc_course_open, chip);
    }

    /**
     * Template context for a link to a Moodle page that opens in a new window.
     *
     * @param {string} base Base URL.
     * @param {number} id Record ID added as the id parameter.
     * @param {string} name Visible text.
     * @param {string} description Accessible label with a {$a} placeholder.
     * @param {boolean} chip Whether the link is shown as a chip.
     * @returns {Object}
     */
    function reportLink(base, id, name, description, chip) {
        var recordid = Number(id);
        var valid = Number.isSafeInteger(recordid) && recordid > 0;
        return {
            url: valid ? base + '?id=' + recordid : '',
            name: name,
            label: description.replace('{$a}', name),
            chip: !!chip,
        };
    }

    /**
     * Course links of a teacher, the first two visible and the rest collapsed.
     *
     * @param {Object} t Teacher row.
     * @returns {Object}
     */
    function courseContext(t) {
        var courses = t.course_details;

        if (!Array.isArray(courses)) {
            courses = (t.courses || []).map(function(name) {
                return {id: 0, name: name};
            });
        }
        var links = courses.map(function(c) {
            return courseLink(c.id, c.name, true);
        });
        return {
            courses: links.slice(0, 2),
            hasmorecourses: links.length > 2,
            morelabel: DIE_LANG.doc_course_more.replace('{$a}', links.length - 2),
            morecourses: links.slice(2),
        };
    }

    /**
     * Label of an assignment grading level.
     *
     * @param {string} level Level key.
     * @returns {string}
     */
    function assignmentLevel(level) {
        return DIE_LANG['doc_assign_' + level] || DIE_LANG.doc_assign_no_submissions;
    }

    /**
     * Corrected out of submitted label.
     *
     * @param {number} corrected Corrected submissions.
     * @param {number} submitted Received submissions.
     * @returns {string}
     */
    function assignmentCoverage(corrected, submitted) {
        return DIE_LANG.doc_assign_coverage.replace('{$a->corrected}', corrected).replace('{$a->submitted}', submitted);
    }

    /**
     * Template context for the assignment column.
     *
     * @param {Object} t Teacher row.
     * @returns {Object}
     */
    function assignmentContext(t) {
        var total = Number(t.assignments_total) || 0;
        if (!total) {
            return {none: true};
        }
        var percent = t.grading_percent,
            level = t.grading_level || 'no_submissions',
            haspercent = percent !== null && percent !== undefined;
        if (haspercent) {
            percent = Math.max(0, Math.min(100, Number(percent) || 0));
        }
        return {
            none: false,
            total: total,
            coverage: assignmentCoverage(t.submissions_graded || 0, t.submissions_total || 0),
            haspercent: haspercent,
            percent: percent,
            complete: level === 'complete',
            levellabel: assignmentLevel(level),
            pending: Number(t.submissions_pending) || 0,
            ownlabel: DIE_LANG.doc_assign_own.replace('{$a}', byId('flt_range').value),
            own: Number(t.graded) || 0,
            items: (t.assignments || []).map(function(a) {
                var kind = DIE_LANG.doc_assign_individual;
                if (a.offline) {
                    kind = DIE_LANG.doc_assign_offline;
                } else if (a.team) {
                    kind = DIE_LANG.doc_assign_team;
                }
                return {
                    name: a.name,
                    course: courseLink(a.courseid, a.coursename, false),
                    kind: kind,
                    coverage: assignmentCoverage(a.corrected, a.submitted),
                    pending: a.pending,
                    levellabel: assignmentLevel(a.level),
                    haspercent: a.percent !== null && a.percent !== undefined,
                    percent: a.percent,
                };
            }),
        };
    }

    /**
     *
     */
    function renderDoc() {
        var q = (byId('srch_doc') ? byId('srch_doc').value : '').toLowerCase().trim();

        var rows = _TEACHERS.filter(function(t) {
            if (_DF === 'act' && !hasActivity(t)) {
                return false;
            }
            if (_DF === 'idle' && hasActivity(t)) {
                return false;
            }
            if (q && (t.fullname + ' ' + t.email + ' ' + (t.courses || []).join(' ')).toLowerCase().indexOf(q) < 0) {
                return false;
            }
            return true;
        });

        rows.sort(function(a, b) {
            var x = a[_SORTK],
                y = b[_SORTK];
            if (typeof x === 'string') {
                return _SORTD * x.localeCompare(y);
            }
            return _SORTD * ((x || 0) - (y || 0));
        });
        byId('doc_count').textContent =
            q || _DF
                ? dieText('filtered_count', {
                      shown: rows.length,
                      total: _TEACHERS.length,
                  })
                : '\u00B7 ' + _TEACHERS.length;
        var levels = {
            high: {score: 'dc-score-hi', bar: 'dc-bar-high', pill: 'dc-pill-g'},
            moderate: {score: 'dc-score-md', bar: 'dc-bar-moderate', pill: 'dc-pill-a'},
            low: {score: 'dc-score-lo', bar: 'dc-bar-low', pill: 'dc-pill-r'},
        };
        var metric = function(value) {
            return {value: value, zero: !(value > 0)};
        };
        var context = rows.map(function(t, i) {
            var level = scoreLevel(t);
            var tones = levels[level] || {score: 'dc-score-lo', bar: 'dc-bar-low', pill: ''};
            return Object.assign(
                {
                    index: i + 1,
                    userid: Number(t.userid),
                    avatar: avatarClass(t.fullname),
                    initials: (t.fullname || '?')
                        .split(' ')
                        .map(function(w) {
                            return w[0];
                        })
                        .join('')
                        .substring(0, 2)
                        .toUpperCase(),
                    fullname: t.fullname,
                    email: t.email,
                    activities: metric(t.activities),
                    resources: metric(t.resources),
                    assign: assignmentContext(t),
                    forum: forumContext(t),
                    lastaccess: t.last_access || DIE_LANG.risk_no_access_record,
                    lastaccessclass: laCls(t.last_ts),
                    percent: Math.max(
                        0,
                        Math.min(100, Math.round((t.score / (t.score_max || SCORE_RULES.maximum)) * 100))
                    ),
                    bartone: tones.bar,
                    score: Number(t.score),
                    scoreclass: tones.score,
                    pillclass: tones.pill,
                    levellabel: DIE_LANG['score_level_' + level],
                },
                courseContext(t)
            );
        });
        UI.renderInto(byId('doc_tbody'), 'local_mulima_analytics/teachers_rows', {rows: context});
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

        return 'dc-avatar-' + (h % 8);
    }

    /**
     *
     */
    function copyDocEmails() {
        var q = (byId('srch_doc') ? byId('srch_doc').value : '').toLowerCase().trim();
        var emails = {};

        _TEACHERS.forEach(function(t) {
            if (_DF === 'act' && !hasActivity(t)) {
                return;
            }
            if (_DF === 'idle' && hasActivity(t)) {
                return;
            }
            if (q && (t.fullname + ' ' + t.email + ' ' + (t.courses || []).join(' ')).toLowerCase().indexOf(q) < 0) {
                return;
            }
            emails[t.email] = 1;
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
            toast(dieEmailsCopiados(Object.keys(emails).length), 'ok');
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
     */
    function exportXls() {
        var pid = document.getElementById('flt_period').value;
        var catid = document.getElementById('flt_cat').value;
        var cid = (DieCourseSearch && DieCourseSearch.getSelectedId()) || '';
        var range = document.getElementById('flt_range').value;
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
                '&range=' +
                range +
                '&descendants=' +
                filters.scope().descendants,
            '_blank'
        );
    }

    /**
     *
     */
    function show() {
        document.getElementById('doc_results').style.display = 'block';
        document.getElementById('doc_empty').style.display = 'none';
        document.getElementById('doc_table_wrap').style.display = 'none';
    }


    /**
     *
     * @param {number} v
     */
    function loading(v) {
        document.getElementById('doc_loading').style.display = v ? 'block' : 'none';
    }


    filters = Filters.create({
        transport: Repository.request,
        url: AX,
        sesskey: SK,
        withCourses: true,
        onReset: resetData,
        onChange: loadData,
        onLoading: function() {
            show();
            loading(true);
        },
        onEmpty: function() {
            show();
            loading(false);
            render([]);
        },
    });

    byId('flt_period').addEventListener('change', onPeriod);
    byId('flt_range').addEventListener('change', onFilter);
    byId('srch_doc').addEventListener('input', renderDoc);
    byId('btn_demails').addEventListener('click', copyDocEmails);
    byId('btn_xls').addEventListener('click', exportXls);
    document.querySelectorAll('#doc .dc-fchip').forEach(function(el) {
        el.addEventListener('click', function() {
            setDocF(el);
        });
    });
    document.querySelectorAll('#doc th.sortable').forEach(function(el) {
        el.addEventListener('click', function() {
            sortDoc(el);
        });
    });
    byId('doc-score-dialog').querySelector('.score-close').addEventListener('click', closeScore);
    byId('doc_tbody').addEventListener('click', function(event) {
        var button = event.target.closest('.dc-score-open');
        if (button) {
            openScore(Number(button.dataset.userid));
        }
    });
    filters.start();
};
