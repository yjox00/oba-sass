<?php
namespace WebTV\Trials;
if (!defined('ABSPATH')) exit;

class Trial_Router {

  public static function handle_submit(){
    self::log('---- Trial submit start ----');

    if (!self::get_mod_with_fallback('trial_enable', true)) {
      self::log('Trials disabled');
      wp_send_json(['success'=>false,'errors'=>['name'=>'Trials disabled']]);
    }

    // Validate
    [$errors, $data] = Trial_Validator::validate($_POST);
    self::log('Incoming: '. json_encode($data, JSON_UNESCAPED_SLASHES));
    if (!empty($errors)) {
      self::log('Validation errors: '. json_encode($errors));
      wp_send_json(['success'=>false,'errors'=>$errors]);
    }

    $verification_id = sanitize_text_field($_POST['verification_id'] ?? '');
    $verification_token = sanitize_text_field($_POST['verification_token'] ?? '');
    if ($verification_id === '' || $verification_token === '') {
      self::log('Missing verification token');
      wp_send_json(['success'=>false,'errors'=>['verification'=>'Please verify your email before requesting a trial.']] );
    }
    $data['verification_id'] = $verification_id;
    $data['verification_token'] = $verification_token;

    $locale = \function_exists('webtv_current_locale') ? \webtv_current_locale() : 'us';
    $ua     = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ip     = $_SERVER['REMOTE_ADDR'] ?? '';

    $order_id = strtoupper(bin2hex(random_bytes(4)));
    [$sass_ok, $sass_error, $sass_payload] = self::forward_to_sassai_admin($order_id, $data, $locale, $ip, $ua);
    if (!$sass_ok) {
      self::log('SassAI API sync failed: '.$sass_error);
      wp_send_json(['success'=>false,'errors'=>['name'=>$sass_error ?: 'Unable to submit your request. Please try again.']] );
    }

    // ===== NEW: choose redirect URL =====
    $redirect = !empty($sass_payload['client_area_url']) ? $sass_payload['client_area_url'] : self::thanks_url();
    /** Allow last-second overrides */
    if (\function_exists('apply_filters')) {
      $redirect = \apply_filters('webtv_trial_thanks_redirect', $redirect, $order_id, $data, $locale);
    }

    self::log('Redirect => '.$redirect);
    self::log('---- Trial submit end ----');

    wp_send_json([
      'success'=> true,
      'redirect'=> $redirect,
      'results'=> [
        'sassai_api'=> true,
      ]
    ]);
  }

  public static function handle_verification_request(){
    self::log('---- Trial verification request start ----');

    if (!self::get_mod_with_fallback('trial_enable', true)) {
      self::log('Trials disabled');
      wp_send_json(['success'=>false,'errors'=>['name'=>'Trials disabled']]);
    }

    [$errors, $data] = Trial_Validator::validate($_POST);
    self::log('Verification incoming: '. json_encode($data, JSON_UNESCAPED_SLASHES));
    if (!empty($errors)) {
      wp_send_json(['success'=>false,'errors'=>$errors]);
    }

    if (!Trial_Validator::recaptcha_ok($_POST)) {
      self::log('Verification reCAPTCHA failed');
      wp_send_json(['success'=>false,'errors'=>['captcha'=>'Please confirm you are not a robot']]);
    }

    $locale = \function_exists('webtv_current_locale') ? \webtv_current_locale() : 'us';
    $ua     = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ip     = $_SERVER['REMOTE_ADDR'] ?? '';

    [$ok, $error, $payload] = self::forward_verification_request($data, $locale, $ip, $ua);
    if (!$ok) {
      self::log('Verification API failed: '.$error);
      wp_send_json(['success'=>false,'errors'=>['name'=>$error ?: 'Unable to send verification code. Please try again.']] );
    }

    self::log('---- Trial verification request end ----');
    wp_send_json([
      'success'=> true,
      'verification_id'=> $payload['verification_id'] ?? '',
      'expires_at'=> $payload['expires_at'] ?? '',
    ]);
  }

