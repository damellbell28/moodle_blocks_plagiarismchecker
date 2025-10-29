<?php

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/helper.php');

use block_plagiarismchecker\manager;

$courseid = required_param('courseid', PARAM_INT);
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($courseid);
require_capability('block/plagiarismchecker:view', $context);

$PAGE->set_url(new moodle_url('/block/plagiarismchecker/block_plagiarismchecker.php', ['courseid' => $courseid]));
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'block_plagiarismchecker'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->requires->jquery();

$ajaxurl = new moodle_url('/block/plagiarismchecker/ajax.php', [
    'courseid' => $courseid,
    'sesskey' => sesskey()
]);
$ajaxpath = $ajaxurl->out(true);

echo $OUTPUT->header();
?>

<div class="block_plagiarismchecker-container" style="max-width:1000px;margin:0 auto;padding:1rem;">
    <h2 style="margin-bottom:1rem;"><?php echo get_string('block_plagiarismchecker_title', 'block_plagiarismchecker'); ?></h2>

    <div id="loading" class="alert alert-info" role="status" style="display:none;">
        <span class="fa fa-spinner fa-spin"></span>
        <span><?php echo get_string('processing', 'block_plagiarismchecker'); ?></span>
    </div>

    <div id="analysis-result" style="margin-top:1rem;">
        <p class="alert alert-warning">
            Running AI fairness and balance check automatically... please wait.
        </p>
    </div>
</div>

<script>
var COURSE_ID = <?php echo (int)$courseid; ?>;
var CURRENT_CMID = <?php echo isset($cmid) ? (int)$cmid : 0; ?>;
var ajaxpath = '<?php echo $ajaxpath; ?>';
var processing_string = '<?php echo get_string('processing', 'block_plagiarismchecker'); ?>';

