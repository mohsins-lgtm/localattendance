<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

// Run the observer every time a user logs in (fires right after authentication succeeds).
$observers = [
    [
        'eventname' => '\core\event\user_loggedin',
        'callback'  => '\local_loginattendance\observer::user_loggedin',
    ],
];
