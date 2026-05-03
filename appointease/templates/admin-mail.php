<?php defined('ABSPATH')||exit; $s=aep_smtp();
$saved_host = trim($s['host'] ?? '');
$host_is_email = strpos($saved_host,'@') !== false;
$suggest_host = '';
if (!empty($saved_host) && strpos($saved_host,'mail.') !== 0 && strpos($saved_host,'smtp.') !== 0 && !$host_is_email) {
    $suggest_host = 'mail.' . $saved_host;
}
?>
<div class="aep-admin">
<div class="aep-admin-hd">
  <h1><span class="dashicons dashicons-email-alt"></span> Mail Configuration</h1>
  <?php if(!empty($_GET['saved'])): ?><div class="aep-saved-msg">✓ Saved! Send a test email to verify.</div><?php endif; ?>
</div>

<div style="background:linear-gradient(135deg,#1d4ed8,#0ea5e9);border-radius:12px;padding:1.25rem 1.5rem;margin-bottom:1.5rem;color:#fff;font-size:.88rem;line-height:1.8">
  <strong style="font-size:.95rem">📋 Your Plesk Mail Server — Use These Exact Settings</strong><br>
  Host: <code style="background:rgba(255,255,255,.2);padding:1px 7px;border-radius:3px">mail.themindstars.com</code> &nbsp;·&nbsp;
  Port: <code style="background:rgba(255,255,255,.2);padding:1px 7px;border-radius:3px">465 (SSL)</code> &nbsp;·&nbsp;
  Username: <code style="background:rgba(255,255,255,.2);padding:1px 7px;border-radius:3px">hello@themindstars.com</code> &nbsp;·&nbsp;
  Password: <em>your Plesk email password</em>
</div>

<?php if($host_is_email): ?>
<div style="background:#fee2e2;border:2px solid #fca5a5;border-radius:10px;padding:.9rem 1.25rem;margin-bottom:1rem;font-size:.85rem;color:#7f1d1d">
  ⚠️ <strong>Wrong host!</strong> You entered an email address as SMTP host. Use <code>mail.themindstars.com</code> instead.
</div>
<?php elseif($suggest_host && $saved_host): ?>
<div style="background:#fef3c7;border:2px solid #fcd34d;border-radius:10px;padding:.9rem 1.25rem;margin-bottom:1rem;font-size:.85rem;color:#92400e">
  💡 Host is <code><?php echo esc_html($saved_host); ?></code> — Plesk usually needs <strong><?php echo esc_html($suggest_host); ?></strong>
  <button type="button" class="aep-btn-sm" style="margin-left:.75rem" onclick="document.getElementById('aep-host-field').value='<?php echo esc_js($suggest_host); ?>'">Use <?php echo esc_html($suggest_host); ?></button>
</div>
<?php endif; ?>

<?php if($s['enabled']==='1'&&!empty($saved_host)): ?>
<div style="background:#d1fae5;border:1.5px solid #6ee7b7;border-radius:10px;padding:.75rem 1.25rem;margin-bottom:1rem;font-size:.84rem;color:#065f46">
  ✅ SMTP enabled · host: <strong><?php echo esc_html($saved_host); ?></strong> — Send a test email below to verify
</div>
<?php elseif($s['enabled']!=='1'): ?>
<div style="background:#fef3c7;border:1.5px solid #fcd34d;border-radius:10px;padding:.75rem 1.25rem;margin-bottom:1rem;font-size:.84rem;color:#92400e">
  ⚠️ SMTP is <strong>disabled</strong> — auto-emails will NOT be sent. Toggle it ON below.
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem">

