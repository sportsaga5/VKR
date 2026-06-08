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
 * Language strings for Adaptive Test plugin
 *
 * @package    local_adaptive_test_php
 * @copyright  2026 GL_81
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Adaptive Test';
$string['adaptive_test'] = 'Adaptive Test';
$string['adaptivetest'] = 'Adaptive Test';

// Capabilities
$string['adaptive_test_php:take_test'] = 'Take adaptive test';
$string['adaptive_test_php:manage'] = 'Manage adaptive test questions';
$string['adaptive_test_php:configure'] = 'Configure adaptive test settings';
$string['adaptive_test_php:viewreports'] = 'View adaptive test reports';

// Pages
$string['taketest'] = 'Take Test';
$string['managequestions'] = 'Manage Questions';
$string['reports'] = 'Reports';
$string['settings'] = 'Settings';

// IRT parameters
$string['difficulty'] = 'Difficulty (b)';
$string['discrimination'] = 'Discrimination (a)';
$string['guess_factor'] = 'Guess factor (c)';
$string['ability'] = 'Ability (θ)';
$string['standard_error'] = 'Standard Error (SE)';

// Question management table
$string['question'] = 'Question';
$string['answers_count'] = 'Answers';
$string['correct_percent'] = '% Correct';
$string['status'] = 'Status';
$string['expert_values'] = 'Expert values';
$string['manual_lock'] = 'Manual lock';
$string['calibrating'] = 'Calibrating';
$string['good_question'] = 'Good';
$string['poor_question'] = 'Poor (low discrimination)';
$string['difficult_question'] = 'Difficult';
$string['easy_question'] = 'Easy';
$string['insufficient_data'] = 'Insufficient data';

// Test taking
$string['start_test'] = 'Start Adaptive Test';
$string['continue_test'] = 'Continue Test';
$string['next_question'] = 'Next Question';
$string['test_complete'] = 'Test Complete';
$string['your_result'] = 'Your Result';
$string['ability_level'] = 'Your knowledge level';
$string['accuracy'] = 'Accuracy';
$string['questions_answered'] = 'Questions answered';
$string['recommendations'] = 'Recommendations';

// Settings
$string['course_settings'] = 'Course Settings';
$string['enable_adaptive_test'] = 'Enable adaptive test for this course';
$string['question_category'] = 'Question category';
$string['min_questions'] = 'Minimum questions';
$string['max_questions'] = 'Maximum questions';
$string['target_se'] = 'Target standard error';
$string['calibration_threshold'] = 'Calibration threshold (answers)';
$string['auto_update'] = 'Automatic updates';
$string['update_a'] = 'Update discrimination (a) automatically';
$string['update_b'] = 'Update difficulty (b) automatically';

// Errors and messages
$string['no_questions_found'] = 'No questions found in selected category';
$string['test_already_started'] = 'You already have an active test session';
$string['settings_saved'] = 'Settings saved successfully';
$string['question_params_updated'] = 'Question parameters updated successfully';
$string['insufficient_permission'] = 'Insufficient permission';

// Дополнительные строки для формы настроек
$string['all_categories'] = 'All categories';
$string['test_parameters'] = 'Test Parameters';
$string['question_category_help'] = 'Select which question category to use for the test';
$string['calibration_threshold_help'] = 'Number of answers required before the system starts calibrating discrimination (a) parameter';

// Main page
$string['adaptive_knowledge_test'] = 'Adaptive Knowledge Test';
$string['test_description'] = 'This test adapts to your knowledge level. The system will select questions based on your responses.';
$string['start_new_test'] = 'Start New Test';
$string['continue_test'] = 'Continue Test';
$string['unfinished_session'] = 'You have an unfinished test session.';
$string['questions_answered'] = 'Questions answered';
$string['current_estimate'] = 'Current estimate';
$string['precision'] = 'Precision';
$string['adaptive_test_not_enabled_message'] = 'Adaptive test is not enabled for this course. Click the button below to configure it.';
$string['configure_adaptive_test'] = 'Configure Adaptive Test';

// Statistics
$string['enrolled_students'] = 'Enrolled Students';
$string['completed_tests'] = 'Completed Tests';
$string['total_responses'] = 'Total Responses';
$string['avg_ability'] = 'Avg Ability (θ)';

// Teacher tools
$string['teacher_tools'] = 'Teacher Tools';
$string['manage_question_params'] = 'Manage Question Parameters';
$string['view_reports'] = 'View Reports';
$string['course_settings'] = 'Course settings';

