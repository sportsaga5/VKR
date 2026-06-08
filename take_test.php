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
 * Take adaptive test page
 *
 * @package    local_adaptive_test_php
 * @copyright  2026 GL_81
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/questionlib.php');
require_once(__DIR__ . '/lib.php');

use local_adaptive_test_php\engine\irt_engine;

$courseid = required_param('courseid', PARAM_INT);
$sessionid = optional_param('sessionid', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$questionid = optional_param('questionid', 0, PARAM_INT);
$answer = optional_param('answer', '', PARAM_RAW);

$course = get_course($courseid);
$context = context_course::instance($courseid);

require_login($course);
require_capability('local/adaptive_test_php:take_test', $context);

$PAGE->set_url('/local/adaptive_test_php/take_test.php', ['courseid' => $courseid]);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('taketest', 'local_adaptive_test_php'));
$PAGE->set_heading($course->fullname);
$PAGE->navbar->add(get_string('taketest', 'local_adaptive_test_php'));

// Get course settings
global $DB;
$settings = $DB->get_record('local_adpt_php_c_settings', ['courseid' => $courseid]);

if (!$settings || !$settings->enabled) {
    throw new moodle_exception('adaptive_test_not_enabled', 'local_adaptive_test_php');
}

$engine = new irt_engine();

// Handle start new test
if ($action == 'start') {
    // Create new session
    $session = local_adaptive_test_php_get_session($USER->id, $courseid);

    // Clear any existing responses for this session
    $DB->delete_records('local_adpt_php_responses', ['sessionid' => $session->id]);

    // Reset session
    $session->ability = 0.0;
    $session->standard_error = 1.0;
    $session->questions_answered = 0;
    $session->status = 'in_progress';
    $session->timemodified = time();
    $DB->update_record('local_adpt_php_sessions', $session);

    redirect(new moodle_url('/local/adaptive_test_php/take_test.php',
                            ['sessionid' => $session->id, 'courseid' => $courseid]));
}

// Load session
if ($sessionid) {
    $session = $DB->get_record('local_adpt_php_sessions', ['id' => $sessionid]);
    if (!$session || $session->userid != $USER->id) {
        throw new moodle_exception('invalid_session', 'local_adaptive_test_php');
    }
} else {
    $session = local_adaptive_test_php_get_session($USER->id, $courseid);
}

// Handle answer submission
if ($questionid && $answer !== '' && confirm_sesskey()) {
    // Load question
    $question = $DB->get_record('question', ['id' => $questionid]);
    if (!$question) {
        throw new moodle_exception('invalid_question', 'local_adaptive_test_php');
    }

    // Load question parameters
    $params = $DB->get_record('local_adpt_php_q_params',
                              ['questionid' => $questionid, 'courseid' => $courseid]);

    if (!$params) {
        // Initialize parameters
        $guess_factor = local_adaptive_test_php_get_guess_factor($question);
        $params = new stdClass();
        $params->questionid = $questionid;
        $params->courseid = $courseid;
        $params->difficulty = 0.0;
        $params->discrimination = 1.0;
        $params->guess_factor = $guess_factor;
        $params->answers_count = 0;
        $params->correct_count = 0;
        $params->calibration_started = 0;
        $params->manually_locked = 0;
        $params->last_updated = time();
        $params->id = $DB->insert_record('local_adpt_php_q_params', $params);
    }

    // Check if answer is correct
    $is_correct = local_adaptive_test_php_check_answer($question, $answer);

    // Calculate predicted probability before update
    $predicted_prob = $engine->probability_correct(
        $session->ability,
        $params->discrimination,
        $params->difficulty,
        $params->guess_factor
    );

    // Save response
    local_adaptive_test_php_save_response(
        $session->id,
        $questionid,
        $is_correct,
        $session->ability,
        $params->difficulty,
        $params->discrimination,
        $predicted_prob
    );

    // Update question parameters (online calibration)
    $params = $engine->update_question_parameters(
        $params,
        $session->ability,
        $is_correct,
        $settings->auto_update_a,
        $settings->auto_update_b,
        $settings->calibration_threshold
    );

    // Save updated question parameters
    $DB->update_record('local_adpt_php_q_params', $params);

    // Load all responses for this session to update ability
    $responses = local_adaptive_test_php_get_responses($session->id);
    $responses_list = [];
    foreach ($responses as $resp) {
        $resp_obj = new stdClass();
        $resp_obj->is_correct = $resp->is_correct;
        $resp_obj->question_difficulty = $resp->question_difficulty;
        $resp_obj->question_discrimination = $resp->question_discrimination;
        $resp_obj->guess_factor = $params->guess_factor;
        $responses_list[] = $resp_obj;
    }

    // Update ability
    $ability_result = $engine->update_ability(
        $session->ability,
        $session->standard_error,
        count($responses_list),
        $responses_list
    );

    // Update session
    local_adaptive_test_php_update_session(
        $session->id,
        $ability_result['ability'],
        $ability_result['se'],
        count($responses_list)
    );

    // Refresh session data
    $session = $DB->get_record('local_adpt_php_sessions', ['id' => $sessionid]);

    // Check if test should stop
    $should_stop = $engine->should_stop(
        $session->questions_answered,
        $session->standard_error,
        $settings->min_questions,
        $settings->max_questions,
        $settings->target_se
    );

    if ($should_stop) {
        $session->status = 'completed';
        $DB->update_record('local_adpt_php_sessions', $session);
        redirect(new moodle_url('/local/adaptive_test_php/report.php',
                                ['sessionid' => $session->id, 'courseid' => $courseid]));
    }

    // Redirect to next question
    redirect(new moodle_url('/local/adaptive_test_php/take_test.php',
                            ['sessionid' => $session->id, 'courseid' => $courseid]));
}

