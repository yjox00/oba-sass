<?php
namespace WebTV\Trials;
if (!defined('ABSPATH')) exit;

class Trial_Validator {

  public static function validate(array $src): array {
    $errors = [];
    $name   = trim((string)($src['name'] ?? ''));
    $email  = trim((string)($src['email'] ?? ''));
    $wa     = trim((string)($src['whatsapp'] ?? ''));
    $device = trim((string)($src['device'] ?? ''));
    $notes  = trim((string)($src['notes'] ?? ''));

    if ($name === '') $errors['name'] = __('This field is required', 'blankslate');
    if ($email === '') {
      $errors['email'] = __('This field is required', 'blankslate');
    } elseif (!is_email($email)) {
      $errors['email'] = __('Please enter a valid email', 'blankslate');
    }

    if ($wa !== '') {
      $digits = preg_match_all('/\d/', $wa, $m);
      if ($digits < 7) $errors['whatsapp'] = __('Please enter a valid phone number', 'blankslate');
    }

    return [$errors, [
      'name'     => $name,
      'email'    => $email,
      'whatsapp' => $wa,
      'device'   => wp_strip_all_tags($device),
      'notes'    => sanitize_textarea_field($notes),
    ]];
  }

  /** reCAPTCHA: shared enable + secret from main site */
  public static function recaptcha_ok(array $src): bool {
    $enabled = (bool) Trial_Settings::g('trial_captcha_enable', false);
    $secret  = (string) Trial_Settings::g('trial_captcha_secret_key', '');
    if (!$enabled || $secret === '') return true;

    $token = trim((string)($src['g-recaptcha-response'] ?? ''));
    if ($token === '') return false;

    $resp = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', [
      'timeout' => 12,
      'body'    => [
        'secret'   => $secret,
        'response' => $token,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
      ],
    ]);
    if (is_wp_error($resp)) return false;
    $json = json_decode(wp_remote_retrieve_body($resp), true);
    return !empty($json['success']);
  }

  public static function rate_limit_ok(?string $email, ?string $ip): bool { return true; }
}
