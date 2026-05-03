<?php defined('ABSPATH')||exit; ?>
<div class="aep-admin">
<div class="aep-admin-hd">
  <h1><span class="dashicons dashicons-calendar-alt"></span> AppointEase Pro <span class="aep-ver">v<?php echo AEP_VERSION; ?></span></h1>
  <div class="aep-shortcode-box">Booking form: <code>[appointease]</code> &nbsp;|&nbsp; Confirmation page: <code>[aep_confirmation]</code></div>
</div>

<?php if($stats['utr_pending']>0): ?>
<div class="aep-alert-banner">
  ⚠️ <strong><?php echo $stats['utr_pending']; ?> payment<?php echo $stats['utr_pending']>1?'s':''; ?></strong> waiting for UTR verification —
  <a href="<?php echo admin_url('admin.php?page=aep-utr'); ?>">Verify now →</a>
</div>
<?php endif; ?>

<?php if(aep_smtp('enabled')!=='1'||!aep_smtp('host')): ?>
<div class="aep-alert-banner" style="background:#fef2f2;border-color:#fca5a5;color:#7f1d1d">
  📧 <strong>Email not configured!</strong> Confirmation emails won't be sent automatically.
  <a href="<?php echo admin_url('admin.php?page=aep-mail'); ?>" style="color:#b91c1c">Configure Mail →</a>
</div>
<?php endif; ?>

<div class="aep-stats">
  <div class="aep-stat-card aep-stat-total"><div class="aep-stat-num"><?php echo $stats['total']; ?></div><div class="aep-stat-lbl">Total Bookings</div></div>
  <div class="aep-stat-card aep-stat-pending"><div class="aep-stat-num"><?php echo $stats['pending']; ?></div><div class="aep-stat-lbl">Pending</div></div>
  <div class="aep-stat-card aep-stat-confirmed"><div class="aep-stat-num"><?php echo $stats['confirmed']; ?></div><div class="aep-stat-lbl">Confirmed</div></div>
  <div class="aep-stat-card" style="border-top:3px solid #f59e0b"><div class="aep-stat-num" style="color:#d97706"><?php echo $stats['utr_pending']; ?></div><div class="aep-stat-lbl">UTR Pending</div></div>
  <div class="aep-stat-card aep-stat-paid"><div class="aep-stat-num"><?php echo $stats['paid']; ?></div><div class="aep-stat-lbl">Paid & Verified</div></div>
</div>

<div class="aep-card">
  <div class="aep-card-hd">Recent Appointments <a href="<?php echo admin_url('admin.php?page=aep-appointments'); ?>" class="aep-view-all">View all →</a></div>
  <?php if(empty($recent)): ?><div class="aep-empty">No bookings yet. Add <code>[appointease]</code> to a page to start.</div>
  <?php else: ?>
  <table class="aep-tbl">
    <thead><tr><th>Ref</th><th>Name</th><th>Date</th><th>Time</th><th>Type</th><th>UTR</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach($recent as $r):
      $mi=['call'=>'📞','gmeet'=>'📹','zoom'=>'💻'][$r->meeting_type]??'📅';
    ?>
    <tr>
      <td><code class="aep-ref-code"><?php echo esc_html($r->booking_ref); ?></code></td>
      <td><?php echo esc_html($r->name); ?></td>
      <td><?php echo esc_html(date('M j, Y',strtotime($r->appointment_date))); ?></td>
      <td><?php echo esc_html(date('g:i A',strtotime($r->appointment_time))); ?></td>
      <td><?php echo $mi; ?></td>
      <td><?php if($r->utr_number): ?><code style="font-size:.76rem;color:<?php echo $r->utr_verified?'#065f46':'#92400e'; ?>"><?php echo esc_html($r->utr_number); ?><?php echo $r->utr_verified?' ✓':' ⏳'; ?></code><?php else: ?>—<?php endif; ?></td>
      <td><span class="aep-badge aep-badge-<?php echo esc_attr($r->status); ?>"><?php echo esc_html(ucfirst($r->status)); ?></span></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<div class="aep-quick-links">
  <a href="<?php echo admin_url('admin.php?page=aep-utr'); ?>"         class="aep-ql-btn">🔐 UTR Verification</a>
  <a href="<?php echo admin_url('admin.php?page=aep-appointments'); ?>" class="aep-ql-btn">📋 All Appointments</a>
  <a href="<?php echo admin_url('admin.php?page=aep-availability'); ?>" class="aep-ql-btn">📆 Availability</a>
  <a href="<?php echo admin_url('admin.php?page=aep-tiers'); ?>"        class="aep-ql-btn">💰 Pricing Tiers</a>
  <a href="<?php echo admin_url('admin.php?page=aep-mail'); ?>"         class="aep-ql-btn">📧 Mail Config</a>
  <a href="<?php echo admin_url('admin.php?page=aep-settings'); ?>"     class="aep-ql-btn">⚙️ Settings</a>
</div>
</div>
