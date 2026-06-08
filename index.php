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
 * Main page for Adaptive Test plugin
 *
 * @package    local_adaptive_test_php
 * @copyright  2026 GL_81
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$courseid = required_param('courseid', PARAM_INT);

$course = get_course($courseid);
$context = context_course::instance($courseid);

require_login($course);

$PAGE->set_url('/local/adaptive_test_php/index.php', ['courseid' => $courseid]);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('pluginname', 'local_adaptive_test_php'));
$PAGE->set_heading($course->fullname);
$PAGE->navbar->add(get_string('pluginname', 'local_adaptive_test_php'));

global $DB;
$settings = $DB->get_record('local_adpt_php_c_settings', ['courseid' => $courseid]);

if (!$settings || !$settings->enabled) {
    if (has_capability('local/adaptive_test_php:configure', $context)) {
        echo $OUTPUT->header();
        echo html_writer::div(get_string('adaptive_test_not_enabled_message', 'local_adaptive_test_php'), 'alert alert-warning');
        echo html_writer::link(
            new moodle_url('/local/adaptive_test_php/course_settings.php', ['courseid' => $courseid]),
            get_string('configure_adaptive_test', 'local_adaptive_test_php'),
            ['class' => 'btn btn-primary']
        );
        echo $OUTPUT->footer();
    } else {
        throw new moodle_exception('adaptive_test_not_enabled', 'local_adaptive_test_php');
    }
    exit;
}

echo $OUTPUT->header();

echo html_writer::start_div('jumbotron bg-light p-4 mb-4');
echo html_writer::tag('h2', get_string('adaptive_knowledge_test', 'local_adaptive_test_php'), ['class' => 'mb-3']);
echo html_writer::tag('p', get_string('test_description', 'local_adaptive_test_php'));
echo html_writer::end_div();

$session = local_adaptive_test_php_get_session($USER->id, $courseid);
$responses = local_adaptive_test_php_get_responses($session->id);

if ($session->status == 'in_progress' && $session->questions_answered > 0) {
    echo html_writer::start_div('alert alert-info');
    echo html_writer::tag('p', get_string('unfinished_session', 'local_adaptive_test_php'));
    echo html_writer::tag('p', get_string('questions_answered', 'local_adaptive_test_php') . ": {$session->questions_answered} | " .
                         get_string('current_estimate', 'local_adaptive_test_php') . ": " . round($session->ability, 2) . " | " .
                         get_string('precision', 'local_adaptive_test_php') . ": " . round((1 - $session->standard_error) * 100, 1) . "%");
    echo html_writer::end_div();

    echo html_writer::link(
        new moodle_url('/local/adaptive_test_php/take_test.php', ['sessionid' => $session->id, 'courseid' => $courseid]),
        get_string('continue_test', 'local_adaptive_test_php'),
        ['class' => 'btn btn-primary btn-lg']
    );
} else {
    echo html_writer::link(
        new moodle_url('/local/adaptive_test_php/take_test.php', ['courseid' => $courseid, 'action' => 'start']),
        get_string('start_new_test', 'local_adaptive_test_php'),
        ['class' => 'btn btn-success btn-lg']
    );
}

echo '<hr>';

