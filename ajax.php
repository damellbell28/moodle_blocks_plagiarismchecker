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

// phpcs:disable moodle.Commenting.FileExpectedTags.LicenseTagInvalid
/**
 * block_plagiarismchecker ajax.php description here.
 *
 * @package    block_plagiarismchecker
 * @copyright  2025 PowerTrain, Inc. <info@powertrain.com>
 * @license    All Rights Reserved
 */

namespace block_plagiarismchecker;
require_once(__DIR__ . '/../../config.php');
global $CFG, $DB, $USER; 
require_once($CFG->libdir . '/classes/session/manager.php'); 
require_once($CFG->libdir . '/accesslib.php');     // Still required for has_capability, is_siteadmin, etc.
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/editlib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');
namespace block_plagiarismchecker;
require_once(__DIR__ . '/helper.php');               
use stdClass;
use context_module;
use context_course;
use block_plagiarismchecker\helper;
use core_ai\aiactions\generate_text;
use block_plagiarismchecker\manager;
use question_bank;

\require_login();

// Input params are called using the global scope (\)
$courseid = \optional_param('courseid', 0, \PARAM_INT);
$cmid     = \optional_param('cmid', 0, \PARAM_INT);
$action   = \optional_param('action', '', \PARAM_TEXT);
$preview  = \optional_param('preview', 0, \PARAM_BOOL);
$runai    = \optional_param('runai', 0, \PARAM_BOOL);

header('Content-Type: application/json; charset=utf-8');

if (empty($courseid)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing courseid']);
    exit;
}

$course = \get_course($courseid);
\require_course_login($course);

