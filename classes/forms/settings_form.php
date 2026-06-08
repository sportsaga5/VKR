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
 * Settings form for Adaptive Test plugin
 *
 * @package    local_adaptive_test_php
 * @copyright  2026 GL_81
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_adaptive_test_php\forms;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use moodleform;

class settings_form extends moodleform {

    protected function definition() {
        global $DB;

        $mform = $this->_form;
        $courseid = $this->_customdata['courseid'];

        // Скрытое поле для courseid
        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);
        $mform->setDefault('courseid', $courseid);

        // Load existing settings if any
        $settings = $DB->get_record('local_adpt_php_c_settings', ['courseid' => $courseid]);

        // Header
        $mform->addElement('header', 'general', get_string('course_settings', 'local_adaptive_test_php'));

        // Enable adaptive test
        $mform->addElement('advcheckbox', 'enabled', get_string('enable_adaptive_test', 'local_adaptive_test_php'));
        if ($settings) {
            $mform->setDefault('enabled', $settings->enabled);
        }

        // Question category selector
        $categories = $this->get_question_categories($courseid);
        $mform->addElement('select', 'questioncategoryid', get_string('question_category', 'local_adaptive_test_php'), $categories);
        $mform->addHelpButton('questioncategoryid', 'question_category', 'local_adaptive_test_php');
        if ($settings && $settings->questioncategoryid) {
            $mform->setDefault('questioncategoryid', $settings->questioncategoryid);
        }

        // Test parameters
        $mform->addElement('header', 'test_params', get_string('test_parameters', 'local_adaptive_test_php'));

        $mform->addElement('text', 'min_questions', get_string('min_questions', 'local_adaptive_test_php'));
        $mform->setType('min_questions', PARAM_INT);
        $mform->setDefault('min_questions', $settings->min_questions ?? 10);
        $mform->addRule('min_questions', null, 'required', null, 'client');

        $mform->addElement('text', 'max_questions', get_string('max_questions', 'local_adaptive_test_php'));
        $mform->setType('max_questions', PARAM_INT);
        $mform->setDefault('max_questions', $settings->max_questions ?? 30);
        $mform->addRule('max_questions', null, 'required', null, 'client');

        $mform->addElement('text', 'target_se', get_string('target_se', 'local_adaptive_test_php'));
        $mform->setType('target_se', PARAM_FLOAT);
        $mform->setDefault('target_se', $settings->target_se ?? 0.3);
        $mform->addRule('target_se', null, 'required', null, 'client');

        $mform->addElement('text', 'calibration_threshold', get_string('calibration_threshold', 'local_adaptive_test_php'));
        $mform->setType('calibration_threshold', PARAM_INT);
        $mform->setDefault('calibration_threshold', $settings->calibration_threshold ?? 10);
        $mform->addHelpButton('calibration_threshold', 'calibration_threshold', 'local_adaptive_test_php');

        // Auto-update settings
        $mform->addElement('header', 'auto_update', get_string('auto_update', 'local_adaptive_test_php'));

        $mform->addElement('advcheckbox', 'auto_update_a', get_string('update_a', 'local_adaptive_test_php'));
        if ($settings) {
            $mform->setDefault('auto_update_a', $settings->auto_update_a);
        } else {
            $mform->setDefault('auto_update_a', 1);
        }

        $mform->addElement('advcheckbox', 'auto_update_b', get_string('update_b', 'local_adaptive_test_php'));
        if ($settings) {
            $mform->setDefault('auto_update_b', $settings->auto_update_b);
        } else {
            $mform->setDefault('auto_update_b', 1);
        }

        // Action buttons
        $this->add_action_buttons();
    }

    /**
     * Get question categories for a course
     *
     * @param int $courseid Course ID
     * @return array Category name => ID
     */
    private function get_question_categories($courseid) {
    global $DB;

    // Get course context
    $coursecontext = \context_course::instance($courseid);

    // Get system context (for categories shared across site)
    $systemcontext = \context_system::instance();

    // Get categories for this course context and system context
    $sql = "SELECT qc.*
            FROM {question_categories} qc
            WHERE qc.contextid = :coursecontext OR qc.contextid = :systemcontext
            ORDER BY qc.name ASC";

    $categories = $DB->get_records_sql($sql, [
        'coursecontext' => $coursecontext->id,
        'systemcontext' => $systemcontext->id
    ]);

    $options = ['' => get_string('all_categories', 'local_adaptive_test_php')];
    foreach ($categories as $cat) {
        $options[$cat->id] = $cat->name;
    }

    return $options;
}

    /**
     * Validation for form data
     *
     * @param array $data Form data
     * @param array $files Uploaded files
     * @return array Errors
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if ($data['min_questions'] <= 0) {
            $errors['min_questions'] = 'Minimum questions must be greater than 0';
        }

        if ($data['max_questions'] < $data['min_questions']) {
            $errors['max_questions'] = 'Maximum questions must be greater than or equal to minimum questions';
        }

        if ($data['target_se'] <= 0 || $data['target_se'] > 1) {
            $errors['target_se'] = 'Target standard error must be between 0 and 1';
        }

        if ($data['calibration_threshold'] < 5) {
            $errors['calibration_threshold'] = 'Calibration threshold should be at least 5';
        }

        return $errors;
    }
}