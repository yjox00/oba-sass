<?php
/**
 * Template Name: Order Received
 * Description: Thank you page after successful payment - displays subscription credentials
 * - Matches design of page-trial-requested.php
 */

get_header();

$args = isset($args) && is_array($args) ? $args : [];

/* ---- Translations helper with SAFE fallback ---- */
if (!isset($tx) || !is_callable($tx)) {
  if (isset($args['tx']) && is_callable($args['tx'])) {
    $tx = $args['tx'];
  } else {
    $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = function($key) use ($t) { return $t[$key] ?? $key; };
  }
}
// Renamed to avoid collision with page-trial-requested.php
function tx_or_rec($key, $fallback){
  global $tx;
  if (!is_callable($tx)) return $fallback;
  $val = (string) $tx($key);
  if ($val === '' || $val === $key) return $fallback;
  return $val;
}

function detect_plan_cycle_label($text){
  $text = strtolower(trim((string) $text));
  if ($text === '') return '';
  if (preg_match('/(\d+)\s*(month|mo|mth)/', $text, $match)) {
    $count = (int) $match[1];
    if ($count === 1) return __('1 Month', 'webtv');
    return sprintf(__('%d Months', 'webtv'), $count);
  }
  if (preg_match('/(\d+)\s*(week|wk)/', $text, $match)) {
    $count = (int) $match[1];
    if ($count === 1) return __('1 Week', 'webtv');
    return sprintf(__('%d Weeks', 'webtv'), $count);
  }
  if (preg_match('/(\d+)\s*(day|d)/', $text, $match)) {
    $count = (int) $match[1];
    if ($count === 1) return __('1 Day', 'webtv');
    return sprintf(__('%d Days', 'webtv'), $count);
  }
  if (strpos($text, 'monthly') !== false) {
    return __('1 Month', 'webtv');
  }
  if (strpos($text, 'quarter') !== false || strpos($text, '3month') !== false) {
    return __('3 Months', 'webtv');
  }
  if (strpos($text, 'annual') !== false || strpos($text, 'year') !== false) {
    return __('12 Months', 'webtv');
  }
  return '';
}

function plan_cycle_display($invoice_meta, $fallback = ''){
  $candidates = [
    $invoice_meta['cycle_label'] ?? '',
    $invoice_meta['plan_id'] ?? '',
    $invoice_meta['plan_slug'] ?? '',
    $invoice_meta['plan_name'] ?? '',
  ];
  foreach ($candidates as $candidate) {
    $label = detect_plan_cycle_label($candidate);
    if ($label !== '') return $label;
  }
  return $fallback !== '' ? $fallback : __('Subscription', 'webtv');
}

function extract_magic_token($url){
  if (empty($url)) return '';
  $query = wp_parse_url($url, PHP_URL_QUERY);
  if (!$query) return '';
  parse_str($query, $params);
  return isset($params['token']) ? sanitize_text_field($params['token']) : '';
}

function build_magic_redirect($front_base, $token, $redirect_path){
  if (empty($token)) return '';
  $redirect_path = '/' . ltrim($redirect_path, '/');
  $magic_url = trailingslashit($front_base) . 'magic-login';
  return add_query_arg(
    [
      'token' => $token,
      'redirect' => $redirect_path,
    ],
    $magic_url
  );
}

function token_from_url($url){
  $token = extract_magic_token($url);
  return is_string($token) ? trim($token) : '';
}

function refresh_session_token($current, $url){
  $candidate = token_from_url($url);
  return $candidate !== '' ? $candidate : $current;
}

function build_wp_setup_url($raw){
  if (empty($raw)) return '';
  $raw = trim($raw);
  // Prefer path component if a full URL was provided
  $path = '';
  if (strpos($raw, '://') !== false) {
    $parsed_path = wp_parse_url($raw, PHP_URL_PATH);
    $path = is_string($parsed_path) ? $parsed_path : '';
  } else {
    $path = $raw;
  }
  $path = '/' . ltrim($path, '/');
  $url = home_url($path);
  $query = strpos($raw, '://') !== false ? wp_parse_url($raw, PHP_URL_QUERY) : '';
  if ($query) {
    if (strpos($query, '=') !== false) {
      parse_str($query, $query_args);
      $url = add_query_arg(array_map('sanitize_text_field', (array) $query_args), $url);
    } else {
      $url = $url . '#' . sanitize_text_field($query);
    }
  }
  return esc_url_raw($url);
}

/* ---- Stripe Redirect Handling ---- */
$redirect_status = sanitize_text_field($_GET['redirect_status'] ?? '');
$invoice_id = sanitize_text_field($_GET['invoice_id'] ?? '');
$login_token = sanitize_text_field($_GET['login_token'] ?? '');
$session_token = $login_token;
$is_payment_success = $redirect_status === 'succeeded';

/* ---- SaaS Links ---- */
// Ensure we get the SaaS URL, not WordPress URL
$sassai_api_base_raw = (string) get_option('sassai_base_url', 'http://localhost:3000/api');
$sassai_api_base  = rtrim(webtv_resolve_sassai_api_base($sassai_api_base_raw), '/');
$sassai_front_app = preg_replace('#/api/?$#i', '', $sassai_api_base);
$sassai_store_id  = (string) get_option('sassai_store_id', '');
$sassai_api_key   = (string) get_option('sassai_api_key', '');

