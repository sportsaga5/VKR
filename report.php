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
 * Test report page
 *
 * @package    local_adaptive_test_php
 * @copyright  2026 GL_81
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$courseid = required_param('courseid', PARAM_INT);
$sessionid = optional_param('sessionid', 0, PARAM_INT);
$userid = optional_param('userid', 0, PARAM_INT);

$course = get_course($courseid);
$context = context_course::instance($courseid);

require_login($course);

$PAGE->set_url('/local/adaptive_test_php/report.php', ['courseid' => $courseid]);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('reports', 'local_adaptive_test_php'));
$PAGE->set_heading($course->fullname);
$PAGE->navbar->add(get_string('reports', 'local_adaptive_test_php'));

global $DB;

// Determine which report to show
$is_teacher = has_capability('local/adaptive_test_php:viewreports', $context);
$is_own_report = false;

if ($sessionid) {
    $sql = "SELECT * FROM {local_adpt_php_sessions} WHERE id = ?";
    $session = $DB->get_record_sql($sql, [$sessionid]);
    if ($session) {
        $is_own_report = ($session->userid == $USER->id);
        if (!$is_own_report && !$is_teacher) {
            throw new moodle_exception('cannotviewreport', 'local_adaptive_test_php');
        }
        $userid = $session->userid;
    }
} elseif ($userid && $is_teacher) {
    // Teacher viewing another student's report
    $sql = "SELECT id FROM {local_adpt_php_sessions}
            WHERE userid = :userid AND courseid = :courseid
            AND " . $DB->sql_compare_text('status') . " = :status";
    $session = $DB->get_record_sql($sql, [
        'userid' => $userid,
        'courseid' => $courseid,
        'status' => 'completed'
    ]);
    if ($session) {
        $sessionid = $session->id;
    }
} elseif ($is_teacher) {
    // Teacher overview - show list of students
    echo $OUTPUT->header();
    echo local_adaptive_test_php_teacher_overview($courseid, $context);
    echo $OUTPUT->footer();
    exit;
}

if (!$sessionid || !$session) {
    echo $OUTPUT->header();
    echo html_writer::div(get_string('no_test_taken', 'local_adaptive_test_php'), 'alert alert-warning');
    echo html_writer::link(
        new moodle_url('/local/adaptive_test_php/index.php', ['courseid' => $courseid]),
        get_string('back_to_main', 'local_adaptive_test_php'),
        ['class' => 'btn btn-primary']
    );
    echo $OUTPUT->footer();
    exit;
}

// Load session data
$sql = "SELECT * FROM {local_adpt_php_sessions} WHERE id = ?";
$session = $DB->get_record_sql($sql, [$sessionid]);
$responses = local_adaptive_test_php_get_responses($sessionid);
$questions = local_adaptive_test_php_load_questions($courseid);

// Generate report
$report = local_adaptive_test_php_generate_report($session, $responses, $questions);

// Get user info
$user = $DB->get_record('user', ['id' => $userid]);

echo $OUTPUT->header();

// Report header
echo html_writer::start_div('jumbotron bg-success text-white p-4 mb-4');
echo html_writer::tag('h2', get_string('test_report', 'local_adaptive_test_php'), ['class' => 'mb-3']);
if ($user) {
    echo html_writer::tag('p', get_string('student_label', 'local_adaptive_test_php') . ": " . fullname($user), ['class' => 'lead']);
}
echo html_writer::tag('p', get_string('completed_label', 'local_adaptive_test_php') . ": " . userdate($session->timemodified), ['class' => 'small']);
echo html_writer::end_div();

// Main results
echo html_writer::start_div('row mb-4');

echo html_writer::start_div('col-md-6');
echo html_writer::start_div('card');
echo html_writer::start_div('card-header bg-primary text-white');
echo html_writer::tag('strong', get_string('knowledge_assessment', 'local_adaptive_test_php'));
echo html_writer::end_div();
echo html_writer::start_div('card-body text-center');

// Ability gauge
$ability_percent = ($report['ability'] + 3) / 6 * 100;
$gauge_color = $ability_percent < 33 ? 'danger' : ($ability_percent < 66 ? 'warning' : 'success');

echo html_writer::tag('h3', round($report['ability'], 2), ['class' => 'display-4']);
echo html_writer::tag('p', get_string('ability_score', 'local_adaptive_test_php'), ['class' => 'text-muted']);
echo html_writer::start_div('progress mb-3', ['style' => 'height: 10px;']);
echo html_writer::tag('div', '', [
    'class' => "progress-bar bg-$gauge_color",
    'role' => 'progressbar',
    'style' => "width: {$ability_percent}%;"
]);
echo html_writer::end_div();
echo html_writer::tag('p', get_string('percentile_label', 'local_adaptive_test_php') . ": {$report['ability_percentile']}%", ['class' => 'small']);

echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::start_div('col-md-3');
echo html_writer::start_div('card');
echo html_writer::start_div('card-header bg-info text-white');
echo html_writer::tag('strong', get_string('statistics_label', 'local_adaptive_test_php'));
echo html_writer::end_div();
echo html_writer::start_div('card-body text-center');
echo html_writer::tag('h3', $report['questions_answered'], ['class' => 'display-4']);
echo html_writer::tag('p', get_string('questions_answered_label', 'local_adaptive_test_php'));
echo html_writer::tag('hr', '');
echo html_writer::tag('h3', "{$report['accuracy']}%", ['class' => 'display-4']);
echo html_writer::tag('p', get_string('accuracy_label', 'local_adaptive_test_php'));
echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::start_div('col-md-3');
echo html_writer::start_div('card');
echo html_writer::start_div('card-header bg-secondary text-white');
echo html_writer::tag('strong', get_string('measurement_label', 'local_adaptive_test_php'));
echo html_writer::end_div();
echo html_writer::start_div('card-body text-center');
echo html_writer::tag('h3', round(1 - $report['standard_error'], 3), ['class' => 'display-4']);
echo html_writer::tag('p', get_string('precision_label', 'local_adaptive_test_php'));
echo html_writer::tag('hr', '');
echo html_writer::tag('h3', round($report['standard_error'], 3), ['class' => 'display-4']);
echo html_writer::tag('p', get_string('standard_error_label', 'local_adaptive_test_php'));
echo html_writer::end_div();
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::end_div();

// Recommendations
echo html_writer::start_div('card mb-4');
echo html_writer::start_div('card-header bg-warning');
echo html_writer::tag('strong', get_string('recommendations', 'local_adaptive_test_php'));
echo html_writer::end_div();
echo html_writer::start_div('card-body');
echo html_writer::start_tag('ul');
foreach ($report['recommendations'] as $rec) {
    echo html_writer::tag('li', $rec);
}
echo html_writer::end_tag('ul');
echo html_writer::end_div();
echo html_writer::end_div();

// Topic performance (if available)
if (!empty($report['topic_performance']) && is_array($report['topic_performance'])) {
    echo html_writer::start_div('card mb-4');
    echo html_writer::start_div('card-header bg-info text-white');
    echo html_writer::tag('strong', get_string('topic_performance', 'local_adaptive_test_php'));
    echo html_writer::end_div();
    echo html_writer::start_div('card-body');

    $topic_table = new html_table();
    $topic_table->head = [
        get_string('topic', 'local_adaptive_test_php'),
        get_string('correct_label', 'local_adaptive_test_php'),
        get_string('total_label', 'local_adaptive_test_php'),
        get_string('percentage_label', 'local_adaptive_test_php')
    ];
    $topic_table->attributes['class'] = 'table table-sm';

    foreach ($report['topic_performance'] as $topic => $data) {
        if (is_array($data) && isset($data['percentage'], $data['correct'], $data['total'])) {
            $percent_class = $data['percentage'] >= 70 ? 'text-success' : ($data['percentage'] >= 50 ? 'text-warning' : 'text-danger');
            $topic_table->data[] = [
                $topic,
                $data['correct'],
                $data['total'],
                html_writer::span("{$data['percentage']}%", $percent_class)
            ];
        }
    }

    echo html_writer::table($topic_table);
    echo html_writer::end_div();
    echo html_writer::end_div();
}

// Detailed response history (for teachers or student)
if ($is_teacher || $is_own_report) {
    echo html_writer::start_div('card');
    echo html_writer::start_div('card-header bg-secondary text-white');
    echo html_writer::tag('strong', get_string('response_history', 'local_adaptive_test_php'));
    echo html_writer::end_div();
    echo html_writer::start_div('card-body');

    $history_table = new html_table();
    $history_table->head = [
        get_string('number', 'local_adaptive_test_php'),
        get_string('question_label', 'local_adaptive_test_php'),
        get_string('correct_short', 'local_adaptive_test_php'),
        get_string('ability_at_time', 'local_adaptive_test_php'),
        get_string('question_b', 'local_adaptive_test_php'),
        get_string('question_a', 'local_adaptive_test_php'),
        get_string('predicted_p', 'local_adaptive_test_php')
    ];
    $history_table->attributes['class'] = 'table table-sm table-bordered';

    $question_map = [];
    foreach ($questions as $q) {
        $question_map[$q->id] = $q;
    }

    $question_num = 1;
    foreach ($responses as $response) {
        $q = $question_map[$response->questionid] ?? null;
        $question_text = $q ? shorten_text(strip_tags($q->questiontext), 50) : "Question {$response->questionid}";

        $correct_icon = $response->is_correct ?
                        html_writer::span('✓', 'text-success') :
                        html_writer::span('✗', 'text-danger');

        $history_table->data[] = [
            $question_num++,
            $question_text,
            $correct_icon,
            round($response->ability_at_time, 3),
            round($response->question_difficulty, 3),
            round($response->question_discrimination, 3),
            round($response->predicted_probability, 3)
        ];
    }

    echo html_writer::table($history_table);
    echo html_writer::end_div();
    echo html_writer::end_div();
}

