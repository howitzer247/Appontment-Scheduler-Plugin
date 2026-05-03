<?php defined('ABSPATH')||exit;
$cfg=[
    'available_days'=>array_map('intval',aep_get('available_days',[0,1,2,3,4,5,6])),
    'max_advance'   =>intval(aep_get('max_advance',60)),
    'qr_code_url'  =>aep_get('qr_code_url'),
    'payment_note' =>aep_get('payment_note'),
    'currency'     =>aep_get('currency','₹'),
    'show_gmeet'   =>aep_get('show_gmeet','1'),
    'show_zoom'    =>aep_get('show_zoom','1'),
    'blocked_dates'=>aep_blocked(),
    'utr_note'     =>aep_get('utr_thanks_msg'),
    'nonce'        =>wp_create_nonce('aep_nonce'),
    'ajax_url'     =>admin_url('admin-ajax.php'),
    'default_meet' =>aep_get('default_meet','call'),
    'tiers'        =>aep_tiers(),
];
?>
<div class="aep-wrap" id="aep-app" data-config='<?php echo wp_json_encode($cfg); ?>'>

  <!-- STEP 1: Calendar -->
  <div class="aep-step" id="aep-step-1">
    <div class="aep-side">
      <div class="aep-logo">📅</div>
      <h2 class="aep-biz-name"><?php echo esc_html(aep_get('business_name',get_bloginfo('name'))); ?></h2>
      <p class="aep-biz-tag"><?php echo esc_html(aep_get('tagline')); ?></p>
      <div class="aep-meta">
        <div class="aep-meta-row"><span>📅</span><span>All days available</span></div>
        <div class="aep-meta-row"><span>💳</span><span>Pay to confirm</span></div>
      </div>
      <div class="aep-section-label">Meeting Type</div>
      <div class="aep-meet-btns" id="aep-meet-btns">
        <button class="aep-meet-btn" data-type="call">
          <span class="aep-mi">📞</span><span>Connect over a Call</span><span class="aep-tick">✓</span>
        </button>
        <?php if(aep_get('show_gmeet')==='1'): ?>
        <button class="aep-meet-btn" data-type="gmeet">
          <span class="aep-mi">📹</span><span>Google Meet</span><span class="aep-tick">✓</span>
        </button>
        <?php endif; ?>
        <?php if(aep_get('show_zoom')==='1'): ?>
        <button class="aep-meet-btn" data-type="zoom">
          <span class="aep-mi">💻</span><span>Zoom</span><span class="aep-tick">✓</span>
        </button>
        <?php endif; ?>
      </div>
    </div>
    <div class="aep-body">
      <div class="aep-cal-head">
        <h3>Select a Date</h3>
        <div class="aep-cal-nav">
          <button class="aep-nav" id="aep-prev">&#8592;</button>
          <span id="aep-month-lbl"></span>
          <button class="aep-nav" id="aep-next">&#8594;</button>
        </div>
      </div>
      <div class="aep-dow"><span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span></div>
      <div class="aep-cal-grid" id="aep-cal"></div>
    </div>
  </div>

  <!-- STEP 2: Slots + Form -->
  <div class="aep-step aep-hidden" id="aep-step-2">
    <div class="aep-side aep-side-sm">
      <button class="aep-back" id="aep-back">← Back</button>
      <div class="aep-biz-name aep-biz-sm"><?php echo esc_html(aep_get('business_name',get_bloginfo('name'))); ?></div>
      <div class="aep-sel-date" id="aep-sel-date"></div>
      <div class="aep-sel-meet" id="aep-sel-meet"></div>
    </div>
    <div class="aep-body aep-body-split">
      <div class="aep-slots-col">
        <div class="aep-col-title">Available Times</div>
        <div class="aep-slots" id="aep-slots"><div class="aep-loading"><div class="aep-spin"></div></div></div>
      </div>
      <div class="aep-form-col aep-hidden" id="aep-form-col">
        <div class="aep-col-title">Your Details</div>
        <div class="aep-field"><label>Full Name <span class="aep-req">*</span></label><input type="text" id="aep-name" placeholder="John Doe" autocomplete="name"></div>
        <div class="aep-field-row">
          <div class="aep-field"><label>Email <span class="aep-req">*</span></label><input type="email" id="aep-email" placeholder="you@email.com" autocomplete="email"></div>
          <div class="aep-field"><label>Phone <span class="aep-req">*</span></label><input type="tel" id="aep-phone" placeholder="+91 98765 43210" autocomplete="tel"></div>
        </div>
        <div class="aep-field"><label>Address <span class="aep-opt">(optional)</span></label><textarea id="aep-address" rows="2" placeholder="Your address"></textarea></div>
        <div class="aep-field"><label>Notes <span class="aep-opt">(optional)</span></label><textarea id="aep-notes" rows="2" placeholder="Anything we should know?"></textarea></div>
        <div class="aep-err aep-hidden" id="aep-err"></div>
        <button class="aep-submit" id="aep-submit" type="button">
          <span id="aep-submit-txt">Continue to Pricing →</span>
        </button>
      </div>
    </div>
  </div>

</div><!-- .aep-wrap -->

