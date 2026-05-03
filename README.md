# AppointEase Pro — WordPress Appointment Booking Plugin

> Smart appointment booking for WordPress with calendar, pricing tiers, QR payment, UTR verification, real-time confirmation, and direct Plesk/cPanel SMTP mailer.

![Version](https://img.shields.io/badge/version-8.0.0-blue)
![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-blue)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple)
![License](https://img.shields.io/badge/license-GPL--2.0-green)

---

## ✨ Features

- 📅 **Calendar booking** — all 7 days available including weekends
- 💰 **Pricing tiers** — customizable session types (15 min / 30 min / 60 min etc.) with prices
- 📲 **QR code payment** — upload your UPI/payment QR code
- 🔐 **UTR verification** — clients enter 12-digit UTR after payment
- ✅ **Admin verification panel** — verify UTR and auto-send confirmation email in one click
- 📧 **Direct SMTP mailer** — bypasses WordPress mail, works reliably with Plesk and cPanel
- 📋 **Live mail log** — built-in log viewer, no FTP needed
- 🎥 **Google Meet + Zoom** — meeting links sent in confirmation email
- 📞 **Connect over a Call** — phone session type
- 🎊 **Real-time confirmation page** — polls automatically, shows Congratulations when payment verified
- ✉️ **Manual email composer** — prefilled resend for any booking
- 📆 **Availability manager** — block specific dates/holidays
- 🔒 **[aep_confirmation] shortcode** — works in Elementor and page builders

---

## 🚀 Installation

1. Download the latest release ZIP from [Releases](../../releases)
2. In WordPress admin → **Plugins → Add New → Upload Plugin**
3. Upload the ZIP → **Activate**
4. Go to **AppointEase → Mail Config** and configure SMTP
5. Go to **AppointEase → Pricing Tiers** and set your session prices
6. Go to **AppointEase → Settings** and upload your QR code
7. Add `[appointease]` shortcode to any page

---

## 📋 Shortcodes

| Shortcode | Description |
|-----------|-------------|
| `[appointease]` | Full booking widget |
| `[appointment_booking]` | Alias for booking widget |
| `[aep_confirmation]` | Confirmation page (add to a dedicated page) |

---

## ⚙️ SMTP Configuration

### Plesk Hosting (e.g. themindstars.com)
```
Host:       mail.yourdomain.com
Port:       465
Encryption: SSL
Username:   hello@yourdomain.com
Password:   your Plesk email password
```

### Gmail
```
Host:       smtp.gmail.com
Port:       587
Encryption: TLS
Username:   your@gmail.com
Password:   16-character App Password (NOT your Google password)
```

> ⚠️ For Gmail: Enable 2-Step Verification → Google Account → Security → App Passwords → create one for "Mail"

---

## 📁 Plugin Structure

```
appointease/
├── appointease.php              # Main plugin file
├── assets/
│   ├── css/
│   │   ├── frontend.css         # Booking widget styles
│   │   └── admin.css            # Admin panel styles
│   └── js/
│       ├── frontend.js          # Calendar, booking, payment flow
│       └── admin.js             # UTR verify, tiers, availability
└── templates/
    ├── booking.php              # Frontend booking widget
    ├── admin-dashboard.php      # Stats overview
    ├── admin-appointments.php   # All bookings list
    ├── admin-utr.php            # UTR verification panel
    ├── admin-email.php          # Manual email composer
    ├── admin-tiers.php          # Pricing tiers manager
    ├── admin-availability.php   # Block dates / availability
    ├── admin-settings.php       # Plugin settings
    └── admin-mail.php           # SMTP configuration + log viewer
```

---

## 🔄 Booking Flow

```
1. Client selects date + time + meeting type
2. Fills in name, email, phone, address
3. Selects pricing tier (session duration + price)
4. Scans QR code and pays
5. Enters 12-digit UTR number
6. "Thank You" screen shown — tracking link provided
7. Admin verifies UTR in UTR Verify panel
8. Auto-email sent to client with booking details + meeting link
9. Client's tracking page auto-updates to show Congratulations
```

---

## 📧 Auto-Email Triggers

| Event | Who receives | Content |
|-------|-------------|---------|
| Client submits UTR | Admin | Booking details + UTR for verification |
| Admin clicks Verify | Client | Full confirmation with date/time/meeting link/UTR/receipt |

---

## 🗓️ Version History

| Version | Changes |
|---------|---------|
| 8.0.0 | Plesk SMTP fix, port fallback, live log viewer, DNS diagnosis |
| 7.0.0 | Direct PHPMailer bypass, real-time polling confirmation, manual email |
| 6.0.0 | [aep_confirmation] shortcode fixed, Elementor editor preview |
| 5.0.0 | Pricing tiers with duration/price selection |
| 4.0.0 | UTR submission + verification flow, admin UTR panel |

---

## 🛠️ Requirements

- WordPress 5.8+
- PHP 7.4+
- MySQL 5.7+
- SMTP email account (Plesk, cPanel, or Gmail)

---

## 📄 License

GPL v2 or later — see [LICENSE](LICENSE)
