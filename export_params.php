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
 * Export question parameters to CSV
 *
 * @package    local_adaptive_test_php
 * @copyright  2026 GL_81
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$courseid = required_param('courseid', PARAM_INT);
$categoryid = optional_param('categoryid', 0, PARAM_INT);

$course = get_course($courseid);
$context = context_course::instance($courseid);

require_login($course);
require_capability('local/adaptive_test_php:manage', $context);
require_sesskey();

// Load questions
$questions = local_adaptive_test_php_load_questions($courseid, $categoryid ?: null);

// Filter by category if needed
if ($categoryid) {
    $questions = array_filter($questions, function($q) use ($categoryid) {
        return $q->categoryid == $categoryid;
    });
}

// Prepare CSV data
$filename = "adaptive_test_params_course_{$courseid}_" . date('Ymd_His') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Create output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Headers
fputcsv($output, [
    'Question ID',
    'Question Name',
    'Question Text',
    'Question Type',
    'Category',
    'Discrimination (a)',
    'Difficulty (b)',
    'Guess Factor (c)',
    'Answers Count',
    'Correct Count',
    'Percent Correct',
    'Calibration Started',
    'Manually Locked',
    'Last Updated',
    'Status'
]);

use local_adaptive_test_php\engine\irt_engine;
$engine = new irt_engine();

// Data rows
foreach ($questions as $q) {
    $percent_correct = $q->answers_count > 0 ?
                       round($q->correct_count / $q->answers_count * 100, 1) : 0;

    $status = $engine->get_question_status($q->discrimination, $q->difficulty, $q->answers_count);

    fputcsv($output, [
        $q->id,
        $q->name,
        strip_tags($q->questiontext),
        $q->qtype,
        $q->categoryname ?? 'General',
        round($q->discrimination, 4),
        round($q->difficulty, 4),
        round($q->guess_factor, 4),
        $q->answers_count,
        $q->correct_count,
        $percent_correct,
        $q->calibration_started ? 'Yes' : 'No',
        $q->manually_locked ? 'Yes' : 'No',
        $q->last_updated ? date('Y-m-d H:i:s', $q->last_updated) : '',
        $status['message']
    ]);
}

fclose($output);
exit;