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
 * Russian language strings for Adaptive Test plugin
 *
 * @package    local_adaptive_test_php
 * @copyright  2026 GL_81
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Адаптивное тестирование';
$string['adaptive_test'] = 'Адаптивное тестирование';
$string['adaptivetest'] = 'Адаптивный тест';

// Capabilities
$string['adaptive_test_php:take_test'] = 'Проходить адаптивный тест';
$string['adaptive_test_php:manage'] = 'Управлять вопросами адаптивного теста';
$string['adaptive_test_php:configure'] = 'Настраивать адаптивный тест';
$string['adaptive_test_php:viewreports'] = 'Просматривать отчёты';

// Pages
$string['taketest'] = 'Пройти тест';
$string['managequestions'] = 'Управление вопросами';
$string['reports'] = 'Отчёты';
$string['settings'] = 'Настройки';

// IRT parameters
$string['difficulty'] = 'Сложность (b)';
$string['discrimination'] = 'Дискриминативность (a)';
$string['guess_factor'] = 'Фактор угадывания (c)';
$string['ability'] = 'Уровень знаний (θ)';
$string['standard_error'] = 'Стандартная ошибка (SE)';

// Question management table
$string['question'] = 'Вопрос';
$string['answers_count'] = 'Ответов';
$string['correct_percent'] = '% верных';
$string['status'] = 'Статус';
$string['expert_values'] = 'Экспертные значения';
$string['manual_lock'] = 'Ручная блокировка';
$string['calibrating'] = 'Калибровка';
$string['good_question'] = 'Хороший вопрос';
$string['poor_question'] = 'Плохой вопрос';
$string['difficult_question'] = 'Сложный вопрос';
$string['easy_question'] = 'Лёгкий вопрос';
$string['insufficient_data'] = 'Недостаточно данных';

// Test taking
$string['start_test'] = 'Начать адаптивный тест';
$string['continue_test'] = 'Продолжить тест';
$string['next_question'] = 'Следующий вопрос';
$string['test_complete'] = 'Тест завершён';
$string['your_result'] = 'Ваш результат';
$string['ability_level'] = 'Ваш уровень знаний';
$string['accuracy'] = 'Точность';
$string['questions_answered'] = 'Отвечено вопросов';
$string['recommendations'] = 'Рекомендации';

// Settings
$string['course_settings'] = 'Настройки курса';
$string['enable_adaptive_test'] = 'Включить адаптивное тестирование для этого курса';
$string['question_category'] = 'Категория вопросов';
$string['min_questions'] = 'Минимум вопросов';
$string['max_questions'] = 'Максимум вопросов';
$string['target_se'] = 'Целевая стандартная ошибка';
$string['calibration_threshold'] = 'Порог калибровки (количество ответов)';
$string['auto_update'] = 'Автоматическое обновление';
$string['update_a'] = 'Автоматически обновлять дискриминативность (a)';
$string['update_b'] = 'Автоматически обновлять сложность (b)';

// Errors and messages
$string['no_questions_found'] = 'Вопросы не найдены в выбранной категории';
$string['test_already_started'] = 'У вас уже есть активная сессия тестирования';
$string['settings_saved'] = 'Настройки сохранены';
$string['question_params_updated'] = 'Параметры вопроса обновлены';
$string['insufficient_permission'] = 'Недостаточно прав';

// Дополнительные строки для формы настроек
$string['all_categories'] = 'Все категории';
$string['test_parameters'] = 'Параметры теста';
$string['question_category_help'] = 'Выберите категорию вопросов для использования в тесте';
$string['calibration_threshold_help'] = 'Количество ответов, необходимое перед началом калибровки дискриминативности (a)';

// Главная страница
$string['adaptive_knowledge_test'] = 'Адаптивный IRT тест';
$string['test_description'] = 'Этот тест адаптируется под ваш уровень знаний. Система будет подбирать вопросы на основе ваших ответов.';
$string['start_new_test'] = 'Начать новый тест';
$string['continue_test'] = 'Продолжить тест';
$string['unfinished_session'] = 'У вас есть незаконченная сессия тестирования.';
$string['questions_answered'] = 'Отвечено вопросов';
$string['current_estimate'] = 'Текущий уровень';
$string['precision'] = 'Точность';
$string['adaptive_test_not_enabled_message'] = 'Адаптивный тест не включён для этого курса. Нажмите кнопку ниже, чтобы настроить его.';
$string['configure_adaptive_test'] = 'Настроить адаптивный тест';

// Статистика для преподавателя
$string['enrolled_students'] = 'Записанных студентов';
$string['completed_tests'] = 'Завершённых тестов';
$string['total_responses'] = 'Всего ответов';
$string['avg_ability'] = 'Средний уровень (θ)';

