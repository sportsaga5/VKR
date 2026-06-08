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
 * IRT Engine with 3PL model and online calibration
 *
 * @package    local_adaptive_test_php
 * @copyright  2026 GL_81
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_adaptive_test_php\engine;

defined('MOODLE_INTERNAL') || die();

class irt_engine {

    /** @var float Learning rate for difficulty (b) */
    const LEARNING_RATE_B = 0.1;

    /** @var float Learning rate for discrimination (a) - slower for stability */
    const LEARNING_RATE_A = 0.008;

    /** @var float Minimum discrimination value */
    const MIN_DISCRIMINATION = 0.3;

    /** @var float Maximum discrimination value */
    const MAX_DISCRIMINATION = 3.0;

    /** @var float Minimum difficulty value */
    const MIN_DIFFICULTY = -3.0;

    /** @var float Maximum difficulty value */
    const MAX_DIFFICULTY = 3.0;

    /** @var float Minimum ability value */
    const MIN_ABILITY = -3.0;

    /** @var float Maximum ability value */
    const MAX_ABILITY = 3.0;

    /** @var float Initial ability for new student */
    const INITIAL_ABILITY = 0.0;

    /** @var float Initial standard error */
    const INITIAL_SE = 1.0;

    /** @var float Maximum allowed ability change per step */
    const MAX_ABILITY_CHANGE = 1.0;

    /**
     * Calculate probability of correct answer using 3PL model
     * P(θ) = c + (1-c) / (1 + e^(-a(θ - b)))
     *
     * @param float $ability Student ability θ
     * @param float $discrimination Item discrimination a
     * @param float $difficulty Item difficulty b
     * @param float $guess_factor Guessing parameter c
     * @return float Probability between 0 and 1
     */
    public function probability_correct($ability, $discrimination, $difficulty, $guess_factor) {
        $exponent = -$discrimination * ($ability - $difficulty);

        // Protect against overflow
        if ($exponent > 700) {
            $logistic = 0;
        } else if ($exponent < -700) {
            $logistic = 1;
        } else {
            $logistic = 1 / (1 + exp($exponent));
        }

        $probability = $guess_factor + (1 - $guess_factor) * $logistic;

        // Clamp for numerical stability
        return min(0.9999, max(0.0001, $probability));
    }

    /**
     * Calculate Fisher information for a question
     *
     * @param float $ability Student ability θ
     * @param float $discrimination Item discrimination a
     * @param float $difficulty Item difficulty b
     * @param float $guess_factor Guessing parameter c
     * @return float Information value
     */
    public function information_function($ability, $discrimination, $difficulty, $guess_factor) {
        $p = $this->probability_correct($ability, $discrimination, $difficulty, $guess_factor);

        if ($p <= $guess_factor) {
            return 0;
        }

        $info = ($discrimination ** 2) * (1 - $p) / $p * (($p - $guess_factor) ** 2) / ((1 - $guess_factor) ** 2);

        return max(0, $info);
    }

    /**
     * Select next question with maximum information (adaptive selection)
     *
     * @param array $available_questions List of questions with their parameters
     * @param float $current_ability Current student ability
     * @param array $answered_question_ids IDs of already answered questions
     * @return object|null Selected question or null if none available
     */
    public function select_next_question($available_questions, $current_ability, $answered_question_ids) {
        if (empty($available_questions)) {
            return null;
        }

        $best_question = null;
        $max_info = -INF;

        foreach ($available_questions as $question) {
            // Skip already answered questions
            if (in_array($question->id, $answered_question_ids)) {
                continue;
            }

            // Calculate information for this question
            $info = $this->information_function(
                $current_ability,
                $question->discrimination,
                $question->difficulty,
                $question->guess_factor
            );

            // For questions with no responses yet (cold start), add exploration bonus
            if ($question->answers_count < 5) {
                $info *= 1.5;  // Exploration bonus
            }

            if ($info > $max_info) {
                $max_info = $info;
                $best_question = $question;
            }
        }

        // If no information found (rare case), return first available
        if ($best_question === null && !empty($available_questions)) {
            foreach ($available_questions as $question) {
                if (!in_array($question->id, $answered_question_ids)) {
                    return $question;
                }
            }
        }

        return $best_question;
    }

    /**
     * Update student ability after response using Bayesian approach for early stage,
     * then MLE for later stage
     *
     * @param float $current_ability Current ability
     * @param float $current_se Current standard error
     * @param int $answers_count Number of answers so far
     * @param array $responses List of responses with question parameters
     * @return array ['ability' => float, 'se' => float]
     */
    public function update_ability($current_ability, $current_se, $answers_count, $responses) {
        if ($answers_count < 5) {
            $result = $this->bayesian_update($current_ability, $responses);
        } else {
            $result = $this->mle_update($responses);

            // Ограничиваем изменение θ за один шаг
            $ability_change = $result['ability'] - $current_ability;
            if (abs($ability_change) > self::MAX_ABILITY_CHANGE) {
                $result['ability'] = $current_ability + ($ability_change > 0 ? self::MAX_ABILITY_CHANGE : -self::MAX_ABILITY_CHANGE);
            }

            // SE не может увеличиваться слишком резко
            if ($result['se'] > $current_se * 1.5 && $result['se'] > 0.5) {
                $result['se'] = min($current_se * 1.2, 0.8);
            }
        }

        // Жёсткое ограничение способности
        $result['ability'] = max(self::MIN_ABILITY, min(self::MAX_ABILITY, $result['ability']));

        // SE не может быть меньше 0.1 и больше 1.0
        $result['se'] = max(0.1, min(1.0, $result['se']));

        return $result;
    }

