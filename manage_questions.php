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
 * Manage questions page - view and edit IRT parameters
 *
 * @package    local_adaptive_test_php
 * @copyright  2026 GL_81
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/tablelib.php');
require_once(__DIR__ . '/lib.php');

use local_adaptive_test_php\engine\irt_engine;

$courseid = required_param('courseid', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$questionid = optional_param('questionid', 0, PARAM_INT);
$new_difficulty = optional_param('new_difficulty', null, PARAM_FLOAT);
$new_discrimination = optional_param('new_discrimination', null, PARAM_FLOAT);
$lock = optional_param('lock', null, PARAM_INT);
$categoryid = optional_param('categoryid', 0, PARAM_INT);

$course = get_course($courseid);
$context = context_course::instance($courseid);

require_login($course);
require_capability('local/adaptive_test_php:manage', $context);

$PAGE->set_url('/local/adaptive_test_php/manage_questions.php', ['courseid' => $courseid]);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('managequestions', 'local_adaptive_test_php'));
$PAGE->set_heading($course->fullname);
$PAGE->navbar->add(get_string('managequestions', 'local_adaptive_test_php'));

$engine = new irt_engine();

// Handle manual edit of question parameters
if ($action == 'edit' && $questionid && confirm_sesskey()) {
    require_capability('local/adaptive_test_php:configure', $context);

    global $DB;

    $params = $DB->get_record('local_adpt_php_q_params',
                              ['questionid' => $questionid, 'courseid' => $courseid]);

    if ($params) {
        if ($new_difficulty !== null) {
            $params->difficulty = $new_difficulty;
        }
        if ($new_discrimination !== null) {
            $params->discrimination = $new_discrimination;
        }
        if ($lock !== null) {
            $params->manually_locked = $lock;
        }
        $params->last_updated = time();
        $DB->update_record('local_adpt_php_q_params', $params);

        redirect(new moodle_url('/local/adaptive_test_php/manage_questions.php',
                                ['courseid' => $courseid, 'categoryid' => $categoryid]),
                 get_string('question_params_updated', 'local_adaptive_test_php'));
    }
}

// Get course settings
$settings = $DB->get_record('local_adpt_php_c_settings', ['courseid' => $courseid]);

// Get questions
$questions = local_adaptive_test_php_load_questions($courseid, $categoryid ?: null);

// Filter by category if selected
if ($categoryid) {
    $questions = array_filter($questions, function($q) use ($categoryid) {
        return $q->categoryid == $categoryid;
    });
}

// Get all question categories for filter
$context = context_course::instance($courseid);
$systemcontext = context_system::instance();
$categories = $DB->get_records_sql(
    "SELECT * FROM {question_categories}
     WHERE contextid = :coursecontext OR contextid = :systemcontext
     ORDER BY name ASC",
    ['coursecontext' => $context->id, 'systemcontext' => $systemcontext->id]
);

echo $OUTPUT->header();

// Category filter
echo html_writer::start_div('mb-3');
echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'form-inline']);
echo html_writer::input_hidden_params($PAGE->url, ['categoryid']);
echo html_writer::start_div('form-group mr-2');
echo html_writer::label(get_string('filter_by_category', 'local_adaptive_test_php'), 'categoryid', false, ['class' => 'mr-2']);
$cat_options = [0 => get_string('all_categories', 'local_adaptive_test_php')];
foreach ($categories as $cat) {
    $cat_options[$cat->id] = $cat->name;
}
echo html_writer::select($cat_options, 'categoryid', $categoryid, ['class' => 'form-control', 'onchange' => 'this.form.submit()']);
echo html_writer::end_div();
echo html_writer::end_tag('form');
echo html_writer::end_div();

// Statistics summary
$total_questions = count($questions);
$good_count = 0;
$poor_count = 0;
$calibrated_count = 0;
$total_answers = 0;

foreach ($questions as $q) {
    $total_answers += $q->answers_count;
    if ($q->answers_count >= 10) {
        $calibrated_count++;
        if ($q->discrimination >= 0.8) {
            $good_count++;
        } elseif ($q->discrimination <= 0.4) {
            $poor_count++;
        }
    }
}

echo html_writer::start_div('alert alert-info mb-4');
echo html_writer::tag('strong', get_string('statistics', 'local_adaptive_test_php') . ': ') . ' ';
echo get_string('total_questions', 'local_adaptive_test_php') . ": $total_questions | ";
echo get_string('calibrated_questions', 'local_adaptive_test_php') . ": $calibrated_count | ";
echo get_string('good_questions', 'local_adaptive_test_php') . ": $good_count | ";
echo get_string('poor_questions', 'local_adaptive_test_php') . ": $poor_count | ";
echo get_string('total_responses_stats', 'local_adaptive_test_php') . ": $total_answers";
echo html_writer::end_div();

