<?php
if (!defined('ABSPATH')) exit;

class WebTV_Sub_Validator {
  public static function validate(array $data): array {
    $errors = [];

    $name  = trim((string)($data['name']  ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $wa    = isset($data['whatsapp']) ? webtv_sub_sanitize_phone_plus_digits($data['whatsapp']) : '';

    if ($name === '')  $errors['name']  = webtv_tx_or('form_required','This field is required');
    if ($email === '') $errors['email'] = webtv_tx_or('form_required','This field is required');
    elseif (!is_email($email)) $errors['email'] = webtv_tx_or('form_email_invalid','Please enter a valid email');
    if ($wa !== '' && !preg_match('/^\+\d{7,}$/', $wa)) {
      $errors['whatsapp'] = webtv_tx_or('form_whatsapp_invalid','Please enter a valid phone number (start with + and country code)');
    }
    return ['ok' => empty($errors), 'errors' => $errors];
  }
}
