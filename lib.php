<?php
defined('MOODLE_INTERNAL') || die();

function block_plagiarismchecker_before_footer() {
    global $PAGE;

    // Only inject on quiz, assignment, or grading pages
    if (strpos($PAGE->pagetype, 'mod-quiz') === false &&
        strpos($PAGE->pagetype, 'mod-assign') === false &&
        strpos($PAGE->pagetype, 'gradereport') === false) {
        return; // skip all other pages, including course-view
    }

    // Get the autoshowpanel setting (default to true)
    $auto_show = get_config('block_plagiarismchecker', 'autoshowpanel') ? 'true' : 'false';

    $js = <<<JS
(function(){
    function createPanel(container){
        if(document.getElementById('plagiarism-panel')) return;
        var div=document.createElement('div');
        div.id='plagiarism-panel';
        div.style.marginTop='8px';
        div.style.padding='12px';
        div.style.border='1px solid #ccc';
        div.style.borderRadius='8px';
        div.style.background='#fff';
        div.style.boxShadow='0 4px 12px rgba(0,0,0,0.1)';
        div.style.fontFamily='Arial,Helvetica,sans-serif';
        div.innerHTML='<div style="display:flex;justify-content:space-between;align-items:center;">' +
                      '<strong>Automated plagiarism scanner</strong>' +
                      '<button id="plagiarism-close" class="btn btn-outline-secondary btn-sm">✕</button>' +
                      '</div>' +
                      '<div id="plagiarism-controls" style="margin-top:8px;">' +
                      '<button id="plagiarism-scan-btn" class="btn btn-primary">' +
                      '<span class="ai-course-summarise-sparkles-icon">&#10024;</span> Run Analysis</button>' +
                      '</div>' +
                      '<div id="plagiarism-results" style="margin-top:10px;max-height:420px;overflow:auto;font-size:13px;display:none;"></div>';
        container.appendChild(div);

        document.getElementById('plagiarism-close').addEventListener('click', function(){
            div.style.display='none';
            var btn=document.getElementById('plagiarism-show-btn');
            if(btn) btn.style.display='inline-block';
        });

        document.getElementById('plagiarism-scan-btn').addEventListener('click', function(){
            var btn=this;
            btn.disabled=true;
            btn.innerHTML='Scanning...';
            var texts=[];

            // Collect essay answers
            var selectors=[
                'textarea[name^="answer"]',
                'div[contenteditable]',
                '.studentanswer',
                '.submitted-answer',
                '.student-response',
                'div.qtype_essay_response'
            ];

            selectors.forEach(function(sel){
                Array.prototype.slice.call(document.querySelectorAll(sel)).forEach(function(node){
                    var txt=(node.value||node.innerText||'').trim();
                    if(txt && txt.length>20) texts.push(txt);
                });
            });

            fetch(window.location.origin+'/blocks/plagiarismchecker/scan.php',{
                method:'POST',
                headers:{'Content-Type':'application/json'},
                credentials:'same-origin',
                body: JSON.stringify({answers:texts})
            }).then(r=>r.json()).then(function(data){
                btn.disabled=false;
                btn.innerHTML='<span class="ai-course-summarise-sparkles-icon">&#10024;</span> Run Analysis';
                var results=document.getElementById('plagiarism-results'); 
                results.style.display='block';
                if(!data||!data.items||data.items.length===0){ 
                    results.innerHTML='<div>No obvious matches found.</div>'; 
                    return; 
                }
                var out='';
                data.items.forEach(function(item){
                    out+='<div style="padding:8px;border-bottom:1px solid #eee;">';
                    out+='<div><strong>Answer #'+(item.index+1)+'</strong> — Plagiarism score: '+(Math.round(item.score*100))+'%</div>';
                    out+='<div style="margin-top:6px;">Reasoning: '+(item.reason||'Possible match with web source.')+'</div>';
                    if(item.sources&&item.sources.length){
                        out+='<ul style="margin-top:6px;padding-left:18px;">';
                        item.sources.forEach(function(s){ 
                            out+='<li><a href="'+s.link+'" target="_blank">'+(s.title||s.link)+'</a></li>'; 
                        });
                        out+='</ul>';
                    }
                    out+='</div>';
                });
                results.innerHTML=out;
            }).catch(function(err){
                btn.disabled=false;
                btn.innerHTML='<span class="ai-course-summarise-sparkles-icon">&#10024;</span> Run Analysis';
                alert('Scan failed: '+err);
            });
        });
    }

    function createShowButton(container){
        if(document.getElementById('plagiarism-show-btn')) return;
        var btn=document.createElement('button');
        btn.id='plagiarism-show-btn';
        btn.className='btn btn-outline-secondary btn-sm';
        btn.style.marginRight='8px';
        btn.innerHTML='<span class="ai-course-summarise-sparkles-icon">&#10024;</span> Show Plagiarism Scanner';
        btn.addEventListener('click',function(){ 
            var panel=document.getElementById('plagiarism-panel');
            if(panel) panel.style.display='block';
            btn.style.display='none';
        });
        container.appendChild(btn);
    }

    var headerActions=document.querySelector('.header-actions-container.ms-auto');
    if(headerActions){
        createPanel(headerActions);
        createShowButton(headerActions);

        var auto_show={$auto_show};
        var panel=document.getElementById('plagiarism-panel');
        var btn=document.getElementById('plagiarism-show-btn');
        if(auto_show){
            if(panel) panel.style.display='block';
            if(btn) btn.style.display='none';
        } else {
            if(panel) panel.style.display='none';
            if(btn) btn.style.display='inline-block';
        }
    }
})();
JS;

    $PAGE->requires->js_init_code($js);
}