<!-- FORM -->
<div class="aep-card">
  <div class="aep-card-hd">⚙️ SMTP Settings</div>
  <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <?php wp_nonce_field('aep_smtp_nonce'); ?>
    <input type="hidden" name="action" value="aep_save_smtp">
    <input type="hidden" name="server_type" value="plesk">
    <div style="padding:1.25rem;display:flex;flex-direction:column;gap:.9rem">

      <div class="aep-sr aep-toggle-row">
        <div><strong>Enable Custom SMTP</strong><br><small style="color:#64748b">Required for auto-emails</small></div>
        <label class="aep-tog"><input type="checkbox" name="enabled" value="1" id="aep-smtp-toggle" <?php checked($s['enabled'],'1'); ?>><span class="aep-tog-track"><span class="aep-tog-thumb"></span></span></label>
      </div>

      <div id="aep-smtp-fields">

        <div class="aep-sr">
          <label>SMTP Host <span style="color:#ef4444">*</span></label>
          <small style="display:block;color:#64748b;margin:.2rem 0 .4rem">Plesk → <strong>mail.yourdomain.com</strong> &nbsp;|&nbsp; Gmail → <strong>smtp.gmail.com</strong><br>
          <strong style="color:#ef4444">❌ Do NOT paste your email address here</strong></small>
          <input type="text" name="host" id="aep-host-field"
            value="<?php echo esc_attr($s['host']); ?>"
            placeholder="mail.themindstars.com"
            style="<?php echo $host_is_email?'border-color:#ef4444;background:#fef2f2;':'' ?>"
            oninput="aepHostCheck(this)">
          <div id="aep-host-hint" style="font-size:.75rem;margin-top:.3rem"></div>
        </div>

        <div style="margin-bottom:.5rem">
          <button type="button" class="aep-btn-sm" onclick="aepFill('mail.themindstars.com','465','ssl')">📋 Plesk (mail.themindstars.com)</button>
          <button type="button" class="aep-btn-sm" onclick="aepFill('smtp.gmail.com','587','tls')" style="margin-left:.4rem">📋 Gmail</button>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
          <div class="aep-sr"><label>Port</label>
            <select name="port" id="aep-port-sel" onchange="aepSyncEnc()">
              <option value="465" <?php selected($s['port'],'465'); ?>>465 — SSL (Plesk)</option>
              <option value="587" <?php selected($s['port'],'587'); ?>>587 — TLS (Gmail)</option>
              <option value="25"  <?php selected($s['port'],'25'); ?>>25 — None</option>
            </select>
          </div>
          <div class="aep-sr"><label>Encryption</label>
            <select name="encryption" id="aep-enc-sel">
              <option value="ssl"  <?php selected($s['encryption'],'ssl'); ?>>SSL</option>
              <option value="tls"  <?php selected($s['encryption'],'tls'); ?>>TLS</option>
              <option value="none" <?php selected($s['encryption'],'none'); ?>>None</option>
            </select>
          </div>
        </div>

        <div class="aep-sr">
          <label>Username (full email) <span style="color:#ef4444">*</span></label>
          <input type="text" name="username" value="<?php echo esc_attr($s['username']); ?>" placeholder="hello@themindstars.com" autocomplete="off">
        </div>

        <div class="aep-sr">
          <label>Password <small style="color:#94a3b8">(blank = keep existing)</small></label>
          <small style="display:block;color:#64748b;margin:.15rem 0 .35rem">Your Plesk email password — NOT your WordPress password</small>
          <input type="password" name="password" value="" placeholder="Enter to update" autocomplete="new-password">
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
          <div class="aep-sr"><label>From Name</label><input type="text" name="from_name" value="<?php echo esc_attr($s['from_name']); ?>" placeholder="TheMindStars"></div>
          <div class="aep-sr"><label>From Email</label><input type="email" name="from_email" value="<?php echo esc_attr($s['from_email']); ?>" placeholder="hello@themindstars.com"></div>
        </div>
      </div>

      <button type="submit" class="aep-btn-primary" style="font-size:.92rem;padding:.75rem 2rem">💾 Save SMTP Settings</button>
    </div>
  </form>
</div>

<!-- Right column -->
<div style="display:flex;flex-direction:column;gap:1.25rem">

  <div class="aep-card">
    <div class="aep-card-hd">🧪 Test Email</div>
    <div style="padding:1.25rem">
      <p style="font-size:.83rem;color:#475569;margin-bottom:.75rem"><strong>Save settings first</strong>, then test. The log below shows the exact error if it fails.</p>
      <div style="display:flex;gap:.6rem;flex-wrap:wrap">
        <input type="email" id="aep-test-email" value="<?php echo esc_attr(get_option('admin_email')); ?>"
          style="flex:1;min-width:150px;padding:.55rem .85rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.84rem;font-family:inherit">
        <button class="aep-btn-primary" id="aep-send-test">📨 Send Test</button>
      </div>
      <div id="aep-test-result" class="aep-hidden" style="margin-top:.75rem;padding:.7rem 1rem;border-radius:8px;font-size:.83rem;font-weight:600;line-height:1.5"></div>
    </div>
  </div>

  <div class="aep-card">
    <div class="aep-card-hd">📋 Why Emails Bounced (Diagnosis)</div>
    <div style="padding:1.25rem;font-size:.82rem;color:#475569;line-height:1.7;display:flex;flex-direction:column;gap:.6rem">
      <p>Your webmail showed <strong>"Undelivered Mail Returned to Sender"</strong> — this means:</p>
      <div style="display:flex;gap:.6rem"><span>❌</span><span>Emails were being sent from WordPress but <strong>rejected by recipient mail servers</strong></span></div>
      <div style="display:flex;gap:.6rem"><span>✅</span><span>You fixed a <strong>missing DNS A record</strong> for mail.themindstars.com — this was the root cause</span></div>
      <div style="display:flex;gap:.6rem"><span>✅</span><span>MX record correctly points to mail.themindstars.com → 160.187.68.187</span></div>
      <div style="display:flex;gap:.6rem"><span>✅</span><span>SPF and DMARC records present</span></div>
      <div style="background:#fef3c7;border:1px solid #fcd34d;border-radius:8px;padding:.75rem;color:#92400e;margin-top:.25rem">
        <strong>⏳ Wait 15–60 min</strong> after DNS changes before testing — DNS changes need time to propagate.
      </div>
    </div>
  </div>

