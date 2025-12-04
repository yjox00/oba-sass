<?php
namespace WebTV\Contact;

use WebTV\Trials\Trial_Settings;

if (!defined('ABSPATH')) exit;

/**
 * AJAX handler for contact + newsletter (contact part here)
 * - No redirects; returns JSON {success:true}
 * - Sends admin + user emails via Contact_Mailer
 * - Field shake handled client-side (status code 200 with errors map)
 */
class Contact_Router {

  public static function bootstrap(): void {
    add_action('wp_ajax_webtv_contact_send', [__CLASS__, 'handle_contact']);
    add_action('wp_ajax_nopriv_webtv_contact_send', [__CLASS__, 'handle_contact']);
  }

  public static function handle_contact(): void {
    // Collect / sanitize
    $name    = sanitize_text_field( wp_unslash($_POST['name']  ?? '') );
    $email   = sanitize_email(      wp_unslash($_POST['email'] ?? '') );
    $message = sanitize_textarea_field( wp_unslash($_POST['message'] ?? '') );

    $errors = [];
    if ($name === '')  $errors['name']  = __('This field is required','blankslate');
    if ($email === '') $errors['email'] = __('This field is required','blankslate');
    elseif (!is_email($email)) $errors['email'] = __('Please enter a valid email','blankslate');
    if ($message === '') $errors['message'] = __('This field is required','blankslate');

    if (!empty($errors)) {
      wp_send_json(['success'=>false, 'errors'=>$errors]);
    }

    $payload = ['name'=>$name, 'email'=>$email, 'message'=>$message];

    // Send mails
    $admin_ok = Contact_Mailer::email_admin($payload);
    $user_ok  = Contact_Mailer::email_user($payload);

    wp_send_json([
      'success'   => true,
      'adminMail' => (bool)$admin_ok,
      'userMail'  => (bool)$user_ok
    ]);
  }
}
