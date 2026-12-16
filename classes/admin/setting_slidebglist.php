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

namespace theme_apoa\admin;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/theme/apoa/lib.php');

/**
 * Heading on the slider settings page listing the uploaded slide images by file name.
 *
 * Clicking a file name copies the file's full URL, ready to paste into a slide.
 *
 * @package    theme_apoa
 * @copyright  2026 Matthew Faulkner matthewfaulkner@apoaevents.com
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_slidebglist extends \admin_setting_heading {

    /**
     * Constructor.
     *
     * @param string $name unique name of the setting
     */
    public function __construct($name) {
        parent::__construct($name, get_string('slidebgslist', 'theme_apoa'), get_string('slidebgslist_desc', 'theme_apoa'));
    }

    /**
     * Shows each uploaded image's file name as a button that copies its URL.
     *
     * @param mixed $data unused
     * @param string $query search query to highlight
     * @return string HTML
     */
    public function output_html($data, $query = '') {
        global $PAGE;

        $backgrounds = theme_apoa_get_slide_backgrounds();
        if (!$backgrounds) {
            return '';
        }

        // Once loaded, Moodle's copy module handles every button with data-action="copytoclipboard" on the page.
        $PAGE->requires->js_amd_inline("require(['core/copy_to_clipboard']);");

        $items = '';
        foreach ($backgrounds as $index => $background) {
            $targetid = 'theme_apoa_slidebg_url_' . $index;
            $button = \html_writer::tag('button', s($background['filename']), [
                'type' => 'button',
                'class' => 'btn btn-link p-0 text-start',
                'title' => $background['url'],
                'data-action' => 'copytoclipboard',
                'data-clipboard-target' => '#' . $targetid,
                'data-clipboard-success-message' => get_string('slidebgscopied', 'theme_apoa', $background['filename']),
            ]);
            $url = \html_writer::empty_tag('input', ['type' => 'hidden', 'id' => $targetid, 'value' => $background['url']]);
            $items .= \html_writer::tag('li', $button . $url);
        }

        $output = \html_writer::tag('h3', highlight($query, $this->visiblename), ['class' => 'main']);
        $output .= \html_writer::div(highlight($query, $this->description), 'form-description mb-2');
        $output .= \html_writer::tag('ul', $items, ['class' => 'list-unstyled mb-4']);
        return $output;
    }
}
