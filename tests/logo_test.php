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
 * Tests for the institution logo handling.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mulima_analytics;

use local_mulima_analytics\local\logo;

/**
 * Uploaded logos can only be stored and served as PNG or JPEG images.
 *
 * @package    local_mulima_analytics
 * @copyright  2026 Joaquim Pascoal Mulima Junior
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_mulima_analytics\local\logo
 */
final class logo_test extends \advanced_testcase {
    /**
     * Write an image with an appended HTML payload to a temporary file.
     *
     * @param string $type png or jpeg
     * @return string Path of the file.
     */
    private function polyglot(string $type): string {
        $image = imagecreatetruecolor(4, 4);
        ob_start();
        $type === 'png' ? imagepng($image) : imagejpeg($image);
        $data = ob_get_clean() . '<html><script>alert(document.domain)</script></html>';
        $path = make_request_directory() . '/logo.html';
        file_put_contents($path, $data);
        return $path;
    }

    /**
     * Appended data is dropped and the server chooses the file name.
     */
    public function test_encode_drops_appended_data_and_names_the_file(): void {
        foreach (['png' => ['image/png', 'logo.png'], 'jpeg' => ['image/jpeg', 'logo.jpg']] as $type => [$mime, $name]) {
            $path = $this->polyglot($type);
            $this->assertSame($mime, getimagesize($path)['mime']);
            $logo = logo::encode($path, $mime);
            $this->assertSame($name, $logo['filename']);
            $this->assertStringNotContainsString('<script>', $logo['content']);
            $this->assertSame($mime, getimagesizefromstring($logo['content'])['mime']);
        }
        $this->assertNull(logo::encode($this->polyglot('png'), 'text/html'));
        $text = make_request_directory() . '/logo.png';
        file_put_contents($text, '<script>alert(1)</script>');
        $this->assertNull(logo::encode($text, 'image/png'));
    }

    /**
     * The file areas never serve a stored file that is not a PNG or JPEG image.
     */
    public function test_pluginfile_refuses_other_types(): void {
        global $CFG;
        require_once($CFG->dirroot . '/local/mulima_analytics/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $context = \context_system::instance();
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'local_mulima_analytics', 'filearea' => 'logo_pdf',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'logo.html',
        ], file_get_contents($this->polyglot('png')));
        $this->assertFalse(local_mulima_analytics_pluginfile(null, null, $context, 'logo_pdf', [0, 'logo.html'], false));
    }
}
