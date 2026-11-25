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
 * Searchable course picker used by the report filters.
 *
 * @module     local_mulima_analytics/course_picker
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as UI from 'local_mulima_analytics/report_ui';
var DIE_LANG,
    dieText = UI.text;
/** Shared searchable course picker, scoped to one report instance. */

var _el = null; // Container element

var _inp = null; // Text input

var _drop = null; // Dropdown div

var _list = null; // Scrollable list div

var _badge = null; // Course count badge

var _clear = null; // Clear button

var _row = null; // Input row div

var _spin = null; // Spinner

var _courses = []; // Full course list

var _selectedId = 0;
var _selectedName = '';
var _debounce = null;
var _cb = {
    onSelect: null,
    onAll: null,
};

var _open = false;

var _idx = -1; // Keyboard navigation index
// ── Build DOM ───────────────────────────────────────────────

/**
 *
 * @param {*} containerId
 * @param {Object} opts
 */
function mount(containerId, opts) {
    DIE_LANG = UI.language();
    _cb = opts || {};
    _el = document.getElementById(containerId);
    if (!_el) {
        return;
    }
    // The markup is rendered server side by the local_mulima_analytics/course_picker template.
    _inp = document.getElementById('dcs_inp');
    _drop = document.getElementById('dcs_drop');
    _list = document.getElementById('dcs_list');
    _badge = document.getElementById('dcs_badge');
    _clear = document.getElementById('dcs_clear');
    _row = document.getElementById('dcs_row');
    _spin = document.getElementById('dcs_spin'); // Bind events inside the module.

    _clear.addEventListener('click', function(event) {
        event.preventDefault();
        clear();
    });

    _inp.addEventListener('input', function() {
        clearTimeout(_debounce);
        _debounce = setTimeout(render, 90);
    });

    _inp.addEventListener('focus', function() {
        if (_courses.length) {
            openDrop();
        }
    });

    _inp.addEventListener('keydown', onKey);

    document.addEventListener('mousedown', function(e) {
        if (_el && !_el.contains(e.target)) {
            closeDrop();
        }
    });
}

/**
 *
 * @param {*} e
 */
function onKey(e) {
    if (!_open) {
        if (e.key === 'ArrowDown' || e.key === 'Enter') {
            openDrop();
        }
        return;
    }

    var items = _list.querySelectorAll('.dcs-drop-item');

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        _idx = Math.min(_idx + 1, items.length - 1);
        highlightItem(items);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        _idx = Math.max(_idx - 1, 0);
        highlightItem(items);
    } else if (e.key === 'Enter') {
        e.preventDefault();
        if (_idx >= 0 && items[_idx]) {
            items[_idx].click();
        }
    } else if (e.key === 'Escape') {
        closeDrop();
    }
}

/**
 *
 * @param {Array} items
 */
function highlightItem(items) {
    items.forEach(function(it, i) {
        it.classList.toggle('active', i === _idx);
    });
    if (items[_idx]) {
        items[_idx].scrollIntoView({
            block: 'nearest',
        });
    }
} // ── Public API ──────────────────────────────────────────────

/**
 *
 */
function setLoading() {
    _courses = [];
    _selectedId = 0;
    _selectedName = '';
    _inp.value = '';
    _inp.disabled = true;
    _inp.placeholder = DIE_LANG.a_carregar;

    _row.classList.add('disabled');

    if (_badge) {
        _badge.style.display = 'none';
    }

    if (_clear) {
        _clear.style.display = 'none';
    }

    if (_spin) {
        _spin.style.display = 'block';
    }

    closeDrop();
}

/**
 *
 * @param {*} courses
 */
function setList(courses) {
    _courses = courses || [];
    _selectedId = 0;
    _selectedName = '';
    _inp.disabled = false;
    _inp.placeholder = _courses.length ? dieText('pesquisar_disciplinas', _courses.length) : DIE_LANG.no_courses;

    _row.classList.remove('disabled');

    if (_spin) {
        _spin.style.display = 'none';
    }

    if (_clear) {
        _clear.style.display = 'none';
    }

    if (_badge) {
        _badge.textContent = _courses.length;
        _badge.style.display = _courses.length ? 'inline-flex' : 'none';
    } // Trigger onAll immediately when list is loaded

    if (_cb.onAll && _courses.length) {
        _cb.onAll();
    }
}

/**
 *
 * @param {*} placeholder
 */
