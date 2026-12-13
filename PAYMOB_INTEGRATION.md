# SaveBites – Paymob Card Payment Integration

## Overview

SaveBites now accepts **online card payments** (Visa, Mastercard, Meeza) via **Paymob's Intention API**.

This integration:
- Uses the **modern Paymob Intention API** (not the legacy 3-step flow)
- Supports **Cash on Pickup** and **Pay Online** at checkout
- Verifies all payments server-side via **HMAC-SHA512** webhooks
- Never exposes secret keys in JavaScript or the browser
- Prevents duplicate payment processing with idempotent webhook handling
- Allows customers to safely **retry failed/pending payments** without creating duplicate orders

---

## Table of Contents

1. [File Structure](#file-structure)
2. [Database Changes](#database-changes)
3. [Configuration](#configuration)
4. [Testing Locally with ngrok](#testing-locally-with-ngrok)
5. [Test Cards](#test-cards)
6. [How It Works](#how-it-works)
7. [Security Features](#security-features)
8. [Troubleshooting](#troubleshooting)
9. [Going Live](#going-live)

---

## File Structure

### New Files
```
config/
  payment.php             — Paymob credentials and configuration constants
  paymob_service.php      — Intention API + HMAC verification logic

public/customer/
  checkout.php            — MODIFIED: Payment method selection, order creation, Paymob redirect
  payment_webhook.php     — NEW: Paymob server-to-server webhook handler (notification_url)
  payment_return.php      — NEW: Browser redirect after Paymob checkout (redirection_url)
  payment_retry.php       — NEW: Retry payment for pending/failed orders

public/assets/css/pages/customer/
  payment_result.css      — NEW: Styles for success/failed/pending result pages

database/
  payment_migration.sql   — NEW: Adds paymob_intention_id column + paymob_webhook_log table
```

---

## Database Changes

Run this migration **once**:

```bash
# From c:\xampp\mysql\bin\
mysql.exe -u root savebites_db < C:\xampp\htdocs\SaveBites\database\payment_migration.sql
```

**What it adds:**
1. `orders.paymob_intention_id` — stores the Paymob intention id
2. `paymob_webhook_log` table — deduplicates webhook callbacks using `paymob_txn_id` (obj.id)

**Already applied:** The migration script ran during implementation. Verify with:
```sql
SHOW COLUMNS FROM orders;
SHOW TABLES LIKE 'paymob%';
```

---

## Configuration

### 1. Get Paymob Test Credentials

1. Sign up for free at **https://accept.paymob.com**
2. Dashboard → **Settings** → **API Keys**
   - Copy `SECRET KEY` (starts with `sk_`)
   - Copy `PUBLIC KEY` (starts with `pk_`)
3. Dashboard → **Settings** → **Payment Integrations** → Create **Online Card** (Test Mode)
   - Copy the **Integration ID** (integer, e.g. 123456)
   - Open the integration → **Security** → Copy **HMAC Secret**

### 2. Configure `config/payment.php`

Open `c:\xampp\htdocs\SaveBites\config\payment.php` and fill in:

```php
define('PAYMOB_SECRET_KEY',          'sk_test_YOUR_SECRET_KEY_HERE');
define('PAYMOB_PUBLIC_KEY',          'pk_test_YOUR_PUBLIC_KEY_HERE');
define('PAYMOB_INTEGRATION_ID_CARD', 123456);  // your integer Integration ID
define('PAYMOB_HMAC_SECRET',         'YOUR_HMAC_SECRET_HERE');
```

Leave `PAYMOB_CALLBACK_BASE` as the placeholder for now — we'll set it up with ngrok next.

---

## Testing Locally with ngrok

Paymob **cannot call localhost webhooks**. You must expose your local Apache server publicly.

### 1. Install ngrok
Download from **https://ngrok.com/download** and extract to any folder.

### 2. Start Apache + MySQL
```bash
# XAMPP Control Panel:
Start Apache
Start MySQL
```

Verify SaveBites loads at `http://localhost/SaveBites/public/`

### 3. Start ngrok tunnel
```bash
# From the folder where ngrok.exe is extracted:
ngrok.exe http 80
```

You'll see:
```
Forwarding   https://abc123.ngrok.io -> http://localhost:80
```

**Copy that HTTPS URL** (e.g. `https://abc123.ngrok.io`).

### 4. Update `config/payment.php`
```php
define('PAYMOB_CALLBACK_BASE', 'https://abc123.ngrok.io');
```

**Save the file.**

### 5. Configure Paymob Dashboard URLs

Log in to **https://accept.paymob.com** → Dashboard → **Settings** → **Payment Integrations** → (your integration)

Set:

- **Transaction Processed Callback** (notification_url):
  ```
  https://abc123.ngrok.io/SaveBites/public/customer/payment_webhook.php
  ```

- **Redirection URL** (after payment):
  ```
  https://abc123.ngrok.io/SaveBites/public/customer/payment_return.php
  ```

**Save.**

---

## Test Cards

Use these in **Test Mode only** (no real money is charged):

| Card Type   | Number             | Expiry | CVV | 3DS OTP |
|-------------|--------------------|--------|-----|---------|
| Mastercard  | 5123456789012346   | 01/39  | 123 | 123456  |
| Visa        | 4111111111111111   | 01/39  | 123 | 123456  |

**On the Paymob 3-D Secure test page:** When prompted for OTP, enter `123456`.

---

## How It Works

### 1. **Customer Checkout Flow**

```
Customer adds items to cart
   ↓
Customer clicks "Checkout"
   ↓
Customer selects payment method:
  - Cash on Pickup  → order saved, payment_status = 'pending' (no Paymob)
  - Pay Online      → continue below
   ↓
Backend creates Paymob Intention (POST /v1/intention/)
   ↓
Paymob returns { id, client_secret }
   ↓
Backend saves paymob_intention_id on orders table
   ↓
Customer redirected to Paymob Unified Checkout URL
   ↓
Customer enters card details + 3DS OTP on Paymob's page
   ↓
Paymob processes payment
   ↓
Paymob sends webhook POST → payment_webhook.php (server-to-server)
   ↓
Webhook verifies HMAC-SHA512, updates orders.payment_status = 'paid' / 'failed'
   ↓
Paymob redirects customer's browser → payment_return.php
   ↓
payment_return.php reads database (never trusts URL params) and shows result
```

### 2. **Webhook (Authoritative)**

- **URL:** `payment_webhook.php`
- **Method:** POST (JSON body)
- **HMAC:** Query parameter `?hmac=...` verified against 20-field SHA-512 concatenation
- **Idempotency:** Checks `paymob_webhook_log.paymob_txn_id` before processing
- **Updates:** Sets `orders.payment_status` = `paid` / `failed` / `refunded` / `pending`
- **Deduplication:** Inserts one row per unique Paymob transaction id

### 3. **Browser Redirect (Display Only)**

- **URL:** `payment_return.php`
- **Method:** GET
- **Data Source:** Reads `orders` table (never URL params)
- **Displays:** Success / Failed / Pending result page based on actual database state

### 4. **Retry Failed Payment**

- **URL:** `payment_retry.php?ref=SB-123-456-...`
- **Action:** Creates a **new** Paymob intention for the **same** orders (no duplication)
- **Guard:** Only retries orders with `payment_method = 'online'` and `payment_status IN ('pending', 'failed')`

---

## Security Features

✅ **HMAC-SHA512 verification** — only webhooks with valid signatures are accepted  
✅ **Idempotent webhook processing** — duplicate callbacks are ignored  
✅ **Server-side pricing** — amount always calculated from database, never from browser  
✅ **Prepared SQL statements** — prevents SQL injection  
✅ **CSRF tokens** — protects checkout form  
✅ **Customer ownership verification** — only the order owner can retry payment  
✅ **Secret keys never exposed** — only `PAYMOB_PUBLIC_KEY` goes to the browser  
✅ **Atomic database updates** — payment status changes are transactional  

---

## Troubleshooting

### "Online payment is not available yet"
- Check `config/payment.php` — all credentials must be filled in
- Verify `savebitesPaymentConfigured()` returns `true`

### Webhook not firing
- Verify ngrok tunnel is running: `https://abc123.ngrok.io` loads your SaveBites homepage
- Check Paymob dashboard: Settings → Payment Integrations → (your integration) → Callback URLs
- Expected: `https://abc123.ngrok.io/SaveBites/public/customer/payment_webhook.php`
- Test webhook reachability:
  ```bash
  curl -X POST https://abc123.ngrok.io/SaveBites/public/customer/payment_webhook.php
  # Should return "Method Not Allowed" or similar (not a 404)
  ```

### Payment stays "pending" forever
- Webhook did not fire or failed HMAC
- Check `c:\xampp\apache\logs\error.log` for `SaveBites webhook` entries
- Verify `PAYMOB_HMAC_SECRET` matches the value in Paymob dashboard
- Check `paymob_webhook_log` table:
  ```sql
  SELECT * FROM paymob_webhook_log ORDER BY received_at DESC LIMIT 5;
  ```

### HMAC mismatch
- Verify you copied the **HMAC Secret** (not API Key or Public Key)
- Ensure `PAYMOB_INTEGRATION_ID_CARD` is an **integer**, not a string
- Webhook must use the **documented 20-field order** (see `config/paymob_service.php`)

### Amount mismatch error
- Backend calculates `total_amount` from database prices and quantities
- Never pass a cart total from JavaScript
- If Paymob webhook shows different amount → check order was saved correctly before Paymob redirect

### Customer sees "Payment not completed" but was actually charged
- Check `orders.payment_status` in database:
  ```sql
  SELECT order_id, payment_status, transaction_reference
  FROM orders
  WHERE user_id = X
  ORDER BY created_at DESC LIMIT 5;
  ```
- If `payment_status = 'paid'` but customer sees "failed" → browser cached old `payment_return.php`
- Clear browser cache or reload with Ctrl+F5

---

## Going Live

### 1. Get Live Credentials
- Paymob requires **document verification** (business license, ID, etc.)
- Approval takes **~3 business days**
- Once approved, switch to **Live Mode** in dashboard and get **live** keys

### 2. Update `config/payment.php`
```php
define('PAYMOB_SECRET_KEY',          'sk_live_YOUR_LIVE_KEY');
define('PAYMOB_PUBLIC_KEY',          'pk_live_YOUR_LIVE_KEY');
define('PAYMOB_INTEGRATION_ID_CARD', LIVE_INTEGRATION_ID);  // integer from live integration
define('PAYMOB_HMAC_SECRET',         'LIVE_HMAC_SECRET');
define('PAYMOB_CALLBACK_BASE',       'https://yourdomain.com');  // your production domain
```

### 3. Configure Production Webhook URL
Paymob dashboard → Settings → Payment Integrations → (live integration) → Callback URLs:
```
Transaction Processed: https://yourdomain.com/SaveBites/public/customer/payment_webhook.php
Redirection URL:       https://yourdomain.com/SaveBites/public/customer/payment_return.php
```

### 4. Test with Real Card (small amount)
- Place a real order with a small amount (e.g. 1 EGP)
- Verify webhook fires and order is marked `paid`
- **Never use test cards in live mode** — they will fail

### 5. Monitor
- Check `paymob_webhook_log` table daily for webhook processing
- Review `orders.payment_status` for stuck pending orders
- Set up daily reconciliation if needed (Transaction Inquiry API)

---

## Summary

| Scenario                      | Payment Method | Status After Webhook | Customer Can Retry? |
|-------------------------------|----------------|----------------------|---------------------|
| Cash on Pickup                | cash           | pending              | No (pays in person) |
| Successful card payment       | online         | paid                 | No (already paid)   |
| Failed card payment           | online         | failed               | Yes                 |
| Payment abandoned / 3DS timeout | online       | pending              | Yes                 |
| Refunded online payment       | online         | refunded             | No                  |

---

## Modified Files

| File | Change |
|------|--------|
| `config/payment.php` | Rewritten with new Intention API credentials |
| `config/paymob_service.php` | NEW: Intention creation + HMAC verification |
| `public/customer/checkout.php` | Rewritten: Intention flow, redirect to Unified Checkout |
| `public/customer/payment_webhook.php` | NEW: Server-side webhook handler (notification_url) |
| `public/customer/payment_return.php` | NEW: Browser redirect result page (redirection_url) |
| `public/customer/payment_retry.php` | NEW: Retry payment for pending/failed orders |
| `public/assets/css/pages/customer/payment_result.css` | NEW: Styles for result pages |
| `database/payment_migration.sql` | NEW: Schema changes |

---

## Next Steps

1. ✅ Configure credentials in `config/payment.php`
2. ✅ Run database migration
3. ✅ Start ngrok tunnel
4. ✅ Update `PAYMOB_CALLBACK_BASE` with ngrok URL
5. ✅ Set webhook URLs in Paymob dashboard
6. ✅ Test a full payment flow with test cards
7. ✅ Verify webhook fires and order status updates
8. ✅ Test "Retry payment" for a failed order
9. ⬜ Apply for live credentials when ready
10. ⬜ Switch to live keys and go live

---

**Questions?** Check the [Paymob Developer Portal](https://developers.paymob.com) or contact Paymob support.

**SaveBites is now ready to accept secure online card payments! 🎉**