    /**
     * Bayesian update for early stage (first few questions)
     *
     * @param float $current_ability Current ability
     * @param array $responses List of responses
     * @return array ['ability' => float, 'se' => float]
     */
    private function bayesian_update($current_ability, $responses) {
        $correct_count = 0;
        $total = count($responses);

        foreach ($responses as $response) {
            if ($response->is_correct) {
                $correct_count++;
            }
        }

        if ($total > 0) {
            // Empirical estimate
            $empirical_ability = (($correct_count / $total) - 0.5) * 2;

            // Smooth with prior (standard normal)
            $new_ability = ($empirical_ability + $current_ability) / 2;
            $new_se = 1.0 / sqrt($total + 1);
        } else {
            $new_ability = self::INITIAL_ABILITY;
            $new_se = self::INITIAL_SE;
        }

        // Clamp ability to reasonable range
        $new_ability = max(self::MIN_ABILITY, min(self::MAX_ABILITY, $new_ability));

        return ['ability' => $new_ability, 'se' => $new_se];
    }

    /**
     * Maximum Likelihood Estimation for ability update
     *
     * @param array $responses List of responses with question parameters
     * @return array ['ability' => float, 'se' => float]
     */
    private function mle_update($responses) {
        // Search grid for maximum likelihood (ограниченный диапазон)
        $abilities = range(self::MIN_ABILITY, self::MAX_ABILITY, 0.1);
        $best_ability = 0.0;
        $best_log_likelihood = -INF;

        foreach ($abilities as $ability) {
            $log_likelihood = $this->calculate_log_likelihood($ability, $responses);

            if ($log_likelihood > $best_log_likelihood) {
                $best_log_likelihood = $log_likelihood;
                $best_ability = $ability;
            }
        }

        // Refine with finer grid around best value
        $fine_abilities = range($best_ability - 0.2, $best_ability + 0.2, 0.02);
        foreach ($fine_abilities as $ability) {
            $log_likelihood = $this->calculate_log_likelihood($ability, $responses);

            if ($log_likelihood > $best_log_likelihood) {
                $best_log_likelihood = $log_likelihood;
                $best_ability = $ability;
            }
        }

        // Calculate standard error from information
        $se = $this->calculate_se_from_responses($best_ability, $responses);

        // SE не может быть меньше 0.1
        $se = max(0.1, $se);

        return ['ability' => $best_ability, 'se' => $se];
    }

    /**
     * Calculate log likelihood for a given ability
     *
     * @param float $ability Ability value to test
     * @param array $responses List of responses
     * @return float Log likelihood
     */
    private function calculate_log_likelihood($ability, $responses) {
        $log_likelihood = 0;

        foreach ($responses as $response) {
            $p = $this->probability_correct(
                $ability,
                $response->question_discrimination,
                $response->question_difficulty,
                $response->guess_factor
            );

            if ($response->is_correct) {
                $log_likelihood += log(max(0.0001, $p));
            } else {
                $log_likelihood += log(max(0.0001, 1 - $p));
            }
        }

        return $log_likelihood;
    }

    /**
     * Calculate standard error from responses
     *
     * @param float $ability Current ability estimate
     * @param array $responses List of responses
     * @return float Standard error
     */
    private function calculate_se_from_responses($ability, $responses) {
        $total_info = 0;

        foreach ($responses as $response) {
            $info = $this->information_function(
                $ability,
                $response->question_discrimination,
                $response->question_difficulty,
                $response->guess_factor
            );
            $total_info += $info;
        }

        // Добавляем небольшое априорное значение информации для стабильности
        $total_info += 0.5;  // Байесовское сглаживание

        if ($total_info > 0) {
            $se = 1.0 / sqrt($total_info);
            return min(1.0, $se);
        } else {
            return self::INITIAL_SE;
        }
    }