  public static function handle_verification_confirm(){
    self::log('---- Trial verification confirm start ----');

    if (!self::get_mod_with_fallback('trial_enable', true)) {
      self::log('Trials disabled');
      wp_send_json(['success'=>false,'errors'=>['name'=>'Trials disabled']]);
    }

    $verification_id = sanitize_text_field($_POST['verification_id'] ?? '');
    $code            = preg_replace('/\D+/', '', (string)($_POST['code'] ?? ''));
    if ($verification_id === '' || strlen($code) !== 6) {
      wp_send_json(['success'=>false,'errors'=>['code'=>'Please enter the 6-digit code we emailed you.']]);
    }

    if (!\class_exists('\SassAI_API_Client')) {
      wp_send_json(['success'=>false,'errors'=>['name'=>'SassAI connector inactive.']] );
    }

    try {
      $client = new \SassAI_API_Client();
      $response = $client->confirm_trial_verification([
        'verification_id' => $verification_id,
        'code' => $code,
      ]);
      if (\is_wp_error($response)) {
        wp_send_json(['success'=>false,'errors'=>['code'=> self::wp_error_message($response) ?: 'Invalid code.']] );
      }
      $token = (string)($response['verification_token'] ?? '');
      if ($token === '') {
        wp_send_json(['success'=>false,'errors'=>['code'=>'Unable to verify code.']] );
      }
      self::log('---- Trial verification confirm end ----');
      wp_send_json([
        'success'=> true,
        'verification_id'=> $response['verification_id'] ?? $verification_id,
        'verification_token'=> $token,
      ]);
    } catch (\Throwable $e) {
      self::log('Verification confirm exception: '.$e->getMessage());
      wp_send_json(['success'=>false,'errors'=>['code'=>'Unable to verify your code. Please try again.']] );
    }
  }

  /** Build the final thanks URL:
   *  1) Prefer a local page using template (basename match): page-trial-requested.php
   *  2) Fallback to JSON key "trial_thanks_slug" (localized)
   *  3) Fallback to homepage
   */
  private static function thanks_url(): string {
    // 1) Prefer template (basename works even if file is under page-templates/)
    $url = null;
    if (\function_exists('webtv_local_url_by_templates')) {
      $url = \webtv_local_url_by_templates([
        'page-trial-requested.php',
        // If you ever add a market-specific variant template, put it first:
        // 'page-trial-requested-es.php',
      ]);
    } elseif (\function_exists('webtv_local_url_by_template')) {
      $url = \webtv_local_url_by_template('page-trial-requested.php');
    }
    if ($url) return $url;

    // 2) Fallback to JSON-controlled slug
    $slug = self::thanks_slug_from_json();                 // e.g., 'solicitud-enviada'
    $slug = '/' . ltrim($slug, '/');                       // sanitize leading slash
    return \home_url($slug);                               // multisite-safe (/es + slug)
  }

  /** Read thanks slug from your JSON, fallback smartly per locale */
  private static function thanks_slug_from_json(): string {
    // default aligns with your templates/examples
    $slug = 'trial-requested';
    if (\function_exists('webtv_get_translations')) {
      $t = \webtv_get_translations();
      if (!empty($t['trial_thanks_slug'])) {
        $slug = trim((string)$t['trial_thanks_slug'], '/');
      }
    }
    return $slug ?: 'trial-requested';
  }

