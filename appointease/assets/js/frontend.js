/* AppointEase Pro v5 — Frontend JS */
(function(){
'use strict';
var app=document.getElementById('aep-app');
if(!app)return;

var cfg=JSON.parse(app.dataset.config||'{}');
var AJAX=cfg.ajax_url||'/wp-admin/admin-ajax.php';
var NONCE=cfg.nonce||'';
var AVAIL=(cfg.available_days||[0,1,2,3,4,5,6]).map(Number);
var MAX_ADV=parseInt(cfg.max_advance)||60;
var BLOCKED=cfg.blocked_dates||[];
var TIERS=cfg.tiers||[];
var CURRENCY=cfg.currency||'₹';
var MONTHS=['January','February','March','April','May','June','July','August','September','October','November','December'];

var state={year:new Date().getFullYear(),month:new Date().getMonth(),date:null,time:null,meet:cfg.default_meet||'call',ref:null,tier:null};

function el(id){return document.getElementById(id);}
function show(id){var e=el(id);if(e)e.classList.remove('aep-hidden');}
function hide(id){var e=el(id);if(e)e.classList.add('aep-hidden');}
function pad(n){return('0'+n).slice(-2);}
function ymd(y,m,d){return y+'-'+pad(m+1)+'-'+pad(d);}
function fmtDate(iso){return new Date(iso+'T00:00:00').toLocaleDateString('en-US',{weekday:'long',year:'numeric',month:'long',day:'numeric'});}

/* Init active meet button */
function initMeet(){
  var all=app.querySelectorAll('.aep-meet-btn');
  all.forEach(function(b){b.classList.remove('is-active');});
  var def=app.querySelector('.aep-meet-btn[data-type="'+state.meet+'"]');
  if(def)def.classList.add('is-active');
  else if(all.length){all[0].classList.add('is-active');state.meet=all[0].dataset.type;}
}

/* CALENDAR */
function renderCal(){
  el('aep-month-lbl').textContent=MONTHS[state.month]+' '+state.year;
  var today=new Date();today.setHours(0,0,0,0);
  var maxD=new Date(today);maxD.setDate(today.getDate()+MAX_ADV);
  var first=new Date(state.year,state.month,1).getDay();
  var days=new Date(state.year,state.month+1,0).getDate();
  var grid=el('aep-cal');grid.innerHTML='';

  for(var i=0;i<first;i++){var b=document.createElement('div');b.className='aep-cell';grid.appendChild(b);}
  for(var d=1;d<=days;d++){
    var iso=ymd(state.year,state.month,d);
    var date=new Date(state.year,state.month,d);
    var dow=date.getDay(); // 0=Sun, 6=Sat
    var cell=document.createElement('div');
    cell.className='aep-cell'; cell.textContent=d;
    var isBlocked=BLOCKED.indexOf(iso)!==-1;
    var isOff=AVAIL.indexOf(dow)===-1; // off only if NOT in available list
    var isPast=date<today, isFar=date>maxD;
    var isToday=date.toDateString()===today.toDateString();

    if(isBlocked){cell.classList.add('aep-cell-blocked');cell.title='Not available';}
    else if(isPast||isFar||isOff){cell.classList.add('aep-cell-off');}
    else{
      cell.classList.add('aep-cell-avail');
      if(isToday)cell.classList.add('aep-cell-today');
      if(state.date===iso)cell.classList.add('aep-cell-sel');
      (function(iso_){cell.addEventListener('click',function(){pickDate(iso_);});})(iso);
    }
    grid.appendChild(cell);
  }
}

function pickDate(iso){
  state.date=iso; state.time=null;
  var mmap={'call':'📞 Connect over a Call','gmeet':'📹 Google Meet','zoom':'💻 Zoom'};
  el('aep-sel-date').textContent=fmtDate(iso);
  el('aep-sel-meet').textContent=mmap[state.meet]||state.meet;
  hide('aep-step-1'); show('aep-step-2'); hide('aep-form-col'); hide('aep-err');
  loadSlots(iso);
}

/* SLOTS */
function loadSlots(iso){
  var s=el('aep-slots');
  s.innerHTML='<div class="aep-loading"><div class="aep-spin"></div></div>';
  var fd=new FormData();
  fd.append('action','aep_get_slots'); fd.append('nonce',NONCE); fd.append('date',iso);
  fetch(AJAX,{method:'POST',body:fd,credentials:'same-origin'})
    .then(function(r){if(!r.ok)throw r;return r.json();})
    .then(function(res){if(res.success)renderSlots(res.data);else s.innerHTML='<p class="aep-no-slots">Could not load slots.</p>';})
    .catch(function(){s.innerHTML='<p class="aep-no-slots">Connection error — please refresh.</p>';});
}
function renderSlots(data){
  var s=el('aep-slots');s.innerHTML='';
  if(!data||!data.length){s.innerHTML='<p class="aep-no-slots">No times available today.</p>';return;}
  data.forEach(function(slot){
    var btn=document.createElement('button');
    btn.type='button'; btn.textContent=slot.label; btn.dataset.time=slot.time;
    btn.className='aep-slot'+(slot.available?'':' is-taken'); btn.disabled=!slot.available;
    if(slot.available)btn.addEventListener('click',function(){pickSlot(slot.time,btn);});
    s.appendChild(btn);
  });
}
function pickSlot(time,btn){
  state.time=time;
  app.querySelectorAll('.aep-slot').forEach(function(b){b.classList.remove('is-sel');});
  btn.classList.add('is-sel');
  show('aep-form-col');
  el('aep-form-col').scrollIntoView({behavior:'smooth',block:'nearest'});
}

/* FORM SUBMIT → opens tier modal */
function submitForm(){
  clearErr();
  var name=v('aep-name'),email=v('aep-email'),phone=v('aep-phone');
  var errs=[];
  if(!name) errs.push('Full name required.');
  if(!email) errs.push('Email required.');
  if(email&&!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errs.push('Invalid email.');
  if(!phone) errs.push('Phone required.');
  if(!state.date) errs.push('Select a date.');
  if(!state.time) errs.push('Select a time slot.');
  if(errs.length){showErr(errs.join(' '));return;}

  // Open tier selection modal first (no AJAX yet)
  openTierScreen();
}

/* TIER SELECTION SCREEN */
function openTierScreen(){
  el('aep-tier-sub').textContent=v('aep-name')+' · '+fmtDate(state.date)+' at '+el('aep-slots').querySelector('.is-sel')?.textContent;
  renderTierGrid();
  state.tier=null;
  hide('aep-tier-next'); hide('aep-tier-err');
  show('aep-screen-tier'); hide('aep-screen-pay'); hide('aep-screen-thankyou');
  show('aep-modal');
}

function renderTierGrid(){
  var grid=el('aep-tier-grid');
  grid.innerHTML='';
  if(!TIERS||!TIERS.length){
    grid.innerHTML='<p style="text-align:center;color:#94a3b8;padding:1rem">No pricing tiers configured. Go to AppointEase → Pricing Tiers.</p>';
    return;
  }
  TIERS.forEach(function(tier,i){
    var card=document.createElement('div');
    card.className='aep-tier-card';
    card.innerHTML='<div class="aep-tc-name">'+escHtml(tier.label)+'</div>'
      +'<div class="aep-tc-dur">'+tier.minutes+' minutes</div>'
      +'<div class="aep-tc-price">'+CURRENCY+escHtml(tier.price)+'</div>';
    card.addEventListener('click',function(){
      grid.querySelectorAll('.aep-tier-card').forEach(function(c){c.classList.remove('is-sel');});
      card.classList.add('is-sel');
      state.tier=tier;
      show('aep-tier-next');
    });
    grid.appendChild(card);
  });
}

/* Proceed from tier to booking + payment */
el('aep-tier-next').addEventListener('click',function(){
  if(!state.tier){el('aep-tier-err').textContent='Please select a session type.';show('aep-tier-err');return;}
  hide('aep-tier-err');
  var btn=this; btn.disabled=true; btn.textContent='Booking…';

  var fd=new FormData();
  fd.append('action','aep_submit'); fd.append('nonce',NONCE);
  fd.append('name',v('aep-name')); fd.append('email',v('aep-email')); fd.append('phone',v('aep-phone'));
  fd.append('address',v('aep-address')); fd.append('notes',v('aep-notes'));
  fd.append('date',state.date); fd.append('time',state.time); fd.append('meeting_type',state.meet);
  fd.append('tier_label',state.tier.label); fd.append('tier_minutes',state.tier.minutes); fd.append('tier_price',state.tier.price);

  fetch(AJAX,{method:'POST',body:fd,credentials:'same-origin'})
    .then(function(r){if(!r.ok)throw r;return r.json();})
    .then(function(res){
      btn.disabled=false; btn.innerHTML='Continue to Payment <span class="aep-arrow">→</span>';
      if(res.success)openPayScreen(res.data);
      else{el('aep-tier-err').textContent=res.data||'Booking failed.';show('aep-tier-err');}
    })
    .catch(function(){
      btn.disabled=false; btn.innerHTML='Continue to Payment <span class="aep-arrow">→</span>';
      el('aep-tier-err').textContent='Connection error — please try again.'; show('aep-tier-err');
    });
});

/* PAYMENT SCREEN */
function openPayScreen(d){
  state.ref=d.ref;
  el('aep-pay-sub').textContent=d.name+' · '+d.date+' at '+d.time;
  el('aep-c-date').textContent=d.date;
  el('aep-c-time').textContent=d.time;
  el('aep-c-ref').textContent=d.ref;

  if(d.meeting_type&&d.meeting_type!=='call'){el('aep-c-type').textContent=d.meeting_label;show('aep-c-type-row');}
  else hide('aep-c-type-row');

  if(d.tier_label){el('aep-c-tier').textContent=d.tier_label+' ('+d.tier_minutes+' min)';show('aep-c-tier-row');}
  else hide('aep-c-tier-row');

  if(d.qr_code_url){
    el('aep-qr-img').src=d.qr_code_url;
    el('aep-qr-note').textContent=d.payment_note||'Scan to pay and confirm your booking.';
    show('aep-qr-block');
    if(d.tier_price){el('aep-fee').textContent='Pay '+(d.currency||'₹')+d.tier_price;}
    else el('aep-fee').textContent='';
  }else hide('aep-qr-block');

  el('aep-utr-input').value=''; el('aep-utr-count').textContent='0';
  el('aep-utr-input').classList.remove('is-valid','is-invalid');
  el('aep-proceed-btn').disabled=true; hide('aep-utr-err');

  hide('aep-screen-tier'); show('aep-screen-pay'); hide('aep-screen-thankyou');
}

/* UTR INPUT */
el('aep-utr-input').addEventListener('input',function(){
  var val=this.value.replace(/\D/g,'').slice(0,12);
  this.value=val; el('aep-utr-count').textContent=val.length;
  this.classList.remove('is-valid','is-invalid');
  if(val.length===12){this.classList.add('is-valid');el('aep-proceed-btn').disabled=false;}
  else{if(val.length>0)this.classList.add('is-invalid');el('aep-proceed-btn').disabled=true;}
  hide('aep-utr-err');
});

/* SUBMIT UTR */
el('aep-proceed-btn').addEventListener('click',function(){
  var utr=(el('aep-utr-input').value||'').replace(/\D/g,'');
  if(!/^\d{12}$/.test(utr)){el('aep-utr-err').textContent='Please enter exactly 12 digits.';show('aep-utr-err');return;}
  if(!state.ref){el('aep-utr-err').textContent='Session expired — please rebook.';show('aep-utr-err');return;}

  var btn=this; btn.disabled=true; el('aep-proceed-txt').textContent='Submitting…';
  var fd=new FormData();
  fd.append('action','aep_submit_utr'); fd.append('nonce',NONCE);
  fd.append('ref',state.ref); fd.append('utr',utr);

  fetch(AJAX,{method:'POST',body:fd,credentials:'same-origin'})
    .then(function(r){if(!r.ok)throw r;return r.json();})
    .then(function(res){
      btn.disabled=false; el('aep-proceed-txt').textContent='Proceed Ahead';
      if(res.success)openThankyou(utr,res.data);
      else{el('aep-utr-err').textContent=res.data||'Failed.';show('aep-utr-err');}
    })
    .catch(function(){
      btn.disabled=false; el('aep-proceed-txt').textContent='Proceed Ahead';
      el('aep-utr-err').textContent='Connection error.'; show('aep-utr-err');
    });
});

/* THANK YOU SCREEN */
function openThankyou(utr,data){
  el('aep-ty-msg').textContent=data.utr_note||'Thank you! Once we verify your UTR, you will receive a confirmation email with your meeting details.';
  el('aep-ty-date').textContent=el('aep-c-date').textContent;
  el('aep-ty-time').textContent=el('aep-c-time').textContent;
  el('aep-ty-ref').textContent=el('aep-c-ref').textContent;
  el('aep-ty-utr').textContent=utr;
  if(state.tier)el('aep-ty-tier').textContent=state.tier.label+' ('+state.tier.minutes+' min)';
  if(!el('aep-c-type-row').classList.contains('aep-hidden')){el('aep-ty-type').textContent=el('aep-c-type').textContent;show('aep-ty-type-row');}
  else hide('aep-ty-type-row');
  // Show live-status link if confirmation page configured
  var pollWrap=el('aep-poll-link-wrap');
  if(pollWrap&&data.poll_url){
    pollWrap.innerHTML='<a href="'+data.poll_url+'" class="aep-poll-link" target="_blank">📋 Track Your Booking Status →</a><br><small style="color:#94a3b8;font-size:.75rem">This page auto-updates when payment is verified</small>';
    show('aep-poll-link-wrap');
  }
  hide('aep-screen-pay'); show('aep-screen-thankyou');
}

/* HELPERS */
function v(id){return(el(id)?el(id).value:'').trim();}
function showErr(msg){el('aep-err').textContent=msg;show('aep-err');el('aep-err').scrollIntoView({behavior:'smooth',block:'nearest'});}
function clearErr(){hide('aep-err');}
function escHtml(s){return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}

function reset(){
  state.date=null;state.time=null;state.ref=null;state.tier=null;
  show('aep-step-1');hide('aep-step-2');hide('aep-form-col');
  ['aep-name','aep-email','aep-phone','aep-address','aep-notes'].forEach(function(id){var f=el(id);if(f)f.value='';});
  clearErr();renderCal();
}

/* EVENTS */
el('aep-prev').addEventListener('click',function(){
  var t=new Date();t.setHours(0,0,0,0);
  if(state.year===t.getFullYear()&&state.month===t.getMonth())return;
  state.month--;if(state.month<0){state.month=11;state.year--;}renderCal();
});
el('aep-next').addEventListener('click',function(){
  state.month++;if(state.month>11){state.month=0;state.year++;}renderCal();
});
app.querySelectorAll('.aep-meet-btn').forEach(function(btn){
  btn.addEventListener('click',function(){
    app.querySelectorAll('.aep-meet-btn').forEach(function(b){b.classList.remove('is-active');});
    btn.classList.add('is-active');state.meet=btn.dataset.type;
  });
});
el('aep-back').addEventListener('click',function(){hide('aep-step-2');show('aep-step-1');renderCal();});
el('aep-submit').addEventListener('click',submitForm);
el('aep-done').addEventListener('click',function(){hide('aep-modal');reset();});
el('aep-modal').addEventListener('click',function(e){if(e.target===this){hide('aep-modal');reset();}});

initMeet();
renderCal();
})();
