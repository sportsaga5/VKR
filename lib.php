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
 * Library functions for Adaptive Test plugin (PHP version)
 *
 * @package    local_adaptive_test_php
 * @copyright  2026 GL_81
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use local_adaptive_test_php\engine\irt_engine;

/**
 * Get guess factor based on question type and number of options
 *
 * @param object $question Question object from Moodle
 * @return float Guess factor (0 to 0.5)
 */
function local_adaptive_test_php_get_guess_factor($question) {
    global $DB;

    $default_guess = 0.25;

    if ($question->qtype == 'multichoice') {
        $answers = $DB->get_records('question_answers', ['question' => $question->id]);
        $num_answers = count($answers);

        if ($num_answers > 0) {
            return 1.0 / $num_answers;
        }
    } elseif ($question->qtype == 'truefalse') {
        return 0.5;
    }

    return $default_guess;
}

/**
 * Load questions from Moodle question bank for a course
 *
 * @param int $courseid Course ID
 * @param int $categoryid Question category ID (optional)
 * @return array List of questions with their parameters
 */
/**
 * Load questions from Moodle question bank for a course
 *
 * @param int $courseid Course ID
 * @param int $categoryid Question category ID (optional)
 * @return array List of questions with their parameters
 */
function local_adaptive_test_php_load_questions($courseid, $categoryid = null) {
    global $DB;

    $context = context_course::instance($courseid);

    $params = ['contextid' => $context->id];
    $sql = "SELECT q.*, qc.id as categoryid, qc.name as categoryname
            FROM {question} q
            JOIN {question_versions} qv ON q.id = qv.questionid
            JOIN {question_bank_entries} qbe ON qv.questionbankentryid = qbe.id
            JOIN {question_categories} qc ON qbe.questioncategoryid = qc.id
            WHERE qc.contextid = :contextid";

    if ($categoryid) {
        $sql .= " AND qc.id = :categoryid";
        $params['categoryid'] = $categoryid;
    }

    $sql .= " AND q.qtype IN ('multichoice', 'truefalse')";

    $questions = $DB->get_records_sql($sql, $params);

    $existing_params = $DB->get_records('local_adpt_php_q_params',
                                         ['courseid' => $courseid]);
    $param_map = [];
    foreach ($existing_params as $param) {
        $param_map[$param->questionid] = $param;
    }

    $result = [];
    $engine = new \local_adaptive_test_php\engine\irt_engine();

    foreach ($questions as $question) {
        if (isset($param_map[$question->id])) {
            $param = $param_map[$question->id];
            $question->difficulty = $param->difficulty;
            $question->discrimination = $param->discrimination;
            $question->guess_factor = $param->guess_factor;
            $question->answers_count = $param->answers_count;
            $question->correct_count = $param->correct_count;
            $question->calibration_started = $param->calibration_started;
            $question->manually_locked = $param->manually_locked;
        } else {
            $guess_factor = local_adaptive_test_php_get_guess_factor($question);
            $question->difficulty = 0.0;
            $question->discrimination = 1.0;
            $question->guess_factor = $guess_factor;
            $question->answers_count = 0;
            $question->correct_count = 0;
            $question->calibration_started = 0;
            $question->manually_locked = 0;
        }
        $result[] = $question;
    }

    return $result;
}

/**
 * Save or update question IRT parameters
 *
 * @param int $questionid Question ID
 * @param int $courseid Course ID
 * @param float $difficulty Difficulty value (b)
 * @param float $discrimination Discrimination value (a)
 * @param float $guess_factor Guess factor (c)
 * @param int $answers_count Total answers count
 * @param int $correct_count Correct answers count
 * @param int $calibration_started Whether calibration has started
 * @param int $manually_locked Whether manually locked from auto-update
 * @return bool Success
 */
