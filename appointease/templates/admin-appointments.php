<?php defined( 'ABSPATH' ) || exit; ?>
<div class="aep-admin">
<div class="aep-admin-hd">
  <h1><span class="dashicons dashicons-list-view"></span> Appointments</h1>
</div>

<div class="aep-toolbar">
  <form method="get" action="" class="aep-search-form">
    <input type="hidden" name="page" value="aep-appointments">
    <input type="hidden" name="filter" value="<?php echo esc_attr($filter); ?>">
    <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Search name, email, ref…">
    <button type="submit" class="aep-btn-sm">Search</button>
    <?php if ($search): ?><a href="<?php echo admin_url('admin.php?page=aep-appointments'); ?>" class="aep-btn-sm">Clear</a><?php endif; ?>
  </form>
  <div class="aep-tabs">
    <?php
    $filters = ['all'=>'All','pending'=>'Pending','confirmed'=>'Confirmed','cancelled'=>'Cancelled'];
    $total = array_sum($counts);
    foreach ($filters as $k=>$lbl):
      $cnt = $k==='all' ? $total : ($counts[$k]??0);
      $url = admin_url("admin.php?page=aep-appointments&filter=$k".($search?"&s=".urlencode($search):''));
    ?><a href="<?php echo esc_url($url); ?>" class="aep-tab <?php echo $filter===$k?'aep-tab-on':''; ?>"><?php echo $lbl; ?> <span class="aep-tab-n"><?php echo intval($cnt); ?></span></a><?php endforeach; ?>
  </div>
</div>

<div class="aep-card">
<?php if (empty($rows)): ?>
<div class="aep-empty">No appointments found.</div>
<?php else: ?>
<div style="overflow-x:auto">
<table class="aep-tbl aep-tbl-full">
  <thead><tr><th>#</th><th>Ref</th><th>Customer</th><th>Date & Time</th><th>Meeting</th><th>UTR / Payment</th><th>Status</th><th>Pay Status</th><th>Del</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r):
    $ml = ['call'=>'📞 Call','gmeet'=>'📹 Google Meet','zoom'=>'💻 Zoom'];
  ?>
  <tr id="aep-row-<?php echo $r->id; ?>">
    <td class="aep-td-id"><?php echo $r->id; ?></td>
    <td><code class="aep-ref-code"><?php echo esc_html($r->booking_ref); ?></code></td>
    <td class="aep-td-cust">
      <strong><?php echo esc_html($r->name); ?></strong><br>
      <a href="mailto:<?php echo esc_attr($r->email); ?>"><?php echo esc_html($r->email); ?></a><br>
      <span><?php echo esc_html($r->phone); ?></span>
    </td>
    <td><strong><?php echo esc_html(date('D, M j, Y', strtotime($r->appointment_date))); ?></strong><br>
        <span class="aep-time-blue"><?php echo esc_html(date('g:i A', strtotime($r->appointment_time))); ?></span></td>
    <td><?php echo esc_html($ml[$r->meeting_type]??$r->meeting_type); ?></td>
    <td>
      <?php if ($r->utr_number): ?>
        <code class="aep-utr-num <?php echo $r->utr_verified?'aep-utr-verified':'aep-utr-pending'; ?>"><?php echo esc_html($r->utr_number); ?></code>
        <div style="font-size:.72rem;margin-top:2px"><?php echo $r->utr_verified ? '✅ Verified' : '⏳ Awaiting'; ?></div>
      <?php else: ?>
        <span style="color:#cbd5e1">No UTR</span>
      <?php endif; ?>
    </td>
    <td>
      <select class="aep-sel aep-sel-<?php echo esc_attr($r->status); ?>" data-id="<?php echo $r->id; ?>" data-field="status">
        <option value="pending" <?php selected($r->status,'pending'); ?>>Pending</option>
        <option value="confirmed" <?php selected($r->status,'confirmed'); ?>>Confirmed</option>
        <option value="cancelled" <?php selected($r->status,'cancelled'); ?>>Cancelled</option>
      </select>
    </td>
    <td>
      <select class="aep-sel aep-pay-<?php echo esc_attr($r->payment_status); ?>" data-id="<?php echo $r->id; ?>" data-field="payment_status">
        <option value="pending" <?php selected($r->payment_status,'pending'); ?>>Pending</option>
        <option value="utr_submitted" <?php selected($r->payment_status,'utr_submitted'); ?>>UTR Submitted</option>
        <option value="paid" <?php selected($r->payment_status,'paid'); ?>>Paid ✓</option>
        <option value="refunded" <?php selected($r->payment_status,'refunded'); ?>>Refunded</option>
      </select>
    </td>
    <td><button class="aep-del" data-id="<?php echo $r->id; ?>">🗑</button></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
</div>
</div>
