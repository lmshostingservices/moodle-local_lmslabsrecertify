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
 * Admin settings for local_lmslabsrecertify.
 *
 * These are the defaults a newly created schedule is seeded with. Existing schedules
 * keep their own values.
 *
 * @package    local_lmslabsrecertify
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_category(
        'local_lmslabsrecertify_cat',
        get_string('pluginname', 'local_lmslabsrecertify')
    ));

    // Link to the management page.
    $ADMIN->add('local_lmslabsrecertify_cat', new admin_externalpage(
        'local_lmslabsrecertify_manage',
        get_string('managerecertify', 'local_lmslabsrecertify'),
        new moodle_url('/local/lmslabsrecertify/index.php'),
        'local/lmslabsrecertify:manage'
    ));

    // Site-wide defaults for new schedules.
    $settings = new admin_settingpage(
        'local_lmslabsrecertify_settings',
        get_string('pluginname', 'local_lmslabsrecertify') . ' - ' . get_string('settings')
    );

    $settings->add(new admin_setting_heading(
        'local_lmslabsrecertify/defaultsheading',
        get_string('defaultsheading', 'local_lmslabsrecertify'),
        get_string('defaultsheading_desc', 'local_lmslabsrecertify')
    ));

    $settings->add(new admin_setting_configselect(
        'local_lmslabsrecertify/scheduletype',
        get_string('scheduletype', 'local_lmslabsrecertify'),
        get_string('scheduletype_help', 'local_lmslabsrecertify'),
        'relative',
        [
            'relative' => get_string('scheduletype_relative', 'local_lmslabsrecertify'),
            'fixed' => get_string('scheduletype_fixed', 'local_lmslabsrecertify'),
            'completion' => get_string('scheduletype_completion', 'local_lmslabsrecertify'),
            'lastcompletion' => get_string('scheduletype_lastcompletion', 'local_lmslabsrecertify'),
        ]
    ));

    // A zero interval is meaningless and used to make the scheduler loop forever.
    $settings->add(new \local_lmslabsrecertify\admin\setting_validatedtext(
        'local_lmslabsrecertify/intervalmonths',
        get_string('intervalmonths', 'local_lmslabsrecertify'),
        get_string('intervalmonths_help', 'local_lmslabsrecertify'),
        12,
        function (string $value): string {
            $months = (int)$value;
            if ($months < 1) {
                return get_string('errorintervalmonths', 'local_lmslabsrecertify');
            }
            if ($months > 600) {
                return get_string('errorintervaltoolarge', 'local_lmslabsrecertify');
            }
            return '';
        },
        PARAM_INT
    ));

    $settings->add(new \local_lmslabsrecertify\admin\setting_validatedtext(
        'local_lmslabsrecertify/fixeddate',
        get_string('fixeddate', 'local_lmslabsrecertify'),
        get_string('fixeddate_help', 'local_lmslabsrecertify'),
        '01-01',
        function (string $value): string {
            if (
                !preg_match('/^(\d{1,2})-(\d{1,2})$/', trim($value), $m)
                    || !checkdate((int)$m[1], (int)$m[2], 2024)
            ) {
                return get_string('errorfixeddate', 'local_lmslabsrecertify');
            }
            return '';
        },
        PARAM_TEXT
    ));

    $settings->add(new \local_lmslabsrecertify\admin\setting_validatedtext(
        'local_lmslabsrecertify/warningdays',
        get_string('warningdays', 'local_lmslabsrecertify'),
        get_string('warningdays_help', 'local_lmslabsrecertify'),
        14,
        function (string $value): string {
            $days = (int)$value;
            if ($days < 0 || $days > 365) {
                return get_string('errorwarningdays', 'local_lmslabsrecertify');
            }
            return '';
        },
        PARAM_INT
    ));

    $settings->add(new admin_setting_configselect(
        'local_lmslabsrecertify/resetdepth',
        get_string('resetdepth', 'local_lmslabsrecertify'),
        get_string('resetdepth_help', 'local_lmslabsrecertify'),
        'completion',
        [
            'completion' => get_string('resetdepth_completion', 'local_lmslabsrecertify'),
            'grades' => get_string('resetdepth_grades', 'local_lmslabsrecertify'),
            'full' => get_string('resetdepth_full', 'local_lmslabsrecertify'),
        ]
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_lmslabsrecertify/wipequizattempts',
        get_string('wipequizattempts', 'local_lmslabsrecertify'),
        get_string('wipequizattempts_help', 'local_lmslabsrecertify'),
        0
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_lmslabsrecertify/wipeassignments',
        get_string('wipeassignments', 'local_lmslabsrecertify'),
        get_string('wipeassignments_help', 'local_lmslabsrecertify'),
        0
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_lmslabsrecertify/wipescormtracks',
        get_string('wipescormtracks', 'local_lmslabsrecertify'),
        get_string('wipescormtracks_help', 'local_lmslabsrecertify'),
        0
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_lmslabsrecertify/notifyonreset',
        get_string('notifyonreset', 'local_lmslabsrecertify'),
        get_string('notifyonreset_help', 'local_lmslabsrecertify'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_lmslabsrecertify/enableauditlog',
        get_string('enableauditlog', 'local_lmslabsrecertify'),
        get_string('enableauditlog_help', 'local_lmslabsrecertify'),
        1
    ));

    $ADMIN->add('local_lmslabsrecertify_cat', $settings);
}
