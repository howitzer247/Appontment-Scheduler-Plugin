# Changelog

All notable changes to AppointEase Pro are documented here.

---

## [8.0.0] - 2026-04-11

### Fixed
- SMTP now uses `PHPMailer::ENCRYPTION_SMTPS` constant for reliable SSL on Plesk
- Auto-fallback: if port 465 fails, automatically tries port 587 (and vice versa)
- Mail Config page detects wrong host (email address used as hostname) and suggests fix

### Added
- Quick-fill buttons for Plesk and Gmail SMTP settings
- Live mail log auto-refreshes every 10 seconds (no FTP needed)
- DNS diagnosis panel explaining bounce reasons
- `server_type` field saved in SMTP settings

---

## [7.0.0] - 2026-04-10

### Fixed
- SMTP completely rewritten to use direct PHPMailer instance (bypasses WordPress mail)
- Auto-emails on UTR verification now work reliably

### Added
- Real-time confirmation page: polls every 4 seconds, auto-updates when payment verified
- Manual email composer (AppointEase → Send Email) with pre-filled booking data
- Built-in mail log viewer at `wp-content/uploads/appointease-mail.log`
- `[aep_confirmation]` shortcode supports `?ref=` polling and `?token=` direct access

---

## [6.0.0] - 2026-04-09

### Fixed
- `[aep_confirmation]` shortcode scoping bug — now renders inline, works in Elementor
- Sat/Sun auto-fix runs on every page load (not just activation)

### Added
- Elementor editor preview for confirmation shortcode
- Confirm page URL uses unique token per booking

---

## [5.0.0] - 2026-04-08

### Added
- Pricing tiers (session types with duration + price) — new booking step
- Admin Pricing Tiers management page with live preview
- Tier data saved with each booking (label, duration, price)

---

## [4.0.0] - 2026-04-07

### Added
- UTR submission flow (12-digit transaction ID input)
- UTR Verify admin panel (pending + verified sections)
- Auto-email on UTR verification with full booking details

---

## [3.0.0] - 2026-04-06

### Changed
- "In-Person" meeting type replaced with "Connect over a Call"
- All 7 days (including Sat/Sun) open by default

### Added
- Session ends with confirmation page showing congratulations + meeting link
- `[aep_confirmation]` shortcode

---

## [2.0.0] - 2026-04-05

### Fixed
- DB insert bug (duplicate keys in compact())
- Empty `{assets` folder from bad bash brace expansion

### Added
- Admin dashboard with stats
- Availability Manager (block specific dates)
- Search in appointments list
