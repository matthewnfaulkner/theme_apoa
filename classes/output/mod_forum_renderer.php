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

namespace theme_apoa\output;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/forum/renderer.php');

/**
 * APOA forum renderer.
 *
 * Makes a social-type forum's own page (mod/forum/view.php) list its discussions the same way a
 * blog-type forum does: the APOA cards with vote arrows, newest first. Core renders social forums
 * with the plain discussion table.
 *
 * @package    theme_apoa
 * @copyright  2026 APOA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_forum_renderer extends \mod_forum_renderer {

    /**
     * Swap the table list for the blog list on social forum pages.
     *
     * @param string $templatename
     * @param array|\stdClass $context
     * @return string
     */
    public function render_from_template($templatename, $context) {
        global $USER, $CFG;

        if ($templatename === 'mod_forum/discussion_list'
                && $this->page->pagetype === 'mod-forum-view'
                && $this->page->cm
                && $this->page->activityrecord
                && ($this->page->activityrecord->type ?? '') === 'social') {
            $context = (array) $context;
            $vaultfactory = \mod_forum\local\container::get_vault_factory();
            $forum = $vaultfactory->get_forum_vault()->get_from_course_module_id($this->page->cm->id);
            if ($forum) {
                $pageno = optional_param('p', 0, PARAM_INT);
                $pagesize = optional_param('s', $CFG->forum_manydiscussions ?? 0, PARAM_INT);
                $groupid = !empty($context['groupid']) ? (int) $context['groupid'] : null;
                $discussionlistvault = $vaultfactory->get_discussions_in_forum_vault();
                $renderer = \mod_forum\local\container::get_renderer_factory()->get_blog_discussion_list_renderer($forum);
                // Same call as mod/forum/view.php makes for blog forums.
                return $renderer->render($USER, \cm_info::create($this->page->cm), $groupid,
                    $discussionlistvault::SORTORDER_CREATED_DESC, $pageno, $pagesize, null, false);
            }
        }
        return parent::render_from_template($templatename, $context);
    }
}