// Check if test is already completed
if ($session->status == 'completed') {
    redirect(new moodle_url('/local/adaptive_test_php/report.php',
                            ['sessionid' => $session->id, 'courseid' => $courseid]));
}

// Load already answered question IDs
$answered_responses = local_adaptive_test_php_get_responses($session->id);
$answered_question_ids = [];
foreach ($answered_responses as $resp) {
    $answered_question_ids[] = $resp->questionid;
}

// Load available questions from question bank
$questions = local_adaptive_test_php_load_questions($courseid, $settings->questioncategoryid);

if (empty($questions)) {
    echo $OUTPUT->header();
    echo html_writer::div('No questions available for this test. ' .
                         'Please ask your teacher to add questions to the question bank.',
                         'alert alert-danger');
    echo html_writer::link(
        new moodle_url('/course/view.php', ['id' => $courseid]),
        'Return to course',
        ['class' => 'btn btn-primary']
    );
    echo $OUTPUT->footer();
    exit;
}

// Select next question
$next_question = $engine->select_next_question(
    $questions,
    $session->ability,
    $answered_question_ids
);

if (!$next_question) {
    // No more questions, complete test
    $session->status = 'completed';
    $DB->update_record('local_adpt_php_sessions', $session);
    redirect(new moodle_url('/local/adaptive_test_php/report.php',
                            ['sessionid' => $session->id, 'courseid' => $courseid]));
}

// Load question answers
$question_answers = $DB->get_records('question_answers', ['question' => $next_question->id], 'fraction DESC');

// Get current question parameters
$question_params = $DB->get_record('local_adpt_php_q_params',
                                   ['questionid' => $next_question->id, 'courseid' => $courseid]);

if (!$question_params) {
    $guess_factor = local_adaptive_test_php_get_guess_factor($next_question);
    $question_params = new stdClass();
    $question_params->difficulty = 0.0;
    $question_params->discrimination = 1.0;
    $question_params->guess_factor = $guess_factor;
}

// Calculate expected probability for display
$expected_prob = $engine->probability_correct(
    $session->ability,
    $question_params->discrimination,
    $question_params->difficulty,
    $question_params->guess_factor
);

echo $OUTPUT->header();

// Progress indicator
$progress_percent = min(100, round($session->questions_answered / $settings->max_questions * 100));
$precision_percent = round((1 - $session->standard_error) * 100, 1);

echo html_writer::start_div('card mb-4');
echo html_writer::start_div('card-header bg-primary text-white');
echo html_writer::tag('strong', 'Test Progress');
echo html_writer::end_div();
echo html_writer::start_div('card-body');

// Progress bar
echo html_writer::start_div('mb-3');
echo html_writer::tag('div', '', [
    'class' => 'progress',
    'style' => 'height: 30px;'
]);
echo html_writer::tag('div', "{$session->questions_answered} / {$settings->max_questions} questions", [
    'class' => 'progress-bar progress-bar-striped bg-success',
    'role' => 'progressbar',
    'style' => "width: {$progress_percent}%;",
    'aria-valuenow' => $progress_percent,
    'aria-valuemin' => 0,
    'aria-valuemax' => 100
]);
echo html_writer::end_div();

// Stats row
echo html_writer::start_div('row text-center');
echo html_writer::start_div('col-md-4');
echo html_writer::tag('strong', 'Current Ability (θ)');
echo html_writer::tag('div', round($session->ability, 3), ['class' => 'h4']);
echo html_writer::end_div();

echo html_writer::start_div('col-md-4');
echo html_writer::tag('strong', 'Measurement Precision');
echo html_writer::tag('div', "{$precision_percent}%", ['class' => 'h4']);
echo html_writer::end_div();

echo html_writer::start_div('col-md-4');
echo html_writer::tag('strong', 'Target Precision');
echo html_writer::tag('div', round((1 - $settings->target_se) * 100, 1) . '%', ['class' => 'h4']);
echo html_writer::end_div();
echo html_writer::end_div();

echo html_writer::end_div();
echo html_writer::end_div();

