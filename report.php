<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Teacher report: login attendance (date, time, IP) for students enrolled in a course.
 *
 * @package    local_loginattendance
 */

require_once(__DIR__ . '/../../config.php');

/**
 * Converts a YYYY-MM-DD string (in the viewer's timezone) to a Unix timestamp.
 *
 * @param string $value    The date string.
 * @param bool   $endofday True to return the last second of that day.
 * @return int Timestamp, or 0 if the string is not a valid date.
 */
function local_loginattendance_parse_date(string $value, bool $endofday): int {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return 0;
    }
    return make_timestamp((int) $m[1], (int) $m[2], (int) $m[3],
        $endofday ? 23 : 0, $endofday ? 59 : 0, $endofday ? 59 : 0);
}

$courseid = required_param('courseid', PARAM_INT);
$fromstr  = optional_param('from', '', PARAM_TEXT);
$tostr    = optional_param('to', '', PARAM_TEXT);

$course  = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/loginattendance:viewreport', $context);

$PAGE->set_url(new moodle_url('/local/loginattendance/report.php', ['courseid' => $course->id]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('reporttitle', 'local_loginattendance'));
$PAGE->set_heading($course->fullname);

// Date range: default to the last 30 days.
$invalid = false;
if ($fromstr === '' && $tostr === '') {
    $fromstr = userdate(time() - 30 * DAYSECS, '%Y-%m-%d');
    $tostr   = userdate(time(), '%Y-%m-%d');
}
$fromts = local_loginattendance_parse_date($fromstr, false);
$tots   = local_loginattendance_parse_date($tostr, true);
if (!$fromts || !$tots || $fromts > $tots) {
    $invalid = true;
    $fromstr = userdate(time() - 30 * DAYSECS, '%Y-%m-%d');
    $tostr   = userdate(time(), '%Y-%m-%d');
    $fromts  = local_loginattendance_parse_date($fromstr, false);
    $tots    = local_loginattendance_parse_date($tostr, true);
}

// Students in this course context (users holding the student role).
// Teachers only see students of courses they teach, because the check is per course context.
$studentrole = $DB->get_record('role', ['shortname' => 'student']);
$students = [];
if ($studentrole) {
    $students = get_role_users($studentrole->id, $context, false, 'u.*', 'u.lastname, u.firstname');
}

// Login records for those students within the date range.
$logins = [];
if ($students) {
    [$insql, $params] = $DB->get_in_or_equal(array_keys($students), SQL_PARAMS_NAMED, 'stu');
    $params['fromts'] = $fromts;
    $params['tots']   = $tots;
    $logins = $DB->get_records_select('local_loginattendance',
        "userid $insql AND logintime >= :fromts AND logintime <= :tots", $params, 'logintime ASC');
}

// Group logins into one register row per student per day.
$register = [];
foreach ($logins as $login) {
    $day = userdate($login->logintime, '%Y-%m-%d');
    $key = $day . '|' . $login->userid;
    if (!isset($register[$key])) {
        $register[$key] = (object) [
            'day'    => $day,
            'userid' => $login->userid,
            'first'  => $login->logintime,
            'last'   => $login->logintime,
            'count'  => 0,
            'ip'     => $login->ip,
        ];
    }
    $entry = $register[$key];
    $entry->first = min($entry->first, $login->logintime);
    $entry->last  = max($entry->last, $login->logintime);
    $entry->count++;
}
// Newest day first, then earliest login first.
$rows = array_values($register);
usort($rows, function ($a, $b) {
    return [$b->day, $a->first] <=> [$a->day, $b->first];
});

// Summary per student (includes students who never logged in during the period).
$summary = [];
foreach ($students as $uid => $student) {
    $summary[$uid] = (object) ['days' => 0, 'logins' => 0, 'last' => 0];
}
foreach ($rows as $row) {
    $summary[$row->userid]->days++;
    $summary[$row->userid]->logins += $row->count;
    $summary[$row->userid]->last = max($summary[$row->userid]->last, $row->last);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('reporttitle', 'local_loginattendance'));

if ($invalid) {
    echo $OUTPUT->notification(get_string('invaliddates', 'local_loginattendance'), 'warning');
}

// Date filter form.
echo '<form method="get" action="' . s($PAGE->url->out(false)) . '" class="mb-3">';
echo '<input type="hidden" name="courseid" value="' . (int) $course->id . '">';
echo '<label class="mr-2">' . get_string('fromdate', 'local_loginattendance') .
    ' <input type="date" name="from" value="' . s($fromstr) . '"></label> ';
echo '<label class="mr-2">' . get_string('todate', 'local_loginattendance') .
    ' <input type="date" name="to" value="' . s($tostr) . '"></label> ';
echo '<button type="submit" class="btn btn-secondary">' . get_string('filter', 'local_loginattendance') . '</button>';
echo '</form>';

if (empty($students)) {
    echo $OUTPUT->notification(get_string('nostudents', 'local_loginattendance'), 'info');
} else {
    // Summary table.
    echo $OUTPUT->heading(get_string('summary', 'local_loginattendance'), 3);
    $summarytable = new html_table();
    $summarytable->head = [
        get_string('studentcol', 'local_loginattendance'),
        get_string('daysattended', 'local_loginattendance'),
        get_string('totallogins', 'local_loginattendance'),
        get_string('lastlogin', 'local_loginattendance'),
    ];
    $summarytable->data = [];
    foreach ($summary as $uid => $s) {
        $summarytable->data[] = [
            fullname($students[$uid]),
            $s->days,
            $s->logins,
            $s->last ? userdate($s->last, '%d %b %Y, %H:%M:%S') : '-',
        ];
    }
    echo html_writer::table($summarytable);

    // Daily register table.
    echo $OUTPUT->heading(get_string('register', 'local_loginattendance'), 3);
    if (empty($rows)) {
        echo $OUTPUT->notification(get_string('norecords', 'local_loginattendance'), 'info');
    } else {
        $table = new html_table();
        $table->head = [
            get_string('logdate', 'local_loginattendance'),
            get_string('studentcol', 'local_loginattendance'),
            get_string('firstlogin', 'local_loginattendance'),
            get_string('lastlogin', 'local_loginattendance'),
            get_string('logincount', 'local_loginattendance'),
            get_string('ipaddress', 'local_loginattendance'),
        ];
        $table->data = [];
        foreach ($rows as $row) {
            $table->data[] = [
                userdate($row->first, '%a %d %b %Y'),
                fullname($students[$row->userid]),
                userdate($row->first, '%H:%M:%S'),
                userdate($row->last, '%H:%M:%S'),
                $row->count,
                s($row->ip),
            ];
        }
        echo html_writer::table($table);
    }
}

echo $OUTPUT->footer();