function local_adaptive_test_php_save_question_params($questionid, $courseid, $difficulty, $discrimination,
                                                   $guess_factor, $answers_count, $correct_count,
                                                   $calibration_started, $manually_locked) {
    global $DB;

    $record = $DB->get_record('local_adpt_php_q_params',
                               ['questionid' => $questionid, 'courseid' => $courseid]);

    $data = [
        'questionid' => $questionid,
        'courseid' => $courseid,
        'difficulty' => $difficulty,
        'discrimination' => $discrimination,
        'guess_factor' => $guess_factor,
        'answers_count' => $answers_count,
        'correct_count' => $correct_count,
        'calibration_started' => $calibration_started,
        'manually_locked' => $manually_locked,
        'last_updated' => time()
    ];

    if ($record) {
        $data['id'] = $record->id;
        return $DB->update_record('local_adpt_php_q_params', (object)$data);
    } else {
        return $DB->insert_record('local_adpt_php_q_params', (object)$data);
    }
}

/**
 * Get or create test session for a user
 *
 * @param int $userid User ID
 * @param int $courseid Course ID
 * @return object Session object
 */
function local_adaptive_test_php_get_session($userid, $courseid) {
    global $DB;

    // Используем SQL с sql_compare_text() для поля status (тип text)
    $sql = "SELECT * FROM {local_adpt_php_sessions}
            WHERE userid = :userid AND courseid = :courseid
            AND " . $DB->sql_compare_text('status') . " = :status";

    $params = ['userid' => $userid, 'courseid' => $courseid, 'status' => 'in_progress'];
    $session = $DB->get_record_sql($sql, $params);

    if (!$session) {
        $session = new stdClass();
        $session->userid = $userid;
        $session->courseid = $courseid;
        $session->ability = 0.0;
        $session->standard_error = 1.0;
        $session->questions_answered = 0;
        $session->status = 'in_progress';
        $session->timecreated = time();
        $session->timemodified = time();

        $session->id = $DB->insert_record('local_adpt_php_sessions', $session);
    }

    return $session;
}

/**
 * Save response to a question
 *
 * @param int $sessionid Session ID
 * @param int $questionid Question ID
 * @param bool $is_correct Whether answer was correct
 * @param float $ability_at_time Ability at time of response
 * @param float $question_difficulty Question difficulty at time of response
 * @param float $question_discrimination Question discrimination at time of response
 * @param float $predicted_probability Predicted probability
 * @return int Response ID
 */
function local_adaptive_test_php_save_response($sessionid, $questionid, $is_correct, $ability_at_time,
                                            $question_difficulty, $question_discrimination,
                                            $predicted_probability) {
    global $DB;

    $record = new stdClass();
    $record->sessionid = $sessionid;
    $record->questionid = $questionid;
    $record->is_correct = $is_correct ? 1 : 0;
    $record->ability_at_time = $ability_at_time;
    $record->question_difficulty = $question_difficulty;
    $record->question_discrimination = $question_discrimination;
    $record->predicted_probability = $predicted_probability;
    $record->timeanswered = time();

    return $DB->insert_record('local_adpt_php_responses', $record);
}

/**
 * Update session with new ability and SE
 *
 * @param int $sessionid Session ID
 * @param float $ability New ability
 * @param float $se New standard error
 * @param int $questions_answered New count
 * @param string $status Session status
 * @return bool Success
 */
function local_adaptive_test_php_update_session($sessionid, $ability, $se, $questions_answered, $status = null) {
    global $DB;

    $session = $DB->get_record('local_adpt_php_sessions', ['id' => $sessionid]);
    if (!$session) {
        return false;
    }

    $session->ability = $ability;
    $session->standard_error = $se;
    $session->questions_answered = $questions_answered;
    if ($status) {
        $session->status = $status;
    }
    $session->timemodified = time();

    return $DB->update_record('local_adpt_php_sessions', $session);
}

/**
 * Get all responses for a session
 *
 * @param int $sessionid Session ID
 * @return array List of responses
 */
function local_adaptive_test_php_get_responses($sessionid) {
    global $DB;

    return $DB->get_records('local_adpt_php_responses', ['sessionid' => $sessionid], 'timeanswered ASC');
}

