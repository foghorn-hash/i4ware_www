<?php
/**
 * i4ware PayPal REST API Endpoints
 *
 * Implements:
 * - /wp-json/i4ware-paypal/v1/validate-checkout
 * - /wp-json/i4ware-paypal/v1/confirm-subscription
 * - /wp-json/i4ware-paypal/v1/webhook
 */

if (!defined('ABSPATH')) {
    exit;
}

class I4ware_PayPal_API
{
    const NAMESPACE = 'i4ware-paypal/v1';

    public static function register_routes()
    {
        // Public checkout endpoints do not require WordPress cookie authentication
        add_filter('rest_authentication_errors', [__CLASS__, 'filter_rest_auth_errors'], 101);

        // 1. Pre-Checkout Validation & Tax Calculation
        register_rest_route(self::NAMESPACE, '/validate-checkout', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'handle_validate_checkout'],
            'permission_callback' => '__return_true'
        ]);

        // 2. Subscription Confirmation
        register_rest_route(self::NAMESPACE, '/confirm-subscription', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'handle_confirm_subscription'],
            'permission_callback' => '__return_true'
        ]);

        // 3. PayPal Webhooks
        register_rest_route(self::NAMESPACE, '/webhook', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'handle_webhook'],
            'permission_callback' => '__return_true'
        ]);

        // 4. Sales Orders & Reporting (for saas-app and dashboards)
        register_rest_route(self::NAMESPACE, '/orders', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'handle_get_orders'],
            'permission_callback' => '__return_true'
        ]);

        // 5. Stripe & Google Pay Checkout Session
        register_rest_route(self::NAMESPACE, '/create-stripe-checkout', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'handle_create_stripe_checkout'],
            'permission_callback' => '__return_true'
        ]);

        // 6. Confirm Stripe Payment
        register_rest_route(self::NAMESPACE, '/confirm-stripe-payment', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'handle_confirm_stripe_payment'],
            'permission_callback' => '__return_true'
        ]);
    }

    /**
     * Prevent WordPress cookie check failures from blocking public checkout endpoints.
     * When an administrator or user is logged into WordPress in their browser,
     * WordPress rest_cookie_check_errors() checks for a valid X-WP-Nonce.
     * If missing, stale, or empty, it returns 403 WP_Error('rest_cookie_invalid_nonce', 'Cookie check failed').
     * For public checkout endpoints, we clear this error so the customer request proceeds as a guest.
     */
    public static function filter_rest_auth_errors($errors)
    {
        if (is_wp_error($errors) && $errors->get_error_code() === 'rest_cookie_invalid_nonce') {
            $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
            $query_route = isset($_GET['rest_route']) ? $_GET['rest_route'] : '';

            if (strpos($uri, self::NAMESPACE . '/validate-checkout') !== false ||
                strpos($uri, self::NAMESPACE . '/confirm-subscription') !== false ||
                strpos($uri, self::NAMESPACE . '/webhook') !== false ||
                strpos($uri, self::NAMESPACE . '/orders') !== false ||
                strpos($uri, self::NAMESPACE . '/create-stripe-checkout') !== false ||
                strpos($uri, self::NAMESPACE . '/confirm-stripe-payment') !== false ||
                strpos($query_route, self::NAMESPACE . '/validate-checkout') !== false ||
                strpos($query_route, self::NAMESPACE . '/confirm-subscription') !== false ||
                strpos($query_route, self::NAMESPACE . '/webhook') !== false ||
                strpos($query_route, self::NAMESPACE . '/orders') !== false ||
                strpos($query_route, self::NAMESPACE . '/create-stripe-checkout') !== false ||
                strpos($query_route, self::NAMESPACE . '/confirm-stripe-payment') !== false) {
                return null;
            }
        }

        return $errors;
    }

    /**
     * Retrieve completed PayPal orders & receipts for sales statistics
     */
    public static function handle_get_orders(WP_REST_Request $request)
    {
        global $wpdb;
        $orders_table = $wpdb->prefix . 'i4ware_paypal_orders';
        $receipts_table = $wpdb->prefix . 'i4ware_receipts';

        $root = [];

        // Check receipts first if available
        if ($wpdb->get_var("SHOW TABLES LIKE '$receipts_table'") === $receipts_table) {
            $receipts = $wpdb->get_results(
                "SELECT receipt_number, payment_date, gross_amount, customer_name, company_name, item_name, currency, paid_status 
                 FROM $receipts_table 
                 WHERE paid_status = 'paid' AND receipt_type = 'receipt' 
                 ORDER BY payment_date ASC",
                ARRAY_A
            );

            if (!empty($receipts)) {
                foreach ($receipts as $r) {
                    $root[] = [
                        'transactionId' => $r['receipt_number'],
                        'saleDate' => $r['payment_date'],
                        'vendorAmount' => number_format((float) $r['gross_amount'], 2, '.', ''),
                        'currency' => !empty($r['currency']) ? $r['currency'] : 'EUR',
                        'revenueSource' => 'PayPal',
                        'itemName' => !empty($r['item_name']) ? $r['item_name'] : 'PayPal Subscription',
                        'customer' => !empty($r['company_name']) ? $r['company_name'] : (!empty($r['customer_name']) ? $r['customer_name'] : 'PayPal Asiakas'),
                        'status' => 'completed',
                    ];
                }
            }
        }

        // If no receipts found, check orders table
        if (empty($root) && $wpdb->get_var("SHOW TABLES LIKE '$orders_table'") === $orders_table) {
            $orders = $wpdb->get_results(
                "SELECT session_id, paypal_subscription_id, created_at_utc, gross_amount, contact_name, company_name, item_name, currency, status 
                 FROM $orders_table 
                 WHERE status IN ('activated', 'completed', 'active', 'approved_manually') 
                 ORDER BY created_at_utc ASC",
                ARRAY_A
            );

            if (!empty($orders)) {
                foreach ($orders as $o) {
                    $root[] = [
                        'transactionId' => !empty($o['paypal_subscription_id']) ? $o['paypal_subscription_id'] : $o['session_id'],
                        'saleDate' => $o['created_at_utc'],
                        'vendorAmount' => number_format((float) $o['gross_amount'], 2, '.', ''),
                        'currency' => !empty($o['currency']) ? $o['currency'] : 'EUR',
                        'revenueSource' => 'PayPal',
                        'itemName' => !empty($o['item_name']) ? $o['item_name'] : 'PayPal Tilaus',
                        'customer' => !empty($o['company_name']) ? $o['company_name'] : (!empty($o['contact_name']) ? $o['contact_name'] : 'PayPal Asiakas'),
                        'status' => $o['status'],
                    ];
                }
            }
        }

        return new WP_REST_Response([
            'status' => 'success',
            'source' => 'paypal',
            'total' => count($root),
            'root' => $root,
        ], 200);
    }

    /**
     * Handle pre-checkout customer verification and tax calculation
     */
    public static function handle_validate_checkout(WP_REST_Request $request)
    {
        $params = $request->get_json_params();
        if (empty($params) || !is_array($params)) {
            $params = $request->get_params();
        }

        // Language
        $lang = !empty($params['lang']) ? sanitize_text_field($params['lang']) : 'fi';
        if ($lang !== 'fi' && $lang !== 'en' && $lang !== 'ar') {
            $lang = 'fi';
        }

        // Payment type
        $payment_type = !empty($params['payment_type']) ? sanitize_text_field($params['payment_type']) : I4WARE_PAYMENT_ADVERTISING_SERVICE;

        // Customer type
        $customer_type = !empty($params['customer_type']) ? sanitize_text_field($params['customer_type']) : I4WARE_CUSTOMER_INDIVIDUAL;

        // Contact info
        $contact_name = !empty($params['contact_name']) ? sanitize_text_field($params['contact_name']) : '';
        $contact_email = !empty($params['contact_email']) ? sanitize_email($params['contact_email']) : '';
        $contact_phone = !empty($params['contact_phone']) ? sanitize_text_field($params['contact_phone']) : '';

        // Validation for contact info
        $errors = [];
        if (empty($contact_name)) {
            $errors['contact_name'] = ($lang === 'fi') ? 'Nimi on pakollinen kenttä.' : 'Contact name is required.';
        }
        if (empty($contact_email) || !is_email($contact_email)) {
            $errors['contact_email'] = ($lang === 'fi') ? 'Anna voimassa oleva sähköpostiosoite.' : 'Valid email is required.';
        }

        // Address & Country
        $establishment_country = !empty($params['establishment_country']) ? strtoupper(trim(sanitize_text_field($params['establishment_country']))) : '';
        $fixed_establishment_country = !empty($params['fixed_establishment_country']) ? strtoupper(trim(sanitize_text_field($params['fixed_establishment_country']))) : '';
        $billing_country = !empty($params['billing_country']) ? strtoupper(trim(sanitize_text_field($params['billing_country']))) : $establishment_country;
        $billing_address = !empty($params['billing_address']) ? sanitize_textarea_field($params['billing_address']) : '';

        if (empty($billing_country)) {
            $errors['billing_country'] = ($lang === 'fi') ? 'Laskutusmaa on pakollinen.' : 'Billing country is required.';
        }
        if (empty($billing_address)) {
            $errors['billing_address'] = ($lang === 'fi') ? 'Laskutusosoite on pakollinen.' : 'Billing address is required.';
        }

        // Business specific fields
        $company_name = '';
        $business_id = '';
        $vat_registered = 'no';
        $vat_country = '';
        $vat_number = '';

        if ($customer_type === I4WARE_CUSTOMER_BUSINESS) {
            $company_name = !empty($params['company_name']) ? sanitize_text_field($params['company_name']) : '';
            $business_id = !empty($params['business_id']) ? sanitize_text_field($params['business_id']) : '';
            $vat_registered = !empty($params['vat_registered']) ? sanitize_text_field($params['vat_registered']) : 'no';
            $vat_country = !empty($params['vat_country']) ? strtoupper(trim(sanitize_text_field($params['vat_country']))) : '';
            $vat_number = !empty($params['vat_number']) ? sanitize_text_field($params['vat_number']) : '';

            if (empty($company_name)) {
                $errors['company_name'] = ($lang === 'fi') ? 'Yrityksen virallinen nimi on pakollinen.' : 'Official company name is required.';
            }
            if (empty($establishment_country)) {
                $errors['establishment_country'] = ($lang === 'fi') ? 'Yrityksen sijoittautumismaa on pakollinen.' : 'Company establishment country is required.';
            }
        } else {
            // Private individuals must NOT have business or VAT IDs demanded
            $establishment_country = $billing_country;
        }

        if (!empty($errors)) {
            return new WP_REST_Response([
                'success' => false,
                'status' => 'validation_error',
                'errors' => $errors,
                'message' => ($lang === 'fi') ? 'Tarkista lomakkeen kentät.' : 'Please correct the form fields.'
            ], 400);
        }

        // Product / Plan pricing & Advertising specification
        $plan_id = !empty($params['plan_id']) ? sanitize_text_field($params['plan_id']) : '';
        $item_name = !empty($params['item_name']) ? sanitize_text_field($params['item_name']) : 'Mainospalvelu';
        $base_amount = isset($params['base_amount']) ? (float) $params['base_amount'] : 0.0;
        $currency = !empty($params['currency']) ? strtoupper(sanitize_text_field($params['currency'])) : 'EUR';
        $billing_mode = !empty($params['billing_mode']) ? sanitize_text_field($params['billing_mode']) : 'subscription';
        $ad_format = !empty($params['ad_format']) ? sanitize_text_field($params['ad_format']) : 'logo';
        $ad_placement = !empty($params['ad_placement']) ? sanitize_text_field($params['ad_placement']) : 'footer_partner';
        $ad_target_url = !empty($params['ad_target_url']) ? esc_url_raw($params['ad_target_url']) : '';
        $ad_copy = !empty($params['ad_copy']) ? sanitize_textarea_field($params['ad_copy']) : '';

        // Perform VIES check if customer provided an EU VAT number
        $vies_result = null;
        if ($customer_type === I4WARE_CUSTOMER_BUSINESS && $vat_registered === 'yes' && !empty($vat_number)) {
            $vies_country = !empty($vat_country) ? $vat_country : $establishment_country;
            $vies_result = I4ware_VIES_Client::check_vat(
                $vies_country,
                $vat_number,
                $company_name,
                $billing_address,
                5
            );
        }

        // Run Tax Decision Engine
        $decision_input = [
            'payment_type' => $payment_type,
            'customer_type' => $customer_type,
            'establishment_country' => $establishment_country,
            'fixed_establishment_country' => $fixed_establishment_country,
            'billing_country' => $billing_country,
            'billing_address' => $billing_address,
            'vat_registered' => $vat_registered,
            'vat_country' => $vat_country,
            'vat_number' => $vat_number,
            'vies_result' => $vies_result,
            'business_id' => $business_id,
            'base_amount' => $base_amount,
            'price_includes_tax' => !empty($params['price_includes_tax']),
            'currency' => $currency,
            'lang' => $lang
        ];

        $tax_decision = I4ware_Tax_Decision_Engine::evaluate($decision_input);

        // If blocked (e.g. gratuitous support disabled by admin)
        if ($tax_decision['status'] === 'blocked') {
            return new WP_REST_Response([
                'success' => false,
                'status' => 'blocked',
                'can_proceed_to_paypal' => false,
                'message' => $tax_decision['user_message'],
                'reason' => $tax_decision['reason']
            ], 200);
        }

        // If manual review is required
        if ($tax_decision['status'] === 'requires_manual_review' || !empty($tax_decision['requires_manual_review'])) {
            // Save order record as requires_manual_review for admin attention
            $review_order_data = array_merge($tax_decision, [
                'plan_id' => $plan_id,
                'item_name' => $item_name,
                'payment_type' => $payment_type,
                'customer_type' => $customer_type,
                'billing_mode' => $billing_mode,
                'ad_format' => $ad_format,
                'ad_placement' => $ad_placement,
                'ad_target_url' => $ad_target_url,
                'ad_copy' => $ad_copy,
                'company_name' => $company_name,
                'establishment_country' => $establishment_country,
                'fixed_establishment_country' => $fixed_establishment_country,
                'billing_country' => $billing_country,
                'billing_address' => $billing_address,
                'business_id' => $business_id,
                'vat_number' => $vat_number,
                'vat_country' => $vat_country,
                'contact_name' => $contact_name,
                'contact_email' => $contact_email,
                'contact_phone' => $contact_phone,
                'status' => 'requires_manual_review',
                'vies_consultation_number' => isset($vies_result['consultation_number']) ? $vies_result['consultation_number'] : ''
            ]);
            I4ware_Checkout_Session::create_session($review_order_data);

            return new WP_REST_Response([
                'success' => false,
                'status' => 'requires_manual_review',
                'can_proceed_to_paypal' => false,
                'tax_classification' => $tax_decision['tax_classification'],
                'message' => $tax_decision['user_message'],
                'reason' => $tax_decision['reason'],
                'vies' => $vies_result
            ], 200);
        }

        // If invalid VAT ID
        if ($tax_decision['status'] === 'invalid') {
            return new WP_REST_Response([
                'success' => false,
                'status' => 'invalid',
                'can_proceed_to_paypal' => false,
                'message' => $tax_decision['user_message'],
                'reason' => $tax_decision['reason'],
                'vies' => $vies_result
            ], 200);
        }

        // Approved! Create secure signed session token
        $order_data = array_merge($tax_decision, [
            'plan_id' => $plan_id,
            'item_name' => $item_name,
            'payment_type' => $payment_type,
            'customer_type' => $customer_type,
            'billing_mode' => $billing_mode,
            'ad_format' => $ad_format,
            'ad_placement' => $ad_placement,
            'ad_target_url' => $ad_target_url,
            'ad_copy' => $ad_copy,
            'company_name' => $company_name,
            'establishment_country' => $establishment_country,
            'fixed_establishment_country' => $fixed_establishment_country,
            'billing_country' => $billing_country,
            'billing_address' => $billing_address,
            'business_id' => $business_id,
            'vat_number' => $vat_number,
            'vat_country' => $vat_country,
            'contact_name' => $contact_name,
            'contact_email' => $contact_email,
            'contact_phone' => $contact_phone,
            'status' => 'approved',
            'vies_consultation_number' => isset($vies_result['consultation_number']) ? $vies_result['consultation_number'] : ''
        ]);

        $session_result = I4ware_Checkout_Session::create_session($order_data);

        return new WP_REST_Response([
            'success' => true,
            'status' => 'approved',
            'can_proceed_to_paypal' => true,
            'session_id' => $session_result['session_id'],
            'token' => $session_result['token'],
            'calculation' => [
                'net_amount' => $tax_decision['net_amount'],
                'vat_rate' => $tax_decision['vat_rate'],
                'vat_amount' => $tax_decision['vat_amount'],
                'gross_amount' => $tax_decision['gross_amount'],
                'currency' => $tax_decision['currency'],
                'tax_classification' => $tax_decision['tax_classification'],
                'tax_note' => $tax_decision['tax_note'],
            ],
            'vies' => $vies_result,
            'message' => $tax_decision['user_message']
        ], 200);
    }

    /**
     * Confirm subscription after PayPal approval
     */
    public static function handle_confirm_subscription(WP_REST_Request $request)
    {
        $params = $request->get_json_params();
        if (empty($params) || !is_array($params)) {
            $params = $request->get_params();
        }

        $token = isset($params['token']) ? $params['token'] : '';
        $paypal_subscription_id = isset($params['subscription_id']) ? sanitize_text_field($params['subscription_id']) : '';

        if (empty($token) || empty($paypal_subscription_id)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Puuttuva istuntotunniste tai PayPal-tilaustunniste.'
            ], 400);
        }

        // Verify cryptographic session token
        $session = I4ware_Checkout_Session::verify_token($token);
        if (!$session) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Virheellinen tai vanhentunut istuntotunniste. Ole hyvä ja aloita tilaus alusta.'
            ], 403);
        }

        // Verify subscription with PayPal REST API
        $paypal_verification = I4ware_PayPal_REST::verify_subscription($paypal_subscription_id, $session);
        if (!$paypal_verification['verified']) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'PayPal-tilauksen varmennus epäonnistui: ' . $paypal_verification['message']
            ], 400);
        }

        // Activate order in database
        I4ware_Checkout_Session::mark_subscription_activated($session['session_id'], $paypal_subscription_id);

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Tilaus vahvistettu onnistuneesti!',
            'subscription_id' => $paypal_subscription_id
        ], 200);
    }

    /**
     * Handle incoming PayPal Webhook
     */
    public static function handle_webhook(WP_REST_Request $request)
    {
        $headers = $request->get_headers();
        $raw_body = $request->get_body();

        $result = I4ware_PayPal_REST::process_webhook_event($headers, $raw_body);

        return new WP_REST_Response([
            'success' => $result['success'],
            'message' => $result['message']
        ], $result['code']);
    }

    /**
     * Create Stripe Checkout Session (for Stripe Card & Google Pay)
     */
    public static function handle_create_stripe_checkout(WP_REST_Request $request)
    {
        $params = $request->get_json_params();
        if (empty($params) || !is_array($params)) {
            $params = $request->get_params();
        }

        $token = isset($params['token']) ? $params['token'] : '';
        $method = isset($params['method']) ? sanitize_text_field($params['method']) : 'stripe';

        if (empty($token)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Puuttuva istuntotunniste (session token).'
            ], 400);
        }

        $session = I4ware_Checkout_Session::verify_token($token);
        if (!$session) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Virheellinen tai vanhentunut istuntotunniste. Ole hyvä ja aloita tilaus alusta.'
            ], 403);
        }

        $secretKey = getenv('STRIPE_SECRET_KEY') ?: (defined('STRIPE_SECRET_KEY') ? STRIPE_SECRET_KEY : get_option('i4ware_stripe_secret_key', ''));
        $publishableKey = getenv('STRIPE_PUBLISHABLE_KEY') ?: (defined('STRIPE_PUBLISHABLE_KEY') ? STRIPE_PUBLISHABLE_KEY : get_option('i4ware_stripe_publishable_key', ''));

        if (empty($secretKey)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Stripe Secret Key (STRIPE_SECRET_KEY) puuttuu. Määritä se wp-config.php-tiedostossa, järjestelmän ympäristömuuttujana tai hallintapaneelin asetuksissa.'
            ], 500);
        }

        $currency = !empty($session['currency']) ? strtolower($session['currency']) : 'eur';
        $gross_amount = isset($session['gross_amount']) ? (float)$session['gross_amount'] : 0.0;
        $unit_amount = (int) round($gross_amount * 100);
        $billing_mode = !empty($session['billing_mode']) ? $session['billing_mode'] : 'subscription';

        $return_url = !empty($params['return_url']) ? esc_url_raw($params['return_url']) : home_url('/');
        $sep = (strpos($return_url, '?') !== false) ? '&' : '?';
        $success_url = $return_url . $sep . 'i4ware_payment=stripe_success&stripe_session_id={CHECKOUT_SESSION_ID}&order_token=' . urlencode($token);
        $cancel_url = $return_url . $sep . 'i4ware_payment=stripe_cancel';

        $body_params = [
            'mode' => ($billing_mode === 'subscription') ? 'subscription' : 'payment',
            'success_url' => $success_url,
            'cancel_url' => $cancel_url,
            'client_reference_id' => $session['session_id'],
            'payment_method_types' => ['card'],
            'metadata' => [
                'session_id' => $session['session_id'],
                'item_name' => substr($session['item_name'], 0, 100),
                'method' => $method,
            ],
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => $currency,
                        'unit_amount' => $unit_amount,
                        'product_data' => [
                            'name' => $session['item_name'] . ($billing_mode === 'onetime' ? ' (30 pv)' : ' (kk-tilaus)'),
                            'description' => substr(($session['ad_format'] ?? '') . ' - ' . ($session['ad_placement'] ?? ''), 0, 200),
                        ],
                    ],
                    'quantity' => 1,
                ]
            ]
        ];

        if (!empty($session['contact_email'])) {
            $body_params['customer_email'] = $session['contact_email'];
        }

        if ($billing_mode === 'subscription') {
            $body_params['line_items'][0]['price_data']['recurring'] = [
                'interval' => 'month',
            ];
        }

        $response = wp_remote_post('https://api.stripe.com/v1/checkout/sessions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $secretKey,
                'Content-Type' => 'application/x-www-form-urlencoded',
            ],
            'body' => http_build_query($body_params),
            'timeout' => 45,
        ]);

        if (is_wp_error($response)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Virhe yhdistettäessä Stripe-palveluun: ' . $response->get_error_message()
            ], 502);
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        $data = json_decode($response_body, true);

        if ($status_code < 200 || $status_code >= 300 || empty($data['id'])) {
            $err_msg = isset($data['error']['message']) ? $data['error']['message'] : 'Stripe-istunnon luonti epäonnistui.';
            return new WP_REST_Response([
                'success' => false,
                'message' => $err_msg
            ], 400);
        }

        return new WP_REST_Response([
            'success' => true,
            'sessionId' => $data['id'],
            'url' => $data['url'] ?? '',
            'publishableKey' => $publishableKey,
            'amount' => $unit_amount,
            'currency' => $currency
        ], 200);
    }

    /**
     * Confirm Stripe Payment after redirect return
     */
    public static function handle_confirm_stripe_payment(WP_REST_Request $request)
    {
        $params = $request->get_json_params();
        if (empty($params) || !is_array($params)) {
            $params = $request->get_params();
        }

        $stripe_session_id = isset($params['stripe_session_id']) ? sanitize_text_field($params['stripe_session_id']) : '';
        $token = isset($params['token']) ? $params['token'] : '';

        if (empty($stripe_session_id) || empty($token)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Puuttuva Stripe-tunniste tai istuntotunniste.'
            ], 400);
        }

        $session = I4ware_Checkout_Session::verify_token($token);
        if (!$session) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Virheellinen istuntotunniste.'
            ], 403);
        }

        $secretKey = getenv('STRIPE_SECRET_KEY') ?: (defined('STRIPE_SECRET_KEY') ? STRIPE_SECRET_KEY : get_option('i4ware_stripe_secret_key', ''));
        if (empty($secretKey)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Stripe Secret Key puuttuu.'], 500);
        }

        $response = wp_remote_get('https://api.stripe.com/v1/checkout/sessions/' . urlencode($stripe_session_id), [
            'headers' => [
                'Authorization' => 'Bearer ' . $secretKey,
            ],
            'timeout' => 30,
        ]);

        if (is_wp_error($response)) {
            return new WP_REST_Response(['success' => false, 'message' => $response->get_error_message()], 502);
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);
        if (empty($data['id'])) {
            return new WP_REST_Response(['success' => false, 'message' => 'Stripe-maksua ei löytynyt.'], 404);
        }

        $is_paid = ($data['payment_status'] === 'paid' || $data['status'] === 'complete');
        if (!$is_paid) {
            return new WP_REST_Response(['success' => false, 'message' => 'Maksua ei ole vielä vahvistettu Stripessa.'], 400);
        }

        $txn_id = !empty($data['subscription']) ? $data['subscription'] : (!empty($data['payment_intent']) ? $data['payment_intent'] : $data['id']);
        I4ware_Checkout_Session::mark_subscription_activated($session['session_id'], $txn_id);

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Maksu vahvistettu onnistuneesti!',
            'transaction_id' => $txn_id
        ], 200);
    }
}
