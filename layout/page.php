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
 * A drawer page layout for apoa theme
 *
 * @package   theme_apoa
 * @copyright 2025 Matthew Faulkner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\notification;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/behat/lib.php');
require_once($CFG->dirroot . '/course/lib.php');

// Add block button in editing mode.
$addblockbutton = $OUTPUT->addblockbutton();
$PAGE->set_include_region_main_settings_in_header_actions(true);


if (isloggedin()) {
    $courseindexopen = (get_user_preferences('drawer-open-index', true) == true);
    $blockdraweropen = (get_user_preferences('drawer-open-block') == true);
    $courseindexopen = false;
    $blockdraweropen = false;
}

if (defined('BEHAT_SITE_RUNNING')) {
    $blockdraweropen = true;
}

$extraclasses = ['uses-drawers'];
if ($courseindexopen) {
    $extraclasses[] = 'drawer-open-index';
}

$blockshtml = $OUTPUT->blocks('side-pre');

$isdashboard = $PAGE->pagelayout == 'mydashboard';
$blockshtmlcontent = $OUTPUT->blocks('content');

$hasblocks = (strpos($blockshtml, 'data-block=') !== false || !empty($addblockbutton));
if (!$hasblocks) {
    $blockdraweropen = false;
}


$bodyattributes = $OUTPUT->body_attributes($extraclasses);
$forceblockdraweropen = $OUTPUT->firstview_fakeblocks();


$courseindex = '';
$coursenavigation = '';

$secondarynavigation = false;
$overflow = '';
if (is_siteadmin($USER->id)) {
    if ($PAGE->has_secondary_navigation()) {
        $tablistnav = $PAGE->has_tablist_secondary_navigation();
        $moremenu = new \theme_apoa\navigation\output\more_menu($PAGE->secondarynav, 'nav-tabs', true, $tablistnav);
        if($secondarynavigation = $moremenu->export_for_template($OUTPUT)) {
            $coursenavigation .= $OUTPUT->render_from_template('theme_apoa/flat_navigation', $secondarynavigation);
        }
        $overflowdata =null;
        if (!is_null($overflowdata)) {
            $selectmenu = new \core\output\select_menu(
                'tertiarynavigation',
                $overflowdata->urls,
                $overflowdata->selected,
            );
            $selectmenu->set_label($overflowdata->label, $overflowdata->labelattributes);
            $overflow = $selectmenu->export_for_template($OUTPUT);
        }
    }
}else{
    if ($PAGE->has_secondary_navigation()) {
        $tablistnav = $PAGE->has_tablist_secondary_navigation();
        $moremenu = new \theme_apoa\navigation\output\more_menu($PAGE->secondarynav, 'nav-tabs', true, $tablistnav);
        if($secondarynavigation = $moremenu->export_for_template($OUTPUT)) {
            $coursenavigation .= $OUTPUT->render_from_template('theme_apoa/flat_navigation', $secondarynavigation);
        }
        $overflowdata=null;
        if (!is_null($overflowdata)) {
            $selectmenu = new \core\output\select_menu(
                'tertiarynavigation',
                $overflowdata->urls,
                $overflowdata->selected,
            );
            $selectmenu->set_label($overflowdata->label, $overflowdata->labelattributes);
            $overflow = $selectmenu->export_for_template($OUTPUT);
        }
    }

}


$courseindex = core_course_drawer();
if (!$courseindex && !$coursenavigation) {
    $courseindexopen = false;   
}

if($coursenavigation){
    $indexoffset = "indexoffset-" . count($secondarynavigation['flatnavigation']) * 30;
}

$needdrawer = $coursenavigation || $courseindex;


$PAGE->requires->js_call_amd('mod_lightboxgallery/lightbox', 'init');
 
$primary = new \theme_apoa\navigation\output\primary($PAGE);

$renderer = $PAGE->get_renderer('core');
$primarymenu = $primary->export_for_template($renderer);


if ($COURSE->format == 'apoapage') {
    // These class names don't match their files, so the autoloader can't find them.
    require_once(__DIR__ . '/../classes/output/core/tag.php');
    require_once(__DIR__ . '/../classes/output/core/lists/pagelist.php');
    $sidebar = new \theme_apoa\output\core\lists\theme_apoa_pagelist($COURSE);
    $sidebaroutput = $sidebar->export_for_template($renderer);
}else{
    $sidebaroutput = '';
}



