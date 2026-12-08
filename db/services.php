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
 *  Defines external functions for apoa theme.
 *
 * @package     theme_apoa
 * @copyright   2025 Matthew Faulkner matthewfaulkner@apoaevents.com
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */                                       

$functions = array(

    'theme_apoa_toggle_favourite_state' => array(
        'classname' => 'theme_apoa_external',
        'methodname' => 'toggle_favourite_state',
        'classpath' => 'theme/apoa/externallib.php',
        'description' => 'toggles the favourite state of a course.',
        'type' => 'write',
        'ajax' => true,
        'services' => array(MOODLE_OFFICIAL_MOBILE_SERVICE),
    ),

    'theme_apoa_cache_closed_modal' => array(
        'classname' => 'theme_apoa_external',
        'methodname' => 'cache_closed_modal',
        'classpath' => 'theme/apoa/externallib.php',
        'description' => 'keeps modal from popping up during the session',
        'type' => 'read',
        'loginrequired' => false,
        'ajax' => true,
        'services' => array(MOODLE_OFFICIAL_MOBILE_SERVICE),
    ),
    'theme_apoa_get_jumbo_config' => array(
        'classname' => 'theme_apoa_external',
        'methodname' => 'get_jumbo_config',
        'classpath' => 'theme/apoa/externallib.php',
        'description' => 'sends jumbo config to mobile users',
        'type' => 'read',
        'ajax' => true,
        'services' => array(MOODLE_OFFICIAL_MOBILE_SERVICE),
    ),

    // Front page slider management. All need moodle/site:config.
    'theme_apoa_get_slides' => array(
        'classname' => 'theme_apoa_external',
        'methodname' => 'get_slides',
        'classpath' => 'theme/apoa/externallib.php',
        'description' => 'Returns every front page slide (hidden ones included) and the slide background images.',
        'type' => 'read',
        'capabilities' => 'moodle/site:config',
    ),
    'theme_apoa_add_slide' => array(
        'classname' => 'theme_apoa_external',
        'methodname' => 'add_slide',
        'classpath' => 'theme/apoa/externallib.php',
        'description' => 'Adds a front page slide at a given position or at the end.',
        'type' => 'write',
        'capabilities' => 'moodle/site:config',
    ),
    'theme_apoa_update_slide' => array(
        'classname' => 'theme_apoa_external',
        'methodname' => 'update_slide',
        'classpath' => 'theme/apoa/externallib.php',
        'description' => 'Updates the content, link or hidden state of a front page slide.',
        'type' => 'write',
        'capabilities' => 'moodle/site:config',
    ),
    'theme_apoa_delete_slide' => array(
        'classname' => 'theme_apoa_external',
        'methodname' => 'delete_slide',
        'classpath' => 'theme/apoa/externallib.php',
        'description' => 'Deletes a front page slide.',
        'type' => 'write',
        'capabilities' => 'moodle/site:config',
    ),
    'theme_apoa_reorder_slides' => array(
        'classname' => 'theme_apoa_external',
        'methodname' => 'reorder_slides',
        'classpath' => 'theme/apoa/externallib.php',
        'description' => 'Puts the front page slides in a new display order.',
        'type' => 'write',
        'capabilities' => 'moodle/site:config',
    ),
    'theme_apoa_upload_slide_background' => array(
        'classname' => 'theme_apoa_external',
        'methodname' => 'upload_slide_background',
        'classpath' => 'theme/apoa/externallib.php',
        'description' => 'Copies uploaded images from a draft area into the slide backgrounds area.',
        'type' => 'write',
        'capabilities' => 'moodle/site:config',
    ),
);