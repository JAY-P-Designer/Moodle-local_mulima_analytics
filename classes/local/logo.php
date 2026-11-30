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
 * Institution logo handling.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics\local;

/**
 * Validates and re-encodes uploaded institution logos.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class logo {
    /** @var string[] MIME types that may be stored and served. */
    public const MIMETYPES = ['image/png', 'image/jpeg'];

    /**
     * Re-encode an uploaded PNG or JPEG image.
     *
     * The image is decoded and written again with GD, which drops anything that is not image data,
     * and gets a file name chosen by the server that matches its type.
     *
     * @param string $path Path of the uploaded file.
     * @param string $mimetype MIME type detected from the image content.
     * @return array|null ['filename' => logo.png|logo.jpg, 'content' => image bytes], or null if invalid.
     */
    public static function encode(string $path, string $mimetype): ?array {
        if (!in_array($mimetype, self::MIMETYPES, true) || !function_exists('imagecreatefromstring')) {
            return null;
        }
        $data = file_get_contents($path);
        $image = $data === false ? false : @imagecreatefromstring($data);
        if (!$image) {
            return null;
        }
        ob_start();
        if ($mimetype === 'image/png') {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $ok = imagepng($image, null, 9);
            $filename = 'logo.png';
        } else {
            $ok = imagejpeg($image, null, 92);
            $filename = 'logo.jpg';
        }
        $content = ob_get_clean();
        imagedestroy($image);
        if (!$ok || $content === '' || $content === false) {
            return null;
        }
        return ['filename' => $filename, 'content' => $content];
    }
}
