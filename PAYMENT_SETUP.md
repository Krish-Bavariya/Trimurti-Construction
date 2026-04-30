# Payment Gateway Setup (Razorpay)

## What was added
- `payment_config.php` for Razorpay/API configuration.
- `create_payment_order.php` to create Razorpay order IDs securely on server.
- `verify_payment_and_place_order.php` to verify signature and save paid orders.
- `razorpay_webhook.php` to receive payment status updates from Razorpay.
- Updated `order.html` with a new `Pay Online & Place Order` flow.

## Existing flow kept intact
- Your current `Place Order` button and existing `process_order.php` behavior remain unchanged.
- Users can still place orders without online payment (pay-later/COD style).

## Required configuration
1. Open `payment_config.php`.
2. Set:
   - `key_id`
   - `key_secret`
   - `webhook_secret`
3. Use test keys for testing, then replace with live keys for production.

## Razorpay dashboard webhook
Configure webhook URL:
- `http://localhost/WTL%20Project/razorpay_webhook.php`

Recommended events:
- `payment.captured`
- `payment.failed`
- `refund.processed`

## Test checklist
1. Add items in `order.html`.
2. Fill customer details.
3. Click `Pay Online & Place Order`.
4. Complete payment in Razorpay popup.
5. Verify:
   - success message appears with order ID.
   - record stored in `orders` table with `payment_status = Paid`.

## Security notes
- Keep `payment_config.php` private; do not expose secrets in frontend code.
- Signature verification is done server-side in `verify_payment_and_place_order.php`.
