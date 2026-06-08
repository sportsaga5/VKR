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
 * Export test report to CSV or PDF
 *
 * @package    local_adaptive_test_php
 * @copyright  2026 GL_81
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$sessionid = required_param('sessionid', PARAM_INT);
$courseid = required_param('courseid', PARAM_INT);
$format = required_param('format', PARAM_ALPHA);

$course = get_course($courseid);
$context = context_course::instance($courseid);

require_login($course);

$session = $DB->get_record('local_adpt_php_sessions', ['id' => $sessionid]);

if (!$session) {
    throw new moodle_exception('invalid_session', 'local_adaptive_test_php');
}

$is_owner = ($session->userid == $USER->id);
$is_teacher = has_capability('local/adaptive_test_php:viewreports', $context);

if (!$is_owner && !$is_teacher) {
    throw new moodle_exception('cannotexportreport', 'local_adaptive_test_php');
}

// Load data
$responses = local_adaptive_test_php_get_responses($sessionid);
$questions = local_adaptive_test_php_load_questions($courseid);
$report = local_adaptive_test_php_generate_report($session, $responses, $questions);
$user = $DB->get_record('user', ['id' => $session->userid]);

if ($format == 'csv') {
    export_csv($report, $responses, $questions, $user, $session, $course);
} elseif ($format == 'pdf') {
    export_pdf($report, $responses, $questions, $user, $session, $course);
} else {
    throw new moodle_exception('invalidformat', 'local_adaptive_test_php');
}

/**
 * Export report as CSV
 */
function export_csv($report, $responses, $questions, $user, $session, $course) {
    $filename = "adaptive_test_report_{$user->id}_{$session->id}_" . date('Ymd_His') . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // Summary section
    fputcsv($output, ['ADAPTIVE TEST REPORT']);
    fputcsv($output, ['']);
    fputcsv($output, ['Student:', fullname($user)]);
    fputcsv($output, ['Course:', $course->fullname]);
    fputcsv($output, ['Date:', userdate($session->timemodified)]);
    fputcsv($output, ['']);

    fputcsv($output, ['RESULTS SUMMARY']);
    fputcsv($output, ['Ability Score (θ):', $report['ability']]);
    fputcsv($output, ['Percentile:', $report['ability_percentile'] . '%']);
    fputcsv($output, ['Standard Error:', $report['standard_error']]);
    fputcsv($output, ['Questions Answered:', $report['questions_answered']]);
    fputcsv($output, ['Correct Answers:', $report['correct_count']]);
    fputcsv($output, ['Accuracy:', $report['accuracy'] . '%']);
    fputcsv($output, ['']);

    // Recommendations
    fputcsv($output, ['RECOMMENDATIONS']);
    foreach ($report['recommendations'] as $rec) {
        fputcsv($output, ['- ' . $rec]);
    }
    fputcsv($output, ['']);

    // Topic performance
    if (!empty($report['topic_performance'])) {
        fputcsv($output, ['TOPIC PERFORMANCE']);
        fputcsv($output, ['Topic', 'Correct', 'Total', 'Percentage']);
        foreach ($report['topic_performance'] as $topic => $data) {
            fputcsv($output, [$topic, $data['correct'], $data['total'], $data['percentage'] . '%']);
        }
        fputcsv($output, ['']);
    }

    // Response history
    fputcsv($output, ['RESPONSE HISTORY']);
    fputcsv($output, ['#', 'Question ID', 'Question', 'Correct', 'Ability (θ)', 'Question b', 'Question a', 'Predicted P']);

    $question_map = [];
    foreach ($questions as $q) {
        $question_map[$q->id] = $q;
    }

    $question_num = 1;
    foreach ($responses as $response) {
        $q = $question_map[$response->questionid] ?? null;
        $question_text = $q ? strip_tags($q->questiontext) : "Question {$response->questionid}";
        $question_text = shorten_text($question_text, 100);

        fputcsv($output, [
            $question_num++,
            $response->questionid,
            $question_text,
            $response->is_correct ? 'Yes' : 'No',
            round($response->ability_at_time, 3),
            round($response->question_difficulty, 3),
            round($response->question_discrimination, 3),
            round($response->predicted_probability, 3)
        ]);
    }

    fclose($output);
}

/**
 * Export report as PDF (using TCPDF or similar)
 */
