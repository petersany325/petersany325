@php
  $c = \App\Support\StudioChat::widget();
@endphp
@if(!empty($c['enabled']))
<link rel="stylesheet" href="{{ asset('css/studio-chat.css') }}?v=6">
<div class="fc {{ ($c['corner'] ?? 'right') === 'left' ? 'is-left' : '' }}" id="fcChat">
  <button class="fc-fab" type="button" id="fcOpen" aria-expanded="false" aria-controls="fcPanel">
    <img src="{{ asset($c['avatar']) }}" alt="" width="54" height="54">
    <span>{{ $c['button'] }}</span>
  </button>
  <section class="fc-panel" id="fcPanel" hidden>
    <header class="fc-head">
      <img src="{{ asset($c['avatar']) }}" alt="" width="42" height="42">
      <div>
        <b>{{ $c['title'] }}</b>
        <small>{{ $c['subtitle'] }}</small>
      </div>
      <button type="button" id="fcClose" aria-label="بستن">×</button>
    </header>
    <div class="fc-log" id="fcLog" aria-live="polite"></div>
    <div class="fc-suggest" id="fcSuggest"></div>
    <form class="fc-form" id="fcForm">
      <input id="fcInput" name="message" maxlength="500" placeholder="{{ $c['placeholder'] }}" autocomplete="off">
      <button type="submit">ارسال</button>
    </form>
    <footer class="fc-human">
      @if(!empty($c['show_sales']))
        <a href="{{ $c['sales_url'] }}" @if(str_starts_with($c['sales_url'], 'http')) target="_blank" rel="noopener" @endif>{{ $c['sales_label'] }}</a>
      @endif
      @if(!empty($c['show_support']))
        <a href="{{ $c['support_url'] }}" @if(str_starts_with($c['support_url'], 'http')) target="_blank" rel="noopener" @endif>{{ $c['support_label'] }}</a>
      @endif
      <button type="button" class="fc-mgr" id="fcMgrBtn">گفتگو با مدیر آنلاین</button>
      @if(!empty($c['consult_phone']))
        <a class="fc-call" href="tel:{{ $c['consult_phone'] }}">{{ $c['consult_label'] }} {{ \App\Support\StudioChat::persianDigits($c['consult_phone']) }}</a>
      @endif
    </footer>
  </section>
