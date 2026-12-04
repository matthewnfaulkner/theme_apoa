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
        if (in_array($templatename, self::DETAILED_LIST_TEMPLATES)) {
            $context = $this->prepare_list_posts($context);
        }
        return parent::render_from_template($templatename, $context);
    }

    /** Discussion lists that show each discussion's first post as a card (blog, social, front page news). */
    private const DETAILED_LIST_TEMPLATES = [
        'mod_forum/blog_discussion_list',
        'mod_forum/social_discussion_list',
        'mod_forum/frontpage_social_discussion_list',
    ];

    /**
     * Add what the APOA list cards need that core doesn't pass: whether each post's discussion is pinned or locked,
     * and a forum search link for each tag.
     *
     * @param array|\stdClass $context
     * @return array|\stdClass
     */
    private function prepare_list_posts($context) {
        $posts = is_array($context) ? ($context['posts'] ?? []) : ($context->posts ?? []);
        $courseid = (int) (is_array($context) ? ($context['courseid'] ?? 0) : ($context->courseid ?? 0));
        $discussionids = array_unique(array_filter(array_map(fn($post) => (int) ($post->discussionid ?? 0), $posts)));
        if (!$discussionids) {
            return $context;
        }

        $vaultfactory = \mod_forum\local\container::get_vault_factory();
        $discussions = [];
        foreach ($vaultfactory->get_discussion_vault()->get_from_ids($discussionids) as $discussion) {
            $discussions[$discussion->get_id()] = $discussion;
        }
        $forums = [];

        foreach ($posts as $post) {
            $discussion = $discussions[$post->discussionid ?? 0] ?? null;
            $post->pinned = $discussion && $discussion->is_pinned();
            $post->locked = false;
            if ($discussion) {
                $forumid = $discussion->get_forum_id();
                $forums[$forumid] ??= $vaultfactory->get_forum_vault()->get_from_id($forumid);
                // Locked by hand, or by the forum's "lock discussions after a period of inactivity" setting.
                $post->locked = $forums[$forumid] && $forums[$forumid]->is_discussion_locked($discussion);
            }

            // Tag names come already HTML-escaped, so they must be decoded before going into a URL.
            foreach ($post->tags ?? [] as $i => $tag) {
                $tag = (array) $tag;
                $tag['searchurl'] = (new \moodle_url('/mod/forum/search.php', [
                    'id' => $courseid,
                    'tags[]' => html_entity_decode($tag['displayname'], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                ]))->out(false);
                $post->tags[$i] = $tag;
            }
        }
        return $context;
    }
}