// Question card
echo html_writer::start_div('card mb-4');
echo html_writer::start_div('card-header bg-info text-white');
echo html_writer::tag('strong', "Question " . ($session->questions_answered + 1));
echo html_writer::end_div();
echo html_writer::start_div('card-body');

// Question text
echo html_writer::tag('h4', format_text($next_question->questiontext, FORMAT_HTML), ['class' => 'mb-4']);

// Answer form
echo html_writer::start_tag('form', [
    'method' => 'post',
    'action' => new moodle_url('/local/adaptive_test_php/take_test.php', [
        'sessionid' => $session->id,
        'courseid' => $courseid,
        'questionid' => $next_question->id
    ]),
    'id' => 'answer-form'
]);

echo html_writer::empty_tag('input', [
    'type' => 'hidden',
    'name' => 'sesskey',
    'value' => sesskey()
]);

// Display answer options based on question type
if ($next_question->qtype == 'multichoice') {
    echo html_writer::start_div('list-group mb-4');

    $answer_letter = 'A';
    foreach ($question_answers as $answer) {
        $answer_text = format_text($answer->answer, FORMAT_HTML);
        $answer_value = $answer->id;

        echo html_writer::start_div('list-group-item');
        echo html_writer::start_tag('label', ['class' => 'd-block cursor-pointer']);
        echo html_writer::empty_tag('input', [
            'type' => 'radio',
            'name' => 'answer',
            'value' => $answer_value,
            'class' => 'mr-3',
            'required' => true
        ]);
        echo html_writer::tag('strong', $answer_letter . '. ', ['class' => 'mr-2']);
        echo $answer_text;
        echo html_writer::end_tag('label');
        echo html_writer::end_div();

        $answer_letter++;
    }

    echo html_writer::end_div();

} elseif ($next_question->qtype == 'truefalse') {
    echo html_writer::start_div('list-group mb-4');

    echo html_writer::start_div('list-group-item');
    echo html_writer::start_tag('label', ['class' => 'd-block cursor-pointer']);
    echo html_writer::empty_tag('input', [
        'type' => 'radio',
        'name' => 'answer',
        'value' => 'true',
        'class' => 'mr-3',
        'required' => true
    ]);
    echo 'True';
    echo html_writer::end_tag('label');
    echo html_writer::end_div();

    echo html_writer::start_div('list-group-item');
    echo html_writer::start_tag('label', ['class' => 'd-block cursor-pointer']);
    echo html_writer::empty_tag('input', [
        'type' => 'radio',
        'name' => 'answer',
        'value' => 'false',
        'class' => 'mr-3',
        'required' => true
    ]);
    echo 'False';
    echo html_writer::end_tag('label');
    echo html_writer::end_div();

    echo html_writer::end_div();
}

// Submit button
echo html_writer::empty_tag('input', [
    'type' => 'submit',
    'value' => 'Submit Answer',
    'class' => 'btn btn-success btn-lg'
]);

echo html_writer::end_tag('form');

echo html_writer::end_div();
echo html_writer::end_div();

// Information panel
echo html_writer::start_div('card');
echo html_writer::start_div('card-header bg-secondary text-white');
echo html_writer::tag('strong', 'Information');
echo html_writer::end_div();
echo html_writer::start_div('card-body small text-muted');

echo html_writer::tag('p', '✓ The test adapts to your knowledge level.');
echo html_writer::tag('p', '✓ Answer honestly for the most accurate assessment.');
echo html_writer::tag('p', '✓ The test will end when sufficient precision is achieved ' .
                     "(minimum {$settings->min_questions}, maximum {$settings->max_questions} questions).");

// Debug information for teachers (only visible to teachers)
if (has_capability('local/adaptive_test_php:manage', $context)) {
    echo html_writer::tag('hr', '');
    echo html_writer::tag('strong', 'Debug Information (Teacher Only)');
    echo html_writer::start_tag('pre', ['class' => 'mt-2 p-2 bg-light']);
    echo "Question ID: {$next_question->id}\n";
    echo "Difficulty (b): " . round($question_params->difficulty, 4) . "\n";
    echo "Discrimination (a): " . round($question_params->discrimination, 4) . "\n";
    echo "Guess factor (c): " . round($question_params->guess_factor, 4) . "\n";
    echo "Expected probability P(θ): " . round($expected_prob, 4) . "\n";
    echo "Current ability (θ): " . round($session->ability, 4) . "\n";
    echo "Standard error: " . round($session->standard_error, 4) . "\n";
    echo "Answers count for this question: {$question_params->answers_count}\n";
    if ($question_params->manually_locked) {
        echo "Status: MANUALLY LOCKED (auto-update disabled)\n";
    }
    echo html_writer::end_tag('pre');
}

echo html_writer::end_div();
echo html_writer::end_div();

echo $OUTPUT->footer();

/**
 * Check if student answer is correct
 *
 * @param object $question Question object
 * @param string $answer Student's answer
 * @return bool True if correct
 */