/**
 * Generate test report for a session
 *
 * @param object $session Session object
 * @param array $responses List of responses
 * @param array $questions List of questions with parameters
 * @return array Report data
 */
function local_adaptive_test_php_generate_report($session, $responses, $questions) {
    $engine = new irt_engine();

    $correct_count = 0;
    $topic_performance = [];

    $question_map = [];
    foreach ($questions as $q) {
        $question_map[$q->id] = $q;
    }

    foreach ($responses as $response) {
        if ($response->is_correct) {
            $correct_count++;
        }

        if (isset($question_map[$response->questionid])) {
            $topic = $question_map[$response->questionid]->categoryname ?? 'General';
            if (!isset($topic_performance[$topic])) {
                $topic_performance[$topic] = ['correct' => 0, 'total' => 0];
            }
            $topic_performance[$topic]['total']++;
            if ($response->is_correct) {
                $topic_performance[$topic]['correct']++;
            }
        }
    }

    // Вычисляем проценты (НЕ используем ссылку &, чтобы не было проблем)
    foreach ($topic_performance as $topic => $data) {
        if ($data['total'] > 0) {
            $topic_performance[$topic]['percentage'] = round($data['correct'] / $data['total'] * 100, 1);
        } else {
            $topic_performance[$topic]['percentage'] = 0;
        }
    }

    $ability_percentile = round(($session->ability + 3) / 6 * 100, 1);
    $ability_percentile = max(0, min(100, $ability_percentile));

    $accuracy = ($session->questions_answered > 0) ?
                round($correct_count / $session->questions_answered * 100, 1) : 0;

    $recommendations = [];
    if ($session->ability < -1) {
        $recommendations[] = 'Рекомендуется начать с базового уровня сложности';
    } elseif ($session->ability > 1.5) {
        $recommendations[] = 'Отличный результат! Рекомендуются продвинутые задания';
    } elseif ($session->ability > 0.5) {
        $recommendations[] = 'Хороший уровень знаний. Рекомендуется закрепление материала';
    } else {
        $recommendations[] = 'Средний уровень. Рекомендуется дополнительная практика';
    }

    // Сбор слабых тем (теперь $data гарантированно массив)
    $weak_topics = [];
    foreach ($topic_performance as $topic => $data) {
        if (is_array($data) && isset($data['percentage']) && $data['percentage'] < 60 && $data['total'] >= 3) {
            $weak_topics[] = $topic;
        }
    }
    if (!empty($weak_topics)) {
        $recommendations[] = 'Требуется дополнительное изучение тем: ' . implode(', ', $weak_topics);
    }

    return [
        'session' => $session,
        'ability' => round($session->ability, 3),
        'ability_percentile' => $ability_percentile,
        'standard_error' => round($session->standard_error, 3),
        'questions_answered' => $session->questions_answered,
        'correct_count' => $correct_count,
        'accuracy' => $accuracy,
        'topic_performance' => $topic_performance,
        'recommendations' => $recommendations
    ];
}

/**
 * Check if answer is correct
 *
 * @param object $question Question object
 * @param string $answer Student's answer
 * @return bool True if correct
 */
function local_adaptive_test_php_check_answer($question, $answer) {
    global $DB;

    if ($question->qtype == 'multichoice') {
        $answers = $DB->get_records('question_answers', ['question' => $question->id]);
        foreach ($answers as $ans) {
            if ($ans->id == $answer && $ans->fraction >= 0.99) {
                return true;
            }
        }
        return false;

    } elseif ($question->qtype == 'truefalse') {
        $answers = $DB->get_records('question_answers', ['question' => $question->id]);
        foreach ($answers as $ans) {
            if ($ans->fraction >= 0.99) {
                $correct_text = strtolower(trim($ans->answer));
                $user_answer = strtolower(trim($answer));
                return $correct_text == $user_answer;
            }
        }
        return false;
    }

    return false;
}