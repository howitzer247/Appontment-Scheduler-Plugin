<?php defined( 'ABSPATH' ) || exit;
$pending = array_filter( $rows, fn($r) => ! $r->utr_verified && $r->utr_number !== '' );
$verified = array_filter( $rows, fn($r) => $r->utr_verified );
?>
<div class="aep-admin">
<div class="aep-admin-hd">
  <h1><span class="dashicons dashicons-yes-alt"></span> UTR Verification</h1>
  <?php if ( ! empty( $pending ) ) : ?>
  <div class="aep-alert-badge"><?php echo count($pending); ?> pending verification</div>
  <?php endif; ?>
</div>

<?php if ( isset($_GET['verified']) ) : ?>
<div class="aep-notice-success">✅ Payment verified! Confirmation email sent to the client.</div>
<?php endif; ?>

<!-- PENDING UTRs -->
<div class="aep-card" style="margin-bottom:1.5rem">
  <div class="aep-card-hd" style="background:#fef3c7;border-bottom-color:#fde68a">
    ⏳ Pending Verification
    <span class="aep-badge aep-badge-pending" style="margin-left:.5rem"><?php echo count($pending); ?></span>
  </div>

  <?php if ( empty($pending) ) : ?>
  <div class="aep-empty">🎉 No pending UTRs — all payments are verified!</div>
  <?php else : ?>
  <table class="aep-tbl aep-tbl-full">
    <thead>
      <tr><th>Ref</th><th>Customer</th><th>Date & Time</th><th>Meeting</th><th>UTR Number</th><th>Amount</th><th>Action</th></tr>
    </thead>
    <tbody>
    <?php foreach ( $pending as $r ) :
      $meet_labels = ['in-person'=>'🏢 In-Person','gmeet'=>'📹 Google Meet','zoom'=>'💻 Zoom'];
    ?>
    <tr id="aep-utr-row-<?php echo $r->id; ?>">
      <td><code class="aep-ref-code"><?php echo esc_html($r->booking_ref); ?></code><br><small><?php echo esc_html(date('M j, Y', strtotime($r->created_at))); ?></small></td>
      <td>
        <strong><?php echo esc_html($r->name); ?></strong><br>
        <a href="mailto:<?php echo esc_attr($r->email); ?>"><?php echo esc_html($r->email); ?></a><br>
        <span style="font-size:.78rem;color:#64748b"><?php echo esc_html($r->phone); ?></span>
      </td>
      <td>
        <strong><?php echo esc_html(date('D, M j, Y', strtotime($r->appointment_date))); ?></strong><br>
        <span class="aep-time-blue"><?php echo esc_html(date('g:i A', strtotime($r->appointment_time))); ?></span>
      </td>
      <td><?php echo esc_html($meet_labels[$r->meeting_type] ?? $r->meeting_type); ?></td>
      <td>
        <div class="aep-utr-display">
          <span class="aep-utr-num"><?php echo esc_html($r->utr_number); ?></span>
          <button class="aep-copy-btn" data-copy="<?php echo esc_attr($r->utr_number); ?>" title="Copy UTR">📋</button>
        </div>
      </td>
      <td>
        <?php $fee = aep_get('booking_fee'); $cur = aep_get('currency','₹'); ?>
        <?php echo $fee ? '<strong>'.esc_html($cur.$fee).'</strong>' : '<span style="color:#94a3b8">—</span>'; ?>
      </td>
      <td>
        <button class="aep-verify-btn aep-btn-primary" data-id="<?php echo intval($r->id); ?>">
          ✅ Verify &amp; Confirm
        </button>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<!-- VERIFIED UTRs -->
<div class="aep-card">
  <div class="aep-card-hd" style="background:#d1fae5;border-bottom-color:#a7f3d0">
    ✅ Verified Payments
    <span class="aep-badge aep-badge-confirmed" style="margin-left:.5rem"><?php echo count($verified); ?></span>
  </div>
  <?php if ( empty($verified) ) : ?>
  <div class="aep-empty">No verified payments yet.</div>
  <?php else : ?>
  <table class="aep-tbl aep-tbl-full">
    <thead>
      <tr><th>Ref</th><th>Customer</th><th>Date & Time</th><th>UTR Number</th><th>Status</th></tr>
    </thead>
    <tbody>
    <?php foreach ( $verified as $r ) : ?>
    <tr>
      <td><code class="aep-ref-code"><?php echo esc_html($r->booking_ref); ?></code></td>
      <td><strong><?php echo esc_html($r->name); ?></strong><br><small><?php echo esc_html($r->email); ?></small></td>
      <td><strong><?php echo esc_html(date('M j, Y', strtotime($r->appointment_date))); ?></strong><br>
          <span class="aep-time-blue"><?php echo esc_html(date('g:i A', strtotime($r->appointment_time))); ?></span></td>
      <td><span class="aep-utr-num aep-utr-verified"><?php echo esc_html($r->utr_number); ?></span></td>
      <td><span class="aep-badge aep-badge-confirmed">Verified ✓</span></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<!-- Verify modal feedback -->
<div class="aep-toast aep-hidden" id="aep-toast"></div>
</div>