try {
    if (!empty($cmid)) {
        // validate cmid and get module
        $cm = \get_coursemodule_from_id(null, $cmid, 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
    } else {
        // try to find a quiz cmid in this course (useful when JS didn't supply cmid)
        $quizcm = $DB->get_record_sql("
            SELECT cm.id
            FROM {course_modules} cm
            JOIN {modules} m ON m.id = cm.module
            JOIN {quiz} q ON q.id = cm.instance
            WHERE cm.course = :courseid
            LIMIT 1
        ", ['courseid' => $courseid]);

        if (!empty($quizcm->id)) {
            $cm = \get_coursemodule_from_id(null, (int)$quizcm->id, 0, false, MUST_EXIST);
            $context = \context_module::instance($cm->id);
            $cmid = (int)$quizcm->id;
        } else {
            // fallback to course context (some operations require module context but question category can be course)
            $context = \context_course::instance($courseid);
            $cm = null;
            $cmid = 0;
        }
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to resolve context', 'message' => $e->getMessage()]);
    exit;
}

try {

    // 1. Approve/Disapprove suggestion and save question
// 1. Approve/Disapprove suggestion and save question
if ($action === 'save_decision') {
    global $USER, $DB;

    \require_sesskey();

    // --- Input ---
    $courseid   = \required_param('courseid', \PARAM_INT);
    $questionid = \optional_param('questionid', 0, \PARAM_INT);
    $state      = \required_param('state', \PARAM_ALPHA, 'approved'); // Adding state param
    $title      = \required_param('title', \PARAM_TEXT);
    $suggestion = \required_param('suggestion', \PARAM_TEXT);
    $qtype      = \required_param('qtype', \PARAM_TEXT); // "multichoice" or "truefalse"
    $answers    = \optional_param_array('answers', [], \PARAM_RAW);

    try {
        $course = \get_course($courseid, true);

        // --- Default category ---
        $coursecontext = \context_course::instance($courseid, \MUST_EXIST);
        $defaultcat = \question_get_default_category($coursecontext->id, true);

        if (!$defaultcat) {
            $created = \question_make_default_categories([$coursecontext]);
            if (empty($created)) {
                throw new \Exception('Could not create a default question category.');
            }
            $catid = \reset($created);
            $defaultcat = $DB->get_record('question_categories', ['id' => $catid], '*', \MUST_EXIST);
            if (!$defaultcat) {
                throw new \Exception('Failed to retrieve created question category.');
            }
        }
        
        // --- CRITICAL FIX 1: Capability Override for Moodle 3.x/4.x Compatibility ---
        $override_active = false;
        if (\is_siteadmin($USER)) {
            // Use the globally available function if possible (Moodle 3.x)
            if (\function_exists('\session_override_user_capabilities')) {
                $override_active = \session_override_user_capabilities(true);
            } else {
                // Fallback for Moodle 4.x namespaced method
                $override_active = \core\session\manager::admin_override_all_capabilities();
            }
        }

        // --- Normalize answers ---
        $normanswers = $answers; // Use a temporary variable for normalization
        if ($qtype === 'truefalse') {
            $normanswers = ['True', 'False'];
        } elseif ($qtype === 'multichoice') {
            if (\count($normanswers) < 2) {
                throw new \Exception('MC questions must have at least 2 answer choices.');
            }
            // Pad/slice to 4 answers, as Moodle often expects
            $normanswers = \array_pad($normanswers, 4, 'Placeholder answer');
            $normanswers = \array_slice($normanswers, 0, 4);
        } else {
            throw new \Exception('Unsupported question type: ' . $qtype);
        }

        // --- Prepare question data ($questiondata) ---
        $questiondata = new \stdClass();
        $questiondata->id = $questionid;
        $questiondata->name = \mb_substr($title, 0, 255);
        $questiondata->questiontext = $suggestion ?: 'No question text provided.';
        $questiondata->questiontextformat = \FORMAT_HTML;
        $questiondata->qtype = $qtype;
        $questiondata->defaultmark = 1;

        // Add missing required properties
        $questiondata->generalfeedback = '';
        $questiondata->generalfeedbackformat = \FORMAT_HTML;
        $questiondata->penalty = 0.3333333;
        $questiondata->length = 1;
        $questiondata->stamp = \make_unique_id_code();
        $questiondata->version = \make_unique_id_code();
        $questiondata->hidden = 0;

        // Set Category ID and Context ID
        if ($questionid > 0) {
            $oldquestion = \question_bank::load_question($questionid);
            if (!$oldquestion) {
                throw new \Exception('Invalid existing question ID: ' . $questionid);
            }
            $questiondata->category = $oldquestion->category;
            $questiondata->contextid = $oldquestion->contextid;
        } else {
            $questiondata->category = $defaultcat->id;
            $questiondata->contextid = $defaultcat->contextid;
        }

        // --- Build form data structure ($fromform) ---
        // This is the data structure that the question type object expects.
        $fromform = new \stdClass();
        if ($qtype === 'multichoice') {
            $fromform->single = 1;
            $fromform->shuffleanswers = 1;
            $fromform->answernumbering = 'abc';
            
            // FIX 2: Correct multichoice answer structure (Moodle 3.x/4.x standard)
            // The fromform->answer property must be an array of simple strings, not nested objects/arrays.
            $fromform->answer = $normanswers;
            
            $fromform->fraction = [];
            $fromform->feedback = [];
            $fromform->feedbackformat = [];
            
            foreach ($normanswers as $i => $ans) {
                $fromform->fraction[] = ($i === 0 ? 1.0 : 0.0); // first is correct
                $fromform->feedback[] = ''; // Empty string
                $fromform->feedbackformat[] = \FORMAT_HTML;
            }

        } elseif ($qtype === 'truefalse') {
            // FIX 2: Correct truefalse answer structure
            $fromform->answer = ['True', 'False']; 
            $fromform->fraction = [1.0, 0.0];
            $fromform->feedback = ['', ''];
            $fromform->feedbackformat = [\FORMAT_HTML, \FORMAT_HTML];
            $fromform->trueanswer = 1.0;
            $fromform->falseanswer = 0.0;
            $fromform->correctanswer = $fromform->trueanswer;

        }

        // --- CRITICAL FIX 3: Corrected Save the question call ---
        // The second argument must be $fromform, not $oldquestion or null.
        $qtypeobj = \question_bank::get_qtype($qtype, false);
        $savedquestion = $qtypeobj->save_question($questiondata, $fromform);
        
        // Restore permissions immediately
        if ($override_active) {
            if (\function_exists('\session_override_user_capabilities')) {
                \session_override_user_capabilities(false);
            } else {
                \core\session\manager::stop_admin_override();
            }
        }

        $newquestionid = $savedquestion->id;

        // --- Log the action ---
        $DB->insert_record('block_plagiarismchecker_actions', (object)[
            'courseid' => $courseid,
            'questionid' => $newquestionid,
            'question_category' => $questiondata->category,
            'title' => $title,
            'suggestion' => $suggestion,
            'answers' => \json_encode($answers),
            'action' => $state,
            'userid' => $USER->id,
            'username' => $USER->username,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        echo \json_encode(['success' => true, 'questionid' => $newquestionid]);
        exit;

    } catch (\Exception $e) {
        // Restore permissions immediately upon exception as well
        if (isset($override_active) && $override_active) {
            if (\function_exists('\session_override_user_capabilities')) {
                \session_override_user_capabilities(false);
            } else {
                \core\session\manager::stop_admin_override();
            }
        }
        
        http_response_code(500);
        echo \json_encode([
            'success' => false,
            'error' => 'Fatal Error (PHP Exception)',
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
        exit;
    }
}























    // ======================= 2. PREVIEW: extract course content and return generated prompt =======================
    if ($preview) {
        $content = helper::get_course_content($courseid);
        $prompt = helper::generate_ai_prompt($content);
        echo json_encode([
            'success' => true,
            'data' => $content,
            'prompt' => $prompt
        ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ======================= 3. RUN AI =======================
if ($runai) {
    \require_sesskey();

    $aimanager = new \block_plagiarismchecker\manager();
    $content = helper::get_course_content($courseid);
    $prompt = helper::generate_ai_prompt($content);

    $actionobj = new \core_ai\aiactions\generate_text((int)$context->id, (int)$USER->id, $prompt); 
    $response = $aimanager->process_action($actionobj);

    if (!$response) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'No AI provider configured or no response from provider.',
            'debug_full_response' => 'Response object was null or empty.'
        ]);
        exit;
    }

    // --- DEBUG CAPTURE ---
    $debug_full_response = '';
    if (\method_exists($response, 'get_raw_ai_response')) {
        $debug_full_response = trim($response->get_raw_ai_response());
    } elseif (\method_exists($response, 'get_response_data')) {
        $debug_full_response = json_encode($response->get_response_data(), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE);
    } else {
        $debug_full_response = (string)$response;
    }

    // --- CLEANING & JSON DECODE ---
    $rawcontent = $debug_full_response;
    $decoded_wrapper = \json_decode($rawcontent, true);
    if (\is_array($decoded_wrapper) && array_key_exists('generatedcontent', $decoded_wrapper)) {
        $rawcontent = (string)$decoded_wrapper['generatedcontent'];
    }

    $rawcontent_cleaned = \preg_replace('/^```(?:json)?\s*|\s*```$/s', '', trim($rawcontent));
    $decoded = \json_decode($rawcontent_cleaned, true);

    if (\json_last_error() !== \JSON_ERROR_NONE || !\is_array($decoded)) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Could not parse AI response as JSON.',
            'raw_output' => $rawcontent_cleaned,
            'debug_full_response' => $debug_full_response
        ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE);
        exit;
    }

    // --- BUILD LOOKUP OF ORIGINAL QUIZ QUESTIONS FROM entries ---
    $question_lookup = [];
    foreach ($content['entries'] as $entry) {
        if ($entry['type'] === 'quiz' && isset($entry['questionid'])) {
            $question_lookup[(int)$entry['questionid']] = [
                'question_text' => $entry['content'],
                'qtype'         => $entry['qtype'] ?? 'multichoice',
                'original_answers' => $entry['original_answers'] ?? []
            ];
        }
    }

    // --- PROCESS EACH AI SUGGESTION ---
    $processed_output = [];
    foreach ($decoded as $suggestion) {
        $suggestion = (array)$suggestion;

        // Use questionid from AI if provided, else 0
        $qid = isset($suggestion['questionid']) ? (int)$suggestion['questionid'] : 0;

        // If question exists in lookup, overwrite with actual data
        if ($qid && isset($question_lookup[$qid])) {
            $original = $question_lookup[$qid];
            $suggestion['questionid'] = $qid;
            $suggestion['original_question_text'] = $original['question_text'];
            $suggestion['qtype'] = $original['qtype'];
            $suggestion['original_answers'] = $original['original_answers'];
        } else {
            // fallback defaults
            $suggestion['questionid'] = $qid;
            $suggestion['original_question_text'] = $suggestion['original_question_text'] ?? '';
            $suggestion['qtype'] = $suggestion['qtype'] ?? 'multichoice';
            $suggestion['original_answers'] = $suggestion['original_answers'] ?? [];
        }

        $suggestion['suggested_revision'] = $suggestion['suggested_revision'] ?? '';

        $processed_output[] = $suggestion;
    }

    // Return or echo processed_output as needed
    echo json_encode([
        'success' => true,
        'data'    => $processed_output
    ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE);
    exit;
}

    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Fatal Error (PHP Exception)',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE);
    exit;
}