</div><!-- right col -->
</div><!-- grid -->

<!-- Log viewer -->
<div class="aep-card" style="margin-top:1.5rem">
  <div class="aep-card-hd" style="display:flex;justify-content:space-between;align-items:center">
    <span>📋 Live Mail Log</span>
    <div style="display:flex;gap:.5rem">
      <button class="aep-btn-sm" id="aep-refresh-log">↻ Refresh</button>
      <button class="aep-btn-sm aep-btn-danger" id="aep-clear-log">🗑 Clear</button>
    </div>
  </div>
  <div style="padding:.75rem 1rem 1rem">
    <small style="color:#64748b;font-size:.76rem">Logs are written to <code>wp-content/uploads/appointease-mail.log</code> — every send attempt (success or failure with error details) is recorded here.</small>
    <textarea id="aep-log-box" rows="12" readonly style="width:100%;margin-top:.5rem;font-family:monospace;font-size:.73rem;border:1.5px solid #e2e8f0;border-radius:8px;padding:.75rem;background:#0f172a;color:#7dd3fc;resize:vertical;line-height:1.65">Loading...</textarea>
  </div>
</div>

<script>
function aepHostCheck(input){
  var v=input.value.trim(),h=document.getElementById('aep-host-hint');
  if(!h)return;
  if(v.indexOf('@')!==-1){h.innerHTML='<span style="color:#ef4444">❌ That\'s an email address! Use: <strong>mail.themindstars.com</strong></span>';input.style.borderColor='#ef4444';}
  else if(v&&v.indexOf('.')>0){h.innerHTML='<span style="color:#10b981">✓ Looks like a valid hostname</span>';input.style.borderColor='#10b981';}
  else{h.innerHTML='';input.style.borderColor='';}
}
function aepSyncEnc(){
  var p=document.getElementById('aep-port-sel').value,e=document.getElementById('aep-enc-sel');
  if(p==='465')e.value='ssl';else if(p==='587')e.value='tls';else e.value='none';
}
function aepFill(host,port,enc){
  document.getElementById('aep-host-field').value=host;
  document.getElementById('aep-port-sel').value=port;
  document.getElementById('aep-enc-sel').value=enc;
  aepHostCheck(document.getElementById('aep-host-field'));
}
jQuery(function($){
  function toggleSMTP(){var on=$('#aep-smtp-toggle').prop('checked');$('#aep-smtp-fields').css({opacity:on?1:.45,'pointer-events':on?'all':'none'});}
  $(document).on('change','#aep-smtp-toggle',toggleSMTP);toggleSMTP();

  function loadLog(){
    $.post(AEP_Admin.ajax_url,{action:'aep_get_log',nonce:AEP_Admin.nonce},function(r){
      $('#aep-log-box').val(r.success?(r.data.log||'No entries yet. Send a test email.'):'Could not load log.');
      var b=$('#aep-log-box')[0];if(b)b.scrollTop=b.scrollHeight;
    });
  }
  loadLog();setInterval(loadLog,10000);
  $('#aep-refresh-log').on('click',loadLog);
  $('#aep-clear-log').on('click',function(){if(!confirm('Clear log?'))return;$.post(AEP_Admin.ajax_url,{action:'aep_clear_log',nonce:AEP_Admin.nonce},loadLog);});

  $('#aep-send-test').on('click',function(){
    var to=$('#aep-test-email').val();if(!to){alert('Enter email.');return;}
    $(this).prop('disabled',true).text('⏳ Sending…');
    var $r=$('#aep-test-result').removeClass('aep-hidden').css({'background':'#fef3c7','border':'1px solid #fcd34d','color':'#92400e'}).text('Sending…');
    $.post(AEP_Admin.ajax_url,{action:'aep_test_mail',nonce:AEP_Admin.nonce,to:to},function(res){
      $('#aep-send-test').prop('disabled',false).text('📨 Send Test');
      $r.css(res.sent?{'background':'#d1fae5','border':'1px solid #a7f3d0','color':'#065f46'}:{'background':'#fee2e2','border':'1px solid #fca5a5','color':'#7f1d1d'}).text(res.msg);
      if(res.log)$('#aep-log-box').val(res.log);
      setTimeout(loadLog,1200);
    }).fail(function(){$('#aep-send-test').prop('disabled',false).text('📨 Send Test');$r.css({'background':'#fee2e2','border':'1px solid #fca5a5','color':'#7f1d1d'}).text('❌ Request failed — check browser console.');});
  });
});
</script>
</div>
