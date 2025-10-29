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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * block_plagiarismchecker log page.
 *
 * @package    block_plagiarismchecker
 * @copyright  2025 PowerTrain, Inc.
 * @license    All Rights Reserved
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir.'/tablelib.php');
require_login();

$courseid = required_param('courseid', PARAM_INT);
$context = context_course::instance($courseid);
require_capability('block/plagiarismchecker:view', $context);

$PAGE->set_url(new moodle_url('/block/plagiarismchecker/log.php', ['courseid' => $courseid]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title('AI Question Log');
$PAGE->set_heading('AI Question Log');

global $DB, $OUTPUT;

// Filters
$filter_action = optional_param('filter_action', '', PARAM_ALPHA);
$filter_user   = optional_param('filter_user', 0, PARAM_INT);

// Fetch filter options
$actions = $DB->get_fieldset_select('block_plagiarismchecker_actions', 'DISTINCT action', 'courseid = ?', [$courseid]);
$users   = $DB->get_fieldset_select('block_plagiarismchecker_actions', 'DISTINCT userid', 'courseid = ?', [$courseid]);

$usernames = [];
if ($users) {
    list($insql, $inparams) = $DB->get_in_or_equal($users, SQL_PARAMS_NAMED);
    $usernames = $DB->get_records_select_menu('user', "id $insql", $inparams, '', 'id, username');
}

// Build where clause
$where = ['courseid = :courseid'];
$params = ['courseid' => $courseid];
if ($filter_action) {
    $where[] = 'action = :action';
    $params['action'] = $filter_action;
}
if ($filter_user) {
    $where[] = 'userid = :userid';
    $params['userid'] = $filter_user;
}
$where_sql = implode(' AND ', $where);

// Pagination
$perpage = 20;
$page = optional_param('page', 0, PARAM_INT);
$start = $page * $perpage;

$total = $DB->count_records_select('block_plagiarismchecker_actions', $where_sql, $params);
$logs = $DB->get_records_select('block_plagiarismchecker_actions', $where_sql, $params, 'timecreated DESC', '*', $start, $perpage);

// Table setup
$table = new flexible_table('ai_log_table');
$columns = ['timecreated', 'action', 'question_title', 'user', 'details'];
$headers = ['Time', 'Action', 'Question Title', 'By', 'Details'];

$table->define_columns($columns);
$table->define_headers($headers);
$table->define_baseurl(new moodle_url('/block/plagiarismchecker/log.php', [
    'courseid' => $courseid,
    'filter_action' => $filter_action,
    'filter_user' => $filter_user
]));
$table->set_attribute('class', 'generaltable table table-striped table-bordered w-100');
$table->set_attribute('aria-label', 'AI Question Log Table');
$table->setup();

// Page header
echo $OUTPUT->header();
echo html_writer::tag('h3', 'AI Suggestions & Approvals for This Course', ['class' => 'mb-4 fw-bold']);

// Filter form
echo html_writer::start_tag('form', ['method' => 'get', 'action' => $PAGE->url, 'class' => 'mb-4']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'courseid', 'value' => $courseid]);

echo html_writer::start_div('row g-2 align-items-end');

// Action dropdown
echo html_writer::start_div('col-md-4');
echo html_writer::label('Action', 'filter_action', false, ['class' => 'form-label']);
echo html_writer::select(array_combine($actions, $actions) + ['' => 'All'], 'filter_action', $filter_action, null, ['class' => 'form-select']);
echo html_writer::end_div();

// User dropdown
echo html_writer::start_div('col-md-4');
echo html_writer::label('User', 'filter_user', false, ['class' => 'form-label']);
echo html_writer::select([0 => 'All'] + $usernames, 'filter_user', $filter_user, null, ['class' => 'form-select']);
echo html_writer::end_div();

// Submit button
echo html_writer::start_div('col-md-4 text-start');
echo html_writer::empty_tag('input', [
    'type' => 'submit',
    'value' => 'Filter Logs',
    'class' => 'btn btn-primary'
]);
echo html_writer::end_div();

echo html_writer::end_div();
echo html_writer::end_tag('form');

// CSS for log details (move this to styles.css)
echo html_writer::tag('style', "
    .ailog-details { display: flex; flex-wrap: wrap; gap: 1rem; margin-top: 0.5rem; }
    .ailog-box { flex: 1; border: 1px solid #ddd; border-radius: 6px; padding: 10px; background: #fdfdfd; }
    .ai-old { background: #ffecec; padding: 8px; border-radius: 4px; margin-bottom: 0.5rem; }
    .ai-new { background: #eaffea; padding: 8px; border-radius: 4px; margin-bottom: 0.5rem; }
    .ai-answers ul { margin: 0; padding-left: 20px; }
    .ai-answers li::before { content: '\\2713\\0020'; color: green; } /* Checkmark for clarity */
    table.generaltable th { background: #f8f9fa; font-weight: bold; }
    h4 { font-size: 1rem; margin-top: 0; }
");

// Build table rows
foreach ($logs as $log) {
    $answers = json_decode($log->answers ?? '{}', true);
    if (!is_array($answers)) {
        $answers = ['old_answers' => [], 'new_answers' => []];
    }

    // Old answers table
    $oldanswershtml = '';
    if (!empty($answers['old_answers']) && is_array($answers['old_answers'])) {
        $oldanswershtml .= html_writer::start_tag('table', ['class' => 'table table-sm table-bordered mb-2']);
        foreach ($answers['old_answers'] as $a) {
            $fraction = isset($a['fraction']) ? " ({$a['fraction']})" : '';
            $correct = isset($a['fraction']) && $a['fraction'] > 0 ? ' <span class="badge bg-success">Correct</span>' : '';
            $oldanswershtml .= html_writer::tag('tr',
                html_writer::tag('td', format_string($a['answer'])) .
                html_writer::tag('td', $fraction . $correct)
            );
        }
        $oldanswershtml .= html_writer::end_tag('table');
    }

    // New/AI answers table
    $newanswershtml = '';
    if (!empty($answers['new_answers']) && is_array($answers['new_answers'])) {
        $newanswershtml .= html_writer::start_tag('table', ['class' => 'table table-sm table-bordered mb-2']);
        foreach ($answers['new_answers'] as $idx => $a) {
            // Mark first answer as correct (adjust if backend provides explicit fraction)
            $correct = $idx === 0 ? '<span class="badge bg-success">Correct</span>' : '';
            $newanswershtml .= html_writer::tag('tr',
                html_writer::tag('td', format_string($a)) .
                html_writer::tag('td', $correct)
            );
        }
        $newanswershtml .= html_writer::end_tag('table');
    }

    // Old/Previous box
    $oldbox = html_writer::div(
        html_writer::tag('h4', 'Previous Question Text', ['tabindex' => '0']) .
        html_writer::div(format_text($log->previousquestiontext, FORMAT_HTML), 'ai-old', ['role' => 'region', 'aria-label' => 'Previous Question Text']) .
        html_writer::div($oldanswershtml, 'ai-answers'),
        'ailog-box'
    );

    // New/AI box
    $newbox = html_writer::div(
        html_writer::tag('h4', 'AI Suggestion / Current Text', ['tabindex' => '0']) .
        html_writer::div(format_text($log->suggestion, FORMAT_HTML), 'ai-new', ['role' => 'region', 'aria-label' => 'AI Suggestion Text']) .
        html_writer::div($newanswershtml, 'ai-answers'),
        'ailog-box'
    );

    $details = html_writer::div($oldbox . $newbox, 'ailog-details');

    $table->add_data([
        userdate($log->timecreated),
        format_string($log->action),
        format_string($log->title),
        format_string($log->username),
        $details
    ]);
}

// Output table
$table->finish_output();

// Pagination
$baseurl = new moodle_url('/block/plagiarismchecker/log.php', [
    'courseid' => $courseid,
    'filter_action' => $filter_action,
    'filter_user' => $filter_user
]);

echo $OUTPUT->paging_bar($total, $page, $perpage, $baseurl);

echo $OUTPUT->footer();