    /**
     * Update question parameters after response (online calibration for a and b)
     *
     * @param object $question Question object with parameters
     * @param float $student_ability Current student ability
     * @param bool $was_correct Whether the answer was correct
     * @param bool $auto_update_a Whether to update discrimination
     * @param bool $auto_update_b Whether to update difficulty
     * @param int $calibration_threshold Minimum answers before updating a
     * @return object Updated question object
     */
    public function update_question_parameters($question, $student_ability, $was_correct,
                                                $auto_update_a, $auto_update_b, $calibration_threshold) {

        // Calculate predicted probability
        $p = $this->probability_correct(
            $student_ability,
            $question->discrimination,
            $question->difficulty,
            $question->guess_factor
        );

        // Error = predicted - actual (actual = 1 for correct, 0 for incorrect)
        $error = $p - ($was_correct ? 1 : 0);

        // Update difficulty (b) - always if auto_update_b is true
        if ($auto_update_b && !$question->manually_locked) {
            // Dynamic learning rate based on number of answers
            $eta_b = self::LEARNING_RATE_B;
            if ($question->answers_count < 10) {
                $eta_b = 0.15;  // Faster adaptation for new questions
            } else if ($question->answers_count > 50) {
                $eta_b = 0.03;  // Slower adaptation for stable questions
            }

            $delta_b = $eta_b * $error * $question->discrimination *
                       (1 - $question->guess_factor) * $p * (1 - $p);

            $new_difficulty = $question->difficulty + $delta_b;
            $new_difficulty = max(self::MIN_DIFFICULTY, min(self::MAX_DIFFICULTY, $new_difficulty));
            $question->difficulty = $new_difficulty;
        }

        // Update discrimination (a) - only after calibration threshold
        if ($auto_update_a && !$question->manually_locked &&
            $question->answers_count >= $calibration_threshold) {

            // Even slower learning rate for discrimination
            $eta_a = self::LEARNING_RATE_A;
            if ($question->answers_count < 20) {
                $eta_a = 0.005;  // Very slow initially
            } else if ($question->answers_count > 100) {
                $eta_a = 0.002;  // Very stable after many answers
            }

            $delta_a = $eta_a * $error * ($student_ability - $question->difficulty) *
                       (1 - $question->guess_factor) * $p * (1 - $p);

            $new_discrimination = $question->discrimination + $delta_a;
            $new_discrimination = max(self::MIN_DISCRIMINATION,
                                      min(self::MAX_DISCRIMINATION, $new_discrimination));
            $question->discrimination = $new_discrimination;

            // Mark calibration as started
            $question->calibration_started = 1;
        }

        // Update statistics
        $question->answers_count++;
        if ($was_correct) {
            $question->correct_count++;
        }
        $question->last_updated = time();

        return $question;
    }

    /**
     * Check if stopping criteria are met
     *
     * @param int $questions_answered Number of questions answered so far
     * @param float $current_se Current standard error
     * @param int $min_questions Minimum questions required
     * @param int $max_questions Maximum questions allowed
     * @param float $target_se Target standard error
     * @return bool True if test should stop
     */
    public function should_stop($questions_answered, $current_se, $min_questions, $max_questions, $target_se) {
        // Must meet minimum
        if ($questions_answered < $min_questions) {
            return false;
        }

        // Hard maximum
        if ($questions_answered >= $max_questions) {
            return true;
        }

        // Target precision achieved
        if ($current_se <= $target_se) {
            return true;
        }

        return false;
    }

    /**
     * Calculate empirical difficulty from response statistics
     * Used for expert suggestions
     *
     * @param int $correct_count Number of correct answers
     * @param int $total_count Total number of answers
     * @param float $guess_factor Guessing parameter
     * @return float Empirical difficulty
     */
    public function calculate_empirical_difficulty($correct_count, $total_count, $guess_factor) {
        if ($total_count == 0) {
            return 0.0;
        }

        $p = $correct_count / $total_count;

        // Adjust for guessing
        $p_adjusted = ($p - $guess_factor) / (1 - $guess_factor);
        $p_adjusted = max(0.01, min(0.99, $p_adjusted));

        // Convert to logit (difficulty)
        $difficulty = -log((1 - $p_adjusted) / $p_adjusted);

        // Clamp to reasonable range
        return max(self::MIN_DIFFICULTY, min(self::MAX_DIFFICULTY, $difficulty));
    }

    /**
     * Get quality status of a question based on its parameters
     *
     * @param float $discrimination Discrimination value
     * @param float $difficulty Difficulty value
     * @param int $answers_count Number of answers
     * @return array ['status' => string, 'message' => string, 'color' => string]
     */
    public function get_question_status($discrimination, $difficulty, $answers_count) {
        if ($answers_count < 5) {
            return [
                'status' => 'insufficient_data',
                'message' => get_string('insufficient_data', 'local_adaptive_test_php'),
                'color' => 'secondary'
            ];
        }

        if ($discrimination < 0.4) {
            return [
                'status' => 'poor',
                'message' => get_string('poor_question', 'local_adaptive_test_php'),
                'color' => 'danger'
            ];
        }

        if ($discrimination > 1.2) {
            if ($difficulty > 1.5) {
                return [
                    'status' => 'difficult',
                    'message' => get_string('difficult_question', 'local_adaptive_test_php'),
                    'color' => 'warning'
                ];
            }
            if ($difficulty < -1.5) {
                return [
                    'status' => 'easy',
                    'message' => get_string('easy_question', 'local_adaptive_test_php'),
                    'color' => 'info'
                ];
            }
            return [
                'status' => 'good',
                'message' => get_string('good_question', 'local_adaptive_test_php'),
                'color' => 'success'
            ];
        }

        return [
            'status' => 'normal',
            'message' => '',
            'color' => 'primary'
        ];
    }
}