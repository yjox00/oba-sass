<?php
/**
 * Template Name: Checkout
 * Description: Marketing-friendly IPTV checkout with OTP verification before redirecting to the SaaS payment page.
 */

get_header();

$args = isset($args) && is_array($args) ? $args : [];

/* ---- Locale + translations ---- */
$path_locale = function_exists('webtv_current_locale') ? webtv_current_locale() : 'us';
if (!isset($tx) || !is_callable($tx)) {
  if (isset($args['tx']) && is_callable($args['tx'])) {
    $tx = $args['tx'];
  } else {
    $t  = function_exists('webtv_get_translations') ? webtv_get_translations($path_locale) : [];
    $tx = function($key) use ($t) { return $t[$key] ?? $key; };
  }
}
function tx_or($key, $fallback){
  global $tx;
  if (!is_callable($tx)) return $fallback;
  $val = (string) $tx($key);
  if ($val === '' || $val === $key) return $fallback;
  return $val;
}

/* ---- Currency helpers ---- */
$locale_to_currency = [
  'us'=>'USD','uk'=>'GBP','ca'=>'CAD','fr'=>'EUR','de'=>'EUR','es'=>'EUR',
  'it'=>'EUR','nl'=>'EUR','se'=>'SEK','no'=>'NOK'
];
$currency_symbols = [
  'USD'=>'$','EUR'=>"\u{20AC}",'GBP'=>"\u{00A3}",'CAD'=>'$','SEK'=>'kr','NOK'=>'kr'
];
$fx = [ 'USD'=>1.00, 'EUR'=>0.92, 'GBP'=>0.78, 'CAD'=>1.36, 'SEK'=>10.50, 'NOK'=>10.80 ];
if ($json = get_theme_mod('pricing_fx_rates_json', '')) {
  $maybe = json_decode($json, true);
  if (is_array($maybe)) $fx = array_merge($fx, $maybe);
}
if (function_exists('apply_filters')) $fx = apply_filters('webtv_pricing_fx_rates', $fx);

$forced_code   = get_theme_mod('pricing_currency_code', '');
$currency_code = $forced_code ?: ($locale_to_currency[$path_locale] ?? 'USD');
if (!isset($fx[$currency_code])) $currency_code = 'USD';
$symbol   = $currency_symbols[$currency_code] ?? '$';
$decimals = ($currency_code === 'JPY') ? 0 : 2;
$convert  = function(float $usd) use ($fx, $currency_code){ return $usd * ($fx[$currency_code] ?? 1.0); };

/* ---- Remote pricing helpers ---- */
function sassai_checkout_fetch_pricing(string $api_base): array {
  if (!$api_base) return [];
  $endpoint = trailingslashit($api_base) . 'pricing';
  $response = wp_remote_get($endpoint, ['timeout' => 8]);
  if (is_wp_error($response)) return [];
  $body = json_decode(wp_remote_retrieve_body($response), true);
  if (!isset($body['pricing']) || !is_array($body['pricing'])) return [];
  return $body['pricing'];
}

/* ---- Bouquet fetching ---- */
function sassai_checkout_fetch_bouquets(string $api_base): array {
  if (!$api_base) {
    error_log('[Bouquets] No API base URL provided');
    return [];
  }
  $endpoint = trailingslashit($api_base) . 'bouquets';
  error_log('[Bouquets] Fetching from: ' . $endpoint);
  
  $response = wp_remote_get($endpoint, ['timeout' => 8]);
  if (is_wp_error($response)) {
    error_log('[Bouquets] Error: ' . $response->get_error_message());
    return [];
  }
  
  $body = json_decode(wp_remote_retrieve_body($response), true);
  error_log('[Bouquets] Response: ' . print_r($body, true));
  
  if (!isset($body['bouquets']) || !is_array($body['bouquets'])) {
    error_log('[Bouquets] No bouquets array in response');
    return [];
  }
  
  error_log('[Bouquets] Found ' . count($body['bouquets']) . ' bouquets');
  return $body['bouquets'];
}



$default_templates = [
  ['tier' => 'Starter', 'monthly' => 49, 'yearly' => 39],
  ['tier' => 'Growth', 'monthly' => 129, 'yearly' => 109],
  ['tier' => 'Scale', 'monthly' => 249, 'yearly' => 209],
  ['tier' => 'Enterprise', 'monthly' => 499, 'yearly' => 419],
];

$sassai_api_base_raw  = (string) get_option('sassai_base_url', 'http://localhost:3000/api');
$sassai_api_base      = rtrim(webtv_resolve_sassai_api_base($sassai_api_base_raw), '/');
$sassai_front_app     = preg_replace('#/api/?$#i', '', $sassai_api_base);
$pricing_rows = sassai_checkout_fetch_pricing($sassai_api_base);
$bouquets = sassai_checkout_fetch_bouquets($sassai_api_base);

// Debug: Show bouquet count
error_log('[Checkout Page] Bouquets count: ' . count($bouquets));
if (empty($bouquets)) {
  error_log('[Checkout Page] WARNING: No bouquets loaded!');
}

if (empty($pricing_rows)) {
  foreach ($default_templates as $template) {
    $pricing_rows[] = [
      'tier' => $template['tier'],
      'cycle' => 'monthly',
      'price' => $template['monthly'],
      'currency' => 'USD',
    ];
    $pricing_rows[] = [
      'tier' => $template['tier'],
      'cycle' => 'yearly',
      'price' => $template['yearly'],
      'currency' => 'USD',
    ];
  }
}

