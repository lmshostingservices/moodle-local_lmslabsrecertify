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
 * Install steps for local_lmslabsrecertify: take over schedules made with local_recertify.
 *
 * @package    local_lmslabsrecertify
 * @copyright  2026 LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Move schedules, the audit log, settings, permissions and message preferences across from local_recertify.
 *
 * Schedules keep their ids. The old tables are emptied and the old scheduled task is disabled, so
 * the two plugins never reset the same course twice while both are installed.
 *
 * @return bool
 */
function xmldb_local_lmslabsrecertify_install() {
    global $DB;

    $dbman = $DB->get_manager();
    if (!$dbman->table_exists('local_recertify_schedule')) {
        return true;
    }

    foreach ((array) get_config('local_recertify') as $name => $value) {
        if ($name !== 'version') {
            set_config($name, $value, 'local_lmslabsrecertify');
        }
    }

    $transaction = $DB->start_delegated_transaction();

    $tables = [
        'local_recertify_schedule' => 'local_lmslabsrecertify_schedule',
        'local_recertify_schedule_cm' => 'local_lmslabsrecertify_schedule_cm',
        'local_recertify_log' => 'local_lmslabsrecertify_log',
    ];
    foreach ($tables as $old => $new) {
        if (!$dbman->table_exists($old)) {
            continue;
        }
        $rs = $DB->get_recordset($old, null, 'id ASC');
        foreach ($rs as $row) {
            $DB->import_record($new, $row);
        }
        $rs->close();
        $dbman->reset_sequence(new xmldb_table($new));
    }

    // Role permissions and overrides.
    $caps = $DB->get_records_select(
        'role_capabilities',
        $DB->sql_like('capability', ':cap'),
        ['cap' => 'local/recertify:%']
    );
    foreach ($caps as $rc) {
        $newcap = str_replace('local/recertify:', 'local/lmslabsrecertify:', $rc->capability);
        $exists = $DB->record_exists('role_capabilities', [
            'roleid' => $rc->roleid,
            'contextid' => $rc->contextid,
            'capability' => $newcap,
        ]);
        if (!$exists) {
            unset($rc->id);
            $rc->capability = $newcap;
            $DB->insert_record('role_capabilities', $rc);
        }
    }

    // Notification preferences (site defaults and each user's own choices).
    $like = $DB->sql_like('name', ':name');
    foreach ($DB->get_records_select('config_plugins', "plugin = 'message' AND $like", ['name' => '%local_recertify%']) as $c) {
        set_config(str_replace('local_recertify', 'local_lmslabsrecertify', $c->name), $c->value, 'message');
    }
    foreach ($DB->get_records_select('user_preferences', $like, ['name' => '%local_recertify%']) as $p) {
        set_user_preference(str_replace('local_recertify', 'local_lmslabsrecertify', $p->name), $p->value, $p->userid);
    }

    // The old plugin must not run its resets any more.
    foreach (array_keys($tables) as $old) {
        if ($dbman->table_exists($old)) {
            $DB->delete_records($old);
        }
    }
    $DB->set_field('task_scheduled', 'disabled', 1, ['component' => 'local_recertify']);

    $transaction->allow_commit();
    return true;
}
