<?php
class block_plagiarismchecker extends block_base {
    public function init() {
        $this->title = get_string('pluginname', 'block_plagiarismchecker');
    }

    public function applicable_formats() {
        return ['mod-quiz-*' => true, 'mod_assign-*' => true];
    }

    public function get_content() {
        global $PAGE;

        if ($this->content !== null) return $this->content;
        $this->content = new stdClass();

        // Button to manually open the panel when adding the block
        $button = '<button id="plagiarism-open" class="btn btn-outline-secondary">Run Plagiarism Scan</button>';
        $this->content->text = html_writer::tag('div', $button);
        $this->content->footer = '';

        // Check if auto-show is enabled in settings
        $auto_show = get_config('block_plagiarismchecker', 'autoshow') ? true : false;

        $js = <<<JS
(function(){
    function createPanel(){
        if(document.getElementById('plagiarism-panel')) return;
        var div = document.createElement('div');
        div.id = 'plagiarism-panel';
        div.style.position='fixed';
        div.style.right='20px';
        div.style.top='80px';
        div.style.width='360px';
        div.style.zIndex='99999';
        div.style.background='#fff';
        div.style.padding='12px';
        div.style.boxShadow='0 6px 18px rgba(0,0,0,0.2)';
        div.style.borderRadius='8px';
        div.style.fontFamily='Arial,Helvetica,sans-serif';
        div.innerHTML = '<div style="display:flex;justify-content:space-between;align-items:center;">' +
                        '<strong>Automated plagiarism scanner</strong>' +
                        '<button id="plagiarism-close" class="btn btn-outline-secondary btn-sm">✕</button>' +
                        '</div>' +
                        '<div id="plagiarism-controls" style="margin-top:8px;">' +
                        '<button id="plagiarism-scan-btn" class="btn btn-primary">' +
                        '<span class="ai-course-summarise-sparkles-icon">&#10024;</span> Scan answers on page</button>' +
                        '</div>' +
                        '<div id="plagiarism-results" style="margin-top:10px;max-height:420px;overflow:auto;font-size:13px;display:none;"></div>';
        document.body.appendChild(div);

        document.getElementById('plagiarism-close').addEventListener('click', function(){
            div.style.display='none';
            document.getElementById('plagiarism-show-btn').style.display='block';
        });

        document.getElementById('plagiarism-scan-btn').addEventListener('click', function(){
            var btn = this;
            btn.disabled = true; btn.innerHTML='Scanning...';
            var selectors=['textarea[name^="answer"]','div[contenteditable]','.studentanswer','.submitted-answer','.student-response'];
            var texts=[];
            selectors.forEach(function(sel){
                Array.prototype.slice.call(document.querySelectorAll(sel)).forEach(function(node){
                    var txt=(node.value||node.innerText||'').trim();
                    if(txt && txt.length>20) texts.push(txt);
                });
            });

            fetch(window.location.origin+'/block/block_plagiarismchecker/scan.php',{
                method:'POST',
                headers:{'Content-Type':'application/json'},
                credentials:'same-origin',
                body: JSON.stringify({answers:texts})
            }).then(r=>r.json()).then(function(data){
                btn.disabled=false;
                btn.innerHTML='<span class="ai-course-summarise-sparkles-icon">&#10024;</span> Scan answers on page';
                var results=document.getElementById('plagiarism-results'); results.style.display='block';
                if(!data||!data.items||data.items.length===0){ results.innerHTML='<div>No obvious matches found.</div>'; return; }
                var out='';
                data.items.forEach(function(item,i){
                    out+='<div style="padding:8px;border-bottom:1px solid #eee;">';
                    out+='<div><strong>Answer #'+(item.index+1)+'</strong> — Plagiarism score: '+(Math.round(item.score*100))+'%</div>';
                    out+='<div style="margin-top:6px;">Reasoning: '+(item.reason||'Possible match with web source.')+'</div>';
                    if(item.sources&&item.sources.length){
                        out+='<ul style="margin-top:6px;padding-left:18px;">';
                        item.sources.forEach(function(s){ out+='<li><a href="'+s.link+'" target="_blank">'+(s.title||s.link)+'</a></li>'; });
                        out+='</ul>';
                    }
                    out+='</div>';
                });
                results.innerHTML=out;
            }).catch(function(err){ btn.disabled=false; btn.innerHTML='<span class="ai-course-summarise-sparkles-icon">&#10024;</span> Scan answers on page'; alert('Scan failed: '+err); });
        });
    }

    function createShowButton(){
        if(document.getElementById('plagiarism-show-btn')) return;
        var btn=document.createElement('button');
        btn.id='plagiarism-show-btn';
        btn.className='btn btn-outline-secondary';
        btn.style.position='fixed'; btn.style.right='20px'; btn.style.top='20px';
        btn.style.zIndex='99999'; btn.style.cursor='pointer'; btn.style.padding='6px 10px'; btn.style.borderRadius='6px';
        btn.innerHTML='<span class="ai-course-summarise-sparkles-icon">&#10024;</span> Show Plagiarism Scanner';
        btn.addEventListener('click',function(){ 
            var panel=document.getElementById('plagiarism-panel');
            if(panel) panel.style.display='block'; 
            btn.style.display='none';
        });
        document.body.appendChild(btn);
    }

    createPanel();
    createShowButton();
JS;

        // Auto-show panel if setting is enabled
        if ($auto_show) {
            $js .= "document.getElementById('plagiarism-panel').style.display='block';\n";
            $js .= "document.getElementById('plagiarism-show-btn').style.display='none';\n";
        } else {
            $js .= "document.getElementById('plagiarism-panel').style.display='none';\n";
            $js .= "document.getElementById('plagiarism-show-btn').style.display='block';\n";
        }

        $js .= "})();</script>";

        $this->content->text .= $js;
        return $this->content;
    }
}
