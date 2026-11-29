# i4waresoftware – Donate Button with PayPal, Stripe & Google Pay

This README documents how to enable and configure the new **Donate** button that offers three payment options:

* **PayPal** – redirects to a hosted PayPal donate link.
* **Stripe** – uses Stripe Checkout for credit‑card payments.
* **Google Pay** – implemented via Stripe’s Payment Request API (Google Pay button appears when available).

The implementation consists of three new files and a few modifications to existing theme files.

---

## Table of Contents
1. [Prerequisites](#prerequisites)
2. [Installed Files](#installed-files)
3. [Configuration Steps](#configuration-steps)
   * [1. Stripe Setup](#stripe-setup)
   * [2. PayPal Setup](#paypal-setup)
   * [3. Google Pay (via Stripe)](#google‑pay-setup)
4. [Enqueue Scripts & Styles](#enqueue-scripts‑styles)
5. [Testing the Flow](#testing-the-flow)
6. [Troubleshooting](#troubleshooting)
7. [License](#license)

---

## Prerequisites
* **WordPress** ≥ 5.8 (theme `i4waresoftware`).
* **Composer** installed on the server to pull in the Stripe PHP SDK.
* **Stripe account** – test keys (publishable & secret) for development; live keys for production.
* **PayPal Business account** – a hosted donate button ID (you obtain it from PayPal).
* **HTTPS** – required for Google Pay and Stripe Checkout.

---

## Installed Files
| Path | Description |
|------|-------------|
| `public/js/donate-modal.js` | Front‑end JavaScript that opens the modal, lets the user pick a payment method, and talks to `donate-handler.php`. |
| `assets/css/donate-modal.css` | Minimal CSS for the modal overlay and buttons. |
| `donate-handler.php` | PHP endpoint that returns PayPal URL or creates a Stripe Checkout Session (also returns data needed for Google Pay). |
| Updated `functions.php` | Replaced three separate buttons with a single **Donate** button (`ok-btn-donate`) and added `wp_enqueue_script` / `wp_enqueue_style` calls for the new assets. |
| Updated `sdk-page.css` | Added responsive order for the new button and basic styling (`.ok-btn-donate`). |

---

## Configuration Steps
### 1. Stripe Setup
1. **Install the Stripe PHP SDK** (once) in the project root:
   ```bash
   cd c:/Users/matti/git/i4ware_www/i4waresoftware
   composer require stripe/stripe-php
   ```
2. Open `donate-handler.php` and replace the placeholder keys:
   ```php
   \Stripe\Stripe::setApiKey('sk_test_XXXXXXXXXXXXXXXXXXXXXXXX'); // secret key
   // ...
   'publishableKey' => 'pk_test_XXXXXXXXXXXXXXXXXXXXXXXX', // public key
   ```
   Use your **test** keys while developing; swap to live keys before launch.
3. (Optional) Change the donation amount in the session creation:
   ```php
   'unit_amount' => 2000, // amount in cents (2000 = €20.00)
   ```
   Adjust to the amount you want or make it dynamic.

### 2. PayPal Setup
1. Log in to PayPal, create a **Donate button**, and copy the **Hosted Button ID**.
2. In `donate-handler.php` replace the placeholder:
   ```php
   $url = 'https://www.paypal.com/donate?hosted_button_id=YOUR_ID';
   ```
   with your real ID.

### 3. Google Pay Setup (via Stripe)
Google Pay is provided through Stripe’s Payment Request API. No extra keys are needed beyond the Stripe keys above.
1. Ensure the site is served over **HTTPS** – Google Pay will not work on HTTP.
2. The modal automatically creates a Stripe `paymentRequest` object. If the user’s device supports Google Pay, a button will appear; otherwise a fallback notice is shown.
3. No further configuration is required, but you may want to adjust the `country` (`'FI'`) or `currency` (`'eur'`) values in `donate-modal.js` to match your locale.

---

## Enqueue Scripts & Styles
The modifications to `functions.php` already add the necessary WordPress enqueue calls:
```php
function cv_enqueue_donate_assets() {
    wp_enqueue_style('donate-modal-css', get_template_directory_uri() . '/assets/css/donate-modal.css');
    wp_enqueue_script('stripe-js', 'https://js.stripe.com/v3/', [], null, true);
    wp_enqueue_script('donate-modal-js', get_template_directory_uri() . '/public/js/donate-modal.js', ['stripe-js'], null, true);
}
add_action('wp_enqueue_scripts', 'cv_enqueue_donate_assets');
```
If you remove these lines, re‑add them exactly as above.

---

## Testing the Flow
1. **Open a page** that contains the hero CTA (e.g., the homepage).
2. Click the **Donate** button – the modal should appear.
3. Choose **PayPal** – you should be redirected to PayPal.
4. Choose **Stripe** – you should be taken to Stripe Checkout.
5. Choose **Google Pay** – if your browser/device supports it, the Google Pay button appears and completes the payment via Stripe.
6. After a successful payment, both Stripe and PayPal will forward the user to the URLs defined in `donate-handler.php` (`/donate-success`).

---

## Troubleshooting
| Symptom | Likely Cause | Fix |
|---------|--------------|-----|
| Modal never opens | `donate-button` ID missing or JS not loaded | Ensure `ok-btn-donate` has `id="donate-button"` and that `donate-modal.js` is correctly enqueued. |
| PayPal link 404 | Incorrect hosted button ID | Verify the ID in `donate-handler.php`. |
| Stripe checkout shows *Invalid publishable key* | Wrong publishable key or not set | Double‑check `publishableKey` in `donate-handler.php`. |
| Google Pay button does not appear | Browser/device does not support Google Pay or page not served over HTTPS | Test on Chrome with HTTPS; check console for `paymentRequest.canMakePayment()` result. |
| PHP error *Class 'Stripe\Stripe' not found* | Stripe SDK not installed | Run `composer require stripe/stripe-php` in the theme root. |

---

## License
This theme and its added files are released under the **GPL‑v2 or later** (see the plugin header). See `LICENSE.txt` for full details.

---

*For any further assistance, open an issue in the repository or contact the maintainers.*
