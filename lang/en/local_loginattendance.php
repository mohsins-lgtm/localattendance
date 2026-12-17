<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Login attendance';
$string['loginattendance:viewreport'] = 'View login attendance report';
$string['reporttitle'] = 'Login attendance';
$string['summary'] = 'Summary per student';
$string['register'] = 'Daily attendance register';
$string['studentcol'] = 'Student';
$string['logdate'] = 'Date';
$string['firstlogin'] = 'First login';
$string['lastlogin'] = 'Last login';
$string['logincount'] = 'Logins that day';
$string['ipaddress'] = 'IP address';
$string['daysattended'] = 'Days present';
$string['totallogins'] = 'Total logins';
$string['fromdate'] = 'From';
$string['todate'] = 'To';
$string['filter'] = 'Show';
$string['norecords'] = 'No student logins were recorded in this period.';
$string['nostudents'] = 'No students are enrolled in this course.';
$string['invaliddates'] = 'The dates you entered were not valid, so the last 30 days are shown.';

$string['privacy:metadata'] = 'The Login attendance plugin stores a record each time a user logs in, so that teachers can see login attendance for their students.';
$string['privacy:metadata:local_loginattendance:userid'] = 'The ID of the user who logged in.';
$string['privacy:metadata:local_loginattendance:logintime'] = 'The date and time of the login.';
$string['privacy:metadata:local_loginattendance:ip'] = 'The IP address the user logged in from.';
$string['privacy:metadata:local_loginattendance:sessionid'] = 'The Moodle session ID created by the login.';
