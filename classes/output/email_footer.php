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

/**
 * Adds the APOA footer to HTML emails.
 *
 * Emails are rendered by whichever core renderer the request uses (web, CLI for cron and tasks,
 * AJAX for web services), so each of the theme's core renderers uses this trait.
 *
 * @package    theme_apoa
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait email_footer {

    /**
     * Adds the APOA footer details to the HTML email template.
     *
     * @param string $templatename
     * @param array|\stdClass $context
     * @return string
     */
    public function render_from_template($templatename, $context) {
        if ($templatename === 'core/email_html') {
            $context = (array)$context;
            $context['emailfooter'] = $this->email_footer_context();
        }
        return parent::render_from_template($templatename, $context);
    }

    /**
     * Footer details for HTML emails, from the same settings as the site footer.
     *
     * Social media icons are PNGs in pix/email/<name>.png, as most mail programs do not show SVG.
     *
     * @return array
     */
    public function email_footer_context(): array {
        global $CFG, $SITE;

        $contactlines = [];
        foreach (preg_split('/\R/', (string)get_config('theme_apoa', 'footercontact')) as $line) {
            if (trim($line) !== '') {
                $contactlines[] = ['line' => trim($line)];
            }
        }

        $socials = [];
        foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'twitter' => 'X', 'linkedin' => 'LinkedIn']
                as $social => $label) {
            $link = trim((string)get_config('theme_apoa', $social . 'link'));
            if ($link === '' || !file_exists($CFG->dirroot . '/theme/apoa/pix/email/' . $social . '.png')) {
                continue;
            }
            $socials[] = [
                'link' => $link,
                'label' => $label,
                'icon' => $CFG->wwwroot . '/theme/apoa/pix/email/' . $social . '.png',
            ];
        }

        return [
            'organisation' => format_string($SITE->fullname),
            'contactlines' => $contactlines,
            'website' => $CFG->wwwroot,
            'websitelabel' => preg_replace('~^https?://~', '', $CFG->wwwroot),
            'contacturl' => (new \moodle_url('/user/contactsitesupport.php'))->out(false),
            'socials' => $socials,
            'hassocials' => !empty($socials),
            'year' => date('Y'),
        ];
    }

}