$plans_by_cycle = ['monthly' => [], 'yearly' => []];
$tier_duration_map = [
  'starter'    => 1,
  'growth'     => 3,
  'scale'      => 6,
  'enterprise' => 12,
];
$single_note = tx_or('checkout_note_single', 'One connection streaming plan.');
$dual_note   = tx_or('checkout_note_dual', 'Two simultaneous connections included.');
$connection_labels = [
  'single' => tx_or('checkout_connection_single', '1 connection'),
  'dual'   => tx_or('checkout_connection_dual', '2 connections'),
];
$month_single = tx_or('checkout_month_single', '1 month');
$month_plural = tx_or('checkout_month_plural', '%d months');
$generic_plan_name = tx_or('iptv_plan_generic','IP-TV plan');

foreach ($pricing_rows as $row) {
  $cycle = isset($row['cycle']) && $row['cycle'] === 'yearly' ? 'yearly' : 'monthly';
  $tier_slug = sanitize_title((string) ($row['tier'] ?? 'iptv')) ?: 'iptv';
  if (!isset($tier_duration_map[$tier_slug])) continue;
  $slug = sanitize_title((string) ($row['slug'] ?? ''));
  if ($slug === '') {
    $slug = $tier_slug . '-' . $cycle;
  }
  $devices = $cycle === 'yearly' ? 2 : 1;
  $price_usd = isset($row['price']) ? (float) $row['price'] : 0.0;
  $local_amount = $convert($price_usd);
  $months = $tier_duration_map[$tier_slug] ?? 0;
  $months_label = $months === 1 ? $month_single : sprintf($month_plural, $months);
  $plan_name = $generic_plan_name;
  $display_label = sprintf('%s · %s', $plan_name, $months_label);
  $plans_by_cycle[$cycle][] = [
    'id' => $slug,
    'tier' => $plan_name,
    'tier_slug' => $tier_slug,
    'name' => $display_label,
    'label' => $display_label,
    'slug' => $slug,
    'cycle' => $cycle,
    'months' => $months,
    'months_label' => $months_label,
    'devices' => $devices,
    'price_usd' => $price_usd,
    'price_local' => number_format($local_amount, $decimals, '.', ''),
    'price_display' => $symbol . number_format($local_amount, $decimals),
    'description' => $devices > 1 ? $dual_note : $single_note,
  ];
}

foreach ($plans_by_cycle as $cycle_key => &$plans) {
  usort($plans, function($a, $b) {
    return ($a['months'] ?? 0) <=> ($b['months'] ?? 0);
  });
}
unset($plans);

$default_cycle = !empty($plans_by_cycle['monthly']) ? 'monthly' : 'yearly';
$default_plan = $plans_by_cycle[$default_cycle][0] ?? ($plans_by_cycle['yearly'][0] ?? null);

$plan_payload = [
  'monthly' => [],
  'yearly'  => [],
];
foreach ($plans_by_cycle as $cycle => $plans) {
  $seen = [];
  foreach ($plans as $plan) {
    $key = $cycle . '-' . ($plan['months'] ?? 0);
    if (isset($seen[$key])) continue;
    $plan_payload[$cycle][] = $plan;
    $seen[$key] = true;
  }
}
$default_plan = $plan_payload[$default_cycle][0] ?? ($plan_payload['yearly'][0] ?? null);

