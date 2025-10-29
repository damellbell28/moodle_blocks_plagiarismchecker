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
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

// phpcs:disable moodle.Commenting.FileExpectedTags.LicenseTagInvalid
/**
 * block_plagiarismchecker index.php description here.
 *
 * @package 	block_plagiarismchecker
 * @copyright 	2025 PowerTrain, Inc. <info@powertrain.com>
 * @license 	All Rights Reserved
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/helper.php');

// Ensure user is logged in and has access to the course.
require_course_login($course = get_course(required_param('id', PARAM_INT)));

$courseid = $course->id;

// Moodle page setup.
$PAGE->set_url(new moodle_url('/block/plagiarismchecker/index.php', ['id' => $courseid]));
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('pluginname', 'block_plagiarismchecker'));
$PAGE->set_heading($course->fullname);

// Include Moodle jQuery and Bootstrap utilities for collapse.
$PAGE->requires->jquery();

// Define the base AJAX path with required parameters.
$ajaxurl = new moodle_url('/block/plagiarismchecker/ajax.php', [
    'courseid' => $courseid,
    'sesskey' => sesskey()
]);

$ajaxpath = $ajaxurl->out(true);

echo $OUTPUT->header();
?>

<div class="plagiarismchecker-container" style="max-width:1000px;margin:0 auto;padding:1rem;">
    <h2 style="margin-bottom:1rem;"><?php echo get_string('plagiarismchecker', 'block_plagiarismchecker'); ?></h2>

    <div class="ai-course-summarise-controls pt-3 pb-3" style="margin-bottom:1rem;">
        <button id="preview-content" class="btn btn-outline-secondary" aria-controls="ai-drawer" type="button" data-action="course-summarise" data-toggle="tooltip" data-html="true" title="Preview extracted course content">
            <span class="ai-course-summarise-sparkles-icon">
                <?php echo $OUTPUT->pix_icon('sparkles', ' ', 'block_plagiarismchecker'); ?>
            </span>
            <span class="ai-course-summarise-sparkles-icon white">
                <?php echo $OUTPUT->pix_icon('sparkles-white', ' ', 'block_plagiarismchecker'); ?>
            </span>
            <?php echo get_string('previewcontent', 'block_plagiarismchecker'); ?>
        </button>

        <button id="run-analysis" class="btn btn-primary" aria-controls="ai-drawer" type="button" data-action="course-summarise" data-toggle="tooltip" data-html="true" title="Run information gap analysis">
            <span class="ai-course-summarise-sparkles-icon">
                <?php echo $OUTPUT->pix_icon('sparkles', ' ', 'block_plagiarismchecker'); ?>
            </span>
            <?php echo get_string('runanalysis', 'block_plagiarismchecker'); ?>
        </button>
    </div>

    <div id="loading" class="alert alert-info" role="status" style="display:none;margin-top:1rem;">
        <span class="sr-only">Processing...</span>
        <span class="fa fa-spinner fa-spin"></span>
        <span><?php echo get_string('processing', 'block_plagiarismchecker'); ?></span>
    </div>
    
    <div id="analysis-result" style="margin-top:1rem;">
        <p class="alert alert-warning">
            Click 'Preview Extracted Content' to view the raw data sent to the AI, or click 'Information Gap Analysis Report' to run the analysis directly.
        </p>
    </div>
</div>

<script>
    $(document).ready(function() {
        // ajaxpath will now contain the full query string URL, e.g., http://localhost/block/plagiarismchecker/ajax.php?courseid=2&sesskey=...
        var ajaxpath = '<?php echo $ajaxpath; ?>';
        var processing_string = '<?php echo get_string('processing', 'block_plagiarismchecker'); ?>';
        function escapeHtml(str) {
            if (typeof str !== 'string') {
                return str;
            }
            return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }

        function showLoading(message) {
            $('#loading').show().find('span:last-child').text(message);
            $('#analysis-result').empty();
            $('#preview-content, #run-analysis').prop('disabled', true);
        }

        function hideLoading() {
            $('#loading').hide();
            $('#preview-content, #run-analysis').prop('disabled', false);
        }

        /**
         * Renders the gap analysis results using an accessible Bootstrap Accordion structure.
         */
        function renderGaps(gaps) {
            var html = '<h3>Information Gap Analysis Report</h3>';
            html += '<div id="gap-accordion" role="region" aria-label="Information Gaps">'; 
            gaps.forEach(function(gap, index) {
                var gapid = 'collapse-' + index;
                var headingid = 'heading-' + index;
                var isFirst = (index === 0);
                 var cardhtml = '<div class="card mb-2">'; 
                // Header: Clickable button for collapse (focus and keyboard interaction)
                cardhtml += '<div class="card-header bg-light p-0" id="' + headingid + '">';
                cardhtml += '<h4 class="mb-0">'; 
                cardhtml += '<button class="btn btn-link btn-block text-left text-dark font-weight-bold" type="button" ';
                cardhtml += 'data-toggle="collapse" data-target="#' + gapid + '" ';
                cardhtml += 'aria-expanded="' + (isFirst ? 'true' : 'false') + '" aria-controls="' + gapid + '" ';
                cardhtml += 'aria-labelledby="' + headingid + '" tabindex="0">'; // Tab index for keyboard navigation
                cardhtml += 'Gap ' + (index + 1) + ': ' + escapeHtml(gap.title);
                cardhtml += '</button>';
                cardhtml += '</h4>';
                cardhtml += '</div>';
                // Body: Collapsible content
                cardhtml += '<div id="' + gapid + '" class="collapse ' + (isFirst ? 'show' : '') + '" ';
                cardhtml += 'aria-labelledby="' + headingid + '" data-parent="#gap-accordion">';
                cardhtml += '<div class="card-body">';
                // Description
                cardhtml += '<h6>Description:</h6>';
                cardhtml += '<p>' + escapeHtml(gap.description).replace(/\n/g, '<br>') + '</p>';
                // Recommended Resources
                if (gap.recommended_resources && Array.isArray(gap.recommended_resources) && gap.recommended_resources.length) {
                    cardhtml += '<h6>Recommended Resources/Topics:</h6>';
                    // Using an unordered list for proper resource group semantics
                    cardhtml += '<ul role="list">'; 
                    
                    gap.recommended_resources.forEach(function(resource) {
                        if (resource.link_text && resource.url) {
                            // Ensure links open in a new tab for external resources, and are properly escaped
                            cardhtml += '<li><a href="' + escapeHtml(resource.url) + '" target="_blank" title="' + escapeHtml(resource.link_text) + ' (opens in new window)">' + escapeHtml(resource.link_text) + '</a></li>';
                        } else {
                            cardhtml += '<li>' + escapeHtml(resource.link_text || resource.url || 'Missing Resource Data') + '</li>';
                        }
                    });
                    
                    cardhtml += '</ul>';
                } else {
                    cardhtml += '<p>No specific external resources suggested.</p>';
                }
                
                cardhtml += '</div>'; // end card-body
                cardhtml += '</div>'; // end collapse
                cardhtml += '</div>'; // end card
                
                html += cardhtml;
            });

            html += '</div>'; // end gap-accordion
            return html;
        }

       // ---------- Event Handlers ----------

    // 1. Preview Content Button (just to see prompt generated and content extracted for debugging)
    $('#preview-content').on('click', function() {
        showLoading('Extracting content...');

            $.ajax({
            // Use the full query string path from PHP
            url: ajaxpath,
            type: 'GET',
            dataType: 'json',
            // Pass preview flag as data.
                data: {preview: 1, sesskey: M.cfg.sesskey}, 
            timeout: 320000, 
            success: function(res) {
                hideLoading();
                var html = '';

                if (res.success) {
                    html += '<h3>Extracted Course Content (Preview)</h3>';
                    html += '<h4>AI Prompt Generated:</h4><pre style="background:#eef;padding:0.75rem;border-radius:6px;white-space:pre-wrap;">' + escapeHtml(res.prompt) + '</pre>';
                } else {
                    html += '<p class="alert alert-danger">Error: ' + escapeHtml(res.error || 'Unknown error during extraction.') + '</p>';
                }

                $('#analysis-result').html(html);
            },
            error: function(xhr, status, error) {
                hideLoading();
                var displayError = (status === 'parsererror') ? 'Server crashed or timed out. Check PHP memory/time limits.' : error;
                $('#analysis-result').html('<p class="alert alert-danger">AJAX Error (Preview): ' + displayError + ' (Status: ' + status + '). Check console for details.</p>');
                console.error('AJAX Error (Preview):', xhr.responseText);
            }
        });
    });

    // 2. Run Analysis Button (CLEAN OUTPUT)
    $('#run-analysis').on('click', function() {
        showLoading(processing_string);

        $.ajax({
            // Use the full query string path from PHP
            url: ajaxpath,
            type: 'POST', 
            dataType: 'json',
            // Pass runai flag as data.
            data: {runai: 1, sesskey: M.cfg.sesskey}, 
            timeout: 300000, 
            success: function(res) {
                hideLoading();
                var html = '';

                if (!res.success) {
                    // Display error and debug info ONLY in case of failure
                    var errorHtml = '<p class="alert alert-danger">AI Error: ' + escapeHtml(res.error) + '</p>';
                    if (res.raw_ai_response || res.debug_prompt) {
                        errorHtml += '<h4>Debugging Information:</h4>';
                        errorHtml += '<p><strong>Success:</strong> ' + (res.success ? 'true' : 'false') + '</p>';
                        errorHtml += '<h4>Raw AI Response</h4><pre style="background:#f1f1f1;padding:0.75rem;border-radius:6px;white-space:pre-wrap;">' + escapeHtml(JSON.stringify(res.raw_ai_response || {}, null, 2)) + '</pre>';
                        errorHtml += '<h4>Prompt Sent</h4><pre style="background:#eef;padding:0.75rem;border-radius:6px;white-space:pre-wrap;">' + escapeHtml(res.debug_prompt || '') + '</pre>';
                    }
                    $('#analysis-result').html(errorHtml);
                    return;
                }

                // SUCCESS PATH: Display only the final gaps
                html += '<p class="alert alert-success">Analysis complete! Scroll down to see the identified gaps.</p>';
                
                if (res.data && Array.isArray(res.data) && res.data.length) {
                    html += renderGaps(res.data);
                } else {
                    html += '<p class="alert alert-warning">AI responded but no gaps were returned in the expected JSON format.</p>';
                }

                $('#analysis-result').html(html);
            },
            error: function(xhr, status, error) {
                hideLoading();
                var errortext = xhr.responseText.substring(0, 500) + '...';
                var displayError = (status === 'parsererror') ? 'Server crashed or timed out. Check PHP memory/time limits.' : error;
                $('#analysis-result').html('<p class="alert alert-danger">AJAX Error (Run AI): ' + displayError + ' (Status: ' + status + '). Check console for details.</p>');
                $('#analysis-result').append('<h5>Server Response Snippet:</h5><pre style="background:#fee;padding:0.75rem;border-radius:6px;white-space:pre-wrap;">' + escapeHtml(errortext) + '</pre>');
                console.error('AJAX Error (Run AI):', xhr.responseText);
            }
        });
    });
    }); // End of document.ready wrapper
</script>

<?php
echo $OUTPUT->footer();