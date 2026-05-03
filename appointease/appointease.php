<?php
/**
 * Plugin Name: AppointEase Pro
 * Description: Appointment booking with Plesk SMTP, real-time confirmation, manual email resend.
 * Version:     8.0.0
 * Author:      AppointEase
 */

defined('ABSPATH') || exit;

define('AEP_VERSION', '8.0.0');
define('AEP_PATH',    plugin_dir_path(__FILE__));
define('AEP_URL',     plugin_dir_url(__FILE__));
define('AEP_LOG',     WP_CONTENT_DIR . '/uploads/appointease-mail.log');

/* ============================================================
   1. ACTIVATION + TABLE CREATE
============================================================ */
register_activation_hook(__FILE__, 'aep_activate');
function aep_activate() {
    global $wpdb; $c = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aep_appointments (
        id               bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        booking_ref      varchar(20)  NOT NULL,
        name             varchar(150) NOT NULL,
        email            varchar(150) NOT NULL,
        phone            varchar(30)  NOT NULL,
        address          text         NOT NULL DEFAULT '',
        appointment_date date         NOT NULL,
        appointment_time varchar(10)  NOT NULL,
        meeting_type     varchar(20)  NOT NULL DEFAULT 'call',
        tier_label       varchar(100) NOT NULL DEFAULT '',
        tier_duration    int(11)      NOT NULL DEFAULT 30,
        tier_price       varchar(20)  NOT NULL DEFAULT '',
        notes            text         NOT NULL DEFAULT '',
        status           varchar(20)  NOT NULL DEFAULT 'pending',
        payment_status   varchar(20)  NOT NULL DEFAULT 'pending',
        utr_number       varchar(30)  NOT NULL DEFAULT '',
        utr_verified     tinyint(1)   NOT NULL DEFAULT 0,
        confirm_token    varchar(64)  NOT NULL DEFAULT '',
        created_at       datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY date_idx (appointment_date, appointment_time)
    ) $c;");

    dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aep_blocked (
        id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        bdate date NOT NULL, reason varchar(200) NOT NULL DEFAULT '',
        PRIMARY KEY (id), UNIQUE KEY bdate (bdate)
    ) $c;");

    if (!get_option('aep_settings')) update_option('aep_settings', aep_defaults());
    if (!get_option('aep_smtp'))     update_option('aep_smtp',     aep_smtp_defaults());
    if (!get_option('aep_tiers'))    update_option('aep_tiers',    aep_default_tiers());
    aep_fix_days();
}

/* upgrade / fix on every load */
add_action('plugins_loaded', function() {
    global $wpdb; $tbl = "{$wpdb->prefix}aep_appointments";
    $cols = $wpdb->get_col("SHOW COLUMNS FROM $tbl", 0);
    $add  = [];
    foreach (['utr_number varchar(30) NOT NULL DEFAULT \'\'','utr_verified tinyint(1) NOT NULL DEFAULT 0','confirm_token varchar(64) NOT NULL DEFAULT \'\'','tier_label varchar(100) NOT NULL DEFAULT \'\'','tier_duration int(11) NOT NULL DEFAULT 30','tier_price varchar(20) NOT NULL DEFAULT \'\''] as $def) {
        $col = explode(' ',$def)[0];
        if (!in_array($col,$cols)) $add[] = "ADD COLUMN $def";
    }
    if ($add) $wpdb->query("ALTER TABLE $tbl ".implode(', ',$add));
    aep_fix_days();
    if (!get_option('aep_tiers')) update_option('aep_tiers', aep_default_tiers());
    // Ensure log directory exists
    wp_mkdir_p(dirname(AEP_LOG));
});

function aep_fix_days() {
    $s = get_option('aep_settings',[]);
    if (!isset($s['available_days'])) return;
    $d = array_map('intval',(array)$s['available_days']);
    if (!in_array(0,$d)||!in_array(6,$d)) {
        $s['available_days']=[0,1,2,3,4,5,6];
        update_option('aep_settings',$s);
    }
}

/* ============================================================
   2. DEFAULTS
============================================================ */
function aep_defaults() {
    return [
        'business_name'  => get_bloginfo('name'),
        'tagline'        => 'Book a time that works for you',
        'available_days' => [0,1,2,3,4,5,6],
        'start_time'     => '09:00','end_time'=>'21:00',
        'break_start'    => '','break_end'=>'','max_advance'=>60,
        'qr_code_url'    => '','gmeet_link'=>'','zoom_link'=>'',
        'payment_note'   => 'Scan the QR code to complete payment and confirm your booking.',
        'currency'       => '₹','show_gmeet'=>'1','show_zoom'=>'1','default_meet'=>'call',
        'utr_thanks_msg' => 'Your UTR has been received. Once our team verifies your payment, your booking will be confirmed and you will receive a full confirmation email.',
        'confirm_page_id'=> '',
    ];
}
function aep_smtp_defaults() {
    return ['enabled'=>'0','host'=>'','port'=>'465','encryption'=>'ssl','username'=>'','password'=>'','from_email'=>get_option('admin_email'),'from_name'=>get_bloginfo('name'),'server_type'=>'plesk'];
}
function aep_default_tiers() {
    return [['label'=>'Quick Chat','minutes'=>15,'price'=>'499'],['label'=>'Standard','minutes'=>30,'price'=>'999'],['label'=>'Deep Dive','minutes'=>45,'price'=>'1499'],['label'=>'Full Session','minutes'=>60,'price'=>'2100'],['label'=>'Extended','minutes'=>90,'price'=>'2999']];
}
function aep_get($key=null,$default='') {
    static $c=null;
    if($c===null) $c=array_merge(aep_defaults(),(array)get_option('aep_settings',[]));
    return $key===null?$c:($c[$key]??$default);
}
function aep_smtp($key=null) {
    static $c=null;
    if($c===null) $c=array_merge(aep_smtp_defaults(),(array)get_option('aep_smtp',[]));
    return $key===null?$c:($c[$key]??'');
}
function aep_tiers() { $t=get_option('aep_tiers',null); return $t===null?aep_default_tiers():(array)$t; }
function aep_blocked() { global $wpdb; return $wpdb->get_col("SELECT bdate FROM {$wpdb->prefix}aep_blocked"); }

/* ============================================================
   3. MAILER — Direct PHPMailer (bypasses wp_mail entirely)
   This is the only reliable way for custom SMTP on cPanel
============================================================ */
function aep_log($msg) {
    $line = '['.date('Y-m-d H:i:s').'] '.$msg."\n";
    file_put_contents(AEP_LOG, $line, FILE_APPEND | LOCK_EX);
}