// Fallback if sassai_base_url is incorrectly set to WordPress URL
if (strpos($sassai_front_app, home_url()) !== false) {
    $sassai_front_app = 'http://localhost:3000'; // Default to localhost:3000 if config is wrong
    $sassai_api_base = $sassai_front_app . '/api';
}

$magic_login_base = $sassai_front_app . '/magic-login?token=' . urlencode($login_token);

$client_area_url = $login_token 
    ? $magic_login_base . '&redirect=/user' 
    : $sassai_front_app . '/user';

// Redirect to SaaS invoice + PDF download
$invoice_url = $invoice_id 
    ? ($login_token ? $magic_login_base . '&redirect=/invoices/' . $invoice_id : $sassai_front_app . '/invoices/' . $invoice_id)
    : $client_area_url;
$invoice_pdf_url = '';
if ($invoice_id) {
    $pdf_endpoint = trailingslashit($sassai_api_base) . 'invoices/' . rawurlencode($invoice_id) . '/pdf';
    if ($login_token) {
        $pdf_endpoint = add_query_arg(['token' => $login_token], $pdf_endpoint);
    }
    $invoice_pdf_url = esc_url_raw($pdf_endpoint);
}
$setup_guide_url = '';

/* ---- Support contacts (Customizer) ---- */
$support_wa = trim((string) get_theme_mod('trial_public_whatsapp', ''));
$support_email = trim((string) get_option('admin_email', ''));

$finalize_payload = null;
$finalize_error = '';
if ($invoice_id && $sassai_store_id) {
    $finalize_endpoint = trailingslashit($sassai_api_base) . 'invoices/' . rawurlencode($invoice_id) . '/finalize';
    $finalize_body = [
        'store_id' => $sassai_store_id,
    ];
    if ($login_token) {
        $finalize_body['login_token'] = $login_token;
    }
    if (!empty($sassai_api_key)) {
        $finalize_body['api_key'] = $sassai_api_key;
    }

    $finalize_response = wp_remote_post($finalize_endpoint, [
        'timeout' => 15,
        'headers' => ['Content-Type' => 'application/json'],
        'body' => wp_json_encode($finalize_body),
    ]);

    if (is_wp_error($finalize_response)) {
        $finalize_error = $finalize_response->get_error_message();
    } else {
        $finalize_code = wp_remote_retrieve_response_code($finalize_response);
        $finalize_body_json = json_decode(wp_remote_retrieve_body($finalize_response), true);
        if ($finalize_code === 200 && is_array($finalize_body_json)) {
            $finalize_payload = $finalize_body_json;
            if (!empty($finalize_payload['client_area_url'])) {
                $client_area_url = esc_url_raw($finalize_payload['client_area_url']);
                $session_token = refresh_session_token($session_token, $client_area_url);
            }
            if (!empty($finalize_payload['invoice_url'])) {
                $invoice_url = esc_url_raw($finalize_payload['invoice_url']);
                $session_token = refresh_session_token($session_token, $invoice_url);
            }
            if (!empty($finalize_payload['invoice_pdf_url'])) {
                $invoice_pdf_url = esc_url_raw($finalize_payload['invoice_pdf_url']);
                $session_token = refresh_session_token($session_token, $invoice_pdf_url);
            }
            if (!empty($finalize_payload['setup_guide_url'])) {
                $setup_guide_url = esc_url_raw($finalize_payload['setup_guide_url']);
            }
        } else {
            $finalize_error = isset($finalize_body_json['error']) ? (string) $finalize_body_json['error'] : sprintf(__('Finalize request failed (%d)', 'webtv'), $finalize_code);
        }
    }
}

/* ---- Fetch Subscription Credentials from SaaS ---- */
$subscription_payload = null;
$subscription_error = '';
if ($invoice_id && $sassai_store_id) {
    $endpoint = trailingslashit($sassai_api_base) . 'subscriptions/by-invoice/' . rawurlencode($invoice_id);
    $query_args = [
        'store_id' => $sassai_store_id,
    ];
    if ($login_token) {
        $query_args['login_token'] = $login_token;
    }
    $subscription_api_url = add_query_arg($query_args, $endpoint);

    $headers = [
        'Content-Type' => 'application/json',
        'X-Store-Id'   => $sassai_store_id,
    ];
    if (!empty($sassai_api_key)) {
        $headers['X-Store-Api-Key'] = $sassai_api_key;
    }

    $response = wp_remote_get($subscription_api_url, [
        'timeout' => 12,
        'headers' => $headers,
    ]);

    if (is_wp_error($response)) {
        $subscription_error = $response->get_error_message();
    } else {
        $code = wp_remote_retrieve_response_code($response);
        if (200 === $code) {
            $data = json_decode(wp_remote_retrieve_body($response), true);
            if (is_array($data)) {
                $subscription_payload = $data;
            }
        } else {
            $subscription_error = sprintf('API error (%d): %s', $code, wp_remote_retrieve_body($response));
        }
    }
}

