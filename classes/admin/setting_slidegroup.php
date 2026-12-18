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
 * Opens or closes a collapsible block around one slide's fields on the slider settings page.
 *
 * Moodle builds a settings page by joining each setting's HTML in order, so a start setting
 * added before a slide's fields and an end setting added after them wrap those fields in a
 * <details> element. Nothing is saved. Both are left out of admin search results, where they
 * would show up without their partner and break the page.
 *
 * @package    theme_apoa
 * @copyright  2026 Matthew Faulkner matthewfaulkner@apoaevents.com
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_slidegroup extends \admin_setting_heading {

    /** @var bool true to open the block, false to close it */
    protected $start;

    /** @var string text shown after the slide name in the summary */
    protected $preview;

    /** @var \admin_setting[] the slide's fields, to open the block when one of them has an error */
    protected $fields;

    /**
     * Constructor.
     *
     * @param string $name unique name of the setting
     * @param bool $start true to open the block, false to close it
     * @param string $title slide name shown in the summary (start only)
     * @param string $preview short plain text of the slide's content (start only)
     * @param \admin_setting[] $fields the slide's fields (start only)
     */
    public function __construct($name, $start, $title = '', $preview = '', array $fields = []) {
        parent::__construct($name, $title, '');
        $this->start = $start;
        $this->preview = $preview;
        $this->fields = $fields;
    }

    /**
     * Never matches a search, so start and end are never shown apart.
     *
     * @param string $query search query
     * @return bool always false
     */
    public function is_related($query) {
        return false;
    }

    /**
     * Outputs the opening <details> and <summary>, or the closing </details>.
     *
     * The block starts open when one of the slide's fields failed validation, so the error is seen.
     *
     * @param mixed $data unused
     * @param string $query unused
     * @return string HTML
     */
    public function output_html($data, $query = '') {
        if (!$this->start) {
            return '</div></details>';
        }

        $errors = admin_get_root()->errors;
        $attributes = ['class' => 'theme-apoa-slidegroup border rounded mb-3'];
        foreach ($this->fields as $field) {
            if (array_key_exists($field->get_full_name(), $errors)) {
                $attributes['open'] = 'open';
                break;
            }
        }

        $summary = \html_writer::span(s($this->visiblename), 'h5 mb-0');
        if ($this->preview !== '') {
            $summary .= \html_writer::span(s($this->preview), 'text-muted ms-2');
        }

        return \html_writer::start_tag('details', $attributes) .
            \html_writer::tag('summary', $summary, ['class' => 'p-3']) .
            \html_writer::start_div('px-3 pb-2');
    }
}