// Build table
$table = new html_table();
$table->head = [
    get_string('id', 'local_adaptive_test_php'),
    get_string('question_text', 'local_adaptive_test_php'),
    get_string('discrimination_a', 'local_adaptive_test_php'),
    get_string('difficulty_b', 'local_adaptive_test_php'),
    get_string('guess_c', 'local_adaptive_test_php'),
    get_string('answers', 'local_adaptive_test_php'),
    get_string('percent_correct', 'local_adaptive_test_php'),
    get_string('status', 'local_adaptive_test_php'),
    get_string('actions', 'local_adaptive_test_php')
];
$table->attributes['class'] = 'generaltable table table-bordered table-hover';
$table->size = ['4%', '30%', '14%', '14%', '8%', '5%', '6%', '8%', '11%'];

foreach ($questions as $q) {
    $status = $engine->get_question_status($q->discrimination, $q->difficulty, $q->answers_count);

    $percent_correct = $q->answers_count > 0 ?
                       round($q->correct_count / $q->answers_count * 100, 1) : 0;

    // Status badge
    $status_badge = '';
    switch ($status['color']) {
        case 'success':
            $status_badge = html_writer::span('✓ ' . get_string('good_question', 'local_adaptive_test_php'), 'badge badge-success');
            break;
        case 'danger':
            $status_badge = html_writer::span('⚠️ ' . get_string('poor_question', 'local_adaptive_test_php'), 'badge badge-danger');
            break;
        case 'warning':
            $status_badge = html_writer::span('📈 ' . get_string('difficult_question', 'local_adaptive_test_php'), 'badge badge-warning');
            break;
        case 'info':
            $status_badge = html_writer::span('📉 ' . get_string('easy_question', 'local_adaptive_test_php'), 'badge badge-info');
            break;
        case 'secondary':
            $status_badge = html_writer::span('⟳ ' . get_string('calibrating', 'local_adaptive_test_php'), 'badge badge-secondary');
            break;
        default:
            $status_badge = html_writer::span('✓ ' . get_string('normal_question', 'local_adaptive_test_php'), 'badge badge-primary');
    }

    // Question link to edit in question bank
    $question_link = html_writer::link(
        new moodle_url('/question/bank/editquestion/question.php', [
            'id' => $q->id,
            'courseid' => $courseid
        ]),
        shorten_text($q->name, 60),
        ['target' => '_blank']
    );

    // Edit form for a parameter
    $edit_a_form = html_writer::start_tag('form', [
        'method' => 'post',
        'class' => 'form-inline d-inline',
        'style' => 'display: inline-block;'
    ]);
    $edit_a_form .= html_writer::input_hidden_params($PAGE->url, ['categoryid']);
    $edit_a_form .= html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'action',
        'value' => 'edit'
    ]);
    $edit_a_form .= html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'questionid',
        'value' => $q->id
    ]);
    $edit_a_form .= html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'sesskey',
        'value' => sesskey()
    ]);
    $edit_a_form .= html_writer::empty_tag('input', [
        'type' => 'number',
        'name' => 'new_discrimination',
        'value' => round($q->discrimination, 3),
        'step' => '0.01',
        'min' => '0.3',
        'max' => '3.0',
        'style' => 'width: 60px;',
        'class' => 'form-control form-control-sm'
    ]);
    $edit_a_form .= html_writer::empty_tag('input', [
        'type' => 'submit',
        'value' => get_string('save', 'local_adaptive_test_php'),
        'class' => 'btn btn-sm btn-outline-primary ml-1',
        'style' => 'font-size: 11px; padding: 2px 6px;'
    ]);
    $edit_a_form .= html_writer::end_tag('form');

    // Edit form for b parameter
    $edit_b_form = html_writer::start_tag('form', [
        'method' => 'post',
        'class' => 'form-inline d-inline',
        'style' => 'display: inline-block;'
    ]);
    $edit_b_form .= html_writer::input_hidden_params($PAGE->url, ['categoryid']);
    $edit_b_form .= html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'action',
        'value' => 'edit'
    ]);
    $edit_b_form .= html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'questionid',
        'value' => $q->id
    ]);
    $edit_b_form .= html_writer::empty_tag('input', [
        'type' => 'hidden',
        'name' => 'sesskey',
        'value' => sesskey()
    ]);
    $edit_b_form .= html_writer::empty_tag('input', [
        'type' => 'number',
        'name' => 'new_difficulty',
        'value' => round($q->difficulty, 3),
        'step' => '0.05',
        'min' => '-3.0',
        'max' => '3.0',
        'style' => 'width: 60px;',
        'class' => 'form-control form-control-sm'
    ]);
    $edit_b_form .= html_writer::empty_tag('input', [
        'type' => 'submit',
        'value' => get_string('save', 'local_adaptive_test_php'),
        'class' => 'btn btn-sm btn-outline-primary ml-1',
        'style' => 'font-size: 11px; padding: 2px 6px;'
    ]);
    $edit_b_form .= html_writer::end_tag('form');

    // Lock/Unlock button
    $lock_button = '';
    if (has_capability('local/adaptive_test_php:configure', $context)) {
        $new_lock_state = $q->manually_locked ? 0 : 1;
        $lock_label = $q->manually_locked ? get_string('unlock', 'local_adaptive_test_php') : get_string('lock', 'local_adaptive_test_php');
        $lock_class = $q->manually_locked ? 'btn-warning' : 'btn-secondary';

        $lock_button = html_writer::start_tag('form', [
            'method' => 'post',
            'class' => 'd-inline',
            'style' => 'display: inline-block;'
        ]);
        $lock_button .= html_writer::input_hidden_params($PAGE->url, ['categoryid']);
        $lock_button .= html_writer::empty_tag('input', [
            'type' => 'hidden',
            'name' => 'action',
            'value' => 'edit'
        ]);
        $lock_button .= html_writer::empty_tag('input', [
            'type' => 'hidden',
            'name' => 'questionid',
            'value' => $q->id
        ]);
        $lock_button .= html_writer::empty_tag('input', [
            'type' => 'hidden',
            'name' => 'sesskey',
            'value' => sesskey()
        ]);
        $lock_button .= html_writer::empty_tag('input', [
            'type' => 'hidden',
            'name' => 'lock',
            'value' => $new_lock_state
        ]);
        $lock_button .= html_writer::empty_tag('input', [
            'type' => 'submit',
            'value' => $lock_label,
            'class' => "btn btn-sm $lock_class ml-1",
            'style' => 'font-size: 11px; padding: 2px 6px;'
        ]);
        $lock_button .= html_writer::end_tag('form');
    }

    // Actions cell
    $actions = $lock_button;

    $row = [
        $q->id,
        $question_link,
        $edit_a_form,
        $edit_b_form,
        round($q->guess_factor, 3),
        $q->answers_count,
        $percent_correct . '%',
        $status_badge,
        $actions
    ];

    $table->data[] = $row;
}

