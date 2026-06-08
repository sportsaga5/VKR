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
 * Course settings for Adaptive Test plugin
 *
 * @package    local_adaptive_test_php
 * @copyright  2026 GL_81
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once(__DIR__ . '/lib.php');
require_once(__DIR__ . '/classes/forms/settings_form.php');

$courseid = required_param('courseid', PARAM_INT);
$coursecontext = context_course::instance($courseid);

require_login($courseid);
require_capability('local/adaptive_test_php:configure', $coursecontext);

$PAGE->set_url('/local/adaptive_test_php/course_settings.php', ['courseid' => $courseid]);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('settings', 'local_adaptive_test_php'));
$PAGE->set_heading($COURSE->fullname);

// Create the settings form
$mform = new \local_adaptive_test_php\forms\settings_form(null, ['courseid' => $courseid]);

// Process form submission
if ($mform->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]));
} else if ($data = $mform->get_data()) {
    // Save settings to database
    global $DB;

    $record = $DB->get_record('local_adpt_php_c_settings', ['courseid' => $courseid]);

    $settings_data = [
        'courseid' => $courseid,
        'enabled' => $data->enabled ? 1 : 0,
        'questioncategoryid' => $data->questioncategoryid ?? null,
        'min_questions' => $data->min_questions,
        'max_questions' => $data->max_questions,
        'target_se' => $data->target_se,
        'calibration_threshold' => $data->calibration_threshold,
        'auto_update_a' => isset($data->auto_update_a) ? 1 : 0,
        'auto_update_b' => isset($data->auto_update_b) ? 1 : 0
    ];

    if ($record) {
        $settings_data['id'] = $record->id;
        $DB->update_record('local_adpt_php_c_settings', (object)$settings_data);
    } else {
        $DB->insert_record('local_adpt_php_c_settings', (object)$settings_data);
    }

    redirect(new moodle_url('/local/adaptive_test_php/course_settings.php', ['courseid' => $courseid]),
             get_string('settings_saved', 'local_adaptive_test_php'));
}

// Display the form
echo $OUTPUT->header();
$mform->display();
echo $OUTPUT->footer();