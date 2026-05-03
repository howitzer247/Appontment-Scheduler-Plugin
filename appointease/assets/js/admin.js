/* AppointEase Pro v5 — Admin JS */
jQuery(function($){
var AJAX=AEP_Admin.ajax_url, NONCE=AEP_Admin.nonce;
var AVAIL=AEP_Admin.available_days||[0,1,2,3,4,5,6];
var BLOCKED=AEP_Admin.blocked_dates||[];
var MONTHS=['January','February','March','April','May','June','July','August','September','October','November','December'];

/* ── Status dropdowns ── */
$(document).on('change','.aep-sel',function(){
  var $s=$(this),id=$s.data('id'),field=$s.data('field'),value=$s.val();
  $.post(AJAX,{action:'aep_update_status',nonce:NONCE,id:id,field:field,value:value},function(res){
    if(res.success){var pfx=field==='status'?'aep-sel-':'aep-pay-';$s.removeClass(function(i,c){return(c.match(/aep-sel-\S+|aep-pay-\S+/g)||[]).join(' ');}).addClass(pfx+value);flash($s.closest('td'));}
    else{alert('Update failed.');location.reload();}
  });
});
function flash($el){$el.css({background:'#d1fae5',transition:'background .3s'});setTimeout(function(){$el.css('background','');},1400);}

/* ── Delete ── */
$(document).on('click','.aep-del',function(){
  if(!confirm('Delete permanently?'))return;
  var id=$(this).data('id'),$row=$(this).closest('tr');
  $.post(AJAX,{action:'aep_delete_booking',nonce:NONCE,id:id},function(res){if(res.success)$row.fadeOut(280,function(){$(this).remove();});else alert('Delete failed.');});
});

/* ── Days toggle ── */
$(document).on('click','.aep-day-lbl',function(){
  var $l=$(this),$cb=$l.find('input[type="checkbox"]'),now=$cb.prop('checked');
  $cb.prop('checked',!now);$l.toggleClass('aep-day-on',!now);
});

/* ── QR Upload ── */
var mf;
$(document).on('click','#aep-qr-upload',function(e){
  e.preventDefault();
  if(mf){mf.open();return;}
  mf=wp.media({title:'Select QR Code',button:{text:'Use this image'},multiple:false,library:{type:'image'}});
  mf.on('select',function(){
    var att=mf.state().get('selection').first().toJSON();
    $('#aep-qr-url').val(att.url);$('#aep-qr-prev').removeClass('aep-hidden').find('img').attr('src',att.url);
    $('#aep-qr-upload').text('📷 Change QR');
    if(!$('#aep-qr-remove').length)$('<button type="button" id="aep-qr-remove" class="aep-btn-sm aep-btn-danger">✕ Remove</button>').insertAfter('#aep-qr-upload');
  });
  mf.open();
});
$(document).on('click','#aep-qr-remove',function(e){
  e.preventDefault();$('#aep-qr-url').val('');$('#aep-qr-prev').addClass('aep-hidden').find('img').attr('src','');$('#aep-qr-upload').text('📷 Upload QR');$(this).hide();
});

/* ═══════════════════════════════
   SMTP Toggle
═══════════════════════════════ */
function toggleSmtp(){
  var on=$('#aep-smtp-toggle').prop('checked');
  $('#aep-smtp-fields').toggleClass('aep-smtp-disabled',!on);
}
$(document).on('change','#aep-smtp-toggle',toggleSmtp);
toggleSmtp();

/* ═══════════════════════════════
   Test Email
═══════════════════════════════ */
$(document).on('click','#aep-send-test',function(){
  var to=$('#aep-test-email').val();
  if(!to){alert('Enter a recipient email.');return;}
  $(this).prop('disabled',true).text('⏳ Sending…');
  var $r=$('#aep-test-result').removeClass('aep-hidden aep-test-ok aep-test-fail');
  $.post(AJAX,{action:'aep_test_mail',nonce:NONCE,to:to},function(res){
    $('#aep-send-test').prop('disabled',false).text('📨 Send Test Email');
    if(res.sent)$r.addClass('aep-test-ok').text('✅ '+res.msg);
    else $r.addClass('aep-test-fail').html('❌ '+res.msg);
    
  }).fail(function(){$('#aep-send-test').prop('disabled',false).text('📨 Send Test Email');$r.addClass('aep-test-fail').text('❌ Request failed.').show();});
});

/* ═══════════════════════════════
   UTR VERIFY
═══════════════════════════════ */
$(document).on('click','.aep-verify-btn',function(){
  if(!confirm('Verify this payment and send confirmation email to the client?'))return;
  var $btn=$(this),id=$btn.data('id');
  $btn.prop('disabled',true).text('⏳ Sending…');
  $.post(AJAX,{action:'aep_verify_utr',nonce:NONCE,id:id},function(res){
    if(res.success){
      showToast(res.data.msg||'✅ Verified!');
      if(res.data.confirm_url){
        $btn.closest('td').html('<div class="aep-confirm-url-box">✅ Verified! <a href="'+res.data.confirm_url+'" target="_blank">📄 View Confirmation →</a></div>');
      }else{
        setTimeout(function(){$('#aep-utr-row-'+id).fadeOut(400,function(){$(this).remove();});},1800);
      }
      var $b=$('.aep-alert-badge');if($b.length){var n=parseInt($b.text())-1;if(n<=0)$b.fadeOut();else $b.text(n+' pending');}
    }else{$btn.prop('disabled',false).text('✅ Verify & Confirm');alert('Error: '+(res.data||'Check Mail Config → SMTP Host must be server hostname, not email address.'));}
  }).fail(function(){$btn.prop('disabled',false).text('✅ Verify & Confirm');alert('Connection error.');});
});

$(document).on('click','.aep-copy-btn',function(){
  var text=$(this).data('copy');
  if(navigator.clipboard)navigator.clipboard.writeText(text).then(function(){showToast('📋 Copied: '+text);});
  else{var $t=$('<input>').val(text).appendTo('body').select();document.execCommand('copy');$t.remove();showToast('📋 Copied!');}
});

function showToast(msg){
  var $t=$('#aep-toast');if(!$t.length)$t=$('<div id="aep-toast" class="aep-toast"></div>').appendTo('.aep-admin');
  $t.text(msg).removeClass('aep-hidden').addClass('aep-toast-show');
  setTimeout(function(){$t.removeClass('aep-toast-show').addClass('aep-hidden');},3200);
}

/* ═══════════════════════════════
   PRICING TIERS ADMIN
═══════════════════════════════ */
if($('#aep-tiers-list').length){

  // Add new tier row
  $('#aep-add-tier').on('click',function(){
    var $row=$('<div class="aep-tier-row">'
      +'<div class="aep-tier-drag">⠿</div>'
      +'<div class="aep-tier-fields">'
        +'<div class="aep-tier-field"><label>Session Name</label><input type="text" class="aep-tier-label" placeholder="e.g. Quick Chat"></div>'
        +'<div class="aep-tier-field aep-tier-field-sm"><label>Duration (min)</label><input type="number" class="aep-tier-minutes" value="30" min="5" max="480"></div>'
        +'<div class="aep-tier-field aep-tier-field-sm"><label>Price</label><input type="text" class="aep-tier-price" placeholder="999"></div>'
      +'</div>'
      +'<button class="aep-tier-remove" title="Remove">✕</button>'
      +'</div>');
    $('#aep-tiers-list').append($row);
    $row.find('.aep-tier-label').focus();
  });

  // Remove tier
  $(document).on('click','.aep-tier-remove',function(){
    if($('.aep-tier-row').length<=1){alert('At least one tier is required.');return;}
    $(this).closest('.aep-tier-row').remove();
  });

  // Save tiers
  $('#aep-save-tiers').on('click',function(){
    var $btn=$(this); $btn.prop('disabled',true).text('⏳ Saving…');
    var tiers=[];
    var valid=true;
    $('.aep-tier-row').each(function(){
      var label=$(this).find('.aep-tier-label').val().trim();
      var minutes=parseInt($(this).find('.aep-tier-minutes').val())||0;
      var price=$(this).find('.aep-tier-price').val().trim();
      if(!label||!minutes){valid=false;}
      tiers.push({label:label,minutes:minutes,price:price});
    });
    if(!valid){$btn.prop('disabled',false).text('💾 Save Pricing Tiers');$('#aep-tiers-error').text('All tiers need a name and duration.').removeClass('aep-hidden');return;}
    $('#aep-tiers-error').addClass('aep-hidden');
    $.post(AJAX,{action:'aep_save_tiers',nonce:NONCE,tiers:tiers},function(res){
      $btn.prop('disabled',false).text('💾 Save Pricing Tiers');
      if(res.success){
        showToast('✅ Saved '+res.data.count+' pricing tiers!');
        updatePreview(tiers);
      }else alert('Save failed: '+(res.data||'Unknown error'));
    }).fail(function(){$btn.prop('disabled',false).text('💾 Save Pricing Tiers');alert('Connection error.');});
  });

  function updatePreview(tiers){
    var cur=AEP_Admin.currency||'₹';
    var html=tiers.map(function(t){
      return '<div class="aep-tier-preview-btn">'
        +'<div class="aep-tp-name">'+escHtml(t.label)+'</div>'
        +'<div class="aep-tp-dur">'+t.minutes+' minutes</div>'
        +'<div class="aep-tp-price">'+cur+escHtml(t.price)+'</div>'
        +'</div>';
    }).join('');
    $('#aep-tier-preview').html(html);
  }

  function escHtml(s){return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');}
}

/* ═══════════════════════════════
   AVAILABILITY CALENDAR
═══════════════════════════════ */
if($('#aep-block-cal').length){
  var bcal={year:new Date().getFullYear(),month:new Date().getMonth()};
  function pad2(n){return('0'+n).slice(-2);}
  function renderBCal(){
    $('#aep-bmonth').text(MONTHS[bcal.month]+' '+bcal.year);
    var today=new Date();today.setHours(0,0,0,0);
    var first=new Date(bcal.year,bcal.month,1).getDay();
    var days=new Date(bcal.year,bcal.month+1,0).getDate();
    var html='';
    for(var i=0;i<first;i++)html+='<div class="aep-bcell"></div>';
    for(var d=1;d<=days;d++){
      var iso=bcal.year+'-'+pad2(bcal.month+1)+'-'+pad2(d);
      var date=new Date(bcal.year,bcal.month,d);
      var isOff=AVAIL.indexOf(date.getDay())===-1;
      var isBlocked=BLOCKED.indexOf(iso)!==-1;
      var cls='aep-bcell ';
      if(isBlocked)cls+='aep-bcell-blocked';
      else if(isOff)cls+='aep-bcell-off';
      else cls+='aep-bcell-avail';
      if(date.toDateString()===today.toDateString())cls+=' aep-bcell-today';
      html+='<div class="'+cls+'" data-iso="'+iso+'">'+d+'</div>';
    }
    $('#aep-block-cal').html(html);
  }
  $('#aep-bprev').on('click',function(){bcal.month--;if(bcal.month<0){bcal.month=11;bcal.year--;}renderBCal();});
  $('#aep-bnext').on('click',function(){bcal.month++;if(bcal.month>11){bcal.month=0;bcal.year++;}renderBCal();});
  $(document).on('click','.aep-bcell-blocked, .aep-bcell-avail',function(){
    var iso=$(this).data('iso'),isBlocked=$(this).hasClass('aep-bcell-blocked');
    if(isBlocked){
      if(!confirm('Unblock '+iso+'?'))return;
      $.post(AJAX,{action:'aep_unblock_date',nonce:NONCE,date:iso},function(res){if(res.success){BLOCKED.splice(BLOCKED.indexOf(iso),1);renderBCal();$('#aep-brow-'+iso).fadeOut(200,function(){$(this).remove();});}});
    }else{
      var reason=prompt('Block '+iso+'?\nReason (optional):','');
      if(reason===null)return;
      $.post(AJAX,{action:'aep_block_date',nonce:NONCE,date:iso,reason:reason},function(res){if(res.success){BLOCKED.push(iso);renderBCal();addBRow(iso,reason);}});
    }
  });
  $('#aep-block-btn').on('click',function(){
    var date=$('#aep-block-date').val(),reason=$('#aep-block-reason').val();
    if(!date){alert('Select a date.');return;}
    if(BLOCKED.indexOf(date)!==-1){alert('Already blocked.');return;}
    $.post(AJAX,{action:'aep_block_date',nonce:NONCE,date:date,reason:reason},function(res){if(res.success){BLOCKED.push(date);addBRow(date,reason);renderBCal();$('#aep-block-date,#aep-block-reason').val('');}});
  });
  $(document).on('click','.aep-unblock',function(){
    var date=$(this).data('date'),$row=$(this).closest('tr');
    $.post(AJAX,{action:'aep_unblock_date',nonce:NONCE,date:date},function(res){if(res.success){BLOCKED.splice(BLOCKED.indexOf(date),1);$row.fadeOut(200,function(){$(this).remove();});renderBCal();}});
  });
  function addBRow(iso,reason){
    var ds=new Date(iso+'T00:00:00').toLocaleDateString('en-US',{weekday:'long',year:'numeric',month:'long',day:'numeric'});
    var $tbody=$('#aep-blocked-tbody');
    if(!$tbody.length){$('.aep-empty','#aep-blocked-list').replaceWith('<table class="aep-tbl"><thead><tr><th>Date</th><th>Reason</th><th>Action</th></tr></thead><tbody id="aep-blocked-tbody"></tbody></table>');$tbody=$('#aep-blocked-tbody');}
    $tbody.append('<tr id="aep-brow-'+iso+'"><td><strong>'+ds+'</strong></td><td>'+(reason||'—')+'</td><td><button class="aep-unblock" data-date="'+iso+'">✓ Unblock</button></td></tr>');
  }
  renderBCal();
}

});
