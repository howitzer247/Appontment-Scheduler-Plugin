<?php defined( 'ABSPATH' ) || exit;
$s = aep_get();
$day_names = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
$avail_days = array_map('intval', $s['available_days'] ?? [1,2,3,4,5]);
?>
<div class="aep-admin">
<div class="aep-admin-hd">
  <h1><span class="dashicons dashicons-clock"></span> Availability Manager</h1>
</div>

<div class="aep-avail-grid">

  <!-- Working hours summary card -->
  <div class="aep-card">
    <div class="aep-card-hd">⏰ Current Schedule</div>
    <div class="aep-schedule-summary">
      <div class="aep-ss-row">
        <span>Working Hours</span>
        <strong><?php echo esc_html(date('g:i A', strtotime($s['start_time']??'09:00'))); ?> – <?php echo esc_html(date('g:i A', strtotime($s['end_time']??'17:00'))); ?></strong>
      </div>
      <div class="aep-ss-row">
        <span>Slot Duration</span>
        <strong><?php echo intval($s['slot_duration']??30); ?> minutes</strong>
      </div>
      <?php if (!empty($s['break_start']) && !empty($s['break_end'])) : ?>
      <div class="aep-ss-row">
        <span>Break Time</span>
        <strong><?php echo esc_html(date('g:i A', strtotime($s['break_start']))); ?> – <?php echo esc_html(date('g:i A', strtotime($s['break_end']))); ?></strong>
      </div>
      <?php endif; ?>
      <div class="aep-ss-row">
        <span>Working Days</span>
        <strong>
          <?php
          $wdays = array_filter($day_names, fn($i) => in_array($i, $avail_days, true), ARRAY_FILTER_USE_KEY);
          echo implode(', ', array_values($wdays)) ?: 'None';
          ?>
        </strong>
      </div>
      <div class="aep-ss-row">
        <span>Max Advance</span>
        <strong><?php echo intval($s['max_advance']??30); ?> days</strong>
      </div>
    </div>
    <a href="<?php echo admin_url('admin.php?page=aep-settings'); ?>" class="aep-btn-sm" style="margin-top:1rem;display:inline-block;">⚙️ Edit Schedule in Settings</a>
  </div>

  <!-- Active days visual -->
  <div class="aep-card">
    <div class="aep-card-hd">📆 Active Days</div>
    <div class="aep-days-visual">
      <?php for ($i = 0; $i <= 6; $i++) :
        $on = in_array($i, $avail_days);
      ?>
      <div class="aep-day-chip <?php echo $on ? 'aep-day-on' : 'aep-day-off'; ?>">
        <span><?php echo substr($day_names[$i],0,3); ?></span>
        <span class="aep-day-status"><?php echo $on ? '✓ Open' : '✕ Closed'; ?></span>
      </div>
      <?php endfor; ?>
    </div>
  </div>

</div><!-- .aep-avail-grid -->

<!-- Block/Unblock dates -->
<div class="aep-card" style="margin-top:1.5rem">
  <div class="aep-card-hd">🚫 Blocked Dates (Holidays / Days Off)</div>

  <div class="aep-block-controls">
    <div class="aep-block-form">
      <label>Block a specific date:</label>
      <div class="aep-block-row">
        <input type="date" id="aep-block-date" min="<?php echo date('Y-m-d'); ?>">
        <input type="text" id="aep-block-reason" placeholder="Reason (e.g. Holiday)" style="flex:1">
        <button class="aep-btn-primary" id="aep-block-btn">Block Date</button>
      </div>
    </div>
  </div>

  <!-- Calendar picker for blocking -->
  <div class="aep-block-cal-wrap">
    <div class="aep-block-cal-hd">
      <button class="aep-nav" id="aep-bprev">&#8592;</button>
      <span id="aep-bmonth"></span>
      <button class="aep-nav" id="aep-bnext">&#8594;</button>
    </div>
    <div class="aep-dow">
      <span>Su</span><span>Mo</span><span>Tu</span><span>We</span>
      <span>Th</span><span>Fr</span><span>Sa</span>
    </div>
    <div class="aep-block-cal" id="aep-block-cal"></div>
    <div class="aep-cal-legend">
      <span class="aep-leg aep-leg-blocked">Blocked</span>
      <span class="aep-leg aep-leg-off">Day Off</span>
      <span class="aep-leg aep-leg-open">Open</span>
    </div>
  </div>

  <!-- Blocked list -->
  <div class="aep-blocked-list" id="aep-blocked-list">
    <div class="aep-card-hd" style="margin-bottom:.75rem">Currently Blocked Dates</div>
    <?php if (empty($blocked)) : ?>
    <p class="aep-empty">No dates blocked. Your full schedule is open.</p>
    <?php else : ?>
    <table class="aep-tbl">
      <thead><tr><th>Date</th><th>Reason</th><th>Action</th></tr></thead>
      <tbody id="aep-blocked-tbody">
      <?php foreach ($blocked as $b) : ?>
      <tr id="aep-brow-<?php echo esc_attr($b->bdate); ?>">
        <td><strong><?php echo esc_html(date('l, F j, Y', strtotime($b->bdate))); ?></strong></td>
        <td><?php echo esc_html($b->reason ?: '—'); ?></td>
        <td><button class="aep-unblock" data-date="<?php echo esc_attr($b->bdate); ?>">✓ Unblock</button></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

</div>
</div>
