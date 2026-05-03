<?php defined('ABSPATH')||exit;
$sel_id = intval($_GET['booking_id'] ?? 0);
$sel_booking = null;
if ($sel_id) {
    global $wpdb;
    $sel_booking = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}aep_appointments WHERE id=%d",$sel_id));
}
$s = aep_get(); $labels=['call'=>'Connect over a Call','gmeet'=>'Google Meet','zoom'=>'Zoom Meeting'];
?>
<div class="aep-admin">
<div class="aep-admin-hd">
  <h1><span class="dashicons dashicons-email"></span> Send Email</h1>
  <small style="color:#64748b">Manually compose and send email to any booking</small>
</div>

<div style="display:grid;grid-template-columns:300px 1fr;gap:1.5rem;align-items:start">

<!-- Booking picker -->
<div class="aep-card">
  <div class="aep-card-hd">📋 Select Booking</div>
  <div style="padding:1rem;display:flex;flex-direction:column;gap:.5rem;max-height:400px;overflow-y:auto">
    <?php foreach($bookings as $b):
      $active = ($sel_id === intval($b->id));
      $url = admin_url('admin.php?page=aep-email&booking_id='.$b->id);
    ?>
    <a href="<?php echo esc_url($url); ?>" class="aep-booking-pick <?php echo $active?'aep-pick-active':''; ?>">
      <div style="font-size:.82rem;font-weight:700;color:<?php echo $active?'#fff':'#0f172a'; ?>"><?php echo esc_html($b->name); ?></div>
      <div style="font-size:.74rem;color:<?php echo $active?'rgba(255,255,255,.8)':'#64748b'; ?>"><?php echo esc_html($b->booking_ref); ?> · <?php echo esc_html(date('M j',strtotime($b->appointment_date))); ?></div>
    </a>
    <?php endforeach; ?>
  </div>
</div>

<!-- Email composer -->
<div class="aep-card">
  <div class="aep-card-hd">✏️ Compose Email</div>
  <div style="padding:1.5rem;display:flex;flex-direction:column;gap:1rem">

  <?php if ($sel_booking):
    $date_f=date('l, F j, Y',strtotime($sel_booking->appointment_date));
    $time_f=date('g:i A',strtotime($sel_booking->appointment_time));
    $mlabel=$labels[$sel_booking->meeting_type]??ucfirst($sel_booking->meeting_type);
    $meet_link=($sel_booking->meeting_type==='gmeet')?($s['gmeet_link']??''):(($sel_booking->meeting_type==='zoom')?($s['zoom_link']??''):'');
    $cur=$s['currency']??'₹';

    // Pre-fill email body
    $prefill_body = "Dear ".esc_html($sel_booking->name).",\n\n";
    $prefill_body .= "Your appointment is confirmed!\n\n";
    $prefill_body .= "Booking Ref: ".esc_html($sel_booking->booking_ref)."\n";
    $prefill_body .= "Date: ".$date_f."\n";
    $prefill_body .= "Time: ".$time_f."\n";
    $prefill_body .= "Meeting: ".$mlabel."\n";
    if (!empty($sel_booking->tier_label)) $prefill_body .= "Session: ".esc_html($sel_booking->tier_label)." (".intval($sel_booking->tier_duration)." min)\n";
    if (!empty($sel_booking->tier_price)) $prefill_body .= "Amount: ".$cur.esc_html($sel_booking->tier_price)."\n";
    if (!empty($sel_booking->utr_number)) $prefill_body .= "UTR: ".esc_html($sel_booking->utr_number)."\n";
    if ($meet_link) $prefill_body .= "Meeting Link: ".esc_html($meet_link)."\n";
    $prefill_body .= "\nWarm regards,\n".esc_html($s['business_name']);
  ?>

    <!-- Booking summary bar -->
    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:.85rem 1rem;font-size:.83rem;display:flex;gap:1.5rem;flex-wrap:wrap">
      <span>👤 <strong><?php echo esc_html($sel_booking->name); ?></strong></span>
      <span>📅 <strong><?php echo esc_html($date_f); ?></strong></span>
      <span>⏰ <strong><?php echo esc_html($time_f); ?></strong></span>
      <span>📋 <code style="background:#eff6ff;color:#1d4ed8;padding:1px 5px;border-radius:3px;font-size:.78rem"><?php echo esc_html($sel_booking->booking_ref); ?></code></span>
      <?php if($sel_booking->utr_verified): ?><span>✅ <strong style="color:#059669">Verified</strong></span><?php endif; ?>
    </div>

    <div class="aep-sr"><label>To (email)</label><input type="email" id="aep-manual-to" value="<?php echo esc_attr($sel_booking->email); ?>"></div>
    <div class="aep-sr"><label>Subject</label><input type="text" id="aep-manual-subject" value="Your Booking Confirmation – <?php echo esc_attr($sel_booking->booking_ref); ?> | <?php echo esc_attr($s['business_name']); ?>"></div>
    <div class="aep-sr">
      <label>Message</label>
      <textarea id="aep-manual-body" rows="14" style="font-family:monospace;font-size:.82rem"><?php echo esc_textarea($prefill_body); ?></textarea>
    </div>

    <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
      <button class="aep-btn-primary" id="aep-send-manual" style="font-size:.92rem;padding:.75rem 1.75rem">📨 Send Email Now</button>
      <div id="aep-manual-result" class="aep-hidden" style="font-size:.84rem;font-weight:600"></div>
    </div>

    <?php if($sel_booking->utr_verified && !$sel_booking->confirm_token): ?>
    <div style="background:#fef3c7;border:1px solid #fcd34d;border-radius:8px;padding:.75rem 1rem;font-size:.82rem;color:#92400e">
      ℹ️ UTR verified but confirmation email not yet sent. Use "Verify & Confirm" in UTR Verify page to send auto-email.
    </div>
    <?php endif; ?>

  <?php else: ?>
    <div style="text-align:center;padding:3rem;color:#94a3b8">
      <div style="font-size:3rem;margin-bottom:1rem">✉️</div>
      <p>Select a booking from the left to compose an email.</p>
    </div>
  <?php endif; ?>
  </div>
</div>

</div><!-- grid -->

<script>
jQuery(function($){
  $('#aep-send-manual').on('click',function(){
    var to=$('#aep-manual-to').val();
    var subj=$('#aep-manual-subject').val();
    var body=$('#aep-manual-body').val().replace(/\n/g,'<br>');
    if(!to||!subj||!body){alert('Please fill all fields.');return;}
    $(this).prop('disabled',true).text('⏳ Sending…');
    var $r=$('#aep-manual-result').removeClass('aep-hidden');
    $.post(AEP_Admin.ajax_url,{action:'aep_send_manual_email',nonce:AEP_Admin.nonce,to:to,subject:subj,body:body},function(res){
      $('#aep-send-manual').prop('disabled',false).text('📨 Send Email Now');
      $r.css('color',res.sent?'#059669':'#ef4444').text(res.msg);
    }).fail(function(){$('#aep-send-manual').prop('disabled',false).text('📨 Send Email Now');$r.css('color','#ef4444').text('❌ Connection error');});
  });
});
</script>
</div>