function aep_send_mail($to, $subject, $html_body) {
    $s = aep_smtp();

    // If SMTP disabled, fall back to wp_mail with basic headers
    if ($s['enabled'] !== '1' || empty(trim($s['host']))) {
        aep_log("SMTP disabled or no host — using wp_mail fallback to: $to");
        $headers = ['Content-Type: text/html; charset=UTF-8'];
        $result  = wp_mail($to, $subject, aep_email_wrap($html_body), $headers);
        aep_log($result ? "wp_mail OK: $to" : "wp_mail FAILED: $to");
        return $result;
    }

    // Direct PHPMailer — completely bypasses WordPress's mail system
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
        require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
        require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
    }

    $host = trim($s['host']);
    $port = (int) $s['port'];
    $enc  = strtolower(trim($s['encryption']));
    $user = trim($s['username']);
    $pass = $s['password'];

    aep_log("Attempting SMTP: host={$host} port={$port} enc={$enc} user={$user} to={$to}");

    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);

        $mail->isSMTP();
        $mail->Host        = $host;
        $mail->SMTPAuth    = true;
        $mail->Username    = $user;
        $mail->Password    = $pass;
        $mail->Port        = $port;
        $mail->SMTPAutoTLS = false; // critical — prevents TLS downgrade issues on port 465
        $mail->CharSet     = 'UTF-8';
        $mail->Encoding    = 'base64';
        $mail->Timeout     = 15;

        // Encryption
        if ($enc === 'ssl') {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($enc === 'tls') {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = '';
        }

        // SSL cert options — required for Plesk and cPanel self-signed certs
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ];

        // From
        $from_email = !empty(trim($s['from_email'])) ? trim($s['from_email']) : $user;
        $from_name  = !empty(trim($s['from_name']))  ? trim($s['from_name'])  : aep_get('business_name');
        $mail->setFrom($from_email, $from_name);
        $mail->addReplyTo($from_email, $from_name);

        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = aep_email_wrap($html_body);
        $mail->AltBody = wp_strip_all_tags(str_replace(['<br>','<br/>','</div>','</p>','</li>'], "\n", $html_body));

        $mail->send();
        aep_log("SMTP SUCCESS: {$to} | Subject: {$subject}");
        return true;

    } catch (Exception $e) {
        $err = isset($mail) ? $mail->ErrorInfo : $e->getMessage();
        aep_log("SMTP FAILED: {$to} | Error: {$err}");

        // Try alternate port as fallback (465 <-> 587)
        $alt_port = ($port === 465) ? 587 : 465;
        $alt_enc  = ($port === 465) ? 'tls' : 'ssl';
        aep_log("Trying fallback port {$alt_port}/{$alt_enc}...");

        try {
            $mail2 = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail2->isSMTP();
            $mail2->Host        = $host;
            $mail2->SMTPAuth    = true;
            $mail2->Username    = $user;
            $mail2->Password    = $pass;
            $mail2->Port        = $alt_port;
            $mail2->SMTPAutoTLS = false;
            $mail2->CharSet     = 'UTF-8';
            $mail2->Encoding    = 'base64';
            $mail2->Timeout     = 15;
            $mail2->SMTPSecure  = ($alt_enc === 'ssl') ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail2->SMTPOptions = ['ssl'=>['verify_peer'=>false,'verify_peer_name'=>false,'allow_self_signed'=>true]];
            $from_email2 = !empty(trim($s['from_email'])) ? trim($s['from_email']) : $user;
            $mail2->setFrom($from_email2, $from_name ?? aep_get('business_name'));
            $mail2->addAddress($to);
            $mail2->isHTML(true);
            $mail2->Subject = $subject;
            $mail2->Body    = aep_email_wrap($html_body);
            $mail2->AltBody = wp_strip_all_tags($html_body);
            $mail2->send();
            aep_log("SMTP FALLBACK SUCCESS on port {$alt_port}: {$to}");
            return true;
        } catch (Exception $e2) {
            $err2 = $mail2->ErrorInfo ?? $e2->getMessage();
            aep_log("SMTP FALLBACK ALSO FAILED: {$err2}");
            return false;
        }
    }
}