// Инструменты преподавателя
$string['teacher_tools'] = 'Инструменты преподавателя';
$string['manage_question_params'] = 'Управление параметрами вопросов';
$string['view_reports'] = 'Просмотр отчётов';
$string['course_settings'] = 'Настройки курса';

// Страница отчётов
$string['student_reports_overview'] = 'Обзор отчётов студентов';
$string['student'] = 'Студент';
$string['last_test_date'] = 'Дата последнего теста';
$string['precision_short'] = 'Точность';
$string['questions'] = 'Вопросы';
$string['actions'] = 'Действия';
$string['view_report'] = 'Просмотреть отчёт';
$string['no_test_taken'] = 'Тест не пройден';
$string['summary'] = 'Сводка';
$string['average_ability'] = 'Средний уровень способностей';
$string['total_completed_tests'] = 'Всего завершённых тестов';
$string['no_students_enrolled'] = 'Нет студентов, записанных на этот курс.';

// Страница отчётов
$string['test_report'] = 'Отчёт о тестировании';
$string['student_label'] = 'Студент';
$string['completed_label'] = 'Завершён';
$string['knowledge_assessment'] = 'Оценка знаний';
$string['ability_score'] = 'Уровень знаний (θ)';
$string['percentile_label'] = 'Процентиль';
$string['statistics_label'] = 'Статистика';
$string['questions_answered_label'] = 'Отвечено вопросов';
$string['accuracy_label'] = 'Точность';
$string['measurement_label'] = 'Измерение';
$string['precision_label'] = 'Точность';
$string['standard_error_label'] = 'Стандартная ошибка';
$string['topic_performance'] = 'Результаты по темам';
$string['topic'] = 'Тема';
$string['correct_label'] = 'Верно';
$string['total_label'] = 'Всего';
$string['percentage_label'] = 'Процент';
$string['response_history'] = 'История ответов';
$string['number'] = '#';
$string['question_label'] = 'Вопрос';
$string['correct_short'] = 'Верно?';
$string['ability_at_time'] = 'θ в момент';
$string['question_b'] = 'b вопроса';
$string['question_a'] = 'a вопроса';
$string['predicted_p'] = 'Предсказанная P';
$string['back_to_main'] = '← На главную страницу';
$string['export_csv'] = 'Экспорт в CSV';
$string['student_reports_overview'] = 'Обзор отчётов студентов';
$string['student'] = 'Студент';
$string['last_test_date'] = 'Дата последнего теста';
$string['precision_short'] = 'Точность';
$string['questions'] = 'Вопросы';
$string['actions'] = 'Действия';
$string['view_report'] = 'Просмотреть отчёт';
$string['no_test_taken'] = 'Тест не пройден';
$string['summary'] = 'Сводка';
$string['average_ability'] = 'Средний уровень способностей';
$string['total_completed_tests'] = 'Всего завершённых тестов';
$string['no_students_enrolled'] = 'Нет студентов, записанных на этот курс.';

// Manage questions page
$string['manage_questions_title'] = 'Управление параметрами вопросов';
$string['filter_by_category'] = 'Фильтр по категории:';
$string['all_categories'] = 'Все категории';
$string['statistics'] = 'Статистика';
$string['total_questions'] = 'Всего вопросов';
$string['calibrated_questions'] = 'Калиброванных (10+ ответов)';
$string['good_questions'] = 'Хороших вопросов (a ≥ 0.8)';
$string['poor_questions'] = 'Плохих вопросов (a ≤ 0.4)';
$string['total_responses_stats'] = 'Всего ответов';
$string['id'] = 'ID';
$string['question_text'] = 'Вопрос';
$string['discrimination_a'] = '(a)';
$string['difficulty_b'] = 'Сложность (b)';
$string['guess_c'] = 'Угадывание (c)';
$string['answers'] = 'Ответов';
$string['percent_correct'] = '% верных';
$string['status'] = 'Статус';
$string['actions'] = 'Действия';
$string['save'] = 'Save';
$string['lock'] = 'Lock';
$string['unlock'] = 'Разблокировать';
$string['excellent'] = 'Отличный (чётко разделяет студентов)';
$string['good'] = 'Хороший';
$string['moderate'] = 'Умеренный';
$string['poor'] = 'Плохой (рекомендуется переформулировать)';
$string['very_difficult'] = 'Очень сложный (почти никто не отвечает)';
$string['difficult'] = 'Сложный';
$string['medium'] = 'Средний';
$string['easy'] = 'Лёгкий';
$string['very_easy'] = 'Очень лёгкий (почти все отвечают)';
$string['parameter_interpretation'] = 'Интерпретация параметров IRT';
$string['discrimination_a_title'] = 'Дискриминативность (a)';
$string['difficulty_b_title'] = 'Сложность (b)';
$string['no_questions_found'] = 'Вопросы не найдены в этом курсе. Пожалуйста, создайте вопросы в банке вопросов.';
$string['export_parameters_csv'] = '📥 Экспорт параметров в CSV';