$form_config = [
  'apiBase'      => $sassai_api_base,
  'checkoutBase' => $sassai_front_app ?: home_url(),
  'storeId'      => (string) get_option('sassai_store_id', ''),
  'siteUrl'      => home_url('/'),
  'storeDomain'  => wp_parse_url(home_url('/'), PHP_URL_HOST) ?: home_url('/'),
  'locale'       => $path_locale,
];
?>
<style>
#checkout-section {
  --bg:#0b0d12; --panel:#121622; --panel2:#0e1220; --muted:#a2acc7; --text:#e9ecf6;
  --primary:#6d5cff; --primary2:#8b7bff; --danger:#ff5c7a; --border:#22283a;
  background: var(--bg); color: var(--text); position: relative;
}
#checkout-section .bg-orb-top,
#checkout-section .bg-orb-bottom {
  position:absolute; left:0; right:0; height:320px; filter: blur(40px); pointer-events:none;
}
#checkout-section .bg-orb-top {
  top:0; opacity:.9;
  background:
    radial-gradient(50% 40% at 20% 0%, rgba(141,126,255,.20) 0%, rgba(141,126,255,0) 65%),
    radial-gradient(55% 50% at 80% 0%, rgba(109,92,255,.18) 0%, rgba(109,92,255,0) 65%);
}
#checkout-section .bg-orb-bottom {
  bottom:0; opacity:.35;
  background:
    radial-gradient(50% 40% at 20% 100%, rgba(56,189,248,.20) 0%, rgba(56,189,248,0) 65%),
    radial-gradient(55% 50% at 80% 100%, rgba(109,92,255,.18) 0%, rgba(109,92,255,0) 65%);
}
#checkout-section .bg-grid:before{
  content:""; position:absolute; inset:0;
  background-image: linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
  background-size: 28px 28px, 28px 28px;
  mask-image: radial-gradient(80% 70% at 50% 50%, black 0%, transparent 80%);
  opacity:.35; pointer-events:none;
}
#checkout-page .wrap{ max-width:1100px; margin:0 auto; padding:108px 20px 120px; position:relative }
#checkout-page .title{ color:var(--text); font-weight:800; font-size:34px; text-align:center; margin:0 0 12px }
#checkout-page .subtitle{ color:var(--muted); text-align:center; margin:0 0 40px; font-size:15px }
#checkout-page .co-grid{ display:grid; gap:24px }
@media (min-width:980px){ #checkout-page .co-grid{ grid-template-columns:1fr 1fr } }
#checkout-page .co-card{
  background: linear-gradient(180deg, rgba(255,255,255,.06), rgba(255,255,255,.03));
  border:1px solid rgba(255,255,255,.12);
  border-radius:18px; padding:24px;
  box-shadow:0 24px 80px rgba(0,0,0,.55), inset 0 1px 0 rgba(255,255,255,.06);
}
#deviceToggle{
  position:relative;
  display:flex;
  gap:0;
  margin-bottom:18px;
  padding:4px;
  border-radius:999px;
  border:1px solid rgba(255,255,255,.18);
  background:var(--panel2);
  overflow:hidden;
}
#deviceToggle .toggle-indicator{
  position:absolute;
  top:4px;
  bottom:4px;
  width:calc(50% - 8px);
  border-radius:999px;
  background:linear-gradient(120deg,#7d4bff,#a66bff);
  box-shadow:0 10px 26px rgba(109,92,255,.35);
  left:4px;
  transition:left .2s ease;
}
#deviceToggle .toggle-option{
  flex:1;
  border:none;
  background:transparent;
  color:var(--muted);
  font-weight:700;
  font-size:13px;
  padding:10px 0;
  border-radius:999px;
  z-index:1;
  cursor:pointer;
  display:flex;
  align-items:center;
  justify-content:center;
  gap:.4rem;
}
#deviceToggle .toggle-option.active{ color:#fff; }
#planGrid{ display:grid; gap:18px; margin-bottom:20px }
@media(min-width:900px){ #planGrid{ grid-template-columns:repeat(2,minmax(0,1fr)); } }
#planGrid .plan-card{
  border:1px solid rgba(255,255,255,.12);
  border-radius:18px; padding:18px 20px 22px; background:var(--panel2);
  cursor:pointer; transition:border-color .15s ease, box-shadow .15s ease, transform .15s ease;
  position:relative; text-align:left;
}
#planGrid .plan-card h3{ margin:0 0 6px; font-size:18px; font-weight:800; color:#fff; }
#planGrid .plan-card p{ margin:0; color:var(--muted); font-size:13px; }
#planGrid .plan-card .price{ font-size:28px; font-weight:800; color:#fff; margin-top:16px; }
#planGrid .plan-card .plan-duration{ display:block; margin-top:8px; font-size:12px; color:#c9d7ff; letter-spacing:.08em; }
#planGrid .plan-card:hover{ border-color:rgba(255,255,255,.3); transform:translateY(-2px); }
#planGrid .plan-card.active{
  border-color:rgba(125,88,255,.9);
  box-shadow:0 25px 45px rgba(109,92,255,.45), 0 0 0 2px rgba(125,88,255,.4);
  background:linear-gradient(135deg, rgba(109,92,255,.5), rgba(20,0,40,.95));
  transform:translateY(-4px);
}
#planGrid .plan-card.active p,
#planGrid .plan-card.active .plan-duration{ color:#f5e7ff; }
#checkout-page .co-row{ display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-top:1px solid rgba(255,255,255,.10) }
#checkout-page .co-row:first-of-type{ border-top:0 }
#checkout-page .co-dim{ color:var(--muted); font-size:14px }
#checkout-page .co-strong{ font-weight:800 }
#checkout-page .plan-note{
  margin-top:18px; border-radius:12px; border:1px dashed rgba(255,255,255,.18);
  padding:12px; font-size:12px; color:#d2d7ff;
}
#checkout-section .field{ margin-bottom:16px }
#checkout-section label{ display:block; color:var(--text); font-size:13px; font-weight:700; margin:0 0 8px }
#checkout-section .control-wrap{ position:relative }
#checkout-section .icon{
  position:absolute; left:12px; top:50%; transform:translateY(-50%);
  opacity:.85; color:#c9d0ef; font-size:14px
}
#checkout-section .control{
  width:100%; padding:12px 16px 12px 44px; font-size:15px; border:1px solid var(--border);
  background:var(--panel2); color:var(--text); border-radius:6px; outline:none; transition:.2s;
}
#checkout-section .control:focus{
  border-color:var(--primary); box-shadow:0 0 0 2px rgba(109,92,255,.15);
}
#checkout-section .control.error{
  border-color:var(--danger);
}
#checkout-section select.control {
  appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23a2acc7' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 16px center;
  padding-right: 40px;
  cursor: pointer;
}
#checkout-section select.control:focus {
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%236d5cff' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
}
#checkout-section select.control option {
  background: var(--panel);
  color: var(--text);
  padding: 8px;
}
#checkout-section .err{ font-size:12px; color:var(--danger); margin-top:6px; display:none }
#checkout-section .err.show{ display:block }
#checkout-section .btn-cta{
  display:inline-flex; align-items:center; justify-content:center; gap:.5rem; width:100%;
  border:none; cursor:pointer; border-radius:14px; padding:14px 18px; font-weight:800; font-size:15px; color:#fff;
  background: linear-gradient(90deg, var(--primary2), var(--primary));
  box-shadow:0 10px 26px rgba(109,92,255,.35);
  transition: transform .12s ease, box-shadow .15s ease
}
#checkout-section .btn-cta:hover{ transform:translateY(-1px); box-shadow:0 12px 32px rgba(109,92,255,.45) }
#coOverlay{
  position:fixed; inset:0; display:none; align-items:center; justify-content:center;
  backdrop-filter: blur(10px); background:rgba(8,10,16,.58); z-index:9999
}
#coOverlay .modal{
  width:min(620px, calc(100vw - 40px));
  background: linear-gradient(180deg, rgba(255,255,255,.10), rgba(255,255,255,.06));
  border:1px solid rgba(255,255,255,.18);
  border-radius:18px; padding:22px 24px 24px;
  color:var(--text);
  box-shadow:0 24px 80px rgba(0,0,0,.6), inset 0 1px 0 rgba(255,255,255,.08);
}
#coOverlay .title{ margin:0 0 8px; font-size:18px; font-weight:800; letter-spacing:.2px; color:#e9ecf6 }
#coOverlay .sub{ margin:0 0 14px; font-size:14px; color:#d7dbff }
.progress{ position:relative; height:14px; border-radius:999px; overflow:hidden;
  background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.20); }
