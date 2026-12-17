<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_loginattendance;

defined('MOODLE_INTERNAL') || die();

/**
 * Event observer that records attendance as soon as a user logs in.
 */
class observer {

    /**
     * Stores one attendance row (login date, time, IP and session) for the user who just logged in.
     *
     * @param \core\event\user_loggedin $event The login event.
     */
    public static function user_loggedin(\core\event\user_loggedin $event): void {
        global $DB;

        try {
            $DB->insert_record('local_loginattendance', (object) [
                'userid'    => (int) $event->userid,
                'logintime' => time(),
                'ip'        => substr((string) getremoteaddr(), 0, 45),
                'sessionid' => substr((string) session_id(), 0, 128),
            ]);
        } catch (\Throwable $e) {
            // Never block a login because attendance could not be saved.
            debugging('local_loginattendance: could not record login: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
