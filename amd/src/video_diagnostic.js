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
 * Read-only diagnostic of a Streamable player embedded in a Page activity.
 *
 * @module     local_mulima_analytics/video_diagnostic
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Loads the player and records the events it reports.
 *
 * @param {Object} config Player source, video and course module IDs, labels and release.
 */
export const init = function(config) {
    var host = document.getElementById('vp-player');

    if (!host || host.dataset.started) {
        return;
    }

    var url = new URL(config.src);

    if (url.origin !== 'https://streamable.com' || !/^\/(e|o)\/[a-zA-Z0-9]+$/.test(url.pathname)) {
        return;
    }

    host.dataset.started = '1';
    var labels = config.labels;
    var frame = document.createElement('iframe');
    frame.title = String(config.video);
    frame.classList.add('la-video-probe-frame');
    frame.allow = 'fullscreen';
    frame.allowFullscreen = true;
    var counts = {},
        advertised = [],
        methods = [],
        entries = [],
        position = null,
        duration = null;
    var lastTimeLog = -1,
        status = labels.waiting,
        stopped = false;
    var known = ['ready', 'play', 'pause', 'timeupdate', 'seeked', 'ended', 'error'];

    /**
     *
     * @param {*} id
     */
    function get(id) {
        return document.getElementById('vp-' + id);
    }

    /**
     *
     * @param {*} value
     */
    function numeric(value) {
        return typeof value === 'number' && Number.isFinite(value) && value >= 0;
    }

    /**
     *
     * @param {*} value
     */
    function display(value) {
        return value === null ? '?' : String(Math.round(value * 1000) / 1000);
    }

    /**
     *
     */
    function eventCounts() {
        return (
            Object.keys(counts)
                .map(function(key) {
                    return key + ': ' + counts[key];
                })
                .join(', ') || '0'
        );
    }

    /**
     *
     */
    function render() {
        get('status').textContent = status;
        get('position').textContent = display(position);
        get('duration').textContent = display(duration);
        get('events').textContent = eventCounts();
        get('report').value = [
            config.product + ' ' + config.release,
            labels.pageid + ': ' + config.cmid + '; Streamable: ' + config.video,
            status,
            labels.no_storage,
            labels.advertised + ': ' + (advertised.join(', ') || '?'),
            labels.observed + ': ' + eventCounts(),
            labels.position + ': ' + display(position),
            labels.duration + ': ' + display(duration),
            '',
        ]
            .concat(entries)
            .join('\n');
    }

    /**
     *
     * @param {*} value
     */
    function record(value) {
        entries.push(new Date().toISOString() + ' ' + value);

        if (entries.length > 60) {
            entries.shift();
        }
    }

    /**
     *
     * @param {string} method
     * @param {*} value
     * @param {Function} listener
     */
    function send(method, value, listener) {
        var message = {
            context: 'player.js',
            version: '0.0.11',
            method: method,
        };

        if (value !== undefined) {
            message.value = value;
        }

        if (listener) {
            message.listener = listener;
        }

        frame.contentWindow.postMessage(JSON.stringify(message), url.origin);
    }

    /**
     *
     */
    function requestDuration() {
        if (methods.indexOf('getDuration') >= 0) {
            send('getDuration', undefined, 'la-duration');
        }
    }

    /**
     *
     * @param {*} event
     */
    function receive(event) {
        if (stopped || event.source !== frame.contentWindow || event.origin !== url.origin) {
            return;
        }

        var data = event.data;

        if (typeof data === 'string') {
            if (data.length > 16384) {
                return;
            }

            try {
                data = JSON.parse(data);
            } catch (ignore) {
                return;
            }
        }

        if (!data || typeof data !== 'object' || data.context !== 'player.js') {
            return;
        }

        if (data.event === 'getDuration') {
            if (data.listener !== 'la-duration' || !numeric(data.value)) {
                return;
            }

            duration = data.value;
        } else {
            if (known.indexOf(data.event) < 0) {
                return;
            }

            counts[data.event] = (counts[data.event] || 0) + 1;

            if (data.event === 'ready') {
                clearTimeout(timer);
                status = labels.ready;
                var value = data.value || {};
                advertised = Array.isArray(value.events)
                    ? known.filter(function(key) {
                          return value.events.indexOf(key) >= 0;
                      })
                    : [];
                // Legacy receivers may omit the event list. Probe only these known event names.
                methods = Array.isArray(value.methods) ? value.methods : [];

                var subscribe = Array.isArray(value.events) ? advertised : known;
                subscribe.forEach(function(key) {
                    if (key !== 'ready') {
                        send('addEventListener', key, 'la-' + key);
                    }
                });
                requestDuration();
            } else if (data.event === 'timeupdate') {
                var sample = data.value || {};

                if (numeric(sample.seconds)) {
                    position = sample.seconds;
                }

                if (numeric(sample.duration)) {
                    duration = sample.duration;
                }
            } else if (data.event === 'play') {
                requestDuration();
            } else if (data.event === 'error') {
                status = labels.error;
            } // Preserve useful transitions without filling the report with high-frequency samples.

            var now = Math.floor(Date.now() / 1000);

            if (data.event !== 'timeupdate' || now !== lastTimeLog) {
                record(data.event + (data.event === 'timeupdate' ? ' ' + display(position) : ''));

                if (data.event === 'timeupdate') {
                    lastTimeLog = now;
                }
            }
        }

        if (
            !counts.error &&
            counts.ready &&
            counts.play &&
            counts.pause &&
            counts.timeupdate &&
            position !== null &&
            duration > 0
        ) {
            status = labels.signals;
        }

        render();
    }

    /**
     *
     */
    function visibility() {
        record(labels.visibility + ': ' + (document.hidden ? labels.hidden : labels.visible));
        render();
    }

    window.addEventListener('message', receive);
    document.addEventListener('visibilitychange', visibility);
    var timer = setTimeout(function() {
        if (!counts.ready) {
            status = labels.timeout;
            render();
        }
    }, 20000);
    get('copy').addEventListener('click', function() {
        var body = get('report').value;

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard
                .writeText(body)
                .then(function() {
                    get('copy-status').textContent = labels.copied;
                })
                .catch(function() {
                    get('report').focus();
                    get('report').select();
                    get('copy-status').textContent = labels.copy_failed;
                });
        } else {
            get('report').focus();
            get('report').select();
            get('copy-status').textContent = labels.copy_failed;
        }
    });
    window.addEventListener(
        'pagehide',
        function() {
            stopped = true;
            clearTimeout(timer);
            window.removeEventListener('message', receive);
            document.removeEventListener('visibilitychange', visibility);
        },
        {
            once: true,
        }
    );

    render(); // Attach listeners before loading the iframe so the unsolicited ready event cannot be missed.

    frame.src = url.href;
    host.appendChild(frame);
};