.progress .bar{
  position:absolute; left:0; top:0; bottom:0; width:0%;
  background: linear-gradient(90deg, #6d5cff 0%, #8b7bff 100%);
  filter: saturate(110%); box-shadow:0 6px 18px rgba(109,92,255,.45);
  transition: width .6s cubic-bezier(.22,.61,.36,1);
}
.progress:after{
  content:""; position:absolute; inset:0;
  background-image: repeating-linear-gradient(90deg, rgba(0,0,0,.18) 0 26px, transparent 26px 52px);
  pointer-events:none; opacity:.35;
}
#checkoutVerifyModal{
  position:fixed; inset:0; display:none; align-items:center; justify-content:center;
  background:rgba(7,5,15,.78); backdrop-filter: blur(14px); z-index:10000;
}
#checkoutVerifyModal .modal{
  width:min(480px, calc(100vw - 32px));
  background: linear-gradient(180deg, rgba(20,0,40,.9), rgba(10,0,20,.95));
  border:1px solid rgba(255,255,255,.08);
  border-radius:20px; padding:26px 28px 30px;
  color:#f0eaff;
  box-shadow:0 24px 90px rgba(0,0,0,.65);
}
#checkoutVerifyModal h3{ margin:0 0 8px; font-size:20px; font-weight:700; }
#checkoutVerifyModal p{ margin:0 0 12px; color:#d1c6ff; font-size:14px; text-align:center; }
#checkoutVerifyModal .code-input{
  display:flex; justify-content:center; gap:12px; margin:12px 0 6px;
}
#checkoutVerifyModal .code-input input{
  width:52px; height:60px; border-radius:14px; border:1px solid rgba(255,255,255,.18);
  background:#15042c; color:#fff; font-size:24px; text-align:center; letter-spacing:1px;
  font-weight:700; outline:none; caret-color:#fff;
}
#checkoutVerifyModal .modal-actions{
  display:flex; justify-content:center; margin-top:10px;
}
#checkoutVerifyModal .btn-primary{
  padding:12px 32px; border-radius:999px; border:none; cursor:pointer;
  font-size:15px; font-weight:700; transition:opacity .15s ease, transform .15s ease;
  min-width:170px;
  background:linear-gradient(120deg,#7d4bff,#a66bff); color:#fff; box-shadow:0 14px 35px rgba(125,75,255,.35);
}
#checkoutVerifyModal .btn-link{
  display:inline-block;margin-top:12px;color:#a58bff;font-size:13px;text-decoration:none;border:none;background:none;cursor:pointer;
}
#checkoutVerifyModal .btn-link[disabled]{opacity:.2;cursor:not-allowed;}
#verificationError{ margin:0 0 6px; font-size:13px; color:#fda4af; text-align:center; min-height:18px; }
</style>
<section id="checkout-section">
  <div class="bg-orb-top"></div>
  <div class="bg-orb-bottom"></div>
  <div class="bg-grid"></div>

  <main id="checkout-page">
    <div class="wrap">
      <h1 class="title"><?php echo tx_or('checkout_title','Choose your IP-TV plan'); ?></h1>
      <p class="subtitle"><?php echo tx_or('checkout_subtitle','Pick your package, confirm your email, and finish payment in our SaaS portal.'); ?></p>

      <?php if (empty($plan_payload['monthly']) && empty($plan_payload['yearly'])): ?>
        <div class="co-card">
          <p><?php esc_html_e('No IPTV plans are available. Please configure pricing inside the SaaS dashboard.','webtv'); ?></p>
        </div>
      <?php else: ?>
        <div class="co-grid">
          <div class="co-card">
            <div id="deviceToggle">
              <span class="toggle-indicator" aria-hidden="true"></span>
              <button type="button" class="toggle-option <?php echo $default_cycle === 'monthly' ? 'active' : ''; ?>" data-cycle="monthly">
                <i class="fas fa-tv" aria-hidden="true"></i> <?php echo tx_or('checkout_toggle_single','1 connection'); ?>
              </button>
              <button type="button" class="toggle-option <?php echo $default_cycle === 'yearly' ? 'active' : ''; ?>" data-cycle="yearly">
                <i class="fas fa-layer-group" aria-hidden="true"></i> <?php echo tx_or('checkout_toggle_dual','2 connections'); ?>
              </button>
            </div>
            <div id="planGrid">
              <?php foreach ($plan_payload[$default_cycle] as $plan): ?>
                <button
                  type="button"
                  class="plan-card<?php echo ($default_plan && $plan['id'] === $default_plan['id']) ? ' active' : ''; ?>"
                  data-plan-id="<?php echo esc_attr($plan['id']); ?>"
                  data-plan-cycle="<?php echo esc_attr($plan['cycle']); ?>"
                  data-plan-tier="<?php echo esc_attr($plan['tier']); ?>"
                  data-plan-devices="<?php echo esc_attr($plan['devices']); ?>"
                  data-plan-price="<?php echo esc_attr($plan['price_display']); ?>"
                  data-plan-price-raw="<?php echo esc_attr($plan['price_local']); ?>"
                  data-plan-slug="<?php echo esc_attr($plan['slug']); ?>"
                  data-plan-description="<?php echo esc_attr($plan['description']); ?>"
                >
                  <h3><?php echo esc_html($plan['label']); ?></h3>
                  <p><?php echo esc_html($plan['description']); ?></p>
                  <span class="plan-duration"><?php echo esc_html($plan['months_label']); ?></span>
                  <div class="price"><?php echo esc_html($plan['price_display']); ?></div>
                </button>
              <?php endforeach; ?>
            </div>
            <div class="plan-note" id="planNote">
              <?php echo esc_html($default_plan['description'] ?? ''); ?>
            </div>
            <div class="co-card" style="margin-top:24px;">
              <h2 style="margin-top:0;"><?php echo tx_or('checkout_summary','Summary'); ?></h2>
              <div class="co-row">
                <div class="co-dim"><?php echo tx_or('checkout_summary_plan','Plan'); ?></div>
                <div class="co-strong" id="summaryPlan"><?php echo esc_html($default_plan['name'] ?? ($default_plan['label'] ?? '')); ?></div>
              </div>
              <div class="co-row">
                <div class="co-dim"><?php echo tx_or('checkout_summary_duration','Duration'); ?></div>
                <div class="co-strong" id="summaryDuration">
                  <?php echo esc_html($default_plan['months_label'] ?? ''); ?>
                </div>
              </div>
              <div class="co-row">
                <div class="co-dim"><?php echo tx_or('checkout_summary_connections','Connections'); ?></div>
                <div class="co-strong" id="summaryConnections">
                  <?php echo esc_html($default_plan ? ($default_plan['devices'] > 1 ? $connection_labels['dual'] : $connection_labels['single']) : ''); ?>
                </div>
              </div>
              <div class="co-row">
                <div class="co-dim"><?php echo tx_or('checkout_summary_devices','Devices'); ?></div>
                <div class="co-strong" id="summaryDevices"><?php echo esc_html($default_plan['devices'] ?? ''); ?></div>
              </div>
              <div class="co-row">
                <div class="co-dim"><?php echo tx_or('checkout_summary_total','Total due today'); ?></div>
                <div class="co-strong" id="summaryTotal"><?php echo esc_html($default_plan['price_display'] ?? ''); ?></div>
              </div>
            </div>
          </div>

          <div>
            <form
              id="checkoutForm"
              class="co-card"
              novalidate
              data-config="<?php echo esc_attr( wp_json_encode( $form_config ) ); ?>"
            >
              <input type="hidden" name="plan_id" id="plan_id" value="<?php echo esc_attr($default_plan['id'] ?? ''); ?>">
              <input type="hidden" name="plan_slug" id="plan_slug" value="<?php echo esc_attr($default_plan['slug'] ?? ''); ?>">
              <input type="hidden" name="plan_cycle" id="plan_cycle" value="<?php echo esc_attr($default_plan['cycle'] ?? $default_cycle); ?>">

              <h2 style="margin-top:0;"><?php echo tx_or('checkout_contact_title','Contact details'); ?></h2>
              <div class="field">
                <label for="checkout_name"><?php echo tx_or('checkout_name','Full name'); ?> *</label>
                <div class="control-wrap">
                  <i class="fas fa-user icon" aria-hidden="true"></i>
                  <input id="checkout_name" name="name" type="text" class="control" autocomplete="name" required />
                </div>
                <p class="err" data-for="name"></p>
              </div>
              <div class="field">
                <label for="checkout_email"><?php echo tx_or('checkout_email','Email address'); ?> *</label>
                <div class="control-wrap">
                  <i class="fas fa-envelope icon" aria-hidden="true"></i>
                  <input id="checkout_email" name="email" type="email" class="control" autocomplete="email" required />
                </div>
                <p class="err" data-for="email"></p>
              </div>
              <div class="field">
                <label for="checkout_whatsapp"><?php echo tx_or('checkout_whatsapp','WhatsApp (optional)'); ?></label>
                <div class="control-wrap">
                  <i class="fab fa-whatsapp icon" aria-hidden="true"></i>
                  <input id="checkout_whatsapp" name="whatsapp" type="text" class="control" inputmode="tel" placeholder="+1 555 123 4567" />
                </div>
                <p class="err" data-for="whatsapp"></p>
              </div>

              <!-- Bouquet Selection -->
              <div class="field">
                <label for="checkout_bouquet"><?php echo tx_or('checkout_bouquet','Select Package'); ?> *</label>
                <div class="control-wrap">
                  <i class="fas fa-tv icon" aria-hidden="true"></i>
                  <select id="checkout_bouquet" name="bouquet" class="control" required>
                    <option value="">-- <?php echo tx_or('checkout_select_package','Choose your package'); ?> --</option>
                    <?php foreach ($bouquets as $bouquet): ?>
                      <option 
                        value="<?php echo esc_attr($bouquet['id']); ?>" 
                        data-name="<?php echo esc_attr($bouquet['name']); ?>"
                      >
                        <?php echo esc_html($bouquet['name']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <p class="err" data-for="bouquet"></p>
              </div>

              <p style="font-size:12px;color:var(--muted);margin-bottom:18px;">
                <?php echo tx_or('checkout_copy','We will send a six-digit code to confirm your email before opening the secure payment page with your details prefilled.'); ?>
              </p>

              <button type="submit" class="btn-cta">
                <i class="fas fa-lock" aria-hidden="true"></i>
                <?php echo tx_or('checkout_cta','Complete Payment'); ?>
              </button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </main>
</section>

<div id="coOverlay" aria-hidden="true">
  <div class="modal" role="dialog" aria-live="polite" aria-label="<?php echo esc_attr(tx_or('checkout_overlay_working','Processing…')); ?>">
    <div class="title" id="coProgressTitle"><?php echo tx_or('checkout_overlay_working','Processing…'); ?></div>
    <div class="sub" id="coProgressHint"><?php echo tx_or('checkout_overlay_hint','Please wait while we contact the SaaS API.'); ?></div>
    <div class="progress">
      <div class="bar" id="coProgressBar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></div>
    </div>
  </div>
</div>

<div id="checkoutVerifyModal" aria-hidden="true">
  <div class="modal" role="dialog" aria-live="polite">
    <h3><?php echo tx_or('verification_title','Check your email'); ?></h3>
    <p><?php echo tx_or('verification_subtitle','We sent a six-digit code to '); ?><span id="verifyEmailTarget" style="font-weight:700;"></span></p>
    <div class="code-input" id="verifyDigits">
      <?php for ($i = 0; $i < 6; $i++): ?>
        <input type="text" inputmode="numeric" maxlength="1" class="verification-digit" data-index="<?php echo $i; ?>" aria-label="<?php echo esc_attr(sprintf(tx_or('verification_digit_label','Digit %d'), $i + 1)); ?>" />
      <?php endfor; ?>
    </div>
    <p id="verificationError"></p>
    <div class="modal-actions">
      <button type="button" class="btn-primary" id="btnVerifyCode"><?php echo tx_or('verification_cta','Verify'); ?></button>
    </div>
    <p id="verificationCountdown"></p>
    <button type="button" class="btn-link" id="btnResendCode" disabled><?php echo tx_or('verification_resend','Resend code'); ?></button>
  </div>
</div>

<?php if (!empty($plan_payload['monthly']) || !empty($plan_payload['yearly'])): ?>
<script>
(function(){
  const planData = <?php echo wp_json_encode($plan_payload); ?>;
  const defaultCycle = "<?php echo esc_js($default_cycle); ?>";
  const defaultPlan = <?php echo wp_json_encode($default_plan); ?>;
  const config = (() => {
    try { return JSON.parse(document.getElementById('checkoutForm').getAttribute('data-config') || '{}'); }
    catch { return {}; }
  })();

  const connectionLabels = <?php echo wp_json_encode($connection_labels); ?>;
  const planGrid = document.getElementById('planGrid');
  const planNote = document.getElementById('planNote');
  const deviceToggle = document.getElementById('deviceToggle');
  const summaryPlan = document.getElementById('summaryPlan');
  const summaryDuration = document.getElementById('summaryDuration');
  const summaryConnections = document.getElementById('summaryConnections');
  const summaryDevices = document.getElementById('summaryDevices');
  const summaryTotal = document.getElementById('summaryTotal');
  const hiddenPlanId = document.getElementById('plan_id');
  const hiddenPlanSlug = document.getElementById('plan_slug');
  const hiddenPlanCycle = document.getElementById('plan_cycle');
  const form = document.getElementById('checkoutForm');
  const errors = form ? form.querySelectorAll('.err') : [];
  const overlay = document.getElementById('coOverlay');
  const overlayTitle = document.getElementById('coProgressTitle');
  const overlayHint = document.getElementById('coProgressHint');
  const overlayBar = document.getElementById('coProgressBar');
  const verifyModal = document.getElementById('checkoutVerifyModal');
  const verifyEmailTarget = document.getElementById('verifyEmailTarget');
  const verifyDigitsWrap = document.getElementById('verifyDigits');
  const verifyDigits = verifyDigitsWrap ? Array.from(verifyDigitsWrap.querySelectorAll('.verification-digit')) : [];
  const verifyBtn = document.getElementById('btnVerifyCode');
  const resendBtn = document.getElementById('btnResendCode');
  const countdownEl = document.getElementById('verificationCountdown');
  const verificationErrorEl = document.getElementById('verificationError');
  const toggleIndicator = deviceToggle ? deviceToggle.querySelector('.toggle-indicator') : null;

  const state = {
    cycle: defaultCycle,
    selectedPlan: defaultPlan,
    cooldown: 0,
    cooldownTimer: null,
    verificationId: '',
    verificationToken: '',
    pendingPayload: null,
    progress: 0,
  };

  function renderPlans(){
    const plans = planData[state.cycle] || [];
    planGrid.innerHTML = '';
    plans.forEach(plan => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'plan-card' + (state.selectedPlan && state.selectedPlan.id === plan.id ? ' active' : '');
      btn.dataset.planId = plan.id;
      const badgeLabel = connectionLabel(plan.devices);
      btn.innerHTML = `
        <div class="badge">${badgeLabel}</div>
        <h3>${plan.label}</h3>
        <p>${plan.description}</p>
        <span class="plan-duration">${plan.months_label}</span>
        <div class="price">${plan.price_display}</div>
      `;
      btn.addEventListener('click', () => selectPlan(plan));
      planGrid.appendChild(btn);
    });
    if (plans.length === 0){
      const empty = document.createElement('p');
      empty.textContent = "<?php echo esc_js(__('No plans available for this option.','webtv')); ?>";
      planGrid.appendChild(empty);
    }
  }

  function selectPlan(plan){
    state.selectedPlan = plan;
    hiddenPlanId.value = plan.id;
    hiddenPlanSlug.value = plan.slug;
    hiddenPlanCycle.value = plan.cycle;
    summaryPlan.textContent = plan.name || plan.label;
    summaryDuration.textContent = plan.months_label;
    summaryConnections.textContent = connectionLabel(plan.devices);
    summaryDevices.textContent = plan.devices;
    summaryTotal.textContent = plan.price_display;
    planNote.textContent = plan.description;
    Array.from(planGrid.querySelectorAll('.plan-card')).forEach(btn => {
      btn.classList.toggle('active', btn.dataset.planId === plan.id);
    });
  }

  function setCycle(cycle){
    if (!planData[cycle] || planData[cycle].length === 0) return;
    state.cycle = cycle;
    deviceToggle.querySelectorAll('[data-cycle]').forEach(btn => {
      btn.classList.toggle('active', btn.getAttribute('data-cycle') === cycle);
    });
    if (toggleIndicator){
      toggleIndicator.style.left = cycle === 'yearly' ? 'calc(50% + 4px)' : '4px';
    }
    state.selectedPlan = planData[cycle][0];
    renderPlans();
    selectPlan(state.selectedPlan);
  }

  if (deviceToggle){
    deviceToggle.addEventListener('click', (event) => {
      const btn = event.target.closest('[data-cycle]');
      if (!btn) return;
      setCycle(btn.getAttribute('data-cycle'));
    });
  }

  setCycle(state.cycle);

  function clearErrors(){
    errors.forEach(err => { err.textContent = ''; err.classList.remove('show'); });
    form.querySelectorAll('.control').forEach(ctrl => ctrl.classList.remove('error'));
  }

  function setFieldError(name, message){
    const err = form.querySelector(`.err[data-for="${name}"]`);
    const input = form.querySelector(`[name="${name}"]`);
    if (err){
      err.textContent = message;
      err.classList.add('show');
    }
    if (input){
      input.classList.add('error');
      input.setAttribute('aria-invalid','true');
    }
  }

  function normalizePhone(value){
    if (!value) return '';
    let v = value.replace(/[^+\d]/g, '');
    if (!v) return '';
    if (!v.startsWith('+')) v = '+' + v;
    return v;
  }

  function gatherForm(){
    const bouquetSelect = form.querySelector('[name="bouquet"]');
    const selectedOption = bouquetSelect ? bouquetSelect.options[bouquetSelect.selectedIndex] : null;
    
    return {
      name: form.name.value.trim(),
      email: form.email.value.trim(),
      whatsapp: normalizePhone(form.whatsapp.value.trim()),
      plan_id: hiddenPlanId.value,
      bouquet_id: bouquetSelect ? bouquetSelect.value : '',
      bouquet_name: selectedOption ? selectedOption.getAttribute('data-name') : '',
    };
  }

  function validate(payload){
    let ok = true;
    if (!payload.name){
      setFieldError('name', "<?php echo esc_js(tx_or('form_required','This field is required')); ?>");
      ok = false;
    }
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
    if (!emailRegex.test(payload.email)){
      setFieldError('email', "<?php echo esc_js(tx_or('form_email_invalid','Please enter a valid email')); ?>");
      ok = false;
    }
    if (!payload.bouquet_id){
      setFieldError('bouquet', "<?php echo esc_js(tx_or('form_bouquet_required','Please select a package')); ?>");
      ok = false;
    }
    return ok;
  }

  function setOverlay(title, hint){
    overlayTitle.textContent = title;
    overlayHint.textContent = hint || '';
    overlay.style.display = 'flex';
    document.body.style.overflow = 'hidden';
  }
  function hideOverlay(){
    overlay.style.display = 'none';
    document.body.style.overflow = '';
  }
  function animateProgress(target){
    const start = state.progress;
    const delta = target - start;
    const startTime = performance.now();
    const duration = 400;
    function step(now){
      const pct = Math.min(1, (now - startTime) / duration);
      const eased = pct < 0.5 ? 2 * pct * pct : -1 + (4 - 2 * pct) * pct;
      state.progress = start + delta * eased;
      overlayBar.style.width = state.progress + '%';
      overlayBar.setAttribute('aria-valuenow', String(Math.round(state.progress)));
      if (pct < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }

  function openVerifyModal(email){
    verifyEmailTarget.textContent = email;
    verificationErrorEl.textContent = '';
    verifyDigits.forEach((input, idx) => {
      input.value = '';
      if (idx === 0) setTimeout(() => input.focus(), 60);
    });
    verifyBtn.disabled = true;
    resendBtn.disabled = true;
    resendBtn.style.visibility = 'hidden';
    countdownEl.textContent = '';
    verifyModal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    startCooldown(30);
  }
  function closeVerifyModal(){
    verifyModal.style.display = 'none';
    document.body.style.overflow = '';
    if (state.cooldownTimer){
      clearInterval(state.cooldownTimer);
      state.cooldownTimer = null;
    }
  }
  function startCooldown(seconds){
    state.cooldown = seconds;
    updateCountdown();
    if (state.cooldownTimer){
      clearInterval(state.cooldownTimer);
    }
    state.cooldownTimer = setInterval(() => {
      state.cooldown = Math.max(0, state.cooldown - 1);
      updateCountdown();
      if (state.cooldown === 0 && state.cooldownTimer){
        clearInterval(state.cooldownTimer);
        state.cooldownTimer = null;
      }
    }, 1000);
  }
  function updateCountdown(){
      countdownEl.textContent = state.cooldown > 0
        ? "<?php echo esc_js(tx_or('checkout_resend_in','Resend in')); ?> " + state.cooldown + "s"
        : '';
      resendBtn.disabled = state.cooldown > 0;
      resendBtn.style.visibility = state.cooldown > 0 ? 'hidden' : 'visible';
      verifyBtn.disabled = getVerificationCode().length !== 6;
  }
  function getVerificationCode(){
    return verifyDigits.map(inp => inp.value).join('');
  }

  function connectionLabel(count){
    return count > 1 ? connectionLabels.dual : connectionLabels.single;
  }

  verifyDigits.forEach((input, idx) => {
    input.addEventListener('input', (event) => {
      const val = event.target.value.replace(/\D/g, '').slice(0, 1);
      event.target.value = val;
      if (val && idx < verifyDigits.length - 1) verifyDigits[idx + 1].focus();
      verifyBtn.disabled = getVerificationCode().length !== 6;
    });
    input.addEventListener('keydown', (event) => {
      if (event.key === 'Backspace' && !event.target.value && idx > 0) {
        verifyDigits[idx - 1].focus();
      }
    });
  });

  verifyDigitsWrap.addEventListener('paste', (event) => {
    event.preventDefault();
    const text = (event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
    if (!text) return;
    verifyDigits.forEach((input, idx) => {
      input.value = text[idx] || '';
    });
    verifyBtn.disabled = getVerificationCode().length !== 6;
  });

  resendBtn.addEventListener('click', () => {
    if (state.cooldown > 0 || !state.pendingPayload) return;
    requestVerification(state.pendingPayload, true);
  });

  verifyBtn.addEventListener('click', () => {
    const code = getVerificationCode();
    if (code.length !== 6){
      verificationErrorEl.textContent = "<?php echo esc_js(tx_or('verification_code_invalid','Enter the 6-digit code we sent you.')); ?>";
      return;
    }
    verifyCode(code);
  });

  function requestVerification(payload, isResend){
    if (!config.apiBase || !config.storeId){
      alert("<?php echo esc_js(__('Checkout is not configured yet. Connect your store first.','webtv')); ?>");
      return;
    }
    setOverlay(
      isResend ? "<?php echo esc_js(tx_or('checkout_overlay_resend','Sending a new code…')); ?>" : "<?php echo esc_js(tx_or('checkout_overlay_sending','Sending verification code…')); ?>",
      "<?php echo esc_js(tx_or('checkout_overlay_hint_code','Watch your inbox for the code.')); ?>"
    );
    animateProgress(35);
    fetch(`${config.apiBase}/trials/verification/request`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        store_id: config.storeId,
        name: payload.name,
        email: payload.email,
        whatsapp: payload.whatsapp || '',
        plan_requested: payload.plan_id,
        site_url: config.siteUrl,
        store_domain: config.storeDomain,
        locale: config.locale,
        user_agent: navigator.userAgent,
      }),
      credentials: 'omit',
    })
    .then(async res => {
      const json = await res.json().catch(() => null);
      if (!res.ok || !json) throw new Error(json?.message || 'Unable to send verification code.');
      state.verificationId = json.verification_id || '';
      state.pendingPayload = payload;
      hideOverlay();
      openVerifyModal(payload.email);
    })
    .catch(err => {
      hideOverlay();
      alert(err?.message || 'Unable to send verification code. Please try again.');
    });
  }

  function verifyCode(code){
    if (!state.verificationId){
      verificationErrorEl.textContent = "<?php echo esc_js(tx_or('checkout_missing_verification','We could not find a verification request. Please resend the code.')); ?>";
      return;
    }
    setOverlay("<?php echo esc_js(tx_or('checkout_overlay_verifying','Verifying code…')); ?>", "<?php echo esc_js(tx_or('checkout_overlay_processing','Finalizing details…')); ?>");
    animateProgress(70);
    fetch(`${config.apiBase}/trials/verification/confirm`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        verification_id: state.verificationId,
        code,
      }),
      credentials: 'omit',
    })
    .then(async res => {
      const json = await res.json().catch(() => null);
      if (!res.ok || !json) throw new Error(json?.message || 'Invalid code.');
      state.verificationToken = json.verification_token || '';
      closeVerifyModal();
      redirectToCheckout();
    })
    .catch(err => {
      hideOverlay();
      verificationErrorEl.textContent = err?.message || 'Unable to verify your code. Please try again.';
    });
  }

  function redirectToCheckout(){
    if (!state.pendingPayload || !state.selectedPlan){
      hideOverlay();
      return;
    }
    setOverlay("<?php echo esc_js(tx_or('checkout_overlay_redirecting','Redirecting to secure checkout...')); ?>", "<?php echo esc_js(tx_or('checkout_overlay_redirect_hint','Please wait...')); ?>");
    const base = (config.checkoutBase || '').replace(/\/$/, '');
    const slug = state.selectedPlan.slug || '';
    const connections = state.selectedPlan.devices || 1; // Get connections from plan
    
    const params = new URLSearchParams({
      name: state.pendingPayload.name,
      email: state.pendingPayload.email,
      whatsapp: state.pendingPayload.whatsapp || '',
      plan_id: state.selectedPlan.id,
      plan_label: state.selectedPlan.label || state.selectedPlan.name,
      bouquet_id: state.pendingPayload.bouquet_id || '',
      bouquet_name: state.pendingPayload.bouquet_name || '',
      connections: connections.toString(),
      verification_id: state.verificationId,
      verification_token: state.verificationToken,
      store_name: "<?php echo esc_js(get_bloginfo('name')); ?>",
      // Ensure absolute URL with protocol
      return_url: "<?php 
        $url = home_url('/thank-you');
        if (strpos($url, 'http') !== 0) {
          $url = (is_ssl() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $url;
        }
        echo esc_js($url); 
      ?>",
    });
    
    console.log('[WP Checkout] Redirecting to SaaS with params:', {
      return_url: "<?php echo esc_js(home_url('/thank-you')); ?>",
      store_name: "<?php echo esc_js(get_bloginfo('name')); ?>",
      plan_label: state.selectedPlan.label || state.selectedPlan.name,
      checkout_url: `${base}/checkout/${slug}?${params.toString()}`
    });
    
    if (state.pendingPayload.whatsapp) params.set('whatsapp', state.pendingPayload.whatsapp);
    window.location.href = `${base}/checkout/${slug}?${params.toString()}`;
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    clearErrors();
    if (!state.selectedPlan){
      alert("<?php echo esc_js(tx_or('checkout_select_plan','Please select a plan first.')); ?>");
      return;
    }
    const payload = gatherForm();
    if (!validate(payload)) return;
    requestVerification(payload, false);
  });
})();
</script>
<?php endif; ?>

<?php get_footer(); ?>
