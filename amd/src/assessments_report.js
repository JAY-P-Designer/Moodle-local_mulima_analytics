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
 * Assessment review report controller.
 *
 * @module     local_mulima_analytics/assessments_report
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as UI from 'local_mulima_analytics/report_ui';
import * as Repository from 'local_mulima_analytics/assessments_repository';
import * as Filters from 'local_mulima_analytics/report_filters';
import {toast} from 'local_mulima_analytics/common';
export const init = function(config) {
    UI.init();
    var DIE_LANG = UI.language(),
        dieText = UI.text,
        dieEmailsCopiados = UI.emailsCopied;

    var AX = '',
        SK = config.sesskey,
        XLS = config.exporturl;
    var report = null,
        filtered = [],
        page = 0,
        perpage = 50,
        filters;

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
     * @param {boolean} visible
     */
    function show(id, visible) {
        byId(id).hidden = !visible;
    }

    /**
     *
     * @param {*} key
     * @param {Object} values
     */
    function text(key, values) {
        return dieText('assessment_' + key, values);
    }

    /**
     *
     * @param {*} tag
     * @param {*} content
     * @param {*} cls
     */
    function element(tag, content, cls) {
        var el = document.createElement(tag);
        if (content !== undefined) {
            el.textContent = String(content);
        }
        if (cls) {
            el.className = cls;
        }
        return el;
    }

    /**
     *
     * @param {*} label
     * @param {*} url
     * @param {*} cls
     */
    function link(label, url, cls) {
        var el = element('a', label, cls);
        el.href = url;
        el.target = '_blank';
        el.rel = 'noopener noreferrer';
        return el;
    }

    /**
     *
     * @param {*} label
     * @param {*} tone
     */
    function badge(label, tone) {
        return element('span', label, 'as-badge ' + (tone || ''));
    }

    /**
     *
     */
    function selection() {
        return {
            status: byId('as_status').value,
            type: byId('as_type').value,
            q: byId('as_search').value.trim().toLowerCase(),
        };
    } // Use the same filtered records as the table, across all pagination pages.

    var noticeGroups = [],
        noticeOpener = null;

    /**
     *
     * @param {Object} teacher
     */
    function teacherKey(teacher) {
        return String(teacher.id);
    }

    /**
     *
     */
    function groupedNotices() {
        var groups = new Map();
        if (!report) {
            return [];
        }
        filtered.forEach(function(row) {
            (report.teachers[row.courseid] || []).forEach(function(teacher) {
                var key = teacherKey(teacher);
                if (!groups.has(key)) {
                    groups.set(key, {
                        key: key,
                        teacher: teacher,
                        rows: [],
                        seen: new Set(),
                    });
                }
                var group = groups.get(key),
                    rowkey = row.modname === 'none' ? 'course:' + row.courseid : 'cm:' + row.cmid;

                if (!group.seen.has(rowkey)) {
                    group.seen.add(rowkey);
                    group.rows.push(row);
                }
            });
        });
        return Array.from(groups.values()).sort(function(a, b) {
            return a.teacher.name.localeCompare(b.teacher.name);
        });
    }

    /**
     *
     * @param {*} url
     */
    function absolute(url) {
        return url ? new URL(url, window.location.href).href : '';
    }

    /**
     *
     * @param {*} value
     */
    function scoreNumber(value) {
        return Number(value).toLocaleString(DIE_LANG.locale || undefined, {
            maximumFractionDigits: 5,
        });
    }

    /**
     *
     * @param {Object} row
     */
    function scoreFacts(row) {
        var score = row.quizscoring;
        if (row.modname !== 'quiz' || !score) {
            return [];
        }
        var values = {
            maximum: scoreNumber(score.maximum),
            questions: scoreNumber(score.questions),
        };

        var lines = [text('score_maximum') + ': ' + values.maximum, text('score_questions') + ': ' + values.questions];

        if (score.state === 'inconsistent') {
            lines.push(text('score_recorded') + ': ' + scoreNumber(score.recorded));
        }
        lines.push(text('score_' + score.state));
        if (score.state === 'scaled' || score.state === 'same') {
            lines.push(text('score_formula', values));
        }
        return lines;
    }

    /**
     *
     * @param {Object} row
     * @param {*} status
     */
    function noticeFacts(row, status) {
        var lines = [],
            broad = status === 'all' || status === 'attention',
            progress = row.grading;
        var visibility = ['hidden_activity', 'hidden_section', 'hidden_course', 'hidden_category', 'disabled_module'];

        if (broad || status === 'hidden') {
            row.flags
                .filter(function(flag) {
                    return visibility.indexOf(flag) >= 0;
                })
                .forEach(function(flag) {
                    lines.push(text(flag));
                });
            if (!row.hidden && row.modname !== 'none' && row.flags.indexOf('disabled_module') < 0) {
                lines.push(text(row.stealth ? 'stealth' : 'visible'));
            }
        }

        if ((broad || status === 'restricted') && row.restricted) {
            lines.push(text('restricted'));
        }
        if (status === 'stealth' && row.stealth) {
            lines.push(text('stealth'));
        }
        if (broad || status === 'empty' || status === 'scales') {
            lines = lines.concat(scoreFacts(row));
        }

        if (broad || status === 'empty') {
            if (row.modname === 'quiz') {
                lines.push(text('question_count', row.questions));
            }
            if (row.modname === 'assign') {
                lines.push(
                    text(row.instructions ? 'instructions_present' : 'instructions_absent'),
                    text('attachment_count', row.attachments || 0)
                );
            }
        }

        if ((broad || status === 'noassessments') && row.modname === 'none') {
            row.flags.forEach(function(flag) {
                lines.push(text(flag));
            });
        }

        if (
            (broad || ['pending', 'notstarted', 'inprogress', 'complete', 'nosubmissions'].indexOf(status) >= 0) &&
            progress &&
            row.modname !== 'none'
        ) {
            lines.push(text('grading_' + progress.level));

            if (progress.submitted > 0) {
                lines.push(
                    text('unit_' + progress.unit),
                    text('grading_counts', {
                        corrected: progress.corrected,
                        submitted: progress.submitted,
                    }),

                    text('notice_pending_' + (progress.pending === 1 ? 'one' : 'many'), progress.pending)
                );

                if (progress.percent !== null) {
                    lines.push(text('notice_percent', progress.percent));
                }
                if (progress.pending > 0 && progress.oldestdays !== null) {
                    lines.push(
                        text('notice_oldest_' + (progress.oldestdays === 1 ? 'one' : 'many'), progress.oldestdays)
                    );
                }
                if (progress.pending > 0 && row.gradingurl) {
                    lines.push(text('open_grading') + ': ' + absolute(row.gradingurl));
                }
            }
        }

        return lines;
    }

    /**
     *
     * @param {*} kind
     * @param {number} count
     */
    function noticeCount(kind, count) {
        return text('notice_' + kind + '_' + (count === 1 ? 'one' : 'many'), count);
    }

    /**
     *
     * @param {Array} rows
     */
    function noticeInventory(rows) {
        var quizzes = rows.filter(function(row) {
            return row.modname === 'quiz';
        }).length;
        var assignments = rows.filter(function(row) {
            return row.modname === 'assign';
        }).length;
        if (!quizzes && !assignments) {
            return '';
        }
        var counts = [];
        if (quizzes) {
            counts.push(noticeCount('quizzes', quizzes));
        }
        if (assignments) {
            counts.push(noticeCount('assignments', assignments));
        }
        return text('notice_inventory', counts.join(text('notice_join')));
    }

    /**
     *
     * @param {Object} group
     */
    function noticeCourses(group) {
        return new Set(
            group.rows.map(function(row) {
                return row.courseid;
            })
        ).size;
    }

    /**
     *
     * @param {Object} group
     */
    function noticeSummary(group) {
        return (
            text('notice_scope_count', noticeCount('courses', noticeCourses(group))) + ' ' + noticeInventory(group.rows)
        );
    }

    /**
     *
     * @param {Object} group
     */
    function groupedBody(group) {
        var status = selection().status,
            type = selection().type,
            count = noticeCourses(group);
        var lines = [
            text('notice_greeting', group.teacher.name),
            '',
            text('notice_intro_' + (count === 1 ? 'one' : 'many'), count),
            text('notice_context_' + status),
        ];

        if (byId('as_search').value.trim()) {
            lines.push(text('notice_search', byId('as_search').value.trim()));
        }
        lines.push('');
        var courses = new Map();
        group.rows.forEach(function(row) {
            if (!courses.has(row.courseid)) {
                courses.set(row.courseid, []);
            }
            courses.get(row.courseid).push(row);
        });
        courses.forEach(function(rows) {
            lines.push(text('notice_course', rows[0].coursename), absolute(rows[0].courseurl));
            var number = 0;
            rows.forEach(function(row) {
                if (row.modname === 'none') {
                    // These are courses, not assessments. Only assert absence of the selected type.
                    var missing = status === 'noassessments' ? type : 'all';
                    lines.push(text('notice_missing_' + missing));
                    return;
                }

                lines.push('', String(++number) + '. ' + row.name + ' (' + text('type_' + row.modname) + ')');
                lines = lines.concat(noticeFacts(row, status));
                if (row.deadline_text) {
                    lines.push(text('deadline') + ': ' + row.deadline_text);
                }
                if (row.url) {
                    lines.push(text('activity_link') + ': ' + absolute(row.url));
                }
            });
            lines.push('');
        });
        if (report.checkedat_text) {
            lines.push(text('checked') + ' ' + report.checkedat_text, '');
        }
        lines.push(text('notice_closing'));
        return lines.join('\n');
    }

    /**
     *
     */
    function selectedNotice() {
        return noticeGroups.find(function(group) {
            return group.key === byId('as_notice_teacher').value;
        });
    }

    /**
     *
     */
    function updateNotice() {
        var group = selectedNotice(),
            body = group ? groupedBody(group) : '';
        byId('as_notice_body').value = body;
        byId('as_notice_copy').disabled = !group;
        show('as_notice_mail', !!(group && group.teacher.email));

        if (!group) {
            byId('as_notice_summary').textContent = text('notice_none');
            byId('as_notice_mail_hint').textContent = '';
            return;
        }

        byId('as_notice_summary').textContent = noticeSummary(group);
        var href =
            'mailto:' +
            encodeURIComponent(group.teacher.email || '') +
            '?subject=' +
            encodeURIComponent(text('notice_subject')) +
            '&body=' +
            encodeURIComponent(body); // Mail clients have varying URL limits. Never silently truncate a long report.

        var longmail = href.length > 1800;
        byId('as_notice_mail').href = longmail
            ? 'mailto:' +
              encodeURIComponent(group.teacher.email || '') +
              '?subject=' +
              encodeURIComponent(text('notice_subject'))
            : href;
        byId('as_notice_mail_hint').textContent = !group.teacher.email
            ? text('no_email')
            : longmail
              ? text('notice_long_email')
              : text('notice_email_help');
    }

    /**
     *
     */
    function closeNotice() {
        if (byId('as_notice_dialog').open) {
            byId('as_notice_dialog').close();
        }
        noticeGroups = [];
        byId('as_notice_body').value = '';
        byId('as_notice_teacher').replaceChildren();
        if (noticeOpener && noticeOpener.isConnected) {
            noticeOpener.focus();
        }
    }

    /**
     *
     * @param {HTMLElement} opener
     * @param {Object} teacher
     * @param {Object} row
     */
    function openNotice(opener, teacher, row) {
        noticeGroups = groupedNotices();

        if (row) {
            var keys = new Set((report.teachers[row.courseid] || []).map(teacherKey));
            noticeGroups = noticeGroups.filter(function(group) {
                return keys.has(group.key);
            });
        }

        noticeOpener = opener;
        byId('as_notice_teacher').replaceChildren();
        noticeGroups.forEach(function(group) {
            var option = element(
                'option',
                group.teacher.name + (group.teacher.email ? ' (' + group.teacher.email + ')' : '')
            );

            option.value = group.key;
            byId('as_notice_teacher').appendChild(option);
        });
        if (teacher) {
            byId('as_notice_teacher').value = teacherKey(teacher);
        }
        updateNotice();
        byId('as_notice_dialog').showModal();
        byId('as_notice_teacher').focus();
    }

    byId('as_notice_teacher').addEventListener('change', updateNotice);
    byId('as_notice_close').addEventListener('click', closeNotice);
    byId('as_notice_dialog').addEventListener('cancel', function(event) {
        event.preventDefault();
        closeNotice();
    });
    byId('as_notice_copy').addEventListener('click', function() {
        copy(byId('as_notice_body').value, text('notice_copied'));
    });
    byId('as_notices').addEventListener('click', function() {
        openNotice(this);
    });

    /**
     *
     * @param {*} value
     * @param {boolean} success
     */
    function copy(value, success) {
        if (!value) {
            return;
        }

        /**
         *
         */
        function fallback() {
            window.prompt(DIE_LANG.copy_emails_prompt, value);
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard
                .writeText(value)
                .then(function() {
                    toast(success, 'ok');
                })
                .catch(fallback);
        } else {
            fallback();
        }
    }

    var pendingRow = null,
        pendingPage = 0,
        pendingRequest = null,
        pendingSequence = 0,
        pendingSearchTimer,
        pendingOpener = null;

    /**
     *
     */
    function stopPending() {
        pendingSequence++;
        if (pendingRequest) {
            pendingRequest.abort();
        }
        pendingRequest = null;
        clearTimeout(pendingSearchTimer);
    }

    /**
     *
     */
    function closePending() {
        stopPending();
        pendingRow = null;
        byId('as_pending_dialog').removeAttribute('aria-busy');
        byId('as_pending_body').replaceChildren();
        byId('as_pending_summary').textContent = '';
        if (byId('as_pending_dialog').open) {
            byId('as_pending_dialog').close();
        }
        if (pendingOpener && pendingOpener.isConnected) {
            pendingOpener.focus();
        }
    }

    /**
     *
     */
    function pendingLoading() {
        byId('as_pending_body').replaceChildren();
        show('as_pending_table', false);
        show('as_pending_pages', false);
        show('as_pending_retry_wrap', false);
        show('as_pending_message', true);
        byId('as_pending_message').textContent = DIE_LANG.a_carregar;
        byId('as_pending_dialog').setAttribute('aria-busy', 'true');
    }

    /**
     *
     */
    async function loadPending() {
        if (!pendingRow) {
            return;
        }
        stopPending();
        var sequence = pendingSequence,
            controller = new AbortController();
        pendingRequest = controller;
        pendingLoading();
        var timeout = setTimeout(function() {
            controller.abort();
        }, 30000);
        var params = Object.assign({}, filters.scope(), {
            cmid: pendingRow.cmid,
            page: pendingPage,
            q: byId('as_pending_search').value.trim(),
        });

        try {
            var data = await Repository.request('pending', params, controller.signal);
            if (sequence !== pendingSequence || !pendingRow) {
                return;
            }
            if (!data.ok || !data.details || !Array.isArray(data.details.rows)) {
                throw new Error('response');
            }
            var details = data.details;
            pendingPage = details.page;
            byId('as_pending_grading').href = details.gradingurl;
            byId('as_pending_summary').textContent = details.restricted
                ? ''
                : text('pending_summary', {
                      students: details.students,
                      units: details.units,
                      unit: text('unit_' + details.unit),
                  });

            byId('as_pending_search').disabled = !!details.restricted;
            byId('as_pending_message').textContent = details.restricted
                ? text('pending_' + details.restricted)
                : details.rows.length
                  ? ''
                  : text(details.query ? 'pending_no_matches' : 'pending_empty');
            show('as_pending_message', !!details.restricted || !details.rows.length);
            var fragment = document.createDocumentFragment();
            details.rows.forEach(function(row) {
                var tr = element('tr'),
                    student = element('td');
                student.appendChild(element('strong', row.name));
                if (row.group) {
                    student.appendChild(element('span', row.group, 'as-small'));
                }
                tr.appendChild(student);
                var submission = element('td');
                submission.appendChild(element('span', row.submitted));
                submission.appendChild(element('span', text('pending_attempt', row.attempt), 'as-small'));
                submission.appendChild(element('span', text('pending_age', row.days), 'as-small'));
                tr.appendChild(submission);
                tr.appendChild(element('td', text('pending_' + row.reason)));
                var action = element('td');
                action.appendChild(link(text('pending_open'), row.url, 'as-button'));
                tr.appendChild(action);
                fragment.appendChild(tr);
            });
            byId('as_pending_body').replaceChildren(fragment);
            show('as_pending_table', details.rows.length > 0);
            show('as_pending_pages', !details.restricted && details.total > 0);
            var pages = Math.max(1, Math.ceil(details.total / details.pagesize));
            byId('as_pending_list_count').textContent = text('pending_results', {
                total: details.total,
                page: details.page + 1,
                pages: pages,
            });

            byId('as_pending_previous').disabled = details.page === 0;
            byId('as_pending_next').disabled = details.page >= pages - 1;
        } catch (error) {
            if (sequence !== pendingSequence || !pendingRow) {
                return;
            }
            byId('as_pending_message').textContent = DIE_LANG.request_failed;
            show('as_pending_retry_wrap', true);
        } finally {
            clearTimeout(timeout);

            if (sequence === pendingSequence) {
                pendingRequest = null;
                byId('as_pending_dialog').removeAttribute('aria-busy');
            }
        }
    }

    /**
     *
     * @param {Object} row
     * @param {*} button
     */
    function openPending(row, button) {
        pendingRow = row;
        pendingPage = 0;
        pendingOpener = button;
        byId('as_pending_help').open = false;
        byId('as_pending_search').value = '';
        byId('as_pending_search').disabled = false;
        byId('as_pending_activity').textContent = row.name;
        byId('as_pending_course').textContent = row.coursename;
        byId('as_pending_summary').textContent = '';
        byId('as_pending_grading').href = row.gradingurl;
        byId('as_pending_dialog').showModal();
        loadPending();
    }

    byId('as_pending_close').addEventListener('click', closePending);
    byId('as_pending_dialog').addEventListener('cancel', function(event) {
        event.preventDefault();
        closePending();
    });
    byId('as_pending_retry').addEventListener('click', loadPending);
    byId('as_pending_search').addEventListener('input', function() {
        stopPending();
        pendingPage = 0;
        pendingLoading();
        pendingSearchTimer = setTimeout(loadPending, 300);
    });
    byId('as_pending_previous').addEventListener('click', function() {
        pendingPage--;
        loadPending();
    });
    byId('as_pending_next').addEventListener('click', function() {
        pendingPage++;
        loadPending();
    });

    /**
     *
     * @param {Object} row
     */
    function cells(row) {
        var tr = document.createElement('tr');
        tr.dataset.cmid = row.cmid;
        tr.dataset.rowkey = row.modname === 'none' ? 'course:' + row.courseid : 'cm:' + row.cmid;
        var course = document.createElement('td');
        course.appendChild(link(row.coursename, row.courseurl, 'as-name'));
        course.appendChild(element('span', row.categoryname, 'as-small'));
        tr.appendChild(course);
        var name = document.createElement('td');
        name.appendChild(
            row.modname === 'none' ? element('strong', row.name, 'as-name') : link(row.name, row.url, 'as-name')
        );

        name.appendChild(badge(text('type_' + row.modname)));
        if (row.updated_text) {
            name.appendChild(element('span', text('updated') + ': ' + row.updated_text, 'as-small'));
        }
        var actions = element('div', undefined, 'as-actions');
        if (row.url) {
            actions.appendChild(link(text('open'), row.url, 'as-button'));
        }
        var copybutton = element('button', text('copy_notice'), 'as-button');
        copybutton.type = 'button';
        copybutton.setAttribute('aria-haspopup', 'dialog');

        copybutton.onclick = function() {
            openNotice(copybutton, null, row);
        };

        actions.appendChild(copybutton);
        name.appendChild(actions);
        tr.appendChild(name);
        var content = document.createElement('td');

        if (row.modname === 'quiz') {
            content.appendChild(element('strong', text('question_count', row.questions)));
            scoreFacts(row).forEach(function(line) {
                content.appendChild(element('span', line, 'as-small'));
            });
        } else if (row.modname === 'assign') {
            content.appendChild(
                element('span', text(row.instructions ? 'instructions_present' : 'instructions_absent'), 'as-small')
            );

            content.appendChild(element('span', text('attachment_count', row.attachments || 0), 'as-small'));
        } else {
            content.appendChild(element('span', text('not_applicable'), 'as-small'));
        }

        if (row.contentempty) {
            content.appendChild(badge(text('content_missing'), 'danger'));
        }
        tr.appendChild(content);
        var grading = document.createElement('td'),
            progress = row.grading;

        if (progress) {
            grading.appendChild(
                badge(
                    text('grading_' + progress.level),
                    progress.level === 'complete' ? 'good' : progress.pending > 0 ? 'warn' : ''
                )
            );

            if (progress.submitted > 0) {
                grading.appendChild(
                    element(
                        'span',
                        text('grading_counts', {
                            corrected: progress.corrected,
                            submitted: progress.submitted,
                        }),

                        'as-small'
                    )
                );

                grading.appendChild(element('span', text('unit_' + progress.unit), 'as-small'));
                var track = element('progress', undefined, 'as-progress ' + progress.level);
                track.setAttribute('aria-label', text('grading'));
                track.max = 100;
                track.value = progress.percent;
                grading.appendChild(track);
                grading.appendChild(element('strong', String(progress.percent) + '%'));
                grading.appendChild(element('span', text('pending_number', progress.pending), 'as-small'));
                if (progress.pending > 0 && progress.oldestdays !== null) {
                    grading.appendChild(element('span', text('oldest_pending', progress.oldestdays), 'as-small'));
                }
            }

            if (progress.pending > 0) {
                var pendingactions = element('div', undefined, 'as-actions'),
                    pendingbutton = element('button', text('pending_view'), 'as-button');
                pendingbutton.type = 'button';
                pendingbutton.setAttribute('aria-haspopup', 'dialog');
                pendingbutton.classList.add('as-pending-open');

                pendingbutton.onclick = function() {
                    openPending(row, pendingbutton);
                };

                pendingactions.appendChild(pendingbutton);
                grading.appendChild(pendingactions);
            }
        } else {
            grading.appendChild(element('span', text('not_applicable'), 'as-small'));
        }

        tr.appendChild(grading);
        var state = document.createElement('td');
        row.flags.forEach(function(flag) {
            state.appendChild(
                badge(text(flag), flag === 'no_questions' || flag === 'no_instructions' ? 'danger' : 'warn')
            );
        });
        if (row.modname !== 'none' && !row.hidden && row.flags.indexOf('disabled_module') < 0) {
            state.appendChild(badge(text(row.stealth ? 'stealth' : 'visible'), row.stealth ? '' : 'good'));
        }
        if (row.restricted) {
            state.appendChild(badge(text('restricted')));
        }
        tr.appendChild(state);
        var dates = document.createElement('td');
        if (row.schedule !== 'current') {
            dates.appendChild(badge(text(row.schedule)));
        }
        [
            ['opens', 'opens_text'],
            ['deadline', 'deadline_text'],
            ['closes', 'closes_text'],
        ].forEach(function(pair) {
            if (row[pair[1]] && !(pair[0] === 'closes' && row.closes === row.deadline)) {
                dates.appendChild(element('span', text(pair[0]) + ': ' + row[pair[1]], 'as-small'));
            }
        });
        if (!row.opens && !row.deadline && !row.closes) {
            dates.appendChild(
                element('span', text(row.modname === 'none' ? 'not_applicable' : 'no_dates'), 'as-small')
            );
        }
        tr.appendChild(dates);
        var contacts = document.createElement('td'),
            teachers = report.teachers[row.courseid] || [];
        if (!teachers.length) {
            contacts.appendChild(element('span', text('no_teacher'), 'as-small'));
        }
        teachers.forEach(function(teacher) {
            var wrap = element('div', undefined, 'as-teacher');
            wrap.appendChild(element('strong', teacher.name));
            wrap.appendChild(element('span', teacher.email || text('no_email'), 'as-small'));
            var mail = element(
                'button',
                text(teacher.email ? 'prepare_email' : 'copy_notice'),
                'as-button as-teacher-action'
            );

            mail.type = 'button';
            mail.setAttribute('aria-haspopup', 'dialog');

            mail.onclick = function() {
                openNotice(mail, teacher);
            };

            wrap.appendChild(mail);
            contacts.appendChild(wrap);
        });
        tr.appendChild(contacts);
        return tr;
    }

    /**
     *
     */
    function emails() {
        var result = new Set();
        filtered.forEach(function(row) {
            (report.teachers[row.courseid] || []).forEach(function(teacher) {
                if (teacher.email) {
                    result.add(teacher.email);
                }
            });
        });
        return Array.from(result);
    }

    /**
     *
     * @param {*} type
     */
    function missingCourses(type) {
        if (!report) {
            return [];
        }
        var source =
            report.missingcourses ||
            report.rows.filter(function(row) {
                return row.modname === 'none';
            });
        return source
            .filter(function(row) {
                var missing = row.missingtypes || ['quiz', 'assign'];
                return type === 'all' ? missing.length === 2 : missing.indexOf(type) >= 0;
            })
            .map(function(row) {
                var key = type === 'quiz' ? 'no_quizzes' : type === 'assign' ? 'no_assignments' : 'no_assessments',
                    name = text(key + '_course');
                return Object.assign({}, row, {
                    name: name,
                    flags: [key],
                    search: row.search + ' ' + name.toLowerCase(),
                });
            });
    }

    /**
     *
     * @param {boolean} resetpage
     */
    function render(resetpage) {
        if (!report) {
            return;
        }
        if (byId('as_notice_dialog').open) {
            closeNotice();
        }
        if (resetpage) {
            page = 0;
        }
        var choice = selection(),
            missing = missingCourses(choice.type),
            absencekey =
                choice.type === 'quiz'
                    ? 'no_quizzes_count'
                    : choice.type === 'assign'
                      ? 'no_assignments_count'
                      : 'no_assessments_count';
        byId('as_noassessments_count').textContent = missing.length;
        byId('as_noassessments_label').textContent = text(absencekey);
        byId('as_noassessments_option').textContent = text(absencekey);
        var source = choice.status === 'noassessments' ? missing : report.rows;
        filtered = source.filter(function(row) {
            if (choice.status !== 'noassessments' && choice.type !== 'all' && row.modname !== choice.type) {
                return false;
            }
            if (choice.status === 'scales' && (!row.quizscoring || !row.quizscoring.different)) {
                return false;
            }
            if (choice.status === 'empty' && !row.contentempty) {
                return false;
            }
            if (choice.status === 'noassessments' && row.modname !== 'none') {
                return false;
            }
            if (choice.status === 'pending' && (!row.grading || row.grading.pending <= 0)) {
                return false;
            }
            var levels = {
                notstarted: 'not_started',
                inprogress: 'in_progress',
                complete: 'complete',
                nosubmissions: 'no_submissions',
            };

            if (levels[choice.status] && (!row.grading || row.grading.level !== levels[choice.status])) {
                return false;
            }
            if (['attention', 'hidden', 'restricted', 'stealth'].indexOf(choice.status) >= 0 && !row[choice.status]) {
                return false;
            }
            return !choice.q || row.search.indexOf(choice.q) >= 0;
        });
        var pages = Math.max(1, Math.ceil(filtered.length / perpage));
        page = Math.max(0, Math.min(page, pages - 1));
        byId('as_body').replaceChildren();
        var fragment = document.createDocumentFragment();
        filtered.slice(page * perpage, (page + 1) * perpage).forEach(function(row) {
            fragment.appendChild(cells(row));
        });
        byId('as_body').appendChild(fragment);
        show('as_table_wrap', filtered.length > 0);
        show('as_empty', !filtered.length);
        show('as_pages', true);
        byId('as_empty').textContent = text(
            choice.status === 'noassessments'
                ? source.length
                    ? 'no_matches'
                    : 'no_missing_courses'
                : report.rows.length
                  ? 'no_matches'
                  : 'no_assessment_rows'
        );

        byId('as_count').textContent = text('result_count', {
            shown: filtered.length,
            total: source.length,
        });

        byId('as_page').textContent = text('page', {
            page: page + 1,
            pages: pages,
        });

        byId('as_previous').disabled = page === 0;
        byId('as_next').disabled = page >= pages - 1;
        byId('as_notices').disabled = !groupedNotices().length;
        byId('as_emails').disabled = !emails().length;
        document.querySelectorAll('#as_export, #as_export_simple').forEach(function(button) {
            button.disabled = !filtered.length;
        });
        document.querySelectorAll('#as_stats [data-status]').forEach(function(button) {
            button.setAttribute('aria-pressed', String(button.dataset.status === choice.status));
        });
    }

    /**
     *
     */
    function reset() {
        closeNotice();
        byId('as_notices').disabled = true;
        closePending();
        report = null;
        filtered = [];
        page = 0;
        show('as_intro', true);
        show('as_stats', false);
        show('as_results', false);
        show('as_table_wrap', false);
        show('as_pages', false);
        show('as_empty', false);
        byId('as_body').replaceChildren();
        byId('as_emails').disabled = true;
        document.querySelectorAll('#as_export, #as_export_simple').forEach(function(button) {
            button.disabled = true;
        });
    }

    /**
     *
     */
    function loading() {
        show('as_intro', false);
        show('as_results', true);
        show('as_loading', true);
    }

    /**
     *
     * @param {*} scope
     */
    function load(scope) {
        filters.request(
            'report',
            'report',
            scope,
            function(data) {
                var incoming = data.report;
                if (!incoming || !Array.isArray(incoming.rows) || !incoming.teachers || !incoming.stats) {
                    throw new Error(DIE_LANG.invalid_response);
                }
                report = incoming;
                show('as_loading', false);
                show('as_stats', true);
                byId('as_total').textContent = report.stats.total;
                byId('as_empty_count').textContent = report.stats.empty;
                byId('as_hidden_count').textContent = report.stats.hidden;
                byId('as_attention_count').textContent = report.stats.attention;
                byId('as_pending_count').textContent = report.stats.pending || 0;
                byId('as_noassessments_count').textContent = report.stats.noassessments || 0;
                byId('as_checked').textContent = text('checked') + ' ' + (report.checkedat_text || '');
                render(true);
            },
            function() {
                show('as_loading', false);
                show('as_empty', true);
                byId('as_empty').textContent = DIE_LANG.request_failed;
            }
        );
    }

    byId('as_status').addEventListener('change', function() {
        render(true);
    });
    byId('as_type').addEventListener('change', function() {
        render(true);
    });
    byId('as_search').addEventListener('input', function() {
        render(true);
    });
    byId('as_refresh').addEventListener('click', function() {
        filters.refresh();
    });
    byId('as_emails').addEventListener('click', function() {
        var list = emails();
        copy(list.join('; '), dieEmailsCopiados(list.length));
    });
    byId('as_previous').addEventListener('click', function() {
        page--;
        render(false);
    });
    byId('as_next').addEventListener('click', function() {
        page++;
        render(false);
    });
    document.querySelectorAll('#as_stats [data-status]').forEach(function(button) {
        button.addEventListener('click', function() {
            byId('as_status').value = button.dataset.status;
            render(true);
        });
    });
    document.querySelectorAll('#as_export, #as_export_simple').forEach(function(button) {
        button.addEventListener('click', function() {
            if (!report || !filtered.length) {
                return;
            }
            var params = Object.assign({}, filters.scope(), selection(), {
                sesskey: SK,
                mode: button.dataset.mode,
            });

            var url = new URL(XLS, window.location.href);
            Object.keys(params).forEach(function(key) {
                url.searchParams.set(key, params[key]);
            });
            window.open(url.toString(), '_blank', 'noopener');
        });
    });
    filters = Filters.create({
        url: AX,
        transport: Repository.request,
        sesskey: SK,
        withCourses: true,
        onReset: reset,
        onLoading: loading,
        onChange: load,
    });

    byId('flt_period').addEventListener('change', function() {
        filters.periodChanged();
    });
    filters.start();
};