function export_pdf($report, $responses, $questions, $user, $session, $course) {
    global $CFG;

    // Check if TCPDF is available
    $tcpdf_path = $CFG->libdir . '/tcpdf/tcpdf.php';
    if (!file_exists($tcpdf_path)) {
        // Fallback to HTML export if TCPDF not available
        export_html($report, $responses, $questions, $user, $session, $course);
        return;
    }

    require_once($tcpdf_path);

    $filename = "adaptive_test_report_{$user->id}_{$session->id}_" . date('Ymd_His') . ".pdf";

    // Create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

    // Set document information
    $pdf->SetCreator('Moodle Adaptive Test Plugin');
    $pdf->SetAuthor('Adaptive Test System');
    $pdf->SetTitle('Adaptive Test Report - ' . fullname($user));
    $pdf->SetSubject('Adaptive Test Results');

    // Remove default header/footer
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);

    // Add a page
    $pdf->AddPage();

    // Set font
    $pdf->SetFont('helvetica', '', 12);

    // Build HTML content
    $html = '
    <style>
        h1 { color: #2c3e50; }
        h2 { color: #3498db; margin-top: 20px; }
        .summary-box { background-color: #f8f9fa; padding: 10px; margin-bottom: 20px; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
        th { background-color: #3498db; color: white; padding: 8px; text-align: left; }
        td { border: 1px solid #ddd; padding: 8px; }
        .correct { color: green; }
        .incorrect { color: red; }
        .recommendation { background-color: #fff3cd; padding: 10px; margin: 10px 0; }
    </style>

    <h1>Adaptive Test Report</h1>

    <div class="summary-box">
        <p><strong>Student:</strong> ' . fullname($user) . '</p>
        <p><strong>Course:</strong> ' . $course->fullname . '</p>
        <p><strong>Date:</strong> ' . userdate($session->timemodified) . '</p>
    </div>

    <h2>Results Summary</h2>
    <table>
        <tr><th>Metric</th><th>Value</th></tr>
        <tr><td>Ability Score (θ)</td><td>' . $report['ability'] . '</td></tr>
        <tr><td>Percentile</td><td>' . $report['ability_percentile'] . '%</td></tr>
        <tr><td>Standard Error</td><td>' . $report['standard_error'] . '</td></tr>
        <tr><td>Questions Answered</td><td>' . $report['questions_answered'] . '</td></tr>
        <tr><td>Correct Answers</td><td>' . $report['correct_count'] . '</td></tr>
        <tr><td>Accuracy</td><td>' . $report['accuracy'] . '%</td></tr>
    </table>

    <h2>Recommendations</h2>
    <div class="recommendation">';

    foreach ($report['recommendations'] as $rec) {
        $html .= '<p>• ' . htmlspecialchars($rec) . '</p>';
    }

    $html .= '</div>';

    // Topic performance
    if (!empty($report['topic_performance'])) {
        $html .= '<h2>Topic Performance</h2>
        <table>
            <tr><th>Topic</th><th>Correct</th><th>Total</th><th>Percentage</th></tr>';

        foreach ($report['topic_performance'] as $topic => $data) {
            $html .= '<tr>
                <td>' . htmlspecialchars($topic) . '</td>
                <td>' . $data['correct'] . '</td>
                <td>' . $data['total'] . '</td>
                <td>' . $data['percentage'] . '%</td>
            </tr>';
        }

        $html .= '</table>';
    }

    // Response history (limited for PDF)
    $html .= '<h2>Response History</h2>
    <table>
        <tr>
            <th>#</th>
            <th>Question</th>
            <th>Correct</th>
            <th>θ</th>
            <th>b</th>
            <th>a</th>
        </tr>';

    $question_map = [];
    foreach ($questions as $q) {
        $question_map[$q->id] = $q;
    }

    $question_num = 1;
    foreach ($responses as $response) {
        $q = $question_map[$response->questionid] ?? null;
        $question_text = $q ? shorten_text(strip_tags($q->questiontext), 60) : "Question {$response->questionid}";

        $correct_mark = $response->is_correct ? '✓' : '✗';
        $correct_class = $response->is_correct ? 'correct' : 'incorrect';

        $html .= '<tr>
            <td>' . $question_num++ . '</td>
            <td>' . htmlspecialchars($question_text) . '</td>
            <td class="' . $correct_class . '">' . $correct_mark . '</td>
            <td>' . round($response->ability_at_time, 2) . '</td>
            <td>' . round($response->question_difficulty, 2) . '</td>
            <td>' . round($response->question_discrimination, 2) . '</td>
        </tr>';

        // Limit to 30 rows for PDF
        if ($question_num > 30) {
            $html .= '<tr><td colspan="6">... and ' . (count($responses) - 29) . ' more responses</td></tr>';
            break;
        }
    }

    $html .= '</table>';

    $pdf->writeHTML($html, true, false, true, false, '');

    // Close and output PDF document
    $pdf->Output($filename, 'D');
}

/**
 * Fallback HTML export when PDF library is not available
 */
function export_html($report, $responses, $questions, $user, $session, $course) {
    $filename = "adaptive_test_report_{$user->id}_{$session->id}_" . date('Ymd_His') . ".html";

    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Adaptive Test Report</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 40px; }
            h1 { color: #2c3e50; }
            h2 { color: #3498db; margin-top: 30px; }
            .summary { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
            table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
            th { background: #3498db; color: white; padding: 10px; text-align: left; }
            td { border: 1px solid #ddd; padding: 8px; }
            .correct { color: green; font-weight: bold; }
            .incorrect { color: red; font-weight: bold; }
            .recommendations { background: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0; }
            @media print {
                body { margin: 0; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="no-print" style="text-align: right; margin-bottom: 20px;">
            <button onclick="window.print()">Print / Save as PDF</button>
        </div>';

    // Same HTML content as PDF version
    $html .= '
        <h1>Adaptive Test Report</h1>

        <div class="summary">
            <p><strong>Student:</strong> ' . fullname($user) . '</p>
            <p><strong>Course:</strong> ' . $course->fullname . '</p>
            <p><strong>Date:</strong> ' . userdate($session->timemodified) . '</p>
        </div>

        <h2>Results Summary</h2>
        <table>
            <tr><th>Metric</th><th>Value</th></tr>
            <tr><td>Ability Score (θ)</td><td>' . $report['ability'] . '</td></tr>
            <tr><td>Percentile</td><td>' . $report['ability_percentile'] . '%</td></tr>
            <tr><td>Standard Error</td><td>' . $report['standard_error'] . '</td></tr>
            <tr><td>Questions Answered</td><td>' . $report['questions_answered'] . '</td></tr>
            <tr><td>Correct Answers</td><td>' . $report['correct_count'] . '</td></tr>
            <tr><td>Accuracy</td><td>' . $report['accuracy'] . '%</td></tr>
        </table>

        <h2>Recommendations</h2>
        <div class="recommendations">';

    foreach ($report['recommendations'] as $rec) {
        $html .= '<p>• ' . htmlspecialchars($rec) . '</p>';
    }

    $html .= '</div>';

    // Topic performance
    if (!empty($report['topic_performance'])) {
        $html .= '<h2>Topic Performance</h2>
        <table>
            <tr><th>Topic</th><th>Correct</th><th>Total</th><th>Percentage</th></tr>';

        foreach ($report['topic_performance'] as $topic => $data) {
            $html .= '<tr>
                <td>' . htmlspecialchars($topic) . '</td>
                <td>' . $data['correct'] . '</td>
                <td>' . $data['total'] . '</td>
                <td>' . $data['percentage'] . '%</td>
            </tr>';
        }

        $html .= '</table>';
    }

    // Response history
    $html .= '<h2>Response History</h2>
    <table>
        <tr>
            <th>#</th>
            <th>Question</th>
            <th>Correct</th>
            <th>θ</th>
            <th>b</th>
            <th>a</th>
        </tr>';

    $question_map = [];
    foreach ($questions as $q) {
        $question_map[$q->id] = $q;
    }

    $question_num = 1;
    foreach ($responses as $response) {
        $q = $question_map[$response->questionid] ?? null;
        $question_text = $q ? shorten_text(strip_tags($q->questiontext), 80) : "Question {$response->questionid}";

        $correct_mark = $response->is_correct ? '✓' : '✗';
        $correct_class = $response->is_correct ? 'correct' : 'incorrect';

        $html .= '<tr>
            <td>' . $question_num++ . '</td>
            <td>' . htmlspecialchars($question_text) . '</td>
            <td class="' . $correct_class . '">' . $correct_mark . '</td>
            <td>' . round($response->ability_at_time, 3) . '</td>
            <td>' . round($response->question_difficulty, 3) . '</td>
            <td>' . round($response->question_discrimination, 3) . '</td>
        </tr>';
    }

    $html .= '</table>

    <div class="no-print" style="margin-top: 30px; text-align: center; color: #666;">
        <hr>
        <p>Generated by Moodle Adaptive Test Plugin</p>
    </div>

    </body>
    </html>';

    echo $html;
}