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
 * Measures foreground playback time of a Streamable video embedded in a Page activity.
 *
 * @module     local_mulima_analytics/playback
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as Repository from 'local_mulima_analytics/playback_repository';
export const init = function(config) {
    if (document.documentElement.dataset.laPlayback) {
        return;
    }
    document.documentElement.dataset.laPlayback = '1';
    var labels = config.labels || {},
        frame,
        connected = false,
        playing = null,
        last = null,
        stamp = 0,
        seconds = 0,
        saved = 0,
        inflight = false;
    var status = document.createElement('div');
    status.id = 'la-playback-status';
    status.setAttribute('role', 'status');
    var host = document.querySelector('[role="main"]') || document.body;
    host.appendChild(status);

    /**
     *
     * @param {*} key
     * @param {*} extra
     */
    function show(key, extra) {
        status.textContent = (labels[key] || key) + (extra ? ' ' + extra : '');
        status.dataset.state = key;
    }

    if (config.blocked) {
        show('blocked');
        return;
    }

    show('waiting');
    var token = Array.from(crypto.getRandomValues(new Uint8Array(16)))
        .map(function(n) {
            return n.toString(16).padStart(2, '0');
        })
        .join('');

    /**
     *
     * @param {string} method
     * @param {*} value
     * @param {Function} listener
     */
    function send(method, value, listener) {
        if (frame) {
            frame.contentWindow.postMessage(
                JSON.stringify({
                    context: 'player.js',
                    version: '0.0.11',
                    method: method,
                    value: value,
                    listener: listener || 'la-track-' + value,
                }),

                'https://streamable.com'
            );
        }
    }

    /**
     *
     */
    function subscribe() {
        if (connected) {
            return;
        }
        connected = true; // Never subscribe to ready from its own handler: receivers replay ready immediately.

        ['play', 'pause', 'timeupdate', 'seeked', 'ended', 'error'].forEach(function(e) {
            send('addEventListener', e);
        });
        send('getPaused', undefined, 'la-paused');
        show('idle');
    }

    /**
     *
     */
    function locate() {
        var matches = Array.from(document.querySelectorAll('iframe')).filter(function(f) {
            try {
                var u = new URL(f.src, location.href);
                return (
                    u.origin === 'https://streamable.com' &&
                    /^\/(e|o)\/[a-zA-Z0-9]+$/.test(u.pathname) &&
                    u.pathname.split('/').pop() === config.videoid
                );
            } catch (ignore) {
                return false;
            }
        });
        if (matches.length !== 1) {
            return;
        }

        if (frame !== matches[0]) {
            frame = matches[0];
            connected = false;
            playing = null;
            last = null;
            frame.addEventListener('load', function() {
                connected = false;
                playing = null;
                last = null;
                send('addEventListener', 'ready');
            });
        }

        if (!connected) {
            send('addEventListener', 'ready');
        }
    }

    /**
     *
     * @param {boolean} final
     */
    function flush(final) {
        var value = Math.floor(seconds);
        if (value <= saved || value <= 0 || (inflight && !final)) {
            return;
        }
        inflight = true;
        Repository.record(
            {
                cmid: config.cmid,
                videoid: config.videoid,
                token: token,
                seconds: value,
            },

            final === true
        )
            .then(function(r) {
                if (!r.ok || typeof r.seconds !== 'number') {
                    throw new Error(r.errorcode || 'Invalid response');
                }
                saved = Math.max(saved, r.seconds);
                show('saved', saved + ' s');
            })
            .catch(function(e) {
                show('error', e.message);
            })
            .finally(function() {
                inflight = false;
            });
    }

    window.addEventListener('message', function(e) {
        if (!frame || e.source !== frame.contentWindow || e.origin !== 'https://streamable.com') {
            return;
        }
        var d = e.data;

        if (typeof d === 'string') {
            if (d.length > 16384) {
                return;
            }

            try {
                d = JSON.parse(d);
            } catch (ignore) {
                return;
            }
        }

        if (!d || d.context !== 'player.js') {
            return;
        }

        if (d.event === 'ready') {
            subscribe();
            return;
        }

        if (!connected) {
            return;
        }

        if (d.event === 'getPaused' && d.listener === 'la-paused' && typeof d.value === 'boolean') {
            playing = !d.value;
            return;
        }

        if (d.event === 'play') {
            playing = true;
            last = null;
            return;
        }

        if (['pause', 'ended', 'error', 'seeked'].indexOf(d.event) >= 0) {
            if (d.event !== 'seeked') {
                playing = false;
            }
            last = null;
            flush();
            return;
        }

        if (d.event !== 'timeupdate') {
            return;
        }
        var position = d.value && d.value.seconds,
            now = performance.now();
        if (typeof position !== 'number' || !Number.isFinite(position) || position < 0) {
            return;
        }

        if (playing !== false && !document.hidden && last !== null) {
            var elapsed = (now - stamp) / 1000,
                delta = position - last;

            if (elapsed > 0 && elapsed <= 3 && delta > 0 && delta <= elapsed * 4 + 0.25) {
                seconds += Math.min(elapsed, delta);
                if (status.dataset.state !== 'error') {
                    show('playing', Math.floor(seconds) + ' s (' + (labels.saved || 'saved') + ': ' + saved + ' s)');
                }
            }
        }

        last = position;
        stamp = now;
    });
    document.addEventListener('visibilitychange', function() {
        last = null;
        flush();
    });
    window.addEventListener('pagehide', function() {
        flush(true);
    });
    locate();
    setInterval(function() {
        locate();
        if (!frame) {
            show('missing');
        }
    }, 2000);
    setInterval(flush, 10000);
};