if (has_capability('local/adaptive_test_php:manage', $context)) {
    global $DB;

    $sql = "SELECT COUNT(DISTINCT ue.userid)
        FROM {user_enrolments} ue
        JOIN {enrol} e ON e.id = ue.enrolid
        WHERE e.courseid = :courseid";
    $total_students = $DB->count_records_sql($sql, ['courseid' => $courseid]);

    // Исправленный запрос для completed_sessions
    $sql_completed = "SELECT COUNT(*) FROM {local_adpt_php_sessions}
                      WHERE courseid = :courseid
                      AND " . $DB->sql_compare_text('status') . " = :status";
    $completed_sessions = $DB->count_records_sql($sql_completed,
                          ['courseid' => $courseid, 'status' => 'completed']);

    // Исправленный запрос для total_responses
    $sql_responses = "SELECT COUNT(*) FROM {local_adpt_php_responses} r
                      INNER JOIN {local_adpt_php_sessions} s ON r.sessionid = s.id
                      WHERE s.courseid = :courseid";
    $total_responses = $DB->count_records_sql($sql_responses, ['courseid' => $courseid]);

    // Исправленный запрос для avg_ability
    $sql_avg = "SELECT AVG(ability) FROM {local_adpt_php_sessions}
                WHERE courseid = :courseid
                AND " . $DB->sql_compare_text('status') . " = :status";
    $avg_ability = $DB->get_field_sql($sql_avg,
                    ['courseid' => $courseid, 'status' => 'completed']);

    echo html_writer::start_div('row mt-4');

    echo html_writer::start_div('col-md-3');
    echo html_writer::start_div('card text-white bg-info');
    echo html_writer::start_div('card-body');
    echo html_writer::tag('h5', get_string('enrolled_students', 'local_adaptive_test_php'), ['class' => 'card-title']);
    echo html_writer::tag('p', (string)$total_students, ['class' => 'card-text h3']);
    echo html_writer::end_div();
    echo html_writer::end_div();
    echo html_writer::end_div();

    echo html_writer::start_div('col-md-3');
    echo html_writer::start_div('card text-white bg-success');
    echo html_writer::start_div('card-body');
    echo html_writer::tag('h5', get_string('completed_tests', 'local_adaptive_test_php'), ['class' => 'card-title']);
    echo html_writer::tag('p', (string)$completed_sessions, ['class' => 'card-text h3']);
    echo html_writer::end_div();
    echo html_writer::end_div();
    echo html_writer::end_div();

    echo html_writer::start_div('col-md-3');
    echo html_writer::start_div('card text-white bg-primary');
    echo html_writer::start_div('card-body');
    echo html_writer::tag('h5', get_string('total_responses', 'local_adaptive_test_php'), ['class' => 'card-title']);
    echo html_writer::tag('p', (string)$total_responses, ['class' => 'card-text h3']);
    echo html_writer::end_div();
    echo html_writer::end_div();
    echo html_writer::end_div();

    echo html_writer::start_div('col-md-3');
    echo html_writer::start_div('card text-white bg-warning');
    echo html_writer::start_div('card-body');
    echo html_writer::tag('h5', get_string('avg_ability', 'local_adaptive_test_php'), ['class' => 'card-title']);
    echo html_writer::tag('p', (string)round($avg_ability ?: 0, 2), ['class' => 'card-text h3']);
    echo html_writer::end_div();
    echo html_writer::end_div();
    echo html_writer::end_div();

    echo html_writer::end_div();

    echo html_writer::start_div('mt-4');
    echo html_writer::tag('h4', get_string('teacher_tools', 'local_adaptive_test_php'));
    echo html_writer::start_tag('div', ['class' => 'list-group']);

    echo html_writer::link(
        new moodle_url('/local/adaptive_test_php/manage_questions.php', ['courseid' => $courseid]),
        '📊 ' . get_string('manage_question_params', 'local_adaptive_test_php'),
        ['class' => 'list-group-item list-group-item-action']
    );

    echo html_writer::link(
        new moodle_url('/local/adaptive_test_php/report.php', ['courseid' => $courseid]),
        '📈 ' . get_string('view_reports', 'local_adaptive_test_php'),
        ['class' => 'list-group-item list-group-item-action']
    );

    echo html_writer::link(
        new moodle_url('/local/adaptive_test_php/course_settings.php', ['courseid' => $courseid]),
        '⚙️ ' . get_string('course_settings', 'local_adaptive_test_php'),
        ['class' => 'list-group-item list-group-item-action']
    );

    echo html_writer::end_tag('div');
    echo html_writer::end_div();
}

echo $OUTPUT->footer();