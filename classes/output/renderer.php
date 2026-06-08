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
 * Custom renderer for Adaptive Test plugin
 *
 * @package    local_adaptive_test_php
 * @copyright  2026 GL_81
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_adaptive_test_php\output;

defined('MOODLE_INTERNAL') || die();

use plugin_renderer_base;

class renderer extends plugin_renderer_base {

    /**
     * Render ability gauge
     *
     * @param float $ability Ability value (-3 to 3)
     * @return string HTML
     */
    public function render_ability_gauge($ability) {
        $percent = ($ability + 3) / 6 * 100;
        $color = $percent < 33 ? 'danger' : ($percent < 66 ? 'warning' : 'success');

        $html = '<div class="ability-gauge text-center">';
        $html .= '<h3 class="display-4">' . round($ability, 2) . '</h3>';
        $html .= '<div class="progress" style="height: 10px;">';
        $html .= '<div class="progress-bar bg-' . $color . '" role="progressbar"
                    style="width: ' . $percent . '%;" aria-valuenow="' . $percent . '"
                    aria-valuemin="0" aria-valuemax="100"></div>';
        $html .= '</div>';
        $html .= '<p class="small text-muted mt-2">Low ← Ability → High</p>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Render status badge for question
     *
     * @param array $status Status from get_question_status()
     * @return string HTML
     */
    public function render_question_status_badge($status) {
        $badge_classes = [
            'good' => 'badge-success',
            'poor' => 'badge-danger',
            'difficult' => 'badge-warning',
            'easy' => 'badge-info',
            'insufficient_data' => 'badge-secondary',
            'normal' => 'badge-primary'
        ];

        $class = $badge_classes[$status['status']] ?? 'badge-secondary';

        return $this->output->tag('span', $status['message'], 'badge ' . $class);
    }

    /**
     * Render parameter edit form inline
     *
     * @param int $questionid Question ID
     * @param string $param Parameter name ('a' or 'b')
     * @param float $value Current value
     * @param float $min Minimum value
     * @param float $max Maximum value
     * @param float $step Step increment
     * @return string HTML
     */
    public function render_parameter_edit_form($questionid, $param, $value, $min, $max, $step) {
        global $PAGE;

        $html = '<form method="post" class="form-inline d-inline" style="display: inline-block;">';
        $html .= '<input type="hidden" name="action" value="edit">';
        $html .= '<input type="hidden" name="questionid" value="' . $questionid . '">';
        $html .= '<input type="hidden" name="sesskey" value="' . sesskey() . '">';
        $html .= '<input type="hidden" name="' . ($param == 'a' ? 'new_discrimination' : 'new_difficulty') . '"
                        value="' . $value . '">';
        $html .= '<input type="number" name="' . ($param == 'a' ? 'new_discrimination' : 'new_difficulty') . '"
                        value="' . round($value, 3) . '" step="' . $step . '"
                        min="' . $min . '" max="' . $max . '"
                        class="form-control form-control-sm" style="width: 70px;">';
        $html .= '<button type="submit" class="btn btn-sm btn-outline-primary ml-1">Save</button>';
        $html .= '</form>';

        return $html;
    }
}