function aep_email_wrap($body) {
    return '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{background:#f0f2f5;font-family:Arial,Helvetica,sans-serif;padding:20px 0}
.wrap{max-width:600px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1)}
.hero{padding:36px 28px;text-align:center}
.hero h1{color:#fff;font-size:22px;margin:0 0 8px;font-weight:700}
.hero p{color:rgba(255,255,255,.85);font-size:14px;margin:0;line-height:1.5}
.body-sec{padding:28px 32px}
.row{display:flex;justify-content:space-between;align-items:flex-start;padding:11px 0;border-bottom:1px solid #f1f5f9;font-size:14px;gap:10px}
.row:last-child{border-bottom:none}
.lbl{color:#64748b;font-size:13px;white-space:nowrap}
.val{color:#0f172a;font-weight:600;text-align:right;word-break:break-all}
.meet-btn{display:table;margin:20px auto 8px;background:#10b981;color:#fff!important;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:700;font-size:15px}
.utr{display:inline-block;background:#eff6ff;color:#1d4ed8;padding:3px 10px;border-radius:5px;font-family:monospace;font-size:14px;font-weight:700;letter-spacing:.05em}
.paid{display:inline-block;background:#d1fae5;color:#065f46;padding:3px 8px;border-radius:5px;font-size:13px;font-weight:700}
.footer{background:#f8fafc;padding:16px 28px;text-align:center;font-size:12px;color:#94a3b8;border-top:1px solid #f1f5f9}
</style></head><body><div class="wrap">'.$body.'</div></body></html>';
}

function aep_build_confirm_body($row) {
    $s      = aep_get();
    $biz    = esc_html($s['business_name']);
    $date_f = esc_html(date('l, F j, Y', strtotime($row->appointment_date)));
    $time_f = esc_html(date('g:i A',     strtotime($row->appointment_time)));
    $labels = ['call'=>'Connect over a Call','gmeet'=>'Google Meet','zoom'=>'Zoom Meeting'];
    $mlabel = esc_html($labels[$row->meeting_type] ?? ucfirst($row->meeting_type));
    $cur    = esc_html($s['currency'] ?? '₹');

    $meet_link = '';
    if ($row->meeting_type === 'gmeet') $meet_link = $s['gmeet_link'] ?? '';
    if ($row->meeting_type === 'zoom')  $meet_link = $s['zoom_link']  ?? '';

    $tier_row  = !empty($row->tier_label) ? '<div class="row"><span class="lbl">📋 Session</span><span class="val">'.esc_html($row->tier_label).' ('.intval($row->tier_duration).' min)</span></div>' : '';
    $price_row = !empty($row->tier_price) ? '<div class="row"><span class="lbl">💰 Amount</span><span class="val">'.$cur.esc_html($row->tier_price).'</span></div>' : '';
    $meet_btn  = $meet_link ? '<div style="text-align:center"><a href="'.esc_url($meet_link).'" class="meet-btn">🔗 Join Your Meeting</a></div>' : '';

    return '<div class="hero" style="background:linear-gradient(135deg,#1d4ed8,#0ea5e9)">
  <h1>🎉 Booking Confirmed!</h1>
  <p>Your payment has been verified. See you at the session!</p>
</div>
<div class="body-sec">
  <div class="row"><span class="lbl">📋 Booking Ref</span><span class="val">'.esc_html($row->booking_ref).'</span></div>
  <div class="row"><span class="lbl">👤 Name</span><span class="val">'.esc_html($row->name).'</span></div>
  <div class="row"><span class="lbl">📅 Date</span><span class="val">'.$date_f.'</span></div>
  <div class="row"><span class="lbl">⏰ Time</span><span class="val">'.$time_f.'</span></div>
  <div class="row"><span class="lbl">🎥 Meeting</span><span class="val">'.$mlabel.'</span></div>
  '.$tier_row.$price_row.'
  <div class="row"><span class="lbl">💳 UTR</span><span class="val"><span class="utr">'.esc_html($row->utr_number).'</span></span></div>
  <div class="row"><span class="lbl">✅ Payment</span><span class="val"><span class="paid">Verified ✓</span></span></div>
  '.$meet_btn.'
  <p style="font-size:13px;color:#64748b;margin-top:20px;line-height:1.6">Keep this email for your records.</p>
</div>
<div class="footer">Thank you for choosing <strong>'.$biz.'</strong> · Automated email</div>';
}

/* ============================================================
   4. ADMIN MENU
============================================================ */
add_action('admin_menu', function() {
    add_menu_page('AppointEase','AppointEase','manage_options','appointease','aep_page_dashboard','dashicons-calendar-alt',25);
    add_submenu_page('appointease','Dashboard',    'Dashboard',     'manage_options','appointease',       'aep_page_dashboard');
    add_submenu_page('appointease','Appointments', 'Appointments',  'manage_options','aep-appointments',  'aep_page_appointments');
    add_submenu_page('appointease','UTR Verify',   'UTR Verify 🔔', 'manage_options','aep-utr',           'aep_page_utr');
    add_submenu_page('appointease','Send Email',   'Send Email ✉️', 'manage_options','aep-email',         'aep_page_email');
    add_submenu_page('appointease','Pricing Tiers','Pricing Tiers', 'manage_options','aep-tiers',         'aep_page_tiers');
    add_submenu_page('appointease','Availability', 'Availability',  'manage_options','aep-availability',  'aep_page_availability');
    add_submenu_page('appointease','Settings',     'Settings',      'manage_options','aep-settings',      'aep_page_settings');
    add_submenu_page('appointease','Mail Config',  'Mail Config 📧','manage_options','aep-mail',          'aep_page_mail');
});

/* ============================================================
   5. ASSETS
============================================================ */
add_action('admin_enqueue_scripts', function($hook) {
    if (strpos($hook,'appointease')===false && strpos($hook,'aep-')===false) return;
    wp_enqueue_media();
    wp_enqueue_style( 'aep-admin', AEP_URL.'assets/css/admin.css',  [], AEP_VERSION);
    wp_enqueue_script('aep-admin', AEP_URL.'assets/js/admin.js',    ['jquery'], AEP_VERSION, true);
    wp_localize_script('aep-admin','AEP_Admin',[
        'ajax_url'       => admin_url('admin-ajax.php'),
        'nonce'          => wp_create_nonce('aep_admin_nonce'),
        'blocked_dates'  => aep_blocked(),
        'available_days' => array_map('intval', aep_get('available_days',[0,1,2,3,4,5,6])),
        'currency'       => aep_get('currency','₹'),
    ]);
});
add_action('wp_enqueue_scripts', function() {
    wp_enqueue_style( 'aep-frontend', AEP_URL.'assets/css/frontend.css', [], AEP_VERSION);
    wp_enqueue_script('aep-frontend', AEP_URL.'assets/js/frontend.js',   [], AEP_VERSION, true);
});

/* ============================================================
   6. SHORTCODES
============================================================ */
foreach (['appointease','appointment_booking'] as $sc) {
    add_shortcode($sc, function() { ob_start(); include AEP_PATH.'templates/booking.php'; return ob_get_clean(); });
}

add_shortcode('aep_confirmation', 'aep_sc_confirmation');
function aep_sc_confirmation() {
    $css = '<style>
.aep-confirm-page{max-width:640px;margin:2rem auto;font-family:-apple-system,Arial,sans-serif}
.aep-cp-hero{background:linear-gradient(135deg,#059669,#10b981);border-radius:16px 16px 0 0;padding:2.5rem 2rem;text-align:center;color:#fff}
.aep-cp-check{width:64px;height:64px;background:rgba(255,255,255,.2);border-radius:50%;font-size:1.8rem;line-height:64px;text-align:center;margin:.5rem auto 1rem;font-weight:700}
.aep-cp-hero h1{font-size:1.8rem;font-weight:800;margin:0 0 .4rem}
.aep-cp-hero p{font-size:.95rem;color:rgba(255,255,255,.85);margin:0}
.aep-cp-body{background:#fff;border:1px solid #e2e8f0;border-top:none;border-radius:0 0 16px 16px;padding:1.75rem;display:flex;flex-direction:column;gap:1.25rem}
.aep-cp-card{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden}
.aep-cp-card-title{font-size:.78rem;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.07em;padding:.75rem 1rem;background:#fff;border-bottom:1px solid #e2e8f0}
.aep-cp-row{display:flex;justify-content:space-between;align-items:center;padding:.65rem 1rem;font-size:.88rem;border-bottom:1px solid #f1f5f9;gap:1rem}
.aep-cp-row:last-child{border-bottom:none}
.aep-cp-row span{color:#64748b;white-space:nowrap}
.aep-cp-row strong{color:#0f172a;font-weight:600;text-align:right;word-break:break-word}
.aep-cp-ref{font-family:monospace;color:#2563EB}
.aep-cp-amount{color:#059669;font-weight:700}
.aep-cp-utr{font-family:monospace;background:#eff6ff;color:#1d4ed8;padding:2px 8px;border-radius:4px}
.aep-cp-paid{color:#059669;font-weight:700}
.aep-cp-meet-box{background:#f0fdf4;border:2px solid #a7f3d0;border-radius:12px;padding:1.25rem;text-align:center}
.aep-cp-meet-btn{display:inline-block;background:#10b981;color:#fff!important;text-decoration:none;border-radius:8px;padding:.75rem 1.5rem;font-size:.9rem;font-weight:700;margin-bottom:.5rem}
.aep-cp-note{background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:.9rem 1rem;font-size:.83rem;color:#1e40af;line-height:1.5}
.aep-cp-print{background:#0f172a;color:#fff;border:none;border-radius:8px;padding:.75rem 1.75rem;font-size:.88rem;font-weight:700;cursor:pointer;display:block;margin:0 auto}
.aep-cp-waiting{max-width:500px;margin:3rem auto;text-align:center;font-family:-apple-system,Arial,sans-serif}
.aep-cp-waiting .aep-pulse{width:80px;height:80px;border-radius:50%;background:#eff6ff;border:3px solid #bfdbfe;display:flex;align-items:center;justify-content:center;font-size:2rem;margin:0 auto 1.5rem;animation:aep-pulse 2s ease-in-out infinite}
@keyframes aep-pulse{0%,100%{transform:scale(1);opacity:1}50%{transform:scale(1.08);opacity:.8}}
.aep-cp-waiting h2{font-size:1.3rem;font-weight:700;color:#0f172a;margin-bottom:.5rem}
.aep-cp-waiting p{font-size:.88rem;color:#64748b;line-height:1.6;margin-bottom:.5rem}
.aep-cp-status-badge{display:inline-block;background:#fef3c7;color:#92400e;padding:.4rem 1rem;border-radius:100px;font-size:.8rem;font-weight:700;margin-top:.75rem}
@media print{.aep-cp-print{display:none}}
</style>';

    $is_editor = (defined('ELEMENTOR_VERSION') && isset(\Elementor\Plugin::$instance->editor) && \Elementor\Plugin::$instance->editor->is_edit_mode())
                 || isset($_GET['elementor-preview']) || (isset($_GET['preview']) && is_admin());

    $token = sanitize_text_field($_GET['token'] ?? '');
    $ref   = sanitize_text_field($_GET['ref']   ?? '');

    // Editor preview
    if ($is_editor && !$token) {
        return $css.'<div class="aep-cp-waiting"><div class="aep-pulse">📋</div><h2>Confirmation Page</h2><p>This page shows the booking confirmation after payment is verified by admin.<br>Clients reach it via their unique link.</p></div>';
    }

    // Token-based: direct confirmed booking
    if ($token) {
        global $wpdb;
        $b = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}aep_appointments WHERE confirm_token=%s AND utr_verified=1",$token));
        if (!$b) return $css.'<div class="aep-cp-waiting"><div class="aep-pulse">❌</div><h2>Invalid Link</h2><p>This link is invalid or expired. Please check your email.</p></div>';
        return $css.aep_render_confirm_page($b);
    }

    // Ref-based polling page: show "waiting for verification" with JS polling
    if ($ref) {
        global $wpdb;
        $b = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}aep_appointments WHERE booking_ref=%s",$ref));
        if (!$b) return $css.'<div class="aep-cp-waiting"><div class="aep-pulse">❌</div><h2>Booking Not Found</h2><p>No booking found for ref <strong>'.esc_html($ref).'</strong>.</p></div>';

        if ($b->utr_verified) {
            // Already verified — show full page
            return $css.aep_render_confirm_page($b);
        }

        // Not yet verified — show polling page
        $poll_nonce = wp_create_nonce('aep_poll_nonce');
        ob_start(); ?>
        <?php echo $css; ?>
        <div class="aep-cp-waiting" id="aep-waiting-wrap">
          <div class="aep-pulse" id="aep-waiting-icon">⏳</div>
          <h2>Payment Verification in Progress</h2>
          <p>Your booking <strong><?php echo esc_html($ref); ?></strong> is confirmed and payment is being verified by our team.</p>
          <p>This page will <strong>automatically update</strong> once your payment is verified. No need to refresh!</p>
          <span class="aep-cp-status-badge" id="aep-poll-status">🔄 Checking status...</span>
        </div>
        <div id="aep-confirmed-wrap" style="display:none">
          <!-- filled by JS -->
        </div>
        <script>
        (function(){
          var ref='<?php echo esc_js($ref); ?>';
          var nonce='<?php echo esc_js($poll_nonce); ?>';
          var ajax='<?php echo esc_js(admin_url('admin-ajax.php')); ?>';
          var attempts=0;
          var badge=document.getElementById('aep-poll-status');
          function check(){
            attempts++;
            if(attempts>120){badge.textContent='⏰ Still waiting... You\'ll receive an email when verified.';return;}
            var fd=new FormData();
            fd.append('action','aep_poll_status');fd.append('nonce',nonce);fd.append('ref',ref);
            fetch(ajax,{method:'POST',body:fd,credentials:'same-origin'})
              .then(function(r){return r.json();})
              .then(function(res){
                if(res.success&&res.data&&res.data.verified){
                  document.getElementById('aep-waiting-wrap').style.display='none';
                  document.getElementById('aep-confirmed-wrap').style.display='block';
                  document.getElementById('aep-confirmed-wrap').innerHTML=res.data.html;
                }else{
                  badge.textContent='🔄 Checking... ('+attempts+' checks)';
                  setTimeout(check,4000);
                }
              })
              .catch(function(){setTimeout(check,6000);});
          }
          setTimeout(check,3000);
        })();
        </script>
        <?php
        return ob_get_clean();
    }

    // No token or ref
    return $css.'<div class="aep-cp-waiting"><div class="aep-pulse">📋</div><h2>Booking Confirmation</h2><p>This page is accessible via your personal confirmation link sent after payment verification.</p></div>';
}

function aep_render_confirm_page($b) {
    $s      = aep_get();
    $date_f = date('l, F j, Y', strtotime($b->appointment_date));
    $time_f = date('g:i A',     strtotime($b->appointment_time));
    $labels = ['call'=>'Connect over a Call','gmeet'=>'Google Meet','zoom'=>'Zoom Meeting'];
    $mlabel = $labels[$b->meeting_type] ?? ucfirst($b->meeting_type);
    $cur    = $s['currency'] ?? '₹';
    $meet_link = ($b->meeting_type==='gmeet') ? ($s['gmeet_link']??'') : (($b->meeting_type==='zoom') ? ($s['zoom_link']??'') : '');

    ob_start(); ?>
    <div class="aep-confirm-page">
      <div class="aep-cp-hero">
        <div style="font-size:2.5rem;margin-bottom:.5rem">🎉</div>
        <div class="aep-cp-check">✓</div>
        <h1>Congratulations!</h1>
        <p>Your payment is verified and your booking is <strong>confirmed</strong>.</p>
      </div>
      <div class="aep-cp-body">
        <div class="aep-cp-card">
          <div class="aep-cp-card-title">📋 Booking Details</div>
          <div class="aep-cp-row"><span>Booking ID</span><strong class="aep-cp-ref"><?php echo esc_html($b->booking_ref); ?></strong></div>
          <div class="aep-cp-row"><span>Name</span><strong><?php echo esc_html($b->name); ?></strong></div>
          <div class="aep-cp-row"><span>Email</span><strong><?php echo esc_html($b->email); ?></strong></div>
          <div class="aep-cp-row"><span>Phone</span><strong><?php echo esc_html($b->phone); ?></strong></div>
          <div class="aep-cp-row"><span>📅 Date</span><strong><?php echo esc_html($date_f); ?></strong></div>
          <div class="aep-cp-row"><span>⏰ Time</span><strong style="color:#2563EB"><?php echo esc_html($time_f); ?></strong></div>
          <div class="aep-cp-row"><span>🎥 Meeting</span><strong><?php echo esc_html($mlabel); ?></strong></div>
          <?php if(!empty($b->tier_label)): ?><div class="aep-cp-row"><span>📋 Session</span><strong><?php echo esc_html($b->tier_label); ?> (<?php echo intval($b->tier_duration); ?> min)</strong></div><?php endif; ?>
        </div>

        <?php if($meet_link): ?>
        <div class="aep-cp-meet-box">
          <div style="font-size:.88rem;font-weight:700;color:#065f46;margin-bottom:.85rem"><?php echo $b->meeting_type==='zoom'?'💻':'📹'; ?> Your Meeting Link</div>
          <a href="<?php echo esc_url($meet_link); ?>" class="aep-cp-meet-btn" target="_blank"><?php echo $b->meeting_type==='zoom'?'Join Zoom Meeting':'Join Google Meet'; ?> ↗</a>
          <div style="font-size:.73rem;color:#94a3b8;margin-top:.4rem;word-break:break-all"><?php echo esc_html($meet_link); ?></div>
        </div>
        <?php endif; ?>

        <div class="aep-cp-card">
          <div class="aep-cp-card-title">💳 Payment Receipt</div>
          <?php if(!empty($b->tier_price)): ?><div class="aep-cp-row"><span>Amount Paid</span><strong class="aep-cp-amount"><?php echo esc_html($cur.$b->tier_price); ?></strong></div><?php endif; ?>
          <div class="aep-cp-row"><span>UTR Number</span><strong class="aep-cp-utr"><?php echo esc_html($b->utr_number); ?></strong></div>
          <div class="aep-cp-row"><span>Status</span><strong class="aep-cp-paid">✅ Verified &amp; Paid</strong></div>
          <div class="aep-cp-row"><span>Booked On</span><strong><?php echo esc_html(date('M j, Y g:i A',strtotime($b->created_at))); ?></strong></div>
        </div>

        <div class="aep-cp-note">📧 A confirmation email has been sent to <strong><?php echo esc_html($b->email); ?></strong></div>
        <button class="aep-cp-print" onclick="window.print()">🖨️ Print / Save as PDF</button>
      </div>
    </div>
    <?php
    return ob_get_clean();
}

/* ============================================================
   7. AJAX — POLL STATUS (frontend checks if payment verified)
============================================================ */
add_action('wp_ajax_aep_poll_status',        'aep_ajax_poll');
add_action('wp_ajax_nopriv_aep_poll_status', 'aep_ajax_poll');
function aep_ajax_poll() {
    check_ajax_referer('aep_poll_nonce','nonce');
    $ref = sanitize_text_field($_POST['ref'] ?? '');
    if (!$ref) wp_send_json_error('No ref');

    global $wpdb;
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}aep_appointments WHERE booking_ref=%s",$ref));
    if (!$row) wp_send_json_success(['verified'=>false]);

    if ($row->utr_verified) {
        $html = aep_render_confirm_page($row);
        wp_send_json_success(['verified'=>true,'html'=>$html]);
    }
    wp_send_json_success(['verified'=>false,'status'=>$row->payment_status]);
}

/* ============================================================
   8. AJAX — FRONTEND: get slots, submit booking, submit UTR
============================================================ */
add_action('wp_ajax_aep_get_slots',        'aep_ajax_slots');
add_action('wp_ajax_nopriv_aep_get_slots', 'aep_ajax_slots');
function aep_ajax_slots() {
    check_ajax_referer('aep_nonce','nonce');
    $date=sanitize_text_field($_POST['date']??'');
    if(!$date||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) wp_send_json_error('Invalid date');
    if(in_array($date,aep_blocked(),true)) wp_send_json_success([]);

    global $wpdb;
    $start=aep_get('start_time','09:00'); $end=aep_get('end_time','21:00');
    $bs=aep_get('break_start',''); $be=aep_get('break_end','');
    $booked=$wpdb->get_col($wpdb->prepare("SELECT appointment_time FROM {$wpdb->prefix}aep_appointments WHERE appointment_date=%s AND status!='cancelled'",$date));
    $slots=[];$cur=strtotime("$date $start");$end_t=strtotime("$date $end");
    $bs_t=$bs?strtotime("$date $bs"):0;$be_t=$be?strtotime("$date $be"):0;
    while(($cur+30*60)<=$end_t){
        $t=date('H:i',$cur);
        $slots[]=['time'=>$t,'label'=>date('g:i A',$cur),'available'=>!($bs_t&&$be_t&&$cur>=$bs_t&&$cur<$be_t)&&!in_array($t,$booked,true)];
        $cur+=30*60;
    }
    wp_send_json_success($slots);
}

add_action('wp_ajax_aep_submit',        'aep_ajax_submit');
add_action('wp_ajax_nopriv_aep_submit', 'aep_ajax_submit');
function aep_ajax_submit() {
    check_ajax_referer('aep_nonce','nonce');
    $name=sanitize_text_field($_POST['name']??''); $email=sanitize_email($_POST['email']??'');
    $phone=sanitize_text_field($_POST['phone']??''); $address=sanitize_textarea_field($_POST['address']??'');
    $date=sanitize_text_field($_POST['date']??''); $time=sanitize_text_field($_POST['time']??'');
    $meet=sanitize_text_field($_POST['meeting_type']??'call'); $notes=sanitize_textarea_field($_POST['notes']??'');
    $tier_label=sanitize_text_field($_POST['tier_label']??''); $tier_min=intval($_POST['tier_minutes']??30);
    $tier_price=sanitize_text_field($_POST['tier_price']??'');

    $errs=[];
    if(!$name) $errs[]='Full name required.'; if(!$email) $errs[]='Email required.';
    if($email&&!is_email($email)) $errs[]='Invalid email.'; if(!$phone) $errs[]='Phone required.';
    if(!$date||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) $errs[]='Select a valid date.';
    if(!$time) $errs[]='Select a time slot.'; if(!$tier_label) $errs[]='Select a session type.';
    if($errs) wp_send_json_error(implode(' ',$errs));

    global $wpdb; $tbl="{$wpdb->prefix}aep_appointments";
    if((int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $tbl WHERE appointment_date=%s AND appointment_time=%s AND status!='cancelled'",$date,$time)))
        wp_send_json_error('Slot just taken — pick another.');

    $ref='AE-'.strtoupper(substr(md5(uniqid('',true)),0,8));
    $ok=$wpdb->insert($tbl,['booking_ref'=>$ref,'name'=>$name,'email'=>$email,'phone'=>$phone,'address'=>$address,'appointment_date'=>$date,'appointment_time'=>$time,'meeting_type'=>$meet,'tier_label'=>$tier_label,'tier_duration'=>$tier_min,'tier_price'=>$tier_price,'notes'=>$notes,'status'=>'pending','payment_status'=>'pending','utr_number'=>'','utr_verified'=>0,'confirm_token'=>''],['%s','%s','%s','%s','%s','%s','%s','%s','%s','%d','%s','%s','%s','%s','%s','%d','%s']);
    if($ok===false) wp_send_json_error('Database error: '.$wpdb->last_error);

    $labels=['call'=>'Connect over a Call','gmeet'=>'Google Meet','zoom'=>'Zoom Meeting']; $s=aep_get();
    wp_send_json_success(['ref'=>$ref,'name'=>$name,'date'=>date('l, F j, Y',strtotime($date)),'time'=>date('g:i A',strtotime($time)),'meeting_type'=>$meet,'meeting_label'=>$labels[$meet]??ucfirst($meet),'tier_label'=>$tier_label,'tier_minutes'=>$tier_min,'tier_price'=>$tier_price,'qr_code_url'=>$s['qr_code_url']??'','payment_note'=>$s['payment_note']??'','currency'=>$s['currency']??'₹','utr_note'=>$s['utr_thanks_msg']??'','confirm_page_id'=>$s['confirm_page_id']??'']);
}

add_action('wp_ajax_aep_submit_utr',        'aep_ajax_utr');
add_action('wp_ajax_nopriv_aep_submit_utr', 'aep_ajax_utr');
function aep_ajax_utr() {
    check_ajax_referer('aep_nonce','nonce');
    $ref=sanitize_text_field($_POST['ref']??''); $utr=preg_replace('/\D/','',sanitize_text_field($_POST['utr']??''));
    if(!$ref) wp_send_json_error('Invalid ref.'); if(!preg_match('/^\d{12}$/',$utr)) wp_send_json_error('UTR must be 12 digits.');

    global $wpdb; $tbl="{$wpdb->prefix}aep_appointments";
    $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM $tbl WHERE booking_ref=%s",$ref));
    if(!$row) wp_send_json_error('Booking not found.');
    if($wpdb->get_var($wpdb->prepare("SELECT id FROM $tbl WHERE utr_number=%s AND id!=%d",$utr,$row->id))) wp_send_json_error('UTR already used by another booking.');
    $wpdb->update($tbl,['utr_number'=>$utr,'payment_status'=>'utr_submitted'],['id'=>$row->id],['%s','%s'],['%d']);

    // Admin alert
    $body='<div class="hero" style="background:linear-gradient(135deg,#d97706,#f59e0b)"><h1>⚡ UTR Submitted</h1><p>Please verify in UTR Verify panel.</p></div>
<div class="body-sec">
  <div class="row"><span class="lbl">Ref</span><span class="val">'.esc_html($ref).'</span></div>
  <div class="row"><span class="lbl">Name</span><span class="val">'.esc_html($row->name).'</span></div>
  <div class="row"><span class="lbl">Email</span><span class="val">'.esc_html($row->email).'</span></div>
  <div class="row"><span class="lbl">Date</span><span class="val">'.esc_html(date('D, M j, Y',strtotime($row->appointment_date))).'</span></div>
  <div class="row"><span class="lbl">Time</span><span class="val">'.esc_html(date('g:i A',strtotime($row->appointment_time))).'</span></div>
  <div class="row"><span class="lbl">UTR</span><span class="val"><span class="utr">'.esc_html($utr).'</span></span></div>
</div>
<div class="footer">Go to AppointEase → UTR Verify to confirm.</div>';
    aep_send_mail(get_option('admin_email'),'⚡ UTR Submitted – '.$ref.' | '.aep_get('business_name'),$body);

    // Build confirm page URL with ref (for polling)
    $confirm_page_id=intval(aep_get('confirm_page_id',''));
    $poll_url=$confirm_page_id?add_query_arg('ref',$ref,get_permalink($confirm_page_id)):'';

    wp_send_json_success(['utr_note'=>aep_get('utr_thanks_msg',''),'ref'=>$ref,'poll_url'=>$poll_url]);
}

/* ============================================================
   9. AJAX — ADMIN: VERIFY UTR (auto-sends email)
============================================================ */
add_action('wp_ajax_aep_verify_utr', function() {
    check_ajax_referer('aep_admin_nonce','nonce');
    if(!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

    global $wpdb; $tbl="{$wpdb->prefix}aep_appointments";
    $id=intval($_POST['id']??0);
    $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM $tbl WHERE id=%d",$id));
    if(!$row) wp_send_json_error('Booking not found.');

    $token=bin2hex(random_bytes(24));
    $wpdb->update($tbl,['utr_verified'=>1,'payment_status'=>'paid','status'=>'confirmed','confirm_token'=>$token],['id'=>$id],['%d','%s','%s','%s'],['%d']);
    $row->utr_verified=1; $row->confirm_token=$token;

    // Build confirm URL
    $confirm_page_id=intval(aep_get('confirm_page_id',''));
    $confirm_url=$confirm_page_id?add_query_arg('token',$token,get_permalink($confirm_page_id)):'';

    // AUTO-SEND confirmation email
    $body  = aep_build_confirm_body($row);
    $subj  = '✅ Booking Confirmed – '.$row->booking_ref.' | '.aep_get('business_name');
    $sent  = aep_send_mail($row->email, $subj, $body);

    $msg = $sent
        ? '✅ Verified! Email sent to '.$row->email
        : '✅ Verified! Email FAILED — check Mail Config → Send Test Email for diagnosis.';

    wp_send_json_success(['msg'=>$msg,'email_sent'=>$sent,'confirm_url'=>$confirm_url,'token'=>$token]);
});

/* ============================================================
   10. AJAX — ADMIN: MANUAL EMAIL SEND
============================================================ */
add_action('wp_ajax_aep_send_manual_email', function() {
    check_ajax_referer('aep_admin_nonce','nonce');
    if(!current_user_can('manage_options')) wp_send_json_error('Unauthorized');

    $to      = sanitize_email($_POST['to'] ?? '');
    $subject = sanitize_text_field($_POST['subject'] ?? '');
    $body    = wp_kses_post($_POST['body'] ?? '');

    if (!$to || !$subject || !$body) wp_send_json_error('All fields required.');

    $sent = aep_send_mail($to, $subject, '<div class="body-sec">'.$body.'</div>');
    wp_send_json(['success'=>$sent,'sent'=>$sent,'msg'=>$sent?'✅ Email sent to '.$to:'❌ Failed — check Mail Config']);
});

/* ============================================================
   11. AJAX — ADMIN: TEST EMAIL
============================================================ */
add_action('wp_ajax_aep_test_mail', function() {
    check_ajax_referer('aep_admin_nonce','nonce');
    if(!current_user_can('manage_options')) wp_send_json_error();
    $to=sanitize_email($_POST['to']??get_option('admin_email'));
    $s=aep_smtp();
    $body='<div class="hero" style="background:linear-gradient(135deg,#059669,#10b981)"><h1>✅ Test Email</h1><p>AppointEase SMTP is working!</p></div>
<div class="body-sec">
  <p style="text-align:center;color:#475569;font-size:14px;line-height:1.7;margin-bottom:16px">If you received this, your mail settings are working correctly.</p>
  <div class="row"><span class="lbl">Host</span><span class="val">'.esc_html($s['host']).'</span></div>
  <div class="row"><span class="lbl">Port</span><span class="val">'.esc_html($s['port']).'</span></div>
  <div class="row"><span class="lbl">Encryption</span><span class="val">'.esc_html(strtoupper($s['encryption'])).'</span></div>
  <div class="row"><span class="lbl">From</span><span class="val">'.esc_html($s['from_email']).'</span></div>
</div>
<div class="footer">AppointEase Pro v'.AEP_VERSION.'</div>';
    $sent=aep_send_mail($to,'✅ Test Email from '.aep_get('business_name'),$body);
    // Read last log lines for feedback
    $log_lines='';
    if(file_exists(AEP_LOG)){
        $lines=array_slice(file(AEP_LOG),'-10');
        $log_lines=implode('',$lines);
    }
    wp_send_json(['success'=>$sent,'sent'=>$sent,'msg'=>$sent?'✅ Email sent! Check your inbox.':'❌ Failed — see log below','log'=>$log_lines]);
});

/* ============================================================
   12. AJAX — ADMIN: GET LOG
============================================================ */
add_action('wp_ajax_aep_get_log', function() {
    check_ajax_referer('aep_admin_nonce','nonce');
    if(!current_user_can('manage_options')) wp_send_json_error();
    if(!file_exists(AEP_LOG)){wp_send_json_success(['log'=>'No log yet. Send a test email to generate entries.']);return;}
    $lines=file(AEP_LOG); $last=array_slice($lines,-50);
    wp_send_json_success(['log'=>implode('',$last)]);
});

add_action('wp_ajax_aep_clear_log', function() {
    check_ajax_referer('aep_admin_nonce','nonce');
    if(!current_user_can('manage_options')) wp_send_json_error();
    file_put_contents(AEP_LOG,'');
    wp_send_json_success();
});

/* ============================================================
   13. ADMIN AJAX — status, delete, tiers, block
============================================================ */
add_action('wp_ajax_aep_update_status', function(){
    check_ajax_referer('aep_admin_nonce','nonce'); if(!current_user_can('manage_options')) wp_send_json_error();
    global $wpdb; $id=intval($_POST['id']??0); $field=sanitize_key($_POST['field']??''); $value=sanitize_text_field($_POST['value']??'');
    $allowed=['status'=>['pending','confirmed','cancelled'],'payment_status'=>['pending','utr_submitted','paid','refunded']];
    if(!isset($allowed[$field])||!in_array($value,$allowed[$field],true)) wp_send_json_error();
    $wpdb->update("{$wpdb->prefix}aep_appointments",[$field=>$value],['id'=>$id],['%s'],['%d']); wp_send_json_success();
});
add_action('wp_ajax_aep_delete_booking', function(){
    check_ajax_referer('aep_admin_nonce','nonce'); if(!current_user_can('manage_options')) wp_send_json_error();
    global $wpdb; $wpdb->delete("{$wpdb->prefix}aep_appointments",['id'=>intval($_POST['id']??0)],['%d']); wp_send_json_success();
});
add_action('wp_ajax_aep_save_tiers', function(){
    check_ajax_referer('aep_admin_nonce','nonce'); if(!current_user_can('manage_options')) wp_send_json_error();
    $raw=$_POST['tiers']??[]; $tiers=[];
    foreach($raw as $t){$l=sanitize_text_field($t['label']??'');$m=intval($t['minutes']??30);$p=sanitize_text_field($t['price']??'');if($l&&$m>0)$tiers[]=['label'=>$l,'minutes'=>$m,'price'=>$p];}
    if(empty($tiers)) wp_send_json_error('At least one tier required.');
    update_option('aep_tiers',$tiers); wp_send_json_success(['count'=>count($tiers)]);
});
add_action('wp_ajax_aep_block_date', function(){
    check_ajax_referer('aep_admin_nonce','nonce'); if(!current_user_can('manage_options')) wp_send_json_error();
    global $wpdb; $date=sanitize_text_field($_POST['date']??''); $reason=sanitize_text_field($_POST['reason']??'');
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) wp_send_json_error();
    $wpdb->replace("{$wpdb->prefix}aep_blocked",['bdate'=>$date,'reason'=>$reason],['%s','%s']); wp_send_json_success();
});
add_action('wp_ajax_aep_unblock_date', function(){
    check_ajax_referer('aep_admin_nonce','nonce'); if(!current_user_can('manage_options')) wp_send_json_error();
    global $wpdb; $wpdb->delete("{$wpdb->prefix}aep_blocked",['bdate'=>sanitize_text_field($_POST['date']??'')],['%s']); wp_send_json_success();
});

/* ============================================================
   14. SAVE SETTINGS + SMTP
============================================================ */
add_action('admin_post_aep_save_settings', function(){
    check_admin_referer('aep_settings_nonce'); if(!current_user_can('manage_options')) wp_die();
    update_option('aep_settings',['business_name'=>sanitize_text_field($_POST['business_name']??''),'tagline'=>sanitize_text_field($_POST['tagline']??''),'available_days'=>array_map('intval',(array)($_POST['available_days']??[])),'start_time'=>sanitize_text_field($_POST['start_time']??'09:00'),'end_time'=>sanitize_text_field($_POST['end_time']??'21:00'),'break_start'=>sanitize_text_field($_POST['break_start']??''),'break_end'=>sanitize_text_field($_POST['break_end']??''),'max_advance'=>intval($_POST['max_advance']??60),'qr_code_url'=>esc_url_raw($_POST['qr_code_url']??''),'gmeet_link'=>esc_url_raw($_POST['gmeet_link']??''),'zoom_link'=>esc_url_raw($_POST['zoom_link']??''),'payment_note'=>sanitize_textarea_field($_POST['payment_note']??''),'currency'=>sanitize_text_field($_POST['currency']??'₹'),'show_gmeet'=>isset($_POST['show_gmeet'])?'1':'0','show_zoom'=>isset($_POST['show_zoom'])?'1':'0','default_meet'=>sanitize_text_field($_POST['default_meet']??'call'),'utr_thanks_msg'=>sanitize_textarea_field($_POST['utr_thanks_msg']??''),'confirm_page_id'=>intval($_POST['confirm_page_id']??0)]);
    wp_redirect(admin_url('admin.php?page=aep-settings&saved=1')); exit;
});
add_action('admin_post_aep_save_smtp', function(){
    check_admin_referer('aep_smtp_nonce'); if(!current_user_can('manage_options')) wp_die();
    $pass=$_POST['password']??''; if(empty($pass)) $pass=aep_smtp('password');
    update_option('aep_smtp',['enabled'=>isset($_POST['enabled'])?'1':'0','host'=>sanitize_text_field($_POST['host']??''),'port'=>intval($_POST['port']??465),'encryption'=>sanitize_key($_POST['encryption']??'ssl'),'username'=>sanitize_text_field($_POST['username']??''),'password'=>$pass,'from_email'=>sanitize_email($_POST['from_email']??''),'from_name'=>sanitize_text_field($_POST['from_name']??''),'server_type'=>sanitize_text_field($_POST['server_type']??'plesk')]);
    aep_log("SMTP settings saved. Host: ".sanitize_text_field($_POST['host']??'')." Port: ".intval($_POST['port']??465)." Enc: ".sanitize_key($_POST['encryption']??'ssl'));
    wp_redirect(admin_url('admin.php?page=aep-mail&saved=1')); exit;
});

/* ============================================================
   15. ADMIN PAGE FUNCTIONS
============================================================ */
function aep_page_dashboard(){
    global $wpdb; $tbl="{$wpdb->prefix}aep_appointments";
    $stats=['total'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $tbl"),'pending'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $tbl WHERE status='pending'"),'confirmed'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $tbl WHERE status='confirmed'"),'paid'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $tbl WHERE payment_status='paid'"),'utr_pending'=>(int)$wpdb->get_var("SELECT COUNT(*) FROM $tbl WHERE payment_status='utr_submitted' AND utr_verified=0")];
    $recent=$wpdb->get_results("SELECT * FROM $tbl ORDER BY created_at DESC LIMIT 5");
    include AEP_PATH.'templates/admin-dashboard.php';
}
function aep_page_appointments(){
    global $wpdb; $tbl="{$wpdb->prefix}aep_appointments";
    $filter=sanitize_key($_GET['filter']??'all'); $search=sanitize_text_field($_GET['s']??'');
    $where='WHERE 1=1';
    if($filter!=='all') $where.=$wpdb->prepare(' AND status=%s',$filter);
    if($search){$like='%'.$wpdb->esc_like($search).'%';$where.=$wpdb->prepare(' AND (name LIKE %s OR email LIKE %s OR booking_ref LIKE %s)',$like,$like,$like);}
    $rows=$wpdb->get_results("SELECT * FROM $tbl $where ORDER BY appointment_date DESC, appointment_time ASC");
    $counts=[]; foreach($wpdb->get_results("SELECT status, COUNT(*) c FROM $tbl GROUP BY status") as $r) $counts[$r->status]=$r->c;
    include AEP_PATH.'templates/admin-appointments.php';
}
function aep_page_utr(){ global $wpdb; $rows=$wpdb->get_results("SELECT * FROM {$wpdb->prefix}aep_appointments WHERE utr_number!='' ORDER BY utr_verified ASC, created_at DESC"); include AEP_PATH.'templates/admin-utr.php'; }
function aep_page_email(){ global $wpdb; $bookings=$wpdb->get_results("SELECT id,booking_ref,name,email,appointment_date,appointment_time FROM {$wpdb->prefix}aep_appointments ORDER BY created_at DESC LIMIT 100"); include AEP_PATH.'templates/admin-email.php'; }
function aep_page_tiers(){ include AEP_PATH.'templates/admin-tiers.php'; }
function aep_page_availability(){ global $wpdb; $blocked=$wpdb->get_results("SELECT * FROM {$wpdb->prefix}aep_blocked ORDER BY bdate ASC"); include AEP_PATH.'templates/admin-availability.php'; }
function aep_page_settings(){ include AEP_PATH.'templates/admin-settings.php'; }
function aep_page_mail(){ include AEP_PATH.'templates/admin-mail.php'; }