// Color scale reference
echo html_writer::start_div('card mt-4');
echo html_writer::start_div('card-header');
echo html_writer::tag('strong', get_string('parameter_interpretation', 'local_adaptive_test_php'));
echo html_writer::end_div();
echo html_writer::start_div('card-body');
echo html_writer::start_tag('div', ['class' => 'row']);

echo html_writer::start_div('col-md-6');
echo html_writer::tag('strong', get_string('discrimination_a_title', 'local_adaptive_test_php'));
echo html_writer::start_tag('ul');
echo html_writer::tag('li', html_writer::span('≥ 1.2', 'badge badge-success') . ' - ' . get_string('excellent', 'local_adaptive_test_php'));
echo html_writer::tag('li', html_writer::span('0.8 - 1.2', 'badge badge-primary') . ' - ' . get_string('good', 'local_adaptive_test_php'));
echo html_writer::tag('li', html_writer::span('0.4 - 0.8', 'badge badge-warning') . ' - ' . get_string('moderate', 'local_adaptive_test_php'));
echo html_writer::tag('li', html_writer::span('≤ 0.4', 'badge badge-danger') . ' - ' . get_string('poor', 'local_adaptive_test_php'));
echo html_writer::end_tag('ul');
echo html_writer::end_div();

echo html_writer::start_div('col-md-6');
echo html_writer::tag('strong', get_string('difficulty_b_title', 'local_adaptive_test_php'));
echo html_writer::start_tag('ul');
echo html_writer::tag('li', html_writer::span('> 1.5', 'badge badge-warning') . ' - ' . get_string('very_difficult', 'local_adaptive_test_php'));
echo html_writer::tag('li', html_writer::span('0.5 to 1.5', 'badge badge-primary') . ' - ' . get_string('difficult', 'local_adaptive_test_php'));
echo html_writer::tag('li', html_writer::span('-0.5 to 0.5', 'badge badge-success') . ' - ' . get_string('medium', 'local_adaptive_test_php'));
echo html_writer::tag('li', html_writer::span('-1.5 to -0.5', 'badge badge-primary') . ' - ' . get_string('easy', 'local_adaptive_test_php'));
echo html_writer::tag('li', html_writer::span('< -1.5', 'badge badge-info') . ' - ' . get_string('very_easy', 'local_adaptive_test_php'));
echo html_writer::end_tag('ul');
echo html_writer::end_div();

echo html_writer::end_tag('div');
echo html_writer::end_div();
echo html_writer::end_div();

// Display the table if there are questions
if (empty($table->data)) {
    echo html_writer::div(get_string('no_questions_found', 'local_adaptive_test_php'),
                          'alert alert-warning');
} else {
    echo html_writer::table($table);
}

// Export buttons
echo html_writer::start_div('mt-3');
echo html_writer::link(
    new moodle_url('/local/adaptive_test_php/export_params.php', ['courseid' => $courseid, 'sesskey' => sesskey()]),
    get_string('export_parameters_csv', 'local_adaptive_test_php'),
    ['class' => 'btn btn-secondary']
);
echo html_writer::end_div();

echo $OUTPUT->footer();