</div>
<style>
.fc-human .fc-mgr{border:0;background:#1d4ed8;color:#fff;border-radius:999px;padding:.45rem .7rem;font:inherit;font-size:.78rem;font-weight:700;cursor:pointer}
.fc-human .fc-mgr.is-hot{box-shadow:0 0 0 2px #93c5fd}
</style>
<script>
(function(){
  var root=document.getElementById('fcChat');
  if(!root) return;
  var panel=document.getElementById('fcPanel');
  var log=document.getElementById('fcLog');
  var form=document.getElementById('fcForm');
  var input=document.getElementById('fcInput');
  var suggest=document.getElementById('fcSuggest');
  var token=document.querySelector('meta[name="csrf-token"]');
  var suggestions=@json($c['suggestions']);
  var greeting=@json($c['greeting']);
  var mgrMode=false, mgrId='', mgrToken='', mgrAfter='', mgrTimer=null;
  var humans={
    sales: @json(!empty($c['show_sales']) ? ['label' => $c['sales_label'], 'url' => $c['sales_url']] : null),
    support: @json(!empty($c['show_support']) ? ['label' => $c['support_label'], 'url' => $c['support_url']] : null),
    call: @json(!empty($c['consult_phone']) ? ['label' => $c['consult_label'].' '.\App\Support\StudioChat::persianDigits($c['consult_phone']), 'url' => 'tel:'.$c['consult_phone']] : null),
    manager: {label:'گفتگو با مدیر آنلاین', url:'#manager'}
  };
  function esc(s){return String(s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
  function bubble(text, links, who){
    var el=document.createElement('div');
    el.className='fc-msg fc-msg--'+who;
    var html='<p>'+esc(text)+'</p>';
    if(links && links.length){
      html+='<div class="fc-links">';
      links.forEach(function(l){
        var url=String(l.url||'');
        if(url==='#manager'){
          html+='<button type="button" class="fc-mgr-inline">'+esc(l.label||'مدیر آنلاین')+'</button>';
          return;
        }
        if(url.charAt(0)!=='/' && url.indexOf('https://')!==0 && url.indexOf('tel:')!==0) return;
        html+='<a href="'+esc(url)+'">'+esc(l.label||'')+'</a>';
      });
      html+='</div>';
    }
    el.innerHTML=html;
    log.appendChild(el);
    log.querySelectorAll('.fc-mgr-inline').forEach(function(b){
      b.addEventListener('click', startManagerChat);
    });
    log.scrollTop=log.scrollHeight;
  }
  function chips(){
    suggest.innerHTML='';
    suggestions.forEach(function(q){
      var b=document.createElement('button');
      b.type='button';
      b.textContent=q;
      b.addEventListener('click', function(){ ask(q); });
      suggest.appendChild(b);
    });
  }
  function hdr(){return {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN': token?token.content:''};}
  function startManagerChat(){
    open(true);
    if(mgrMode){ bubble('گفتگو با مدیر از قبل باز است. پیام بنویسید.', [], 'bot'); return; }
    bubble('در حال وصل شدن به مدیر آنلاین…', [], 'bot');
    var first=input.value.trim() || 'سلام، می‌خواهم با مدیر صحبت کنم.';
    fetch(@json(url('/chat/manager/start')), {
      method:'POST', headers:hdr(),
      body:JSON.stringify({message:first, name:'', phone:''})
    }).then(function(r){return r.json();}).then(function(data){
      if(!data.ok){ bubble('الان مدیر آنلاین در دسترس نیست. از پشتیبانی استفاده کنید.', [], 'bot'); return; }
      mgrMode=true; mgrId=data.thread_id; mgrToken=data.guest_token;
      try{ localStorage.setItem('fc_mgr', JSON.stringify({id:mgrId,token:mgrToken})); }catch(e){}
      document.getElementById('fcMgrBtn').classList.add('is-hot');
      input.value='';
      bubble(data.text||'متصل شدید.', [], 'bot');
      (data.messages||[]).forEach(function(m){
        bubble(m.body||'', [], m.who==='manager'?'bot':'user');
        if(m.at) mgrAfter=m.at;
      });
      pollMgr();
    }).catch(function(){ bubble('اتصال به مدیر برقرار نشد.', [], 'bot'); });
  }
  function pollMgr(){
    if(!mgrMode || !mgrId) return;
    if(mgrTimer) clearTimeout(mgrTimer);
    fetch(@json(url('/chat/manager/poll'))+'?thread_id='+encodeURIComponent(mgrId)+'&guest_token='+encodeURIComponent(mgrToken)+'&after='+encodeURIComponent(mgrAfter), {
      headers:{'Accept':'application/json'}
    }).then(function(r){return r.json();}).then(function(data){
      (data.messages||[]).forEach(function(m){
        if(m.who==='manager') bubble(m.body||'', [], 'bot');
        if(m.at) mgrAfter=m.at;
      });
      if(data.status==='closed'){
        mgrMode=false; bubble('مدیر گفتگو را بست.', [], 'bot');
        return;
      }
      mgrTimer=setTimeout(pollMgr, 4000);
    }).catch(function(){ mgrTimer=setTimeout(pollMgr, 6000); });
  }
  function ask(text){
    text=(text||'').trim();
    if(!text) return;
    bubble(text, [], 'user');
    input.value='';
    if(mgrMode && mgrId){
      fetch(@json(url('/chat/manager/message')), {
        method:'POST', headers:hdr(),
        body:JSON.stringify({thread_id:mgrId, guest_token:mgrToken, message:text})
      }).then(function(r){return r.json();}).then(function(data){
        if(data.error){ bubble('پیام نرفت. دوباره تلاش کنید.', [], 'bot'); }
        (data.messages||[]).forEach(function(m){ if(m.at) mgrAfter=m.at; });
      }).catch(function(){ bubble('ارسال به مدیر ناموفق بود.', [], 'bot'); });
      return;
    }
    fetch(@json(url('/chat/ask')), {
      method:'POST',
      headers:hdr(),
      body:JSON.stringify({message:text})
    }).then(function(r){return r.json();}).then(function(data){
      var links=(data.links||[]).slice();
      var hand=humans[data.handoff]||null;
      root.querySelectorAll('.fc-human a.is-hot, .fc-human .fc-mgr.is-hot').forEach(function(a){ a.classList.remove('is-hot'); });
      if(hand && hand.url){
        var seen=links.some(function(l){ return l.url===hand.url; });
        if(!seen) links.push(hand);
        if(data.handoff==='manager') document.getElementById('fcMgrBtn').classList.add('is-hot');
        var footer=root.querySelector('.fc-human a[href="'+hand.url+'"]');
        if(footer) footer.classList.add('is-hot');
      }
      if(data.handoff==='sales' && humans.call && humans.call.url){
        var hasCall=links.some(function(l){ return l.url===humans.call.url; });
        if(!hasCall) links.push(humans.call);
        var callBtn=root.querySelector('.fc-call');
        if(callBtn) callBtn.classList.add('is-hot');
      }
      bubble(data.text||'', links, 'bot');
    }).catch(function(){
      bubble('ارتباط برقرار نشد. از دکمه‌های فروش یا پشتیبانی استفاده کنید.', [], 'bot');
    });
  }
  function open(on){
    panel.hidden=!on;
    root.classList.toggle('is-open', !!on);
    document.getElementById('fcOpen').setAttribute('aria-expanded', on?'true':'false');
    if(on && !log.childElementCount){ bubble(greeting, [], 'bot'); chips(); }
    if(on && window.matchMedia('(min-width:701px)').matches) input.focus();
  }
  document.getElementById('fcOpen').addEventListener('click', function(){ open(panel.hidden); });
  document.getElementById('fcClose').addEventListener('click', function(){ open(false); });
  document.getElementById('fcMgrBtn').addEventListener('click', startManagerChat);
  form.addEventListener('submit', function(e){ e.preventDefault(); ask(input.value); });
  try{
    var saved=JSON.parse(localStorage.getItem('fc_mgr')||'null');
    if(saved && saved.id && saved.token){ mgrMode=true; mgrId=saved.id; mgrToken=saved.token; }
  }catch(e){}
})();
</script>
@endif
