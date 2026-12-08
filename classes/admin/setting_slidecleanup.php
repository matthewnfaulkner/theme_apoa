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

/**
 * Hidden admin setting that tidies up the main page slides after the slider page is saved.
 *
 * Moodle writes settings in page order, so this must be the last setting added to the
 * slider page. By then every slide's content, link, position, hidden and delete flag has been saved.
 * It removes slides flagged for deletion and renumbers the rest 1..n in display order,
 * so slide numbers, positions and headings all match.
 *
 * @package    theme_apoa
 * @copyright  2026 Matthew Faulkner matthewfaulkner@apoaevents.com
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_slidecleanup extends \admin_setting {

    /**
     * Constructor.
     *
     * @param string $name unique name of the setting
     */
    public function __construct($name) {
        $this->nosave = false;
        parent::__construct($name, '', '', '');
    }

    /**
     * Nothing is stored for this setting.
     *
     * @return bool always true so the setting never shows as unset
     */
    public function get_setting() {
        return true;
    }

    /**
     * Nothing to upgrade.
     *
     * @return bool always true
     */
    public function get_defaultsetting() {
        return true;
    }

    /**
     * Removes deleted slides and renumbers the remaining slides in display order.
     *
     * @param mixed $data unused
     * @return string empty string, no errors
     */
    public function write_setting($data) {
        $component = 'theme_apoa';

        $kept = [];
        foreach (theme_apoa_get_slide_order() as $x) {
            if (get_config($component, 'slidedelete' . $x)) {
                continue;
            }
            $kept[] = [
                'content' => (string) get_config($component, 'slide' . $x),
                'link' => (string) get_config($component, 'slidelink' . $x),
                'hidden' => (int) get_config($component, 'slidehidden' . $x),
            ];
        }

        theme_apoa_save_slides($kept);

        return '';
    }

    /**
     * Outputs only a hidden field so Moodle includes this setting when the page is saved.
     *
     * @param mixed $data unused
     * @param string $query unused
     * @return string hidden input HTML
     */
    public function output_html($data, $query = '') {
        return \html_writer::empty_tag('input', [
            'type' => 'hidden',
            'name' => $this->get_full_name(),
            'value' => 1,
        ]);
    }
}