// Report page
$string['student_reports_overview'] = 'Student Reports Overview';
$string['student'] = 'Student';
$string['last_test_date'] = 'Last Test Date';
$string['precision_short'] = 'Precision';
$string['questions'] = 'Questions';
$string['actions'] = 'Actions';
$string['view_report'] = 'View Report';
$string['no_test_taken'] = 'No test taken';
$string['summary'] = 'Summary';
$string['average_ability'] = 'Average ability';
$string['total_completed_tests'] = 'Total completed tests';
$string['no_students_enrolled'] = 'No students enrolled in this course.';

// Report page strings
$string['test_report'] = 'Test Report';
$string['student_label'] = 'Student';
$string['completed_label'] = 'Completed';
$string['knowledge_assessment'] = 'Knowledge Assessment';
$string['ability_score'] = 'Ability Score (θ)';
$string['percentile_label'] = 'Percentile';
$string['statistics_label'] = 'Statistics';
$string['questions_answered_label'] = 'Questions Answered';
$string['accuracy_label'] = 'Accuracy';
$string['measurement_label'] = 'Measurement';
$string['precision_label'] = 'Precision';
$string['standard_error_label'] = 'Standard Error';
$string['topic_performance'] = 'Topic Performance';
$string['topic'] = 'Topic';
$string['correct_label'] = 'Correct';
$string['total_label'] = 'Total';
$string['percentage_label'] = 'Percentage';
$string['response_history'] = 'Response History';
$string['number'] = '#';
$string['question_label'] = 'Question';
$string['correct_short'] = 'Correct?';
$string['ability_at_time'] = 'θ at time';
$string['question_b'] = 'Question b';
$string['question_a'] = 'Question a';
$string['predicted_p'] = 'Predicted P';
$string['back_to_main'] = '← Back to main page';
$string['export_csv'] = 'Export to CSV';
$string['student_reports_overview'] = 'Student Reports Overview';
$string['student'] = 'Student';
$string['last_test_date'] = 'Last Test Date';
$string['precision_short'] = 'Precision';
$string['questions'] = 'Questions';
$string['actions'] = 'Actions';
$string['view_report'] = 'View Report';
$string['no_test_taken'] = 'No test taken';
$string['summary'] = 'Summary';
$string['average_ability'] = 'Average ability';
$string['total_completed_tests'] = 'Total completed tests';
$string['no_students_enrolled'] = 'No students enrolled in this course.';

// Manage questions page
$string['filter_by_category'] = 'Filter by category:';
$string['statistics'] = 'Statistics';
$string['total_questions'] = 'Total questions';
$string['calibrated_questions'] = 'Calibrated (10+ answers)';
$string['good_questions'] = 'Good questions (a ≥ 0.8)';
$string['poor_questions'] = 'Poor questions (a ≤ 0.4)';
$string['total_responses_stats'] = 'Total responses';
$string['id'] = 'ID';
$string['question_text'] = 'Question';
$string['discrimination_a'] = 'Discrimination (a)';
$string['difficulty_b'] = 'Difficulty (b)';
$string['guess_c'] = 'Guess (c)';
$string['answers'] = 'Answers';
$string['percent_correct'] = '% Correct';
$string['status'] = 'Status';
$string['actions'] = 'Actions';
$string['save'] = 'Save';
$string['lock'] = 'Lock';
$string['unlock'] = 'Unlock';
$string['parameter_interpretation'] = 'Parameter Interpretation';
$string['discrimination_a_title'] = 'Discrimination (a)';
$string['difficulty_b_title'] = 'Difficulty (b)';
$string['excellent'] = 'Excellent (strongly separates students)';
$string['good'] = 'Good';
$string['moderate'] = 'Moderate';
$string['poor'] = 'Poor (consider revising or removing)';
$string['very_difficult'] = 'Very difficult (few students answer correctly)';
$string['difficult'] = 'Difficult';
$string['medium'] = 'Medium';
$string['easy'] = 'Easy';
$string['very_easy'] = 'Very easy (most students answer correctly)';
$string['no_questions_found'] = 'No questions found in this course. Please create questions in the question bank first.';
$string['export_parameters_csv'] = '📥 Export parameters to CSV';
$string['normal_question'] = 'Normal';
$string['calibrating'] = 'Calibrating';