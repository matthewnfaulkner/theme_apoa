<?php

// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * External theme_apoa API
 *
 * @package    theme_apoa
 * @copyright  2025 Matthew Faulkner matthewfaulkner@apoaevents.com
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

require_once("$CFG->libdir/externallib.php");
require_once('lib.php');

use theme_apoa\external\exporters\favourite as favourite_exporter;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_warnings;

/**
 * Theme class for external api methods.
 *
 * @package    theme_apoa
 * @copyright  2025 Matthew Faulkner
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class theme_apoa_external extends external_api {
    
    /**
     * Defines the parameters for the toggle_favourite_state method
     *
     * @return external_function_parameters
     */
    public static function toggle_favourite_state_parameters() {
        return new external_function_parameters(
            [
                'courseid' => new external_value(PARAM_INT, 'The discussion to subscribe or unsubscribe'),
                'targetstate' => new external_value(PARAM_BOOL, 'The target state')
            ]
        );
    }

   /**
     * Toggle the favouriting value for the discussion provided
     *
     * @param int $discussionid The discussion we need to favourite
     * @param bool $targetstate The state of the favourite value
     * @return array The exported discussion
     */
    public static function toggle_favourite_state(int $courseid, bool $targetstate) {
        global $PAGE, $USER;

        $params = self::validate_parameters(self::toggle_favourite_state_parameters(), [
            'courseid' => $courseid,
            'targetstate' => $targetstate
        ]);

        $usercontext = context_user::instance($USER->id);

        $coursecontext = context_course::instance($courseid);
        self::validate_context($coursecontext);
        $PAGE->set_context($coursecontext);

        $ufservice = \core_favourites\service_factory::get_service_for_user_context($usercontext);
        $isfavourited = $ufservice->favourite_exists('core_course', 'courses', $courseid, $coursecontext);

        $favouritefunction = $targetstate ? 'create_favourite' : 'delete_favourite';
        if ($isfavourited != (bool) $params['targetstate']) {
            $ufservice->{$favouritefunction}('core_course', 'courses', $courseid, $coursecontext);
        }
        $data = (object) [
            'id' => $courseid,
            'username' => 'batman',
            'description' => 'Hello __world__!',
            'descriptionformat' => FORMAT_MARKDOWN,
            'favourited' => !$isfavourited,
            'courseid' => $courseid
        ];
        $related = ['context' => $coursecontext];
        
        $exporter = new favourite_exporter($data, $related);
        
        return $exporter->export($PAGE->get_renderer('core', 'course'));
    }

    /**
     * Defines the parameters for the cache_closed method
     *
     * @return external_function_parameters
     */
    public static function cache_closed_modal_parameters() {
        return new external_function_parameters(
            [
                'closemodal' => new external_value(PARAM_BOOL, 'The target state')
            ]
        );
    }
    /**
     * Toggle the favouriting value for the discussion provided
     *
     * @param int $closemodal The discussion we need to favourite
     * @return array result of close
     */
    public static function cache_closed_modal($closemodal) {    

        global $SESSION;

        $params = self::validate_parameters(self::cache_closed_modal_parameters(), [
            'closemodal' => $closemodal
        ]);

        $SESSION->mainmodalclosed = true;
        
        return array('success' => true);
        
        
    }

    /**
     * Returns description of method result value
     *
     * @return external_description
     * @since Moodle 3.0
     */
    public static function cache_closed_modal_returns() {
        return new external_single_structure(array(
            'success' => new external_value(PARAM_BOOL, 'success')
            )
        );
    }

   /**
     * Defines the parameters for the get_jumbo_config method
     *
     * @return external_function_parameters
     */
    public static function get_jumbo_config_parameters() {
        return new external_function_parameters(array());
    }

    /**
     * Get configuration of jumbo for mobile
     *
     * @return array The exported jumbo
     */
    public static function get_jumbo_config() {    

        global $DB, $USER, $CFG;

        require_once($CFG->dirroot . '/theme/apoa/lib.php');
        
        $component = 'theme_apoa';
        $result = [];
        if($courseid = get_config($component, 'jumboid')){
            $course = get_course($courseid);
            $startdate = $course->startdate;
            
        }
        if($announcementsid = get_config($component, 'jumboannouncementsid')){
            if($cm = get_coursemodule_from_id('forum', $announcementsid)){
                if($forum = $DB->get_record('forum', array('id' => $cm->instance))){
                    $course = get_course($cm->course);
                    $modcontext = \context_module::instance($cm->id);
                    $entityfactory = \mod_forum\local\container::get_entity_factory();
                    $forumentity = $entityfactory->get_forum_from_stdclass($forum, $modcontext, $cm, $course);
                    $discussionsummaries = mod_forum_get_discussion_summaries($forumentity, $USER, null, 0, 0, 1);
                    $firstdiscussionsummary = reset($discussionsummaries);
                    if($firstdiscussionsummary){
                        $firstdiscussion = $firstdiscussionsummary->get_discussion();
                        $firstposttext = $firstdiscussion->get_name();
                        $announcementlink = new moodle_url('/mod/forum/discuss.php', array('d' => $firstdiscussion->get_id()));
                    }
                   
                }
            }
        }

        $slides = theme_apoa_get_slides();

        $result['config'] = [
            'slides' => $slides,
            'jumbostartdate' => $startdate,
            'jumboannouncement' => $firstposttext,
            'announcementlink' => $announcementlink? $announcementlink->out(): "",
            'announcementid' => $announcementsid,
        ];

        $result['warnings'] = array();
        return $result;
        
        
    }

    /**
     * Returns description of method result value
     *
     * @return external_description
     * @since Moodle 3.0
     */
    public static function get_jumbo_config_returns() {
        return new external_single_structure(array(
            'config' => new external_single_structure(array(
                'slides' => new external_multiple_structure(
                    new external_single_structure(array(
                        'index' => new external_value(PARAM_INT, 'Slide position, starting at 1'),
                        'slidecontent' => new external_value(PARAM_RAW, 'Raw HTML content of the slide'),
                        'slidelink' => new external_value(PARAM_URL, 'URL the slide links to', VALUE_OPTIONAL),
                    )),
                    'List of jumbo slider slides'
                ),
                'jumbostartdate' => new external_value(PARAM_INT, 'Start date of Jumbo', VALUE_OPTIONAL),
                'jumboannouncement' => new external_value(PARAM_TEXT, 'first announcment text', VALUE_OPTIONAL),
                'announcementlink' => new external_value(PARAM_URL, 'URL announcmentes forum'),
                'announcementid' => new external_value(PARAM_INT, 'id of announcements', VALUE_OPTIONAL),
            )),
            'warnings' => new external_warnings(),
            )
        );
    }

    /**
     * Checks the caller may change the slider: system context and moodle/site:config.
     */
    protected static function require_slider_admin() {
        global $CFG;
        require_once($CFG->dirroot . '/theme/apoa/lib.php');

        $context = context_system::instance();
        self::validate_context($context);
        require_capability('moodle/site:config', $context);
    }

    /**
     * Returns the slider state in the shape every slider function returns.
     *
     * @return array slides and backgrounds
     */
    protected static function slider_state() {
        $slides = [];
        foreach (theme_apoa_read_all_slides() as $index => $slide) {
            $slides[] = [
                'position' => $index + 1,
                'content' => $slide['content'],
                'link' => $slide['link'],
                'hidden' => (bool) $slide['hidden'],
            ];
        }

        return [
            'slides' => $slides,
            'backgrounds' => theme_apoa_get_slide_backgrounds(),
        ];
    }

    /**
     * Throws an exception unless $position names an existing slide.
     *
     * @param int $position slide position, starting at 1
     * @param int $count number of slides
     */
    protected static function check_slide_position(int $position, int $count) {
        if ($position < 1 || $position > $count) {
            throw new invalid_parameter_exception("Slide position {$position} does not exist; there are {$count} slides.");
        }
    }

    /**
     * Description of the slider state every slider function returns.
     *
     * @return external_single_structure
     */
    protected static function slider_state_returns() {
        return new external_single_structure([
            'slides' => new external_multiple_structure(
                new external_single_structure([
                    'position' => new external_value(PARAM_INT, 'Slide position in display order, starting at 1'),
                    'content' => new external_value(PARAM_RAW, 'HTML content of the slide'),
                    'link' => new external_value(PARAM_RAW, 'URL the slide links to, empty for none'),
                    'hidden' => new external_value(PARAM_BOOL, 'Whether the slide is hidden from the main page'),
                ]),
                'All slides, hidden ones included, in display order'
            ),
            'backgrounds' => new external_multiple_structure(
                new external_single_structure([
                    'filename' => new external_value(PARAM_FILE, 'File name'),
                    'url' => new external_value(PARAM_URL, 'URL to use in slide content'),
                ]),
                'Images in the slide backgrounds area'
            ),
        ]);
    }

    /**
     * Parameters for get_slides.
     *
     * @return external_function_parameters
     */
    public static function get_slides_parameters() {
        return new external_function_parameters([
            'includehidden' => new external_value(PARAM_BOOL, 'Include hidden slides', VALUE_DEFAULT, true),
        ]);
    }

    /**
     * Returns the main page slides and the slide background images.
     *
     * @param bool $includehidden whether to include hidden slides
     * @return array slider state
     */
    public static function get_slides($includehidden = true) {
        $params = self::validate_parameters(self::get_slides_parameters(), ['includehidden' => $includehidden]);
        self::require_slider_admin();

        $state = self::slider_state();
        if (!$params['includehidden']) {
            // Positions stay as in the full list, so they can still be passed to update_slide and reorder_slides.
            $state['slides'] = array_values(array_filter($state['slides'], fn($slide) => !$slide['hidden']));
        }
        return $state;
    }

    /**
     * Return description for get_slides.
     *
     * @return external_single_structure
     */
    public static function get_slides_returns() {
        return self::slider_state_returns();
    }

    /**
     * Parameters for add_slide.
     *
     * @return external_function_parameters
     */
    public static function add_slide_parameters() {
        return new external_function_parameters([
            'content' => new external_value(PARAM_RAW, 'HTML content of the slide'),
            'link' => new external_value(PARAM_URL, 'URL the slide links to', VALUE_DEFAULT, ''),
            'hidden' => new external_value(PARAM_BOOL, 'Hide the slide from the main page', VALUE_DEFAULT, false),
            'position' => new external_value(PARAM_INT, 'Position to insert at, starting at 1; 0 adds it at the end',
                VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Adds a slide to the main page slider.
     *
     * @param string $content HTML content
     * @param string $link URL the slide links to
     * @param bool $hidden whether the slide is hidden
     * @param int $position position to insert at, 0 for the end
     * @return array slider state
     */
    public static function add_slide($content, $link = '', $hidden = false, $position = 0) {
        $params = self::validate_parameters(self::add_slide_parameters(), [
            'content' => $content,
            'link' => $link,
            'hidden' => $hidden,
            'position' => $position,
        ]);
        self::require_slider_admin();

        $slides = theme_apoa_read_all_slides();
        $count = count($slides);
        if ($count >= THEME_APOA_MAX_SLIDES) {
            throw new invalid_parameter_exception('The slider already has the maximum of ' . THEME_APOA_MAX_SLIDES . ' slides.');
        }

        $position = $params['position'] ?: $count + 1;
        if ($position < 1 || $position > $count + 1) {
            throw new invalid_parameter_exception("Position {$position} is out of range; use 1 to " . ($count + 1) . '.');
        }

        $newslide = [
            'content' => $params['content'],
            'link' => $params['link'],
            'hidden' => (int) $params['hidden'],
        ];
        array_splice($slides, $position - 1, 0, [$newslide]);
        theme_apoa_save_slides($slides);

        return self::slider_state();
    }

    /**
     * Return description for add_slide.
     *
     * @return external_single_structure
     */
    public static function add_slide_returns() {
        return self::slider_state_returns();
    }

    /**
     * Parameters for update_slide.
     *
     * @return external_function_parameters
     */
    public static function update_slide_parameters() {
        return new external_function_parameters([
            'position' => new external_value(PARAM_INT, 'Position of the slide to update, starting at 1'),
            'content' => new external_value(PARAM_RAW, 'New HTML content; leave out to keep it', VALUE_DEFAULT, null),
            'link' => new external_value(PARAM_URL, 'New link, empty string for none; leave out to keep it',
                VALUE_DEFAULT, null),
            'hidden' => new external_value(PARAM_BOOL, 'New hidden state; leave out to keep it', VALUE_DEFAULT, null),
        ]);
    }

    /**
     * Updates the content, link or hidden state of one slide.
     *
     * @param int $position slide position
     * @param string|null $content new content or null to keep
     * @param string|null $link new link or null to keep
     * @param bool|null $hidden new hidden state or null to keep
     * @return array slider state
     */
    public static function update_slide($position, $content = null, $link = null, $hidden = null) {
        $params = self::validate_parameters(self::update_slide_parameters(), [
            'position' => $position,
            'content' => $content,
            'link' => $link,
            'hidden' => $hidden,
        ]);
        self::require_slider_admin();

        $slides = theme_apoa_read_all_slides();
        self::check_slide_position($params['position'], count($slides));

        $index = $params['position'] - 1;
        if ($params['content'] !== null) {
            $slides[$index]['content'] = $params['content'];
        }
        if ($params['link'] !== null) {
            $slides[$index]['link'] = $params['link'];
        }
        if ($params['hidden'] !== null) {
            $slides[$index]['hidden'] = (int) $params['hidden'];
        }
        theme_apoa_save_slides($slides);

        return self::slider_state();
    }

    /**
     * Return description for update_slide.
     *
     * @return external_single_structure
     */
    public static function update_slide_returns() {
        return self::slider_state_returns();
    }

    /**
     * Parameters for delete_slide.
     *
     * @return external_function_parameters
     */
    public static function delete_slide_parameters() {
        return new external_function_parameters([
            'position' => new external_value(PARAM_INT, 'Position of the slide to delete, starting at 1'),
        ]);
    }

    /**
     * Deletes one slide. The slides after it move up one position.
     *
     * @param int $position slide position
     * @return array slider state
     */
    public static function delete_slide($position) {
        $params = self::validate_parameters(self::delete_slide_parameters(), ['position' => $position]);
        self::require_slider_admin();

        $slides = theme_apoa_read_all_slides();
        self::check_slide_position($params['position'], count($slides));

        array_splice($slides, $params['position'] - 1, 1);
        theme_apoa_save_slides($slides);

        return self::slider_state();
    }

    /**
     * Return description for delete_slide.
     *
     * @return external_single_structure
     */
    public static function delete_slide_returns() {
        return self::slider_state_returns();
    }

    /**
     * Parameters for reorder_slides.
     *
     * @return external_function_parameters
     */
    public static function reorder_slides_parameters() {
        return new external_function_parameters([
            'order' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Current position of a slide'),
                'Every current slide position, listed in the new display order. [3, 1, 2] moves slide 3 to the front.'
            ),
        ]);
    }

    /**
     * Puts the slides in a new display order.
     *
     * @param int[] $order current positions in the new order
     * @return array slider state
     */
    public static function reorder_slides($order) {
        $params = self::validate_parameters(self::reorder_slides_parameters(), ['order' => $order]);
        self::require_slider_admin();

        $slides = theme_apoa_read_all_slides();
        $count = count($slides);

        $sorted = $params['order'];
        sort($sorted);
        if ($sorted !== range(1, $count)) {
            throw new invalid_parameter_exception("order must list each position from 1 to {$count} exactly once.");
        }

        $reordered = [];
        foreach ($params['order'] as $oldposition) {
            $reordered[] = $slides[$oldposition - 1];
        }
        theme_apoa_save_slides($reordered);

        return self::slider_state();
    }

    /**
     * Return description for reorder_slides.
     *
     * @return external_single_structure
     */
    public static function reorder_slides_returns() {
        return self::slider_state_returns();
    }

    /**
     * Parameters for upload_slide_background.
     *
     * @return external_function_parameters
     */
    public static function upload_slide_background_parameters() {
        return new external_function_parameters([
            'draftitemid' => new external_value(PARAM_INT,
                'Draft area item id holding the uploaded image(s), from webservice/upload.php or core_files_upload'),
        ]);
    }

    /**
     * Copies the images in the caller's draft area into the slide backgrounds area.
     *
     * A file with the same name as an existing background replaces it.
     *
     * @param int $draftitemid draft area item id
     * @return array slider state
     */
    public static function upload_slide_background($draftitemid) {
        global $USER;

        $params = self::validate_parameters(self::upload_slide_background_parameters(), ['draftitemid' => $draftitemid]);
        self::require_slider_admin();

        $fs = get_file_storage();
        $usercontext = context_user::instance($USER->id);
        $draftfiles = $fs->get_area_files($usercontext->id, 'user', 'draft', $params['draftitemid'], 'filename', false);
        if (!$draftfiles) {
            throw new invalid_parameter_exception("Draft area {$params['draftitemid']} has no files.");
        }

        $allowed = ['jpg', 'jpeg', 'png'];
        $existing = array_column(theme_apoa_get_slide_backgrounds(), 'filename');
        $newnames = [];
        foreach ($draftfiles as $file) {
            $extension = strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION));
            if (!in_array($extension, $allowed) || !$file->is_valid_image()) {
                throw new invalid_parameter_exception($file->get_filename() . ' is not a .jpg, .jpeg or .png image.');
            }
            if (!in_array($file->get_filename(), $existing)) {
                $newnames[$file->get_filename()] = true;
            }
        }
        if (count($existing) + count($newnames) > THEME_APOA_MAX_SLIDE_BGS) {
            throw new invalid_parameter_exception('Slide backgrounds are limited to ' . THEME_APOA_MAX_SLIDE_BGS .
                ' images; there are already ' . count($existing) . '.');
        }

        $syscontext = context_system::instance();
        foreach ($draftfiles as $file) {
            if ($old = $fs->get_file($syscontext->id, 'theme_apoa', 'slidebgs', 0, '/', $file->get_filename())) {
                $old->delete();
            }
            $fs->create_file_from_storedfile([
                'contextid' => $syscontext->id,
                'component' => 'theme_apoa',
                'filearea' => 'slidebgs',
                'itemid' => 0,
                'filepath' => '/',
            ], $file);
        }

        // The settings page file manager stores the first file's path; keep it set like a save there would.
        if (!get_config('theme_apoa', 'slidebgs')) {
            $first = reset($draftfiles);
            set_config('slidebgs', '/' . $first->get_filename(), 'theme_apoa');
        }

        theme_reset_all_caches();

        return self::slider_state();
    }

    /**
     * Return description for upload_slide_background.
     *
     * @return external_single_structure
     */
    public static function upload_slide_background_returns() {
        return self::slider_state_returns();
    }

}

