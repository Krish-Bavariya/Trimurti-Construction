# Order Confirmation Email Setup

Your project now sends an **Order Confirmed** email after:
- Pay-later orders (`process_order.php`)
- Online paid orders (`verify_payment_and_place_order.php`)

## Files added
- `email_config.php`
- `email_helper.php`

## Important note (XAMPP / localhost)
PHP's `mail()` needs a mail transport to be configured. On many Windows/XAMPP setups, `mail()` will return `false` or not deliver until SMTP is configured.

### Option A (recommended): Configure SMTP for PHP (XAMPP)
1. Open `xampp/php/php.ini`
2. Set SMTP settings:
   - `SMTP=smtp.gmail.com`
   - `smtp_port=587`
   - `sendmail_from=your_email@gmail.com`
3. Configure `sendmail.ini` (usually in `xampp/sendmail/sendmail.ini`) with your SMTP username/password/app-password.

### Option B: Use a real SMTP library
If you want, I can switch the email sending to SMTP using PHPMailer (more reliable than `mail()`).

## Customize email sender
Edit `email_config.php`:
- `from_email`
- `from_name`
- `reply_to`

