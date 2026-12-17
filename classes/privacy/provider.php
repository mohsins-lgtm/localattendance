<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_loginattendance\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

/**
 * Privacy API provider (GDPR and India's DPDP Act related data-subject requests: export and erasure).
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider {

    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_loginattendance', [
            'userid'    => 'privacy:metadata:local_loginattendance:userid',
            'logintime' => 'privacy:metadata:local_loginattendance:logintime',
            'ip'        => 'privacy:metadata:local_loginattendance:ip',
            'sessionid' => 'privacy:metadata:local_loginattendance:sessionid',
        ], 'privacy:metadata:local_loginattendance');

        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;

        $contextlist = new contextlist();
        if ($DB->record_exists('local_loginattendance', ['userid' => $userid])) {
            $contextlist->add_user_context($userid);
        }
        return $contextlist;
    }

    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $userid = $contextlist->get_user()->id;
        $logins = [];
        foreach ($DB->get_records('local_loginattendance', ['userid' => $userid], 'logintime ASC') as $row) {
            $logins[] = (object) [
                'logintime' => $row->logintime,
                'ip'        => $row->ip,
                'sessionid' => $row->sessionid,
            ];
        }

        foreach ($contextlist->get_contexts() as $context) {
            writer::with_context($context)->export_data(
                [get_string('pluginname', 'local_loginattendance')],
                (object) ['logins' => $logins]
            );
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if ($context->contextlevel == CONTEXT_USER) {
            $DB->delete_records('local_loginattendance', ['userid' => $context->instanceid]);
        }
    }

    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_USER) {
                $DB->delete_records('local_loginattendance', ['userid' => $context->instanceid]);
            }
        }
    }
}