// Social course format: block areas above and below the forum on the course page.
// Uses the 'content' and 'posttilecontent' regions, the same ones the tiles format uses above/below its tiles.
$socialpreblocks = '';
$socialpostblocks = '';
if ($COURSE->format == 'social' && strpos($PAGE->pagetype, 'course-view-') === 0) {
    $socialpreblocks = $OUTPUT->addblockbutton('content') . $OUTPUT->custom_block_region('content');
    $socialpostblocks = $OUTPUT->addblockbutton('posttilecontent') . $OUTPUT->custom_block_region('posttilecontent');

    // Make the top of the page match a blog-type forum's own page (mod/forum/view.php): the forum
    // description, then the forum action bar (search, add discussion topic button, subscribe toggle).
    // The format's own intro box, subscribe link and add button are hidden in scss/post.scss
    // (#page-course-view-social).
    require_once($CFG->dirroot . '/mod/forum/lib.php');
    $socialforum = forum_get_course_forum($COURSE->id, 'social');
    $socialcm = $socialforum ? get_coursemodule_from_instance('forum', $socialforum->id, $COURSE->id) : false;
    if ($socialcm) {
        $socialmodcontext = context_module::instance($socialcm->id);
        $socialforumentity = mod_forum\local\container::get_entity_factory()
            ->get_forum_from_stdclass($socialforum, $socialmodcontext, $socialcm, $COURSE);
        $socialintro = '';
        if (trim($socialforum->intro) !== '') {
            $socialintro = format_module_intro('forum', $socialforum, $socialcm->id);
            if ($PAGE->user_is_editing() && has_capability('moodle/course:update', $socialmodcontext)) {
                $socialintro .= html_writer::link(
                    new moodle_url('/course/modedit.php', ['update' => $socialcm->id, 'sesskey' => sesskey()]),
                    $OUTPUT->pix_icon('t/edit', get_string('edit'))
                );
            }
            $socialintro = html_writer::div($socialintro, 'activity-description apoa-social-intro');
        }
        $socialgroupid = groups_get_activity_group(cm_info::create($socialcm), true) ?: null;
        $socialpreblocks .= $socialintro . forum_activity_actionbar($socialforumentity, $socialgroupid, $COURSE);
    }
}

$buildregionmainsettings =!$PAGE->include_region_main_settings_in_header_actions() && !$PAGE->has_secondary_navigation();
// If the settings menu will be included in the header then don't add it here.
$regionmainsettingsmenu = $buildregionmainsettings ? $OUTPUT->region_main_settings_menu() : false;

$header = $PAGE->activityheader;
$headercontent = $header->export_for_template($renderer);

$coursefullname = ($PAGE->course?->fullname) ? format_string(
    $PAGE->course->fullname,
    true,
    ['context' => context_course::instance($PAGE->course->id), 'escape' => false],
) : '';
$courseurl = $PAGE->course ? new \core\url('/course/view.php', ['id' => $PAGE->course->id]) : null;

$templatecontext = [
    'sitename' => format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), "escape" => false]),
    'sitenamefull' => format_string($SITE->fullname, true, ['context' => context_course::instance(SITEID), "escape" => false]),
    'coursefullname' => $coursefullname,
    'courseurl' => $courseurl ? $courseurl->out(false) : null,
    'output' => $OUTPUT,
    'sidepreblocks' => $blockshtml,
    'hasblocks' => $hasblocks,
    'bodyattributes' => $bodyattributes,
    'courseindexopen' => $courseindexopen,
    'needdrawer' => $needdrawer,
    'blockdraweropen' => $blockdraweropen,
    'courseindex' => $courseindex,
    'coursenavigation' => $coursenavigation,
    'primarymoremenu' => $primarymenu['moremenu'],
    'secondarymoremenu' => $secondarynavigation ?: false,
    'mobileprimarynav' => $primarymenu['mobileprimarynav'],
    'usermenu' => $primarymenu['user'],
    'langmenu' => $primarymenu['lang'],
    'forceblockdraweropen' => $forceblockdraweropen,
    'regionmainsettingsmenu' => $regionmainsettingsmenu,
    'hasregionmainsettingsmenu' => !empty($regionmainsettingsmenu),
    'overflow' => $overflow,
    'headercontent' => $headercontent,
    'addblockbutton' => $addblockbutton,
    'sidebar' => $sidebaroutput,
    'indexoffset' => $indexoffset,
    'socialpreblocks' => $socialpreblocks,
    'socialpostblocks' => $socialpostblocks,
];

echo $OUTPUT->render_from_template('theme_apoa/page', $templatecontext);
