<?php defined('ABSPATH')||exit; $tiers=aep_tiers(); $cur=aep_get('currency','₹'); ?>
<div class="aep-admin">
<div class="aep-admin-hd">
  <h1><span class="dashicons dashicons-money-alt"></span> Pricing Tiers</h1>
  <div id="aep-tiers-saved" class="aep-saved-msg aep-hidden">✓ Tiers saved!</div>
</div>

<div class="aep-card">
  <div class="aep-card-hd">
    Session Pricing Options
    <span style="font-size:.78rem;color:#64748b;font-weight:400">These appear as selectable options before payment</span>
  </div>
  <div style="padding:1.5rem">

    <div id="aep-tiers-list">
      <?php foreach ($tiers as $i => $tier): ?>
      <div class="aep-tier-row" data-index="<?php echo $i; ?>">
        <div class="aep-tier-drag">⠿</div>
        <div class="aep-tier-fields">
          <div class="aep-tier-field">
            <label>Session Name</label>
            <input type="text" class="aep-tier-label" value="<?php echo esc_attr($tier['label']); ?>" placeholder="e.g. Quick Chat">
          </div>
          <div class="aep-tier-field aep-tier-field-sm">
            <label>Duration (min)</label>
            <input type="number" class="aep-tier-minutes" value="<?php echo intval($tier['minutes']); ?>" min="5" max="480" placeholder="30">
          </div>
          <div class="aep-tier-field aep-tier-field-sm">
            <label>Price (<?php echo esc_html($cur); ?>)</label>
            <input type="text" class="aep-tier-price" value="<?php echo esc_attr($tier['price']); ?>" placeholder="999">
          </div>
        </div>
        <button class="aep-tier-remove" title="Remove">✕</button>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="aep-tier-actions">
      <button class="aep-btn-sm" id="aep-add-tier">+ Add Tier</button>
    </div>

    <div style="margin-top:1.5rem;display:flex;align-items:center;gap:1rem">
      <button class="aep-btn-primary" id="aep-save-tiers" style="font-size:.92rem;padding:.75rem 2rem">💾 Save Pricing Tiers</button>
      <div id="aep-tiers-error" class="aep-hidden" style="color:#ef4444;font-size:.82rem"></div>
    </div>

  </div>
</div>

<!-- Preview -->
<div class="aep-card" style="margin-top:1.5rem">
  <div class="aep-card-hd">👁️ Preview — How it looks to clients</div>
  <div style="padding:1.5rem">
    <div class="aep-tier-preview-wrap" id="aep-tier-preview">
      <?php foreach ($tiers as $tier): ?>
      <div class="aep-tier-preview-btn">
        <div class="aep-tp-name"><?php echo esc_html($tier['label']); ?></div>
        <div class="aep-tp-dur"><?php echo intval($tier['minutes']); ?> minutes</div>
        <div class="aep-tp-price"><?php echo esc_html($cur); ?><?php echo esc_html($tier['price']); ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <p style="font-size:.78rem;color:#94a3b8;margin-top:1rem">Preview updates when you save. Clients select one before payment.</p>
  </div>
</div>

</div>
