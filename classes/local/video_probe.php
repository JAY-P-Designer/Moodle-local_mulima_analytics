<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Read-only validation for the Streamable compatibility pilot.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Validation of Streamable embeds in Page activities.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class video_probe {
    /**
     * Accept a positive course-module ID or a Page URL on this Moodle only.
     */
    public static function page_id(string $input, string $wwwroot): int {
        $input = trim($input);
        if (preg_match('/^[1-9][0-9]{0,9}$/D', $input)) {
            return (int)$input;
        }
        $parts = parse_url($input);
        $root = parse_url(rtrim($wwwroot, '/'));
        if (
            !$parts || !$root || isset($parts['user']) || isset($parts['pass']) ||
                isset($parts['fragment']) || ($parts['scheme'] ?? '') !== ($root['scheme'] ?? '') ||
                strtolower($parts['host'] ?? '') !== strtolower($root['host'] ?? '') ||
                ($parts['port'] ?? null) !== ($root['port'] ?? null) ||
                ($parts['path'] ?? '') !== ($root['path'] ?? '') . '/mod/page/view.php'
        ) {
            return 0;
        }
        parse_str($parts['query'] ?? '', $query);
        $id = $query['id'] ?? '';
        return is_string($id) && preg_match('/^[1-9][0-9]{0,9}$/D', $id) ? (int)$id : 0;
    }

    /**
     * Extract exactly one supported iframe. Never fetch remote URLs on the server.
     */
    public static function iframes(string $html): array {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $videos = [];
        if ($loaded) {
            foreach ($dom->getElementsByTagName('iframe') as $iframe) {
                $src = trim($iframe->getAttribute('src'));
                if (strpos($src, '//') === 0) {
                    $src = 'https:' . $src;
                }
                $url = parse_url($src);
                if (
                    !$url || ($url['scheme'] ?? '') !== 'https' ||
                        ($url['host'] ?? '') !== 'streamable.com' || isset($url['port']) ||
                        isset($url['user']) || isset($url['pass']) || isset($url['fragment']) ||
                        !preg_match('~^/(e|o)/([a-zA-Z0-9]+)$~D', $url['path'] ?? '', $match)
                ) {
                    continue;
                }
                parse_str($url['query'] ?? '', $query);
                // Only this diagnostic copy is changed; the Moodle Page stays untouched.
                $query['autoplay'] = '0';
                $videos[] = ['id' => $match[2],
                    'src' => 'https://streamable.com' . $url['path'] . '?' . http_build_query($query)];
            }
        }
        return $videos;
    }

    /**
     * Require one video for a diagnostic launched from a Page.
     */
    public static function iframe(string $html): array {
        $videos = self::iframes($html);
        if (count($videos) !== 1) {
            throw new \moodle_exception(
                count($videos) ? 'video_probe_multiple' : 'video_probe_missing',
                'local_mulima_analytics'
            );
        }
        return $videos[0];
    }
}
