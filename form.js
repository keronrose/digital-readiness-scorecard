(() => {
  'use strict';
  document.querySelectorAll('.krsc').forEach(root => {
    const bank = JSON.parse(root.querySelector('.krsc-bank').textContent);
    const get = name => root.querySelector('[data-' + name + ']');
    const form = get('form'), fields = get('fields'), result = get('result');
    let answers = {}, identity = {};
    const exclusive = ['None of these','I don’t know','We use none of these platforms','We assessed AI and chose to defer use','Our service requires no payment'];
    let receipt = crypto.randomUUID();
    let step = 0, busy = false;
    function path() {
      const branches = ['core','profile'];
      if (answers.local && answers.local[0] < 3) branches.push('local');
      if ((answers.goals || []).some(i => [1,2,3].includes(i))) branches.push('commerce');
      if ((answers.size || [])[0] === 2) branches.push('enterprise');
      return Object.keys(bank).filter(id => branches.includes(bank[id].branch));
    }
    const sessionKey = 'krsc-2027.2:' + location.pathname;
    function saveProgress() {
      try { sessionStorage.setItem(sessionKey, JSON.stringify({answers, identity, step, receipt})); } catch (_) {}
    }
    function clearProgress() {
      try { sessionStorage.removeItem(sessionKey); } catch (_) {}
    }
    function restoreProgress() {
      try {
        const saved = JSON.parse(sessionStorage.getItem(sessionKey));
        if (!saved || !Number.isInteger(saved.step)) return false;
        for (const [id, q] of Object.entries(bank)) {
          const values = saved.answers[id];
          if (Array.isArray(values) && values.length && values.every(i => Number.isInteger(i) && i >= 0 && i < q.options.length)) answers[id] = values;
        }
        for (const key of ['name','email','company']) if (typeof saved.identity?.[key] === 'string') identity[key] = saved.identity[key];
        if (/^[0-9a-f-]{36}$/i.test(saved.receipt)) receipt = saved.receipt;
        const route = path(), missing = route.findIndex(id => !answers[id]?.length);
        step = Math.max(0, Math.min(saved.step, missing < 0 ? route.length : missing));
        return true;
      } catch (_) { return false; }
    }
    function make(tag, value) {
      const el = document.createElement(tag);
      if (value !== undefined) el.textContent = value;
      return el;
    }
    function draw() {
      const route = path(), id = route[step], q = bank[id];
      fields.replaceChildren();
      get('error').textContent = '';
      get('section').textContent = q ? q.group : 'Your scorecard';
      get('count').textContent = q ? (step < 5 ? 'Business profile · ' + (step + 1) + ' of 5' : 'Question ' + (step + 1) + ' of ' + route.length) : 'Final step';
      get('progress').value = 100 * step / route.length;
      get('next').textContent = q ? 'Continue →' : 'View my scorecard →';
      const set = make('fieldset'), legend = make('legend',q ? q.label : 'Who is this scorecard for?');
      legend.tabIndex = -1; set.append(legend); fields.append(set);
      if (q) {
        const multiple = ['multi','list'].includes(q.type);
        set.append(make('p',multiple ? 'Select all that apply.' : 'Choose one answer.'));
        q.options.forEach((label,i) => {
          const row = make('label'), el = make('input');
          row.className = 'krsc-option';
          el.type = multiple ? 'checkbox' : 'radio'; el.name = 'choice'; el.value = i;
          el.checked = (answers[id] || []).includes(i);
          el.addEventListener('change',() => {
            if (multiple && el.checked) set.querySelectorAll('input').forEach(other => {
              if (other !== el && (exclusive.includes(label) || exclusive.includes(q.options[Number(other.value)]))) other.checked = false;
            });
            answers[id] = Array.from(set.querySelectorAll('input:checked'), n => Number(n.value));
            saveProgress();
            get('error').textContent = '';
          });
          row.append(el,make('span',label)); set.append(row);
        });
      } else {
        set.append(make('p','This site stores your name, email and answers for assessment reporting. Your results appear here, and we automatically email a copy to the address below.'));
        [['name','Your name','text','name',160],['email','Email address','email','email',254],['company','Company (optional)','text','organization',200]].forEach(([key,label,type,auto,max]) => {
          const row=make('label',label), el=make('input');
          row.className='krsc-contact'; el.name=key; el.type=type; el.autocomplete=auto; el.maxLength=max;
          el.required=key!=='company'; el.value=identity[key] || '';
          el.addEventListener('input',()=>{identity[key]=el.value;saveProgress();});
          row.append(el); set.append(row);
        });
      }
      saveProgress(); legend.focus({preventScroll:true}); form.scrollIntoView({block:'start'});
    }
    function start(){root.querySelector('.krsc-intro').hidden=true;form.hidden=false;draw();}
    get('start').addEventListener('click',start);
    if(restoreProgress()) start();
    get('back').addEventListener('click',()=>{if(busy)return;if(step){step--;draw();}else{clearProgress();form.hidden=true;root.querySelector('.krsc-intro').hidden=false;get('start').focus();}});
    async function send(body) {
      body.append('nonce',root.dataset.nonce);body.append('receipt',receipt);
      const response=await fetch(root.dataset.endpoint,{method:'POST',body,credentials:'same-origin'});
      const data=await response.json();
      if(!response.ok || !data.success)throw new Error(typeof data.data==='string'?data.data:'Could not save. Please try again.');
      return data.data;
    }
    form.addEventListener('submit',async e=>{
      e.preventDefault(); if(busy)return;
      const route=path(), id=route[step];
      if(id){if(!(answers[id]||[]).length){get('error').textContent='Choose an answer to continue.';return;}step++;draw();return;}
      if(!form.reportValidity())return;
      busy=true; get('next').disabled=true;get('next').textContent='Preparing your scorecard…';
      const body=new FormData(form);body.append('action','krsc_submit');body.append('edition','2027.2');
      route.forEach(key=>answers[key].forEach(i=>body.append('answers['+key+'][]',i)));
      try{
        result.innerHTML=await send(body);clearProgress();form.hidden=true;result.focus();result.scrollIntoView({block:'start'});
        get('restart').addEventListener('click', () => {
          clearProgress();
          answers = {};
          identity = {};
          receipt = crypto.randomUUID();
          step = 0;
          form.reset();
          result.replaceChildren();
          start();
        });
        result.querySelectorAll('[data-print]').forEach(button=>button.addEventListener('click',()=>{
          const reportWindow = window.open('', '_blank');
          if (!reportWindow) {
            button.insertAdjacentText('afterend', ' Allow pop-ups to open the printable report.');
            return;
          }
          const doc = reportWindow.document;
          doc.title = '2027 Digital Readiness Scorecard';
          const sheet = doc.createElement('link');
          sheet.rel = 'stylesheet';
          sheet.href = root.dataset.printCss;
          const paper = doc.createElement('main');
          paper.append(doc.importNode(result.querySelector('.krsc-summary'), true));
          if (button.dataset.print === 'full') {
            const appendix = doc.importNode(result.querySelector('.krsc-appendix'), true);
            appendix.open = true;
            paper.append(appendix);
          }
          doc.body.append(paper);
          sheet.onload = () => { reportWindow.focus(); reportWindow.print(); };
          doc.head.append(sheet);
        }));
        result.querySelectorAll('[data-help]').forEach(button=>button.addEventListener('click',async()=>{
          const value=button.dataset.help;get('offers').hidden=value!=='yes';get('choice').textContent=value==='no'?'Your full scorecard is available above.':'';
          const choice=new FormData();choice.append('action','krsc_choice');choice.append('choice',value);
          result.querySelectorAll('[data-help]').forEach(b=>b.disabled=true);
          try{await send(choice);}catch(e){if(get('choice')) get('choice').textContent='Your preference could not be saved. You can try again.';}
          finally{result.querySelectorAll('[data-help]').forEach(b=>b.disabled=false);}
        }));
      }catch(err){get('error').textContent=err.message;get('next').textContent='View my scorecard →';}
      finally{busy=false;get('next').disabled=false;}
    });
  });
})();
