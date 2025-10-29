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
 * block_plagiarismchecker block_plagiarismchecker.php description here.
 *
 * @package    block_plagiarismchecker
 * @copyright  2025 PowerTrain, Inc. <info@powertrain.com>
 * @license    All Rights Reserved
 */
//

defined('MOODLE_INTERNAL') || die();

$string['enableplugin'] = 'Enable Plagiarism Checker Report';
$string['enableplugindesc'] = 'If disabled, the button will not appear under the  edit question page.';
$string['pluginname'] = 'Plagiarism Checker';
$string['block_plagiarismcheckeranalysis'] = 'Plagiarism Checker Analysis';
$string['block_plagiarismchecker_tooltip'] = 'Analyze your quiz for content gaps and question balance.';
$string['block_plagiarismchecker'] = 'Plagiarism Checker';
$string['block_plagiarismchecker:view'] = 'View Plagiarism Checker';
$string['block_plagiarismchecker_title'] = 'Plagiarism Checker';
$string['runanalysis'] = 'Run Plagiarism Checker Analysis';
$string['previewcontent'] = 'Preview Extracted Content';
$string['processing'] = 'Analyzing content — this may take a minute...';
$string['analyzingcourse'] = 'Analyzing Course';
$string['noresponse'] = 'No response from AI provider. Check provider configuration.';
$string['block_plagiarismcheckeranalysis'] = 'Plagiarism Checker Analysis';
$string['block_plagiarismchecker_tooltip'] = 'Run AI analysis to review questions and balance quizzes';
$string['view_ailog'] = 'View AI Log';
$string['view_ailog_tooltip'] = 'See all AI-generated question suggestions and approvals for this course';
$string['autoshowpanel'] = 'Automatically show scanner panel';
$string['autoshowpaneldesc'] = 'If enabled, the floating plagiarism scanner panel will appear automatically on course, quiz, assignment, and grading pages.';

// --- AI Configuration Strings (Generic Terminology) ---
$string['block_plagiarismchecker_header'] = 'Plagiarism Checker AI Configuration';

$string['setting_deployment'] = 'AI Model Identifier/Deployment Name';
$string['setting_deployment_desc'] = 'The model identifier or deployment name to use for the Plagiarism Checker action. This is specific to your configured AI Provider.';

$string['setting_apiversion'] = 'AI API Version';
$string['setting_apiversion_desc'] = 'The API version required by your configured AI Provider for this model.';

$string['setting_systeminstruction'] = 'System Instruction';
$string['setting_systeminstruction_desc'] = 'The instruction provided to the AI model before the content. This defines the model\'s role and output format.';