// Export buttons
echo html_writer::start_div('mt-4');
echo html_writer::link(
    new moodle_url('/local/adaptive_test_php/export_report.php', [
        'sessionid' => $sessionid,
        'courseid' => $courseid,
        'format' => 'csv'
    ]),
    '📥 ' . get_string('export_csv', 'local_adaptive_test_php'),
    ['class' => 'btn btn-secondary']
);
echo html_writer::end_div();

// Back button
echo html_writer::div(
    html_writer::link(
        new moodle_url('/local/adaptive_test_php/index.php', ['courseid' => $courseid]),
        get_string('back_to_main', 'local_adaptive_test_php'),
        ['class' => 'btn btn-link mt-3']
    ),
    'text-center'
);

echo $OUTPUT->footer();

/**
 * Display teacher overview of all students
 *
 * @param int $courseid Course ID
 * @param object $context Course context
 * @return string HTML output
 */
function local_adaptive_test_php_teacher_overview($courseid, $context) {
    global $DB, $OUTPUT;

    $output = '';

    $output .= html_writer::tag('h2', get_string('student_reports_overview', 'local_adaptive_test_php'), ['class' => 'mb-4']);

    // Get all students in course
    $students = get_enrolled_users($context, 'local/adaptive_test_php:take_test');

    if (empty($students)) {
        return html_writer::div(get_string('no_students_enrolled', 'local_adaptive_test_php'), 'alert alert-warning');
    }

    $overview_table = new html_table();
    $overview_table->head = [
        get_string('student', 'local_adaptive_test_php'),
        get_string('last_test_date', 'local_adaptive_test_php'),
        get_string('ability', 'local_adaptive_test_php'),
        get_string('precision_short', 'local_adaptive_test_php'),
        get_string('questions', 'local_adaptive_test_php'),
        get_string('accuracy', 'local_adaptive_test_php'),
        get_string('actions', 'local_adaptive_test_php')
    ];
    $overview_table->attributes['class'] = 'generaltable table table-bordered table-hover';

    foreach ($students as $student) {
        $sql = "SELECT * FROM {local_adpt_php_sessions}
                WHERE userid = ? AND courseid = ?
                AND " . $DB->sql_compare_text('status') . " = ?
                ORDER BY timemodified DESC";

        $session = $DB->get_record_sql($sql, [$student->id, $courseid, 'completed']);

        if ($session) {
            $responses = $DB->count_records('local_adpt_php_responses', ['sessionid' => $session->id]);
            $correct = $DB->count_records('local_adpt_php_responses', ['sessionid' => $session->id, 'is_correct' => 1]);
            $accuracy = $responses > 0 ? round($correct / $responses * 100, 1) : 0;

            $overview_table->data[] = [
                fullname($student),
                userdate($session->timemodified, '%Y-%m-%d'),
                round($session->ability, 2),
                round((1 - $session->standard_error) * 100, 1) . '%',
                $responses,
                "{$accuracy}%",
                html_writer::link(
                    new moodle_url('/local/adaptive_test_php/report.php',
                                   ['courseid' => $courseid, 'userid' => $student->id]),
                    get_string('view_report', 'local_adaptive_test_php'),
                    ['class' => 'btn btn-sm btn-primary']
                )
            ];
        } else {
            $overview_table->data[] = [
                fullname($student),
                get_string('no_test_taken', 'local_adaptive_test_php'),
                '-',
                '-',
                '-',
                '-',
                '-'
            ];
        }
    }

    $output .= html_writer::table($overview_table);

    // Summary statistics (only for enrolled students)
    $abilities = [];
    $test_count = 0;

    foreach ($students as $student) {
        $sql = "SELECT * FROM {local_adpt_php_sessions}
                WHERE userid = :userid AND courseid = :courseid
                AND " . $DB->sql_compare_text('status') . " = :status
                ORDER BY timemodified DESC";

        $session = $DB->get_record_sql($sql, [
            'userid' => $student->id,
            'courseid' => $courseid,
            'status' => 'completed'
        ]);

        if ($session) {
            $abilities[] = $session->ability;
            $test_count++;
        }
    }

    $avg_ability = !empty($abilities) ? array_sum($abilities) / count($abilities) : 0;

    $output .= html_writer::start_div('alert alert-info mt-4');
    $output .= html_writer::tag('strong', get_string('summary', 'local_adaptive_test_php') . ': ');
    $output .= get_string('average_ability', 'local_adaptive_test_php') . ": " . round($avg_ability, 2) . " | ";
    $output .= get_string('total_completed_tests', 'local_adaptive_test_php') . ": " . $test_count;
    $output .= html_writer::end_div();

    return $output;
}