$subscriptions = $subscription_payload['subscriptions'] ?? [];
$invoice_meta = $subscription_payload['invoice'] ?? null;

if (empty($subscriptions) && !empty($finalize_payload['subscriptions']) && is_array($finalize_payload['subscriptions'])) {
    $subscriptions = $finalize_payload['subscriptions'];
}

if (!empty($subscription_payload['client_area_url'])) {
    $client_area_url = esc_url_raw($subscription_payload['client_area_url']);
    $session_token = refresh_session_token($session_token, $client_area_url);
}
if (!empty($subscription_payload['invoice_url'])) {
    $invoice_url = esc_url_raw($subscription_payload['invoice_url']);
    $session_token = refresh_session_token($session_token, $invoice_url);
}
if (!empty($subscription_payload['invoice_pdf_url'])) {
    $invoice_pdf_url = esc_url_raw($subscription_payload['invoice_pdf_url']);
    $session_token = refresh_session_token($session_token, $invoice_pdf_url);
}
if (!empty($subscription_payload['setup_guide_url']) && !$setup_guide_url) {
    $setup_guide_url = esc_url_raw($subscription_payload['setup_guide_url']);
}

$has_confirmed_subscriptions = !empty($subscriptions);

$summary_invoice = $subscription_payload['invoice'] ?? ($finalize_payload['invoice'] ?? []);
$summary_customer = $subscription_payload['customer'] ?? ($finalize_payload['customer'] ?? []);
$summary_invoice = is_array($summary_invoice) ? $summary_invoice : [];
$summary_customer = is_array($summary_customer) ? $summary_customer : [];
$summary_amount_cents = isset($summary_invoice['amount_cents']) ? (float) $summary_invoice['amount_cents'] : ((isset($summary_invoice['amount']) ? (float) $summary_invoice['amount'] : 0) * (isset($summary_invoice['amount_cents']) ? 1 : 100));
$summary_currency = isset($summary_invoice['currency']) ? strtoupper($summary_invoice['currency']) : 'USD';
$summary_plan = $summary_invoice['plan_name'] ?? ($summary_invoice['plan_id'] ?? '');
$summary_bouquet = $summary_invoice['bouquet_name'] ?? '';
$summary_connections = !empty($subscriptions) ? count($subscriptions) : (int) ($summary_invoice['connections'] ?? 1);
$order_amount_display = ($summary_amount_cents > 0) ? number_format($summary_amount_cents / 100, 2) : '';
$currency_symbols = [
    'USD' => '$',
    'EUR' => '€',
    'GBP' => '£',
];
$order_amount_formatted = $order_amount_display !== '' ? (($currency_symbols[$summary_currency] ?? '') . $order_amount_display . ' ' . $summary_currency) : '';
$order_reference = strtoupper(substr($invoice_id, -6));
$customer_name = isset($summary_customer['name']) ? (string) $summary_customer['name'] : '';
$customer_email = isset($summary_customer['email']) ? (string) $summary_customer['email'] : '';
$invoice_status = isset($summary_invoice['status']) ? (string) $summary_invoice['status'] : '';
$invoice_status_display = $invoice_status ? ucwords(str_replace('_',' ', $invoice_status)) : '';
$is_invoice_paid = $is_payment_success || strtolower($invoice_status) === 'paid';
$brand_name = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
$default_plan_label = $brand_name ? sprintf(__('%s Plan', 'webtv'), $brand_name) : __('Subscription Plan', 'webtv');
$plan_cycle_label = plan_cycle_display($summary_invoice, $summary_plan ?: $default_plan_label);
$plan_display_name = $summary_plan ?: $plan_cycle_label;
$plan_code = !empty($summary_invoice['plan_id']) ? (string) $summary_invoice['plan_id'] : '';
$pack_name_display = $summary_bouquet ?: __('Selected during checkout', 'webtv');
$seats_hint = $summary_connections === 1 ? __('Active seat', 'webtv') : __('Active seats', 'webtv');
$paid_at_display = !empty($summary_invoice['paid_at']) ? date_i18n(get_option('date_format','F j, Y'), strtotime($summary_invoice['paid_at'])) : '';
$sassai_platform_name = trim((string) get_option('sassai_platform_name', ''));
if ($sassai_platform_name === '') {
    $sassai_platform_name = $brand_name ?: 'SaaS Obalytics';
}
$brand_eyebrow = $sassai_platform_name ?: __('Workspace', 'webtv');
$setup_guide_url = build_wp_setup_url($setup_guide_url ?? '');
$has_pending_provisioning = $is_invoice_paid && !$has_confirmed_subscriptions;
$invoice_download_prefix = sanitize_title($sassai_platform_name ?: ($brand_name ?: 'invoice'));
$payment_success_default = __('Your subscription is ready. A copy of these credentials has also been sent to your email.', 'webtv');
$payment_pending_default = __('Your IPTV subscription is paid and provisioning is still running. We will email the credentials shortly or intervene manually if needed.', 'webtv');

if ($session_token) {
    $client_area_url = build_magic_redirect($sassai_front_app, $session_token, '/user');
} elseif (!$client_area_url) {
    $client_area_url = $sassai_front_app . '/user';
}

if ($invoice_id) {
    if ($session_token) {
        $invoice_url = build_magic_redirect($sassai_front_app, $session_token, '/invoices/' . rawurlencode($invoice_id));
        $invoice_pdf_url = add_query_arg(
            ['token' => $session_token],
            trailingslashit($sassai_api_base) . 'invoices/' . rawurlencode($invoice_id) . '/pdf'
        );
    } else {
        if (empty($invoice_url)) {
            $invoice_url = $sassai_front_app . '/invoices/' . $invoice_id;
        }
        if (empty($invoice_pdf_url)) {
            $invoice_pdf_url = '';
        }
    }
} else {
    $invoice_url = $client_area_url;
}

?>
<style>
/* ===== Theme tokens (consistent with your pages) ===== */
#thanks-section{
  --bg:#0b0d12; --panel:#121622; --panel2:#0e1220; --muted:#a2acc7; --text:#e9ecf6; --white:#ffffff;
  --primary:#6366f1; /* header btn start */
  --primary2:#7c3aed; /* header btn end */
  --success:#22c55e; --success2:#16a34a; --border:#22283a;
  background:var(--bg); position:relative;
}

/* Orbs + grid */
#thanks-section .bg-orb-top,
#thanks-section .bg-orb-bottom{
  position:absolute; left:0; right:0; height:340px; filter: blur(44px); pointer-events:none;
  background:
    radial-gradient(50% 42% at 15% 0%, rgba(99,255,160,.20) 0%, rgba(99,255,160,0) 65%),
    radial-gradient(55% 52% at 85% 0%, rgba(109,92,255,.18) 0%, rgba(109,92,255,0) 65%);
}
#thanks-section .bg-orb-top{ top:0; opacity:.9; }
#thanks-section .bg-orb-bottom{ bottom:0; opacity:.4; }
#thanks-section .bg-grid:before{
  content:""; position:absolute; inset:0;
  background-image: linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
  background-size: 28px 28px, 28px 28px;
  mask-image: radial-gradient(80% 70% at 50% 50%, black 0%, transparent 80%);
  opacity:.35; pointer-events:none;
}

/* Layout (more line-height) */
#thanks-page .wrap{ max-width:880px; margin:0 auto; padding:108px 20px 120px; position:relative }
#thanks-page .title{
  color:var(--text); font-weight:800; font-size:34px; line-height:1.15; text-align:center; margin:0 0 10px
}
#thanks-page .subtitle{
  color:var(--muted); text-align:center; margin:0 0 32px; font-size:15px; line-height:1.75
}

/* Airy section (replaces “card”) */
#thanks-page .surface{
  background: linear-gradient(180deg, rgba(255,255,255,.06), rgba(255,255,255,.03));
  border:1px solid rgba(255,255,255,.12);
  border-radius:18px;
  padding:28px 22px 26px;
  box-shadow:0 24px 80px rgba(0,0,0,.55), inset 0 1px 0 rgba(255,255,255,.06);
}

/* Success icon (bigger) */
.check{
  width:100px; height:100px; border-radius:50%;
  display:grid; place-items:center; margin:0 auto 14px;
  background: radial-gradient(120% 180% at 0% 0%, var(--success), var(--success2));
  box-shadow:0 12px 30px rgba(34,197,94,.35);
  color:#fff; font-size:48px;
}
.check.pending{
  background: linear-gradient(120deg,#f97316,#fb923c);
  box-shadow:0 12px 30px rgba(249,115,22,.35);
}
.check i{ transform: scale(0.9); animation: pop .45s cubic-bezier(.2,.8,.2,1) both }
@keyframes pop{ from{ transform: scale(.6); opacity:.4 } to{ transform: scale(.9); opacity:1 } }

/* Headline + lead with comfortable line-height */
#thanks-page .headline{
  color:var(--white); font-weight:800; font-size:22px; text-align:center; margin:0 0 10px; line-height:1.35
}
#thanks-page .lead{
  color:#d7dbff; font-size:15px; text-align:center; margin:0 0 18px; line-height:1.85
}

/* Credentials section */
.credentials{ margin:24px 0; }
.credentials .cred-box{
  background:var(--panel2); border:1px solid rgba(255,255,255,.10);
  border-radius:14px; padding:16px 18px; margin-bottom:12px;
}
.credentials .cred-label{
  color:var(--muted); font-size:11px; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:6px;
}
.credentials .cred-value{
  color:var(--white); font-size:14px; font-family: monospace; word-break: break-all;
  background:rgba(0,0,0,.3); padding:8px 12px; border-radius:8px; position:relative;
}
.credentials .copy-btn{
  position:absolute; right:8px; top:50%; transform:translateY(-50%);
  background:var(--primary); color:#fff; border:none; padding:6px 12px; border-radius:6px;
  cursor:pointer; font-size:11px; font-weight:600;
}
.credentials .copy-btn:hover{ background:var(--primary2); }

/* Buttons: solid, like header CTA */
.cta-row{ display:flex; flex-wrap:wrap; gap:12px; justify-content:center; margin-top:20px }
.btn{
  position:relative; overflow:hidden;
  display:inline-flex; align-items:center; justify-content:center; gap:.6rem;
  border:none; cursor:pointer; border-radius:14px; padding:13px 18px;
  font-weight:800; font-size:14px; color:#fff;
  background:linear-gradient(90deg,var(--primary),var(--primary2));
  box-shadow:0 10px 26px rgba(99,102,241,.28);
  transition: transform .12s ease, box-shadow .15s ease
}
.btn:hover{ transform:translateY(-1px); box-shadow:0 12px 32px rgba(99,102,241,.40) }
.btn::after{
  content:""; position:absolute; inset:-1px;
  background:linear-gradient(120deg, rgba(255,255,255,.18), rgba(255,255,255,0) 40%);
  transform:translateX(-120%) skewX(-15deg); transition:transform .6s ease; pointer-events:none;
}
.btn:hover::after{ transform:translateX(120%) skewX(-15deg); }

.btn.secondary{
  background:linear-gradient(90deg,#5b5fdb,#6a2fd6);
  box-shadow:0 10px 26px rgba(90,95,219,.26);
}

/* Small footnote */
.small-note{ color:var(--muted); font-size:12px; text-align:center; margin-top:12px; line-height:1.8 }
.credentials .device-block{
  border:1px solid rgba(255,255,255,.12);
  border-radius:16px;
  padding:16px 18px 10px;
  margin-bottom:18px;
  background:rgba(255,255,255,.02);
}
.credentials .device-header{
  display:flex;
  justify-content:space-between;
  align-items:center;
  font-weight:700;
  color:#fff;
  margin-bottom:12px;
  text-transform:uppercase;
  letter-spacing:.08em;
  font-size:12px;
}
.credentials .device-package{
  color:#a5b4fc;
  font-size:11px;
  letter-spacing:.1em;
}
.order-summary{
  margin:24px 0 10px;
  padding:20px 22px;
  border:1px solid rgba(255,255,255,.12);
  border-radius:20px;
  background:rgba(10,12,20,.55);
  box-shadow:0 20px 60px rgba(0,0,0,.5);
}
.invoice-summary{
  display:flex;
  flex-wrap:wrap;
  justify-content:space-between;
  gap:18px;
  padding:6px 4px 18px;
}
.invoice-summary-primary{
  flex:1 1 260px;
}
.invoice-summary-primary span{
  display:inline-block;
  font-size:11px;
  letter-spacing:.3em;
  text-transform:uppercase;
  color:rgba(255,255,255,.55);
  margin-bottom:8px;
}
.invoice-summary-primary h3{
  margin:0;
  font-size:22px;
  color:#fff;
  font-weight:800;
}
.invoice-summary-primary p{
  margin:6px 0 0;
  color:#cdd4fc;
  font-size:14px;
  line-height:1.6;
}
.invoice-summary-amount{
  flex:0 0 220px;
  border:1px solid rgba(255,255,255,.14);
  border-radius:16px;
  padding:16px;
  background:rgba(8,10,18,.7);
}
.invoice-summary-amount span{
  display:block;
  font-size:11px;
  letter-spacing:.3em;
  text-transform:uppercase;
  color:rgba(255,255,255,.5);
  margin-bottom:6px;
}
.invoice-summary-amount strong{
  display:block;
  font-size:20px;
  color:#fff;
  font-weight:800;
}
.invoice-summary-amount em{
  display:block;
  font-style:normal;
  font-size:12px;
  color:rgba(255,255,255,.7);
  margin-top:4px;
}
.invoice-tag{
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:4px 10px;
  border-radius:999px;
  border:1px solid rgba(255,255,255,.2);
  font-size:11px;
  letter-spacing:.2em;
  text-transform:uppercase;
  color:#dfe3ff;
  margin-top:10px;
}
.order-meta-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(150px,1fr));
  gap:16px;
  margin-bottom:18px;
}
.order-meta-card{
  border:1px solid rgba(255,255,255,.1);
  border-radius:16px;
  padding:16px;
  background:rgba(8,9,18,.65);
}
.order-meta-card span{
  display:block;
  font-size:11px;
  text-transform:uppercase;
  letter-spacing:.4em;
  margin-bottom:8px;
  color:rgba(255,255,255,.45);
}
.order-meta-card strong{
  display:block;
  font-size:15px;
  color:#fff;
  font-weight:700;
}
.order-meta-card em{
  display:block;
  margin-top:4px;
  font-style:normal;
  font-size:12px;
  color:rgba(255,255,255,.65);
}
.order-cta-row{
  display:flex;
  flex-wrap:wrap;
  gap:12px;
  justify-content:flex-start;
  margin-top:12px;
}
.order-cta-row .btn{
  flex:1 1 220px;
  justify-content:center;
}
.notice-card{
  border:1px solid rgba(255,255,255,.12);
  border-radius:16px;
  padding:20px;
  margin-top:18px;
  background:rgba(255,255,255,.03);
  color:var(--muted);
  font-size:14px;
  line-height:1.6;
}
.notice-card .error-text{
  display:block;
  margin-top:8px;
  font-size:13px;
  color:#f97316;
}
.order-id-pill{
  display:inline-flex;
  align-items:center;
  gap:6px;
  margin:16px auto 0 auto;
  padding:8px 18px;
  border-radius:999px;
  background:rgba(255,255,255,.12);
  color:#fff;
  font-size:12px;
  letter-spacing:.4em;
  text-transform:uppercase;
}
.toast-container{
  position:fixed;
  bottom:24px;
  right:24px;
  display:flex;
  flex-direction:column;
  gap:10px;
  z-index:9999;
}
.toast-message{
  background:rgba(15,23,42,.95);
  color:#fff;
  padding:12px 16px;
  border-radius:12px;
  box-shadow:0 20px 50px rgba(0,0,0,.35);
  font-size:13px;
  border:1px solid rgba(255,255,255,.15);
  animation:toastIn .25s ease;
}
.toast-message.error{ background:rgba(220,38,38,.9); }
@keyframes toastIn{ from{ opacity:0; transform:translateY(12px);} to{ opacity:1; transform:translateY(0);} }
.celebration-headline{
  text-align:center;
  margin:0 auto 26px;
  max-width:640px;
}
.celebration-headline h2{
  font-size:30px;
  margin:10px 0 12px;
  color:#fff;
  letter-spacing:-0.01em;
}
.celebration-headline p{
  color:#c2c8f0;
  font-size:15px;
  line-height:1.8;
  margin:0 auto 12px;
}
.celebration-eyebrow{
  text-transform:uppercase;
  letter-spacing:0.55em;
  font-size:11px;
  color:rgba(255,255,255,.6);
}
.setup-guide-link{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:10px;
  padding:10px 18px;
  border-radius:999px;
  border:1px solid rgba(255,255,255,.2);
  font-size:12px;
  letter-spacing:0.25em;
  text-transform:uppercase;
  color:#fff;
  backdrop-filter:blur(6px);
  background:rgba(255,255,255,.06);
}
.setup-guide-link:hover{
  background:rgba(255,255,255,.15);
}
</style>

<section id="thanks-section">
  <div class="bg-orb-top"></div>
  <div class="bg-orb-bottom"></div>
  <div class="bg-grid"></div>

  <main id="thanks-page">
    <div class="wrap">
      <h1 class="title"><?php echo tx_or_rec('order_title','Order Confirmed'); ?></h1>
      <p class="subtitle"><?php echo tx_or_rec('order_subtitle','Review your subscription confirmation below.'); ?></p>

      <div class="surface" role="status" aria-live="polite">
        <?php if ($is_invoice_paid): ?>
          <div class="check <?php echo $has_pending_provisioning ? 'pending' : ''; ?>" aria-hidden="true">
            <i class="fa-solid <?php echo $has_pending_provisioning ? 'fa-hourglass-half' : 'fa-check'; ?>"></i>
          </div>

          <div class="celebration-headline">
            <p class="celebration-eyebrow">
              <?php echo esc_html($has_pending_provisioning ? __('Provisioning in progress','webtv') : __('Activation complete','webtv')); ?>
            </p>
            <h2>
              <?php if ($customer_name): ?>
                <?php printf(esc_html__('Thank you, %s!','webtv'), esc_html($customer_name)); ?>
              <?php else: ?>
                <?php esc_html_e('Thank you for your purchase!','webtv'); ?>
              <?php endif; ?>
            </h2>
            <p>
              <?php
                if ($has_pending_provisioning) {
                  echo tx_or_rec('payment_pending_message', $payment_pending_default);
                } else {
                  echo tx_or_rec('payment_success_message', $payment_success_default);
                }
              ?>
            </p>
            <?php if ($setup_guide_url && !$has_pending_provisioning): ?>
              <a href="<?php echo esc_url($setup_guide_url); ?>" class="setup-guide-link" target="_blank" rel="noreferrer">
                <?php esc_html_e('Open setup guide','webtv'); ?>
              </a>
            <?php endif; ?>
          </div>
          <?php if ($order_reference): ?>
            <div class="order-id-pill">
              <?php printf(esc_html__('Order ID #%s','webtv'), esc_html($order_reference)); ?>
            </div>
          <?php endif; ?>

          <div class="order-summary">
            <div class="invoice-summary">
              <div class="invoice-summary-primary">
                <span><?php echo esc_html($brand_eyebrow); ?></span>
                <h3><?php echo esc_html($plan_display_name); ?></h3>
                <p><?php echo esc_html($plan_cycle_label); ?></p>
                <?php if ($summary_bouquet): ?>
                  <p><?php echo esc_html($summary_bouquet); ?></p>
                <?php endif; ?>
                <?php if ($plan_code): ?>
                  <div class="invoice-tag"><?php printf(esc_html__('Workspace plan ID: %s', 'webtv'), esc_html($plan_code)); ?></div>
                <?php endif; ?>
              </div>
              <div class="invoice-summary-amount">
                <span><?php esc_html_e('Amount Paid','webtv'); ?></span>
                <strong><?php echo esc_html($order_amount_formatted ?: __('Pending','webtv')); ?></strong>
                <?php if ($invoice_status_display): ?>
                  <em><?php echo esc_html($invoice_status_display); ?></em>
                <?php endif; ?>
                <?php if ($paid_at_display): ?>
                  <em><?php echo esc_html($paid_at_display); ?></em>
                <?php endif; ?>
              </div>
            </div>
            <div class="order-meta-grid">
              <div class="order-meta-card">
                <span><?php esc_html_e('Seats','webtv'); ?></span>
                <strong><?php echo esc_html($summary_connections); ?></strong>
                <em><?php echo esc_html($seats_hint); ?></em>
              </div>
              <?php if ($customer_name || $customer_email): ?>
                <div class="order-meta-card">
                  <span><?php esc_html_e('Billing contact','webtv'); ?></span>
                  <strong><?php echo esc_html($customer_name ?: __('New client','webtv')); ?></strong>
                  <?php if ($customer_email): ?><em><?php echo esc_html($customer_email); ?></em><?php endif; ?>
                </div>
              <?php endif; ?>
              <?php if ($invoice_status_display || $paid_at_display): ?>
                <div class="order-meta-card">
                  <span><?php esc_html_e('Status','webtv'); ?></span>
                  <strong><?php echo esc_html($invoice_status_display ?: __('Paid','webtv')); ?></strong>
                  <?php if ($paid_at_display): ?><em><?php echo esc_html($paid_at_display); ?></em><?php endif; ?>
                </div>
              <?php endif; ?>
              <?php if ($order_reference || $invoice_id): ?>
                <div class="order-meta-card">
                  <span><?php esc_html_e('Invoice reference','webtv'); ?></span>
                  <strong><?php echo esc_html($order_reference ?: strtoupper($invoice_id)); ?></strong>
                  <?php if ($invoice_id): ?><em><?php echo esc_html($invoice_id); ?></em><?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
            <?php if (!empty($invoice_url)): ?>
              <?php
                $download_attr = '';
                if (!empty($invoice_pdf_url)) {
                  $download_name = sprintf(
                    '%s-invoice-%s.pdf',
                    $invoice_download_prefix ?: 'invoice',
                    $order_reference ? strtolower($order_reference) : sanitize_file_name($invoice_id ?: uniqid())
                  );
                  $download_attr = ' download="' . esc_attr($download_name) . '"';
                }
              ?>
              <div class="order-cta-row">
                <a
                  href="<?php echo esc_url($invoice_pdf_url ?: $invoice_url); ?>"
                  class="btn"
                  target="_blank"
                  rel="noreferrer"
                  <?php echo $download_attr; ?>
                >
                  <i class="fa-solid fa-file-invoice" aria-hidden="true"></i>
                  <span><?php echo tx_or_rec('view_invoice','View Invoice'); ?></span>
                </a>
              </div>
            <?php endif; ?>
          </div>

          <?php if ($has_confirmed_subscriptions): ?>
            <div class="credentials">
              <?php foreach ($subscriptions as $index => $device): 
                $device_label = isset($device['device_number']) ? (int) $device['device_number'] : $index + 1;
                $expires_label = !empty($device['expires_at']) ? date_i18n(get_option('date_format', 'F j, Y'), strtotime($device['expires_at'])) : '';
              ?>
                <div class="device-block">
                  <div class="device-header">
                    <span><?php printf(esc_html__('Connection %d', 'webtv'), $device_label); ?></span>
                    <?php if (!empty($device['package_name'])): ?>
                      <span class="device-package"><?php echo esc_html($device['package_name']); ?></span>
                    <?php endif; ?>
                  </div>

                  <?php if (!empty($device['m3u_url'])): ?>
                    <div class="cred-box">
                      <div class="cred-label"><?php esc_html_e('Playlist URL (M3U)', 'webtv'); ?></div>
                      <div class="cred-value">
                        <?php echo esc_html($device['m3u_url']); ?>
                        <button class="copy-btn" data-copy="<?php echo esc_attr($device['m3u_url']); ?>"><?php esc_html_e('Copy','webtv'); ?></button>
                      </div>
                    </div>
                  <?php endif; ?>

                  <?php if (!empty($device['xtream_host'])): ?>
                    <div class="cred-box">
                      <div class="cred-label"><?php esc_html_e('Streaming Host','webtv'); ?></div>
                      <div class="cred-value">
                        <?php echo esc_html($device['xtream_host']); ?>
                        <button class="copy-btn" data-copy="<?php echo esc_attr($device['xtream_host']); ?>"><?php esc_html_e('Copy','webtv'); ?></button>
                      </div>
                    </div>
                    <div class="cred-box">
                      <div class="cred-label"><?php esc_html_e('Streaming Username','webtv'); ?></div>
                      <div class="cred-value">
                        <?php echo esc_html($device['xtream_username']); ?>
                        <button class="copy-btn" data-copy="<?php echo esc_attr($device['xtream_username']); ?>"><?php esc_html_e('Copy','webtv'); ?></button>
                      </div>
                    </div>
                    <div class="cred-box">
                      <div class="cred-label"><?php esc_html_e('Streaming Password','webtv'); ?></div>
                      <div class="cred-value">
                        <?php echo esc_html($device['xtream_password']); ?>
                        <button class="copy-btn" data-copy="<?php echo esc_attr($device['xtream_password']); ?>"><?php esc_html_e('Copy','webtv'); ?></button>
                      </div>
                    </div>
                  <?php endif; ?>

                  <?php if ($expires_label): ?>
                    <div class="cred-box">
                      <div class="cred-label"><?php esc_html_e('Expires On','webtv'); ?></div>
                      <div class="cred-value"><?php echo esc_html($expires_label); ?></div>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="notice-card">
              <p><?php echo tx_or_rec('credentials_pending_notice','We are finalizing your IPTV device provisioning. If automation is slow, our team will complete it manually and email you the credentials shortly.'); ?></p>
              <?php if (!empty($subscription_error) || !empty($finalize_error)): ?>
                <p class="error-text"><?php echo esc_html($subscription_error ?: $finalize_error); ?></p>
              <?php elseif ($has_pending_provisioning): ?>
                <p class="error-text"><?php esc_html_e('Automation was slower than expected. Our IPTV engineers have been alerted to finalize this order manually.', 'webtv'); ?></p>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <?php if ($support_wa || $support_email): ?>
            <p class="small-note">
              <?php echo tx_or_rec('need_help','Need help?'); ?>
              <?php if ($support_wa): ?>
                WhatsApp: <strong><?php echo esc_html($support_wa); ?></strong>
              <?php endif; ?>
              <?php if ($support_email): ?>
                Email: <strong><?php echo esc_html($support_email); ?></strong>
              <?php endif; ?>
            </p>
          <?php endif; ?>

        <?php else: ?>
          <!-- Fallback if payment not confirmed or credentials not available -->
          <div class="check" style="background:linear-gradient(120deg,#6366f1,#7c3aed)" aria-hidden="true"><i class="fa-solid fa-clock"></i></div>
          <div class="headline">
            <?php echo tx_or_rec('processing_title','Processing Your Order...'); ?>
          </div>
          <p class="lead">
            <?php echo tx_or_rec('processing_message','We are setting up your subscription. You will receive your credentials via email shortly.'); ?>
            <?php if (!empty($subscription_error)): ?>
              <br><span style="color:#f87171;font-size:13px;"><?php echo esc_html($subscription_error); ?></span>
            <?php endif; ?>
            <?php if (!empty($finalize_error)): ?>
              <br><span style="color:#f97316;font-size:13px;"><?php echo esc_html($finalize_error); ?></span>
            <?php endif; ?>
          </p>

          <div class="cta-row">
            <?php if (!empty($invoice_pdf_url) || !empty($invoice_url)): ?>
              <?php
                $download_attr = '';
                if (!empty($invoice_pdf_url)) {
                  $download_name = sprintf(
                    '%s-invoice-%s.pdf',
                    $invoice_download_prefix ?: 'invoice',
                    $order_reference ? strtolower($order_reference) : sanitize_file_name($invoice_id ?: uniqid())
                  );
                  $download_attr = ' download="' . esc_attr($download_name) . '"';
                }
              ?>
              <a
                href="<?php echo esc_url($invoice_pdf_url ?: $invoice_url); ?>"
                class="btn"
                target="_blank"
                rel="noreferrer noopener"
                <?php echo $download_attr; ?>
              >
                <i class="fa-solid fa-file-invoice" aria-hidden="true"></i>
                <span><?php echo tx_or_rec('view_invoice','View Invoice'); ?></span>
              </a>
            <?php endif; ?>
          </div>
          
          <div class="cta-row" style="margin-top:12px">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="btn" style="background:transparent;box-shadow:none;border:1px solid rgba(255,255,255,0.1)">
              <i class="fa-solid fa-house" aria-hidden="true"></i>
              <span><?php echo tx_or_rec('back_home','Back to Home'); ?></span>
            </a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</section>

<script>
(function(){
  const toastContainerId = 'order-toast-container';
  function showToast(message, type) {
    let container = document.getElementById(toastContainerId);
    if (!container) {
      container = document.createElement('div');
      container.id = toastContainerId;
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = 'toast-message' + (type === 'error' ? ' error' : '');
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = '0';
      setTimeout(() => toast.remove(), 250);
    }, 2200);
  }

  function copyToClipboard(text) {
    if (!navigator.clipboard) {
      showToast('Clipboard unavailable', 'error');
      return;
    }
    navigator.clipboard.writeText(text).then(() => {
      showToast('Copied to clipboard');
    }, () => {
      showToast('Failed to copy', 'error');
    });
  }

  document.addEventListener('click', function(event) {
    const button = event.target.closest('.copy-btn');
    if (!button) return;
    event.preventDefault();
    const value = button.getAttribute('data-copy') || '';
    if (!value) return;
    copyToClipboard(value);
  });
})();
</script>

<?php if ($is_invoice_paid): ?>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js" defer></script>
<script>
(function(){
  function fireConfetti(){
    if (typeof confetti !== 'function') return;
    confetti({ particleCount: 160, spread: 70, origin: { y: 0.6 } });
    setTimeout(() => confetti({ particleCount: 120, spread: 100, origin: { y: 0.4 } }), 400);
  }
  window.addEventListener('load', function(){
    setTimeout(fireConfetti, 450);
  });
})();
</script>
<?php endif; ?>

<?php get_footer(); ?>