<!-- ═══════ MODAL ═══════ -->
<div class="aep-overlay aep-hidden" id="aep-modal">
  <div class="aep-modal">

    <!-- SCREEN 1: Pricing Tier Selection -->
    <div class="aep-mscreen" id="aep-screen-tier">
      <div class="aep-modal-hero aep-hero-tier">
        <div class="aep-hero-icon">🎯</div>
        <h2 class="aep-modal-title">Choose Your Session</h2>
        <p class="aep-modal-sub" id="aep-tier-sub"></p>
      </div>
      <div class="aep-modal-body">
        <div class="aep-tier-grid" id="aep-tier-grid"></div>
        <div class="aep-err aep-hidden" id="aep-tier-err"></div>
        <button class="aep-tier-proceed-btn aep-hidden" id="aep-tier-next">
          Continue to Payment <span class="aep-arrow">→</span>
        </button>
      </div>
    </div>

    <!-- SCREEN 2: Payment QR + UTR -->
    <div class="aep-mscreen aep-hidden" id="aep-screen-pay">
      <div class="aep-modal-hero aep-hero-pay">
        <div class="aep-hero-icon">💳</div>
        <h2 class="aep-modal-title">Complete Payment to Confirm</h2>
        <p class="aep-modal-sub" id="aep-pay-sub"></p>
      </div>
      <div class="aep-modal-body">
        <div class="aep-summary">
          <div class="aep-sum-row"><span>📅 Date</span><strong id="aep-c-date"></strong></div>
          <div class="aep-sum-row"><span>⏰ Time</span><strong id="aep-c-time"></strong></div>
          <div class="aep-sum-row" id="aep-c-type-row"><span>🎥 Meeting</span><strong id="aep-c-type"></strong></div>
          <div class="aep-sum-row" id="aep-c-tier-row"><span>📋 Session</span><strong id="aep-c-tier"></strong></div>
          <div class="aep-sum-row"><span>🔖 Ref</span><strong class="aep-ref" id="aep-c-ref"></strong></div>
        </div>
        <div class="aep-qr-block" id="aep-qr-block">
          <p class="aep-qr-note" id="aep-qr-note"></p>
          <div class="aep-qr-card">
            <img id="aep-qr-img" src="" alt="Scan to pay">
            <div class="aep-qr-corners"><i class="aep-c tl"></i><i class="aep-c tr"></i><i class="aep-c bl"></i><i class="aep-c br"></i></div>
          </div>
          <div class="aep-fee" id="aep-fee"></div>
        </div>
        <div class="aep-utr-box">
          <div class="aep-utr-title">
            <span class="aep-utr-icon">🔐</span>
            <div>
              <div class="aep-utr-heading">Enter 12-digit UTR / Transaction ID</div>
              <div class="aep-utr-sub">After paying, enter the UTR from your bank app or payment SMS</div>
            </div>
          </div>
          <div class="aep-utr-field-wrap">
            <input type="tel" id="aep-utr-input" maxlength="12" placeholder="123456789012" class="aep-utr-input" inputmode="numeric">
            <div class="aep-utr-counter"><span id="aep-utr-count">0</span>/12</div>
          </div>
          <div class="aep-utr-err aep-hidden" id="aep-utr-err"></div>
          <button class="aep-proceed-btn" id="aep-proceed-btn" disabled type="button">
            <span id="aep-proceed-txt">Proceed Ahead</span><span class="aep-arrow">→</span>
          </button>
        </div>
      </div>
    </div>

    <!-- SCREEN 3: Thank You -->
    <div class="aep-mscreen aep-hidden" id="aep-screen-thankyou">
      <div class="aep-modal-hero aep-hero-thanks">
        <div class="aep-check-ring">
          <svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="25" fill="none"/><path d="M14 26l9 9 15-18" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </div>
        <h2 class="aep-modal-title">Thank You for Your Payment!</h2>
        <p class="aep-modal-sub">UTR received — we'll verify and confirm your booking.</p>
      </div>
      <div class="aep-modal-body">
        <div class="aep-thankyou-card"><div class="aep-ty-icon">⏳</div><p class="aep-ty-msg" id="aep-ty-msg"></p></div>
        <div class="aep-summary">
          <div class="aep-sum-row"><span>📅 Date</span><strong id="aep-ty-date"></strong></div>
          <div class="aep-sum-row"><span>⏰ Time</span><strong id="aep-ty-time"></strong></div>
          <div class="aep-sum-row" id="aep-ty-type-row"><span>🎥 Meeting</span><strong id="aep-ty-type"></strong></div>
          <div class="aep-sum-row"><span>📋 Session</span><strong id="aep-ty-tier"></strong></div>
          <div class="aep-sum-row"><span>🔖 Ref</span><strong class="aep-ref" id="aep-ty-ref"></strong></div>
          <div class="aep-sum-row"><span>💳 UTR</span><strong class="aep-utr-ref" id="aep-ty-utr"></strong></div>
        </div>
        <div class="aep-email-note">
          <span>📧</span>
          <span>Once verified, you'll receive a <strong>confirmation email</strong> with your booking details and meeting link.</span>
        </div>
        <div class="aep-hidden" id="aep-poll-link-wrap" style="text-align:center;padding:.5rem 0"></div>
      </div>
      <div class="aep-modal-foot"><button class="aep-done" id="aep-done">Close</button></div>
    </div>

  </div>
</div>
