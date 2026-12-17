<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

/**
 * Adds a "Login attendance" link to the course navigation for users allowed to see the report.
 *
 * @param navigation_node $navigation The course navigation node.
 * @param stdClass $course The course being viewed.
 * @param context_course $context The course context.
 */
function local_loginattendance_extend_navigation_course(navigation_node $navigation, stdClass $course,
        context_course $context) {
    if (!has_capability('local/loginattendance:viewreport', $context)) {
        return;
    }
    $url = new moodle_url('/local/loginattendance/report.php', ['courseid' => $course->id]);
    $navigation->add(
        get_string('pluginname', 'local_loginattendance'),
        $url,
        navigation_node::TYPE_SETTING,
        null,
        'loginattendance',
        new pix_icon('i/report', '')
    );
}
