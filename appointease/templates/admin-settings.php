<?php defined('ABSPATH')||exit;
$s=aep_get(); $day_names=['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
$avail=array_map('intval',$s['available_days']??[0,1,2,3,4,5,6]);
$pages=get_pages(['sort_column'=>'post_title']);
?>
<div class="aep-admin">
<div class="aep-admin-hd">
  <h1><span class="dashicons dashicons-admin-settings"></span> Settings</h1>
  <?php if(!empty($_GET['saved'])): ?><div class="aep-saved-msg">✓ Saved!</div><?php endif; ?>
</div>

<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
  <?php wp_nonce_field('aep_settings_nonce'); ?>
  <input type="hidden" name="action" value="aep_save_settings">
  <div class="aep-settings-grid">

    <div class="aep-card">
      <div class="aep-card-hd">🏢 Business</div>
      <div class="aep-sr"><label>Business Name</label><input type="text" name="business_name" value="<?php echo esc_attr($s['business_name']??''); ?>"></div>
      <div class="aep-sr"><label>Tagline</label><input type="text" name="tagline" value="<?php echo esc_attr($s['tagline']??''); ?>"></div>
      <div class="aep-sr">
        <label>Confirmation Page <small>(create a page with <code>[aep_confirmation]</code> shortcode)</small></label>
        <select name="confirm_page_id">
          <option value="">— Select a page —</option>
          <?php foreach($pages as $pg): ?>
          <option value="<?php echo $pg->ID; ?>" <?php selected(intval($s['confirm_page_id']??0),$pg->ID); ?>><?php echo esc_html($pg->post_title); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="aep-card">
      <div class="aep-card-hd">💳 Payment & QR</div>
      <div class="aep-sr"><label>Currency Symbol</label><input type="text" name="currency" value="<?php echo esc_attr($s['currency']??'₹'); ?>" style="max-width:70px"></div>
      <div class="aep-sr"><label>Booking Fee <small>(leave blank to hide)</small></label><input type="text" name="booking_fee" value="<?php echo esc_attr($s['booking_fee']??''); ?>" placeholder="499" style="max-width:140px"></div>
      <div class="aep-sr">
        <label>QR Code Image</label>
        <div class="aep-qr-upload">
          <div class="aep-qr-prev <?php echo empty($s['qr_code_url'])?'aep-hidden':''; ?>" id="aep-qr-prev">
            <img src="<?php echo esc_url($s['qr_code_url']??''); ?>" alt="QR">
          </div>
          <input type="hidden" name="qr_code_url" id="aep-qr-url" value="<?php echo esc_attr($s['qr_code_url']??''); ?>">
          <button type="button" id="aep-qr-upload" class="aep-btn-sm">📷 <?php echo empty($s['qr_code_url'])?'Upload QR':'Change QR'; ?></button>
          <?php if(!empty($s['qr_code_url'])): ?><button type="button" id="aep-qr-remove" class="aep-btn-sm aep-btn-danger">✕ Remove</button><?php endif; ?>
        </div>
      </div>
      <div class="aep-sr"><label>Payment Instruction</label><textarea name="payment_note" rows="2"><?php echo esc_textarea($s['payment_note']??''); ?></textarea></div>
      <div class="aep-sr"><label>UTR Thank-You Message</label><textarea name="utr_thanks_msg" rows="3"><?php echo esc_textarea($s['utr_thanks_msg']??''); ?></textarea></div>
    </div>

    <div class="aep-card">
      <div class="aep-card-hd">⏰ Schedule</div>
      <div class="aep-sr"><label>Slot Duration</label>
        <select name="slot_duration">
          <?php foreach([15,20,30,45,60,90,120] as $d): ?><option value="<?php echo $d; ?>" <?php selected(intval($s['slot_duration']??30),$d); ?>><?php echo $d; ?> min</option><?php endforeach; ?>
        </select>
      </div>
      <div class="aep-sr"><label>Working Hours</label>
        <div class="aep-time-pair">
          <input type="time" name="start_time" value="<?php echo esc_attr($s['start_time']??'09:00'); ?>">
          <span>to</span>
          <input type="time" name="end_time" value="<?php echo esc_attr($s['end_time']??'21:00'); ?>">
        </div>
      </div>
      <div class="aep-sr"><label>Break Time <small>(optional)</small></label>
        <div class="aep-time-pair">
          <input type="time" name="break_start" value="<?php echo esc_attr($s['break_start']??''); ?>">
          <span>to</span>
          <input type="time" name="break_end" value="<?php echo esc_attr($s['break_end']??''); ?>">
        </div>
      </div>
      <div class="aep-sr"><label>Max Advance Booking</label>
        <div style="display:flex;align-items:center;gap:.5rem">
          <input type="number" name="max_advance" value="<?php echo intval($s['max_advance']??60); ?>" min="1" max="365" style="max-width:90px"> days
        </div>
      </div>
      <div class="aep-sr">
        <label>Working Days <small>(all 7 days enabled by default)</small></label>
        <div class="aep-days-row">
          <?php for($i=0;$i<=6;$i++): $on=in_array($i,$avail); ?>
          <label class="aep-day-lbl <?php echo $on?'aep-day-on':''; ?>">
            <input type="checkbox" name="available_days[]" value="<?php echo $i; ?>" <?php checked($on); ?> hidden>
            <span><?php echo $day_names[$i]; ?></span>
          </label>
          <?php endfor; ?>
        </div>
      </div>
    </div>

    <div class="aep-card">
      <div class="aep-card-hd">🎥 Meeting Options</div>
      <div class="aep-sr"><label>Default Meeting Type</label>
        <select name="default_meet">
          <option value="call"  <?php selected($s['default_meet']??'gmeet','call'); ?>>📞 Connect over a Call</option>
          <option value="gmeet" <?php selected($s['default_meet']??'gmeet','gmeet'); ?>>📹 Google Meet</option>
          <option value="zoom"  <?php selected($s['default_meet']??'gmeet','zoom'); ?>>💻 Zoom</option>
        </select>
      </div>
      <div class="aep-sr aep-toggle-row">
        <label>Show Google Meet option</label>
        <label class="aep-tog"><input type="checkbox" name="show_gmeet" value="1" <?php checked($s['show_gmeet']??'1','1'); ?>><span class="aep-tog-track"><span class="aep-tog-thumb"></span></span></label>
      </div>
      <div class="aep-sr"><label>Google Meet Link</label><input type="url" name="gmeet_link" value="<?php echo esc_attr($s['gmeet_link']??''); ?>" placeholder="https://meet.google.com/…"></div>
      <div class="aep-sr aep-toggle-row">
        <label>Show Zoom option</label>
        <label class="aep-tog"><input type="checkbox" name="show_zoom" value="1" <?php checked($s['show_zoom']??'1','1'); ?>><span class="aep-tog-track"><span class="aep-tog-thumb"></span></span></label>
      </div>
      <div class="aep-sr"><label>Zoom Link</label><input type="url" name="zoom_link" value="<?php echo esc_attr($s['zoom_link']??''); ?>" placeholder="https://zoom.us/j/…"></div>
    </div>

  </div>
  <div class="aep-save-bar"><button type="submit" class="aep-btn-primary" style="font-size:1rem;padding:.8rem 2.5rem">💾 Save All Settings</button></div>
</form>
</div>
