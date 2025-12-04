<?php
// inc/account/class-account-controller.php
namespace WebTV\Account;
if (!defined('ABSPATH')) exit;

class Account_Controller {

  public static function bootstrap(): void {
    // Session (simple, works on your stack)
    if (!session_id()) session_start();

    // AJAX endpoints
    add_action('wp_ajax_webtv_account_request_link', [__CLASS__, 'request_link']);
    add_action('wp_ajax_nopriv_webtv_account_request_link', [__CLASS__, 'request_link']);

    add_action('wp_ajax_webtv_account_verify', [__CLASS__, 'verify_code']);
    add_action('wp_ajax_nopriv_webtv_account_verify', [__CLASS__, 'verify_code']);

    add_action('wp_ajax_webtv_account_verify_token', [__CLASS__, 'verify_token']);
    add_action('wp_ajax_nopriv_webtv_account_verify_token', [__CLASS__, 'verify_token']);

    add_action('wp_ajax_webtv_account_get', [__CLASS__, 'get_account']);
    add_action('wp_ajax_nopriv_webtv_account_get', [__CLASS__, 'get_account']);

    add_action('wp_ajax_webtv_account_logout', [__CLASS__, 'logout']);
    add_action('wp_ajax_nopriv_webtv_account_logout', [__CLASS__, 'logout']);
  }

  private static function log($m): void {
    @file_put_contents(rtrim(WP_CONTENT_DIR,'/').'/trials.log',
      '[Accounts '.date('Y-m-d H:i:s').'] '.$m.PHP_EOL, FILE_APPEND);
  }

  /** 1) Request secure login link and 6-digit code */
  public static function request_link(): void {
    $email = sanitize_email( wp_unslash($_POST['email'] ?? '') );
    if (!$email || !is_email($email)) {
      wp_send_json(['success'=>false,'error'=>'bad_email']);
    }

    $code  = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $token = wp_generate_password(32, false, false);

    $_SESSION['webtv_acc_tmp'] = [
      'email'     => $email,
      'code'      => $code,
      'token'     => $token,
      'issued_at' => time()
    ];

    $url = add_query_arg(['token'=>$token, 'email'=>$email], home_url('/account/'));
    $ok  = Account_Mailer::send_login($email, $url, $code);
    self::log('request_link => '.($ok?'mail_ok':'mail_fail').' email='.$email.' code='.$code);

    wp_send_json(['success'=>true, 'mode'=>'otp']); // we show OTP input on the page
  }

  /** 2) Verify the 6-digit code */
  public static function verify_code(): void {
    $code = trim((string)($_POST['code'] ?? ''));
    $sess = $_SESSION['webtv_acc_tmp'] ?? null;
    if (!$sess) wp_send_json(['success'=>false,'error'=>'no_session']);

    $ok = hash_equals($sess['code'], $code);
    if (!$ok) wp_send_json(['success'=>false,'error'=>'bad_code']);

    $_SESSION['webtv_acc_logged'] = ['email'=>$sess['email'],'ts'=>time()];
    unset($_SESSION['webtv_acc_tmp']);

    wp_send_json(['success'=>true, 'user'=>['email'=>$sess['email']]]);
  }

  /** 3) Verify token coming from the email button */
  public static function verify_token(): void {
    $token = (string)($_POST['token'] ?? '');
    $email = sanitize_email( $_POST['email'] ?? '' );
    $sess  = $_SESSION['webtv_acc_tmp'] ?? null;
    if (!$sess) wp_send_json(['success'=>false,'error'=>'no_session']);
    if (!hash_equals($sess['token'], $token) || !hash_equals($sess['email'], $email)) {
      wp_send_json(['success'=>false,'error'=>'bad_token']);
    }
    $_SESSION['webtv_acc_logged'] = ['email'=>$sess['email'],'ts'=>time()];
    unset($_SESSION['webtv_acc_tmp']);
    wp_send_json(['success'=>true,'user'=>['email'=>$email]]);
  }

  /** 4) Read session (used by UI to decide: login form vs dashboard) */
  public static function get_account(): void {
    $u = $_SESSION['webtv_acc_logged'] ?? null;
    if (!$u) { self::log('no_session'); wp_send_json(['success'=>false,'error'=>'no_session']); }
    wp_send_json(['success'=>true, 'user'=>$u]);
  }

  /** 5) Logout */
  public static function logout(): void {
    unset($_SESSION['webtv_acc_logged'], $_SESSION['webtv_acc_tmp']);
    wp_send_json(['success'=>true]);
  }
}