$(document).ready(function() {

    function showLoading(msg) {
        $('#loading').show().find('span:last-child').text(msg || processing_string);
        $('#analysis-result').empty();
    }

    function hideLoading() { $('#loading').hide(); }

    function escapeHtml(str) {
        if (typeof str !== 'string') return str;
        return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
                  .replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    function encodeData(data) { return encodeURIComponent(JSON.stringify(data || [])); }

    function renderSuggestions(suggestions) {
        var html = '', resultContainer = $('#analysis-result');
        if (!suggestions || suggestions.length === 0) {
            resultContainer.html('<p class="alert alert-success">No major issues found. All quiz content aligns with course material.</p>');
            return;
        }

        html += '<div class="list-group">';
        suggestions.forEach(function(s, i) {
            var type = s.issue_type || 'general';
            var title = s.title || 'Untitled Suggestion';
            var desc = s.description || '';
            var qid = s.questionid || 0;
            var origQ = s.original_question_text || '';
            var origAns = s.original_answers || [];
            var revisedQ = s.suggested_revision || '';
            var revisedAns = s.suggested_answers || [];
            var newQ = s.new_question_text || '';
            var newAns = s.new_answers || [];
            var qtype = ['multichoice','truefalse'].includes(s.qtype) ? s.qtype : 'multichoice';

            var borderColor = '#6c757d', typeLabel = 'General Suggestion';
            switch (type) {
                case 'grammar': borderColor='#007bff'; typeLabel='Grammar/Clarity Fix'; break;
                case 'ambiguity': borderColor='#ffc107'; typeLabel='Fairness/Ambiguity'; break;
                case 'content_gap': borderColor='#28a745'; typeLabel='Content Gap (New Question)'; break;
            }

            html += `<div class="list-group-item mb-3" style="border:1px solid ${borderColor};border-left:5px solid ${borderColor};border-radius:6px;padding:15px;">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">${escapeHtml(title)}</h5>
                            <span class="badge" style="background:${borderColor};color:white;">${typeLabel}</span>
                        </div>
                        <p class="mt-2"><strong>Description:</strong> ${escapeHtml(desc)}</p>`;

            if(origQ) { html += `<div class="mt-2"><strong>Original Q (QID ${qid}):</strong> ${escapeHtml(origQ)}</div>`;
                if(origAns.length) html += `<ul>${origAns.map(a => `<li>${escapeHtml(a)}</li>`).join('')}</ul>`; }

            if(revisedQ) { html += `<div class="alert alert-info mt-3"><strong>Suggested Revision:</strong> ${escapeHtml(revisedQ)}</div>`;
                if(revisedAns.length) html += `<ul>${revisedAns.map(a => `<li>${escapeHtml(a)}</li>`).join('')}</ul>`; }

            if(newQ) { html += `<div class="alert alert-success mt-3"><strong>AI Suggested New Question:</strong> ${escapeHtml(newQ)}</div>`;
                if(newAns.length) html += `<ul>${newAns.map(a => `<li>${escapeHtml(a)}</li>`).join('')}</ul>`; }

            var btnData = {questionid:qid,title:encodeURIComponent(title),suggestion:encodeURIComponent(revisedQ||newQ||desc),answers:encodeData(revisedAns.length?revisedAns:newAns),qtype:qtype};

            html += `<div class="btn-group mt-3" role="group">
                        <button class="btn btn-success approve-btn" 
                            data-questionid="${btnData.questionid}" 
                            data-title="${btnData.title}" 
                            data-suggestion="${btnData.suggestion}"
                            data-answers="${btnData.answers}"
                            data-qtype="${btnData.qtype}">
                            Approve & ${type==='content_gap'?'Add Question':'Apply Revision'} <span class="badge badge-light ml-2">${qtype.toUpperCase()}</span>
                        </button>
                        <button class="btn btn-danger disapprove-btn" 
                            data-questionid="${btnData.questionid}" 
                            data-title="${btnData.title}" 
                            data-suggestion="${btnData.suggestion}"
                            data-answers="${btnData.answers}">
                            Reject
                        </button>
                     </div>
                     <span class="decision-status ml-3 badge badge-secondary" id="status-${qid}-${i}">Awaiting decision...</span>
                    </div>`;
        });
        html += '</div>'; resultContainer.html(html);
    }

    function runAutoAnalysis() {
        showLoading('Running AI Plagiarism Checker Analysis...');
        $.ajax({
            url: ajaxpath,
            type: 'POST',
            dataType: 'json',
            data: { runai:1, sesskey: M.cfg.sesskey, courseid: COURSE_ID },
            success: function(res) {
                hideLoading();
                try {
                    if(res && res.success) renderSuggestions(res.data);
                    else $('#analysis-result').html('<p class="alert alert-danger">AI Error: '+escapeHtml(res.error||'Unknown error.')+'</p>');
                } catch(e) {
                    $('#analysis-result').html('<p class="alert alert-danger">Processing Error: '+escapeHtml(e.message)+'</p>');
                }
            },
            error: function(xhr,status,error) {
                hideLoading();
                $('#analysis-result').html('<p class="alert alert-danger">AJAX Error: '+escapeHtml(error)+'</p>');
            }
        });
    }

    runAutoAnalysis();

    $(document).on('click','.approve-btn,.disapprove-btn',function(){
        var btn=$(this);
        var action=btn.hasClass('approve-btn')?'approved':'disapproved';
        var title=decodeURIComponent(btn.data('title'));
        var suggestion=decodeURIComponent(btn.data('suggestion'));
        var questionid=btn.data('questionid');
        var qtype=btn.data('qtype')||'';
        var answers=btn.data('answers')?JSON.parse(decodeURIComponent(btn.data('answers'))):[];
        var statusspan=btn.closest('.list-group-item').find('.decision-status');

        btn.closest('.list-group-item').find('.inline-alert').remove();
        btn.closest('.btn-group').find('button').prop('disabled',true);
        statusspan.text('Saving...');

        $.ajax({
            url: ajaxpath,
            type:'POST',
            dataType:'json',
            data:{
                action:'save_decision',
                state:action,
                title:title,
                suggestion:suggestion,
                questionid:questionid,
                'answers[]':answers,
                qtype:qtype,
                courseid:COURSE_ID,
                cmid:CURRENT_CMID,
                sesskey:M.cfg.sesskey
            },
            traditional:true,
            success:function(res){
                try {
                    if(res && res.success){
                        const label = action==='approved'?'✓ Approved':'✗ Rejected';
                        const badge = action==='approved'?'success':'danger';
                        statusspan.html(`<span class="badge badge-${badge}">${label}</span>`);
                    } else {
                        const msg=res.error||'Unknown error';
                        btn.closest('.list-group-item').append(`<div class="alert alert-danger inline-alert mt-2">${escapeHtml(msg)}</div>`);
                        btn.closest('.btn-group').find('button').prop('disabled',false);
                        statusspan.text('Failed.');
                    }
                } catch(e) {
                    btn.closest('.list-group-item').append(`<div class="alert alert-danger inline-alert mt-2">JS Processing Error: ${escapeHtml(e.message)}</div>`);
                    btn.closest('.btn-group').find('button').prop('disabled',false);
                    statusspan.text('Failed.');
                }
            },
            error:function(xhr,status,error){
                btn.closest('.list-group-item').append(`<div class="alert alert-danger inline-alert mt-2">AJAX Error: ${escapeHtml(error)}</div>`);
                btn.closest('.btn-group').find('button').prop('disabled',false);
                statusspan.text('Failed.');
            }
        });
    });

});
</script>

<?php
echo $OUTPUT->footer();
?>
