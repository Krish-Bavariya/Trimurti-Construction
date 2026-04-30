# WTL Project

A web-based construction materials ordering platform with user authentication, order tracking, billing integrations, and admin order management.

## Features

- User signup/login and session-based authentication
- Product browsing and order placement flow
- Payment gateway integration (Razorpay-related handlers present)
- Email helper/config support for notifications
- Order history and order tracking pages
- Admin dashboard and admin order retrieval
- Contact form processing
- Realtime chatbot support via WebSocket service
- Distance/location utility module
- Node-based billing microservice

## Project Structure

```text
WTL Project/
|- index.html
|- login.html / signup.html
|- order.html / my_orders.html / track.html
|- admin.html / admin_dashboard.html
|- *.php (auth, order, payment, contact, helpers)
|- style.css
|- images/
|- chatbot-websocket/      # Node websocket chatbot service
|- node-billing/           # Node billing service
`- location-distance/      # Location distance utility module
```

## Tech Stack

- Frontend: HTML, CSS, JavaScript
- Backend: PHP
- Database: MySQL (via XAMPP)
- Additional services: Node.js (chatbot + billing)

## Prerequisites

- XAMPP (Apache + MySQL)
- PHP (bundled with XAMPP)
- Node.js and npm
- Git (optional, for version control)

## Local Setup (Windows + XAMPP)

1. Place project in XAMPP web root:
   - `e:\Xampp\htdocs\WTL Project`
2. Start **Apache** and **MySQL** from XAMPP Control Panel.
3. Create/import your database schema in MySQL (phpMyAdmin or CLI).
4. Update database credentials in:
   - `db.php`
5. Open the app in browser:
   - `http://localhost/WTL%20Project/`

## Payment Configuration

Payment-related files are already included:

- `payment_config.php`
- `create_payment_order.php`
- `verify_payment_and_place_order.php`
- `razorpay_webhook.php`
- `payment_gateway_status.php`
- `PAYMENT_SETUP.md`

Steps:

1. Follow instructions in `PAYMENT_SETUP.md`.
2. Add your gateway credentials in config files.
3. Keep secrets out of Git (use local-only config where possible).

## Email Configuration

Email-related files:

- `email_config.php`
- `email_helper.php`
- `EMAIL_SETUP.md`

Steps:

1. Read `EMAIL_SETUP.md`.
2. Add SMTP/email provider credentials.
3. Test flows that trigger email.

## Node Services Setup

### Chatbot WebSocket Service

```bash
cd "chatbot-websocket"
npm install
npm start
```

### Billing Service

```bash
cd "node-billing"
npm install
npm start
```

Make sure any frontend/backend URLs or ports used by these services match your local setup.

## Main Pages

- Home: `index.html`
- Login: `login.html`
- Signup: `signup.html`
- Order: `order.html`
- My Orders: `my_orders.html`
- Track Order: `track.html`
- Admin: `admin.html`, `admin_dashboard.html`
- Contact: `contact.html`

## Website Output

### Project Logo

![WTL Project Logo](images/logo.svg)


## Security Notes

- Do not commit API keys, payment secrets, or SMTP credentials.
- Keep local-only config files excluded via `.gitignore`.
- Validate and sanitize all user input on server-side endpoints.

## Troubleshooting

- **404 on pages**: confirm project path and URL encoding (`WTL%20Project`).
- **Database errors**: verify MySQL is running and `db.php` credentials are correct.
- **Payment failures**: re-check gateway keys and webhook configuration.
- **Node service errors**: confirm Node.js installed and run `npm install`.

## License

No license file is currently specified. Add a `LICENSE` file if you plan to open-source this project.