  private static function forward_to_sassai_admin(string $order_id, array $data, string $locale, string $ip, string $ua): array {
    if (!\class_exists('\SassAI_API_Client')) {
      self::log('SassAI connector missing; skip API sync');
      return [false, 'SassAI connector inactive.', []];
    }

    $store_id = (string) \get_option('sassai_store_id', '');
    if (!$store_id) {
      self::log('SassAI store_id missing; skip API sync');
      return [false, 'Store not connected to SassAI.', []];
    }

    try {
      $client = new \SassAI_API_Client();
      $plan_requested = !empty($data['device'])
        ? 'trial-' . \preg_replace('/[^a-z0-9_-]/i', '', \strtolower((string) $data['device']))
        : 'trial';

      $site_url = \home_url('/');
      $domain   = \wp_parse_url($site_url, PHP_URL_HOST) ?: $site_url;

      $payload = [
        'store_id'       => $store_id,
        'name'           => $data['name'],
        'email'          => $data['email'],
        'plan_requested' => $plan_requested,
        'device'         => $data['device'] ?? '',
        'whatsapp'       => $data['whatsapp'] ?? '',
        'notes'          => $data['notes'] ?? '',
        'order_id'       => $order_id,
        'site_url'       => $site_url,
        'store_domain'   => $domain,
        'ip_address'     => $ip,
        'locale'         => $locale,
        'user_agent'     => $ua,
        'verification_id'    => $data['verification_id'] ?? '',
        'verification_token' => $data['verification_token'] ?? '',
      ];

      $response = $client->send_trial($payload);
      if (\is_wp_error($response)) {
        $message = self::wp_error_message($response);
        self::log('SassAI API error: '.$message);
        return [false, $message, []];
      }

      $client_area_url = (!empty($response['client_area_url']) && \filter_var($response['client_area_url'], FILTER_VALIDATE_URL))
        ? $response['client_area_url']
        : null;

      self::log('SassAI API sync OK for order '.$order_id.'; client area: '.$client_area_url);
      return [true, '', ['client_area_url' => $client_area_url]];
    } catch (\Throwable $e) {
      self::log('SassAI API exception: '.$e->getMessage());
      return [false, 'Unexpected error while syncing with SassAI.', []];
    }
  }

  /** theme_mod with main-site fallback */
  private static function get_mod_with_fallback(string $key, $default = null) {
    $val = \get_theme_mod($key, null);
    if ($val !== null && $val !== '' && $val !== []) return $val;
    if (\function_exists('switch_to_blog')) {
      $cur = \get_current_blog_id();
      if ($cur !== 1) {
        \switch_to_blog(1);
        $root = \get_theme_mod($key, null);
        \restore_current_blog();
        if ($root !== null && $root !== '' && $root !== []) return $root;
      }
    }
    return ($val === null ? $default : $val);
  }

  private static function log(string $line): void {
    $file = rtrim(WP_CONTENT_DIR,'/').'/trials.log';
    $prefix = '['.date('Y-m-d H:i:s').'] ';
    @file_put_contents($file, $prefix.$line.PHP_EOL, FILE_APPEND);
    @error_log('[Trials] '.$line);
  }

  private static function wp_error_message($error): string {
    if (!\is_wp_error($error)) return '';
    $data = $error->get_error_data();
    if (\is_array($data)) {
      if (!empty($data['error'])) return (string) $data['error'];
      if (!empty($data['message'])) return (string) $data['message'];
    }
    return $error->get_error_message();
  }

  private static function forward_verification_request(array $data, string $locale, string $ip, string $ua): array {
    if (!\class_exists('\SassAI_API_Client')) {
      self::log('SassAI connector missing; skip verification');
      return [false, 'SassAI connector inactive.', []];
    }

    $store_id = (string) \get_option('sassai_store_id', '');
    if (!$store_id) {
      self::log('SassAI store_id missing; skip verification');
      return [false, 'Store not connected to SassAI.', []];
    }

    try {
      $client = new \SassAI_API_Client();
      $site_url = \home_url('/');
      $domain   = \wp_parse_url($site_url, PHP_URL_HOST) ?: $site_url;

      $payload = [
        'store_id'     => $store_id,
        'name'         => $data['name'],
        'email'        => $data['email'],
        'whatsapp'     => $data['whatsapp'] ?? '',
        'device'       => $data['device'] ?? '',
        'notes'        => $data['notes'] ?? '',
        'site_url'     => $site_url,
        'store_domain' => $domain,
        'ip_address'   => $ip,
        'locale'       => $locale,
        'user_agent'   => $ua,
      ];

      $response = $client->request_trial_verification($payload);
      if (\is_wp_error($response)) {
        return [false, self::wp_error_message($response), []];
      }

      return [true, '', (array) $response];
    } catch (\Throwable $e) {
      self::log('Verification API exception: '.$e->getMessage());
      return [false, 'Unexpected error while requesting verification code.', []];
    }
  }
}