function disable(placeholder) {
    _courses = [];
    _selectedId = 0;
    _selectedName = '';
    _inp.value = '';
    _inp.disabled = true;
    _inp.placeholder = placeholder === undefined ? '' : placeholder;

    _row.classList.add('disabled');

    if (_badge) {
        _badge.style.display = 'none';
    }

    if (_clear) {
        _clear.style.display = 'none';
    }

    if (_spin) {
        _spin.style.display = 'none';
    }

    closeDrop();
}

/**
 *
 */
function clear() {
    _selectedId = 0;
    _selectedName = '';
    _inp.value = '';

    if (_clear) {
        _clear.style.display = 'none';
    }

    openDrop();
    if (_cb.onAll) {
        _cb.onAll();
    }
}

/**
 *
 */
function getSelectedId() {
    return _selectedId;
}

/**
 *
 */
function getSelectedName() {
    return _selectedName;
} // ── Dropdown ────────────────────────────────────────────────

/**
 *
 */
function openDrop() {
    if (!_courses.length) {
        return;
    }
    _open = true;
    _idx = -1;
    _drop.style.display = 'flex';
    render();
}

/**
 *
 */
function closeDrop() {
    _open = false;
    if (_drop) {
        _drop.style.display = 'none';
    }
}

/**
 *
 */
function render() {
    if (!_open) {
        openDrop();
    }
    var q = (_inp.value || '').toLowerCase().trim();
    var filtered = q
        ? _courses.filter(function(c) {
              return (
                  c.name.toLowerCase().indexOf(q) >= 0 ||
                  (c.short || '').toLowerCase().indexOf(q) >= 0 ||
                  (c.cat || '').toLowerCase().indexOf(q) >= 0
              );
          })
        : _courses;
    var hdr = document.getElementById('dcs_drop_hdr');
    var cnt = document.getElementById('dcs_count');
    if (hdr) {
        hdr.textContent = q ? dieText('search_results_for', q) : DIE_LANG.todas_disciplinas_nivel;
    }
    _list.replaceChildren();
    _idx = -1; // "All" option

    var all = document.createElement('div');
    all.className = 'dcs-drop-item all-opt';
    var icon = document.createElement('i');
    icon.className = 'fa fa-book';
    icon.setAttribute('aria-hidden', 'true');
    var label = document.createElement('span');
    label.textContent = dieText('all_courses_count', _courses.length);
    all.append(icon, label);

    all.addEventListener('mousedown', function(e) {
        e.preventDefault();
        _inp.value = '';
        if (_clear) {
            _clear.style.display = 'none';
        }
        _selectedId = 0;
        _selectedName = '';
        closeDrop();
        if (_cb.onAll) {
            _cb.onAll();
        }
    });

    _list.appendChild(all);

    if (!filtered.length) {
        var empty = document.createElement('div');
        empty.className = 'dcs-drop-empty';
        empty.textContent = q ? dieText('no_course_matches', q) : DIE_LANG.no_courses;

        _list.appendChild(empty);
    } else {
        filtered.slice(0, 60).forEach(function(c) {
            var item = document.createElement('div');
            item.className = 'dcs-drop-item';
            var name = document.createElement('div');
            name.className = 'dcs-drop-name';
            name.textContent = c.name;
            item.appendChild(name);
            item.addEventListener('mousedown', function(e) {
                e.preventDefault();
                _selectedId = c.id;
                _selectedName = c.name;
                _inp.value = c.name;
                if (_clear) {
                    _clear.style.display = 'block';
                }
                if (_badge) {
                    _badge.style.display = 'none';
                }
                closeDrop();
                if (_cb.onSelect) {
                    _cb.onSelect(c.id, c.name);
                }
            });

            _list.appendChild(item);
        });
    }

    if (cnt) {
        if (filtered.length > 60) {
            cnt.textContent = dieText('showing_courses', {
                shown: 60,
                total: filtered.length,
            });

            cnt.style.display = 'block';
        } else {
            cnt.style.display = 'none';
        }
    }
}

/**
 *
 */
function clearSilent() {
    _selectedId = 0;
    _selectedName = '';
    if (_inp) {
        _inp.value = '';
    }
    if (_clear) {
        _clear.style.display = 'none';
    }
    closeDrop();
}

export {
    mount,
    setList,
    setLoading,
    disable,
    clear,
    clearSilent,
    getSelectedId,
    getSelectedName,
};
