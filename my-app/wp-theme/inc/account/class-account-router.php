<?php
namespace WebTV\Account;
if (!defined('ABSPATH')) exit;

class Account_Router {
  const COOKIE_NAME     = 'st_acc';
  const COOKIE_TTL      = 60 * 60 * 24 * 7; // 7 days
  const OTP_TTL         = 60 * 10;          // 10 minutes
  const MAGIC_TTL       = 60 * 15;          // 15 minutes
  const HMAC_KEY_OPTION = 'st_acc_hmac_key';

  private static function log(string $line): void {
    $file = rtrim(WP_CONTENT_DIR,'/').'/trials.log';
    $prefix = '[Accounts '.date('Y-m-d H:i:s').'] ';
    @file_put_contents($file, $prefix.$line.PHP_EOL, FILE_APPEND);
    @error_log($prefix.$line);
  }

  /* ---------- AJAX endpoints ---------- */
  public static function request_link(): void {
    self::check_nonce(true);
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if (!is_email($email)) self::json(['success'=>false,'error'=>'invalid_email']);

    $user = self::get_or_create_user($email);
    if (!$user) self::json(['success'=>false,'error'=>'user_create_failed']);

    // OTP
    $otp = str_pad((string)wp_rand(0, 999999), 6, '0', STR_PAD_LEFT);
    set_transient(self::otp_key($email), $otp, self::OTP_TTL);

    // Return URL (the Accounts page we’re on)
    $perma = '';
    if (!$perma && wp_get_referer()) $perma = wp_get_referer();
    if (!$perma && !empty($_SERVER['REQUEST_URI'])) $perma = home_url( strtok($_SERVER['REQUEST_URI'], '?') );
    if (!$perma) $perma = home_url('/account/');

    $token = self::generate_signed_token(['email'=>$email,'type'=>'magic'], self::MAGIC_TTL);
    $link  = add_query_arg(['token'=>rawurlencode($token)], $perma);

    $ok = self::send_login_email($email, $link, $otp);
    self::json(['success'=>(bool)$ok, 'mode'=>'otp']);
  }

  public static function verify(): void {
    self::check_nonce(true);

    // Magic link?
    $token = (string)($_POST['token'] ?? '');
    if ($token !== '') {
      $payload = self::validate_signed_token($token, true);
      if (!$payload || empty($payload['email'])) self::json(['success'=>false,'error'=>'invalid_token']);
      $email = strtolower($payload['email']);
      $user = get_user_by('email',$email);
      if (!$user) self::json(['success'=>false,'error'=>'no_user']);
      self::set_session($user->ID,$email);
      self::json(['success'=>true,'user'=>['email'=>$email]]);
    }

    // OTP path
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $code  = trim((string)($_POST['code'] ?? ''));
    if (!is_email($email) || strlen($code) < 4) self::json(['success'=>false,'error'=>'invalid_input']);

    $expected = get_transient(self::otp_key($email));
    if (!$expected || $expected !== $code) self::json(['success'=>false,'error'=>'otp_mismatch']);
    delete_transient(self::otp_key($email));

    $user = get_user_by('email',$email);
    if (!$user) self::json(['success'=>false,'error'=>'no_user']);
    self::set_session($user->ID,$email);
    self::json(['success'=>true,'user'=>['email'=>$email]]);
  }

  public static function get_account(): void {
    $sess = self::get_session();
    if (!$sess) self::json(['success'=>false,'error'=>'no_session'],200);

    $email = $sess['email'];
    $user  = get_user_by('email',$email);
    if (!$user) self::json(['success'=>false,'error'=>'no_user']);

    $trials = get_user_meta($user->ID,'st_trials',true); if (!is_array($trials)) $trials=[];
    $subs   = get_user_meta($user->ID,'st_subs',true);   if (!is_array($subs))   $subs=[];

    self::json(['success'=>true,'email'=>$email,'trials'=>$trials,'subscriptions'=>$subs]);
  }

  public static function logout(): void {
    self::clear_session_cookie();
    self::json(['success'=>true]);
  }

  public static function maybe_capture_magic_token(): void {
    if (is_admin() || empty($_GET['token'])) return;
    $payload = self::validate_signed_token((string)$_GET['token'], true);
    if (!$payload || empty($payload['email'])) return;
    $email = strtolower($payload['email']);
    $user = get_user_by('email',$email);
    if (!$user) return;
    self::set_session($user->ID, $email);
    if (!headers_sent()) {
      $url = remove_query_arg(['token']);
      wp_safe_redirect($url ?: home_url('/account/'));
      exit;
    }
  }

  /* ---------- Theme helpers ---------- */
  private static function site_url(): string { return home_url('/'); }
  private static function logo_url(): string {
    $id = (int) get_theme_mod('custom_logo', 0);
    if ($id) { $img = wp_get_attachment_image_src($id, 'full'); if ($img && !empty($img[0])) return $img[0]; }
    return '';
  }
  private static function brand(): string {
    $t = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $brand = $t['brand_name'] ?? '';
    return $brand ?: get_bloginfo('name');
  }
  private static function palette(): array {
    return [
      'bg'     => '#0b0d12',
      'panel'  => '#13172a',
      'panel2' => '#0e1220',
      'border' => '#23273a',
      'muted'  => '#a2acc7',
      'text'   => '#e9ecf6',
      'white'  => '#ffffff',
      'a1'     => '#6A11CB',
      'a2'     => '#2575FC',
    ];
  }

  /* ---------- Email (dark + same signature style) ---------- */
  private static function head_rows(string $badge = 'Account Login'): string {
    $p = self::palette(); $logo = esc_url(self::logo_url());
    $rows = '';
    if ($logo) {
      $rows .= '<tr><td align="center" style="padding:26px 26px 10px">
        <img src="'.$logo.'" width="72" height="72" style="display:block;border-radius:14px;border:0">
      </td></tr>';
    }
    $rows .= '<tr><td style="text-align:center;padding:0 26px 6px">
      <div style="display:inline-block;background:'.$p['panel2'].';border:1px solid '.$p['border'].';padding:8px 14px;border-radius:999px;font-weight:700;font-size:12px;letter-spacing:.02em;color:'.$p['muted'].'">'
         .esc_html($badge).'</div></td></tr>';
    return $rows;
  }

  private static function footer_rows(): string {
    $p = self::palette(); $site = esc_url(self::site_url());
    $brand = esc_html(self::brand());
    return '
      <tr><td style="padding:10px 26px 0"><hr style="border:0;height:1px;background:'.$p['border'].';margin:0"></td></tr>
      <tr>
        <td style="padding:14px 26px 22px;color:'.$p['muted'].';font-size:12px;">
          <div>Best regards,<br>'.$brand.' Team</div>
          <div style="margin-top:6px;"><a href="'.$site.'" style="color:#ffffff;font-weight:700;text-decoration:none;">'.$site.'</a></div>
        </td>
      </tr>';
  }

  private static function send_login_email(string $to, string $link, string $otp): bool {
    $to = sanitize_email($to);
    if (!$to || !is_email($to)) return false;

    $from_email = (string) get_theme_mod('trial_from_email', get_option('admin_email'));
    $from_name  = (string) get_theme_mod('trial_from_name', self::brand());

    $p        = self::palette();
    $brand    = self::brand();

    $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $subject = !empty($t['account_mail_subject'])
      ? $t['account_mail_subject']
      : sprintf('Secure login • %s', $brand);

    $html = '
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" bgcolor="'.$p['bg'].'" style="background:'.$p['bg'].';padding:28px 0;color-scheme:dark;">
      <tr><td align="center">
        <table role="presentation" width="640" cellpadding="0" cellspacing="0" bgcolor="'.$p['panel'].'" style="background:'.$p['panel'].';border:1px solid '.$p['border'].';border-radius:16px;color:'.$p['text'].';font-family:Poppins,Arial,Helvetica,sans-serif;">
          '.self::head_rows().'
          <tr>
            <td style="padding:8px 26px 6px;text-align:center">
              <h1 style="margin:6px 0 2px;font-size:22px;line-height:1.3;color:'.$p['white'].'">
                Log in to <span style="color:'.$p['a1'].'">'.esc_html($brand).'</span>
              </h1>
              <div style="font-size:13px;color:'.$p['muted'].'">Click the magic button or use the one-time code below.</div>
            </td>
          </tr>
          <tr>
            <td style="padding:12px 26px 8px;text-align:center">
              <a href="'.esc_url($link).'" style="
                display:inline-block;text-decoration:none;
                background:linear-gradient(135deg,'.$p['a1'].' 0%, '.$p['a2'].' 100%);
                color:#fff;padding:12px 18px;border-radius:12px;font-weight:800;
              ">Log me in</a>
            </td>
          </tr>
          <tr>
            <td style="padding:6px 26px 12px;text-align:center">
              <div style="font-family:monospace;background:'.$p['panel2'].';border:1px solid '.$p['border'].';display:inline-block;padding:10px 14px;border-radius:10px;letter-spacing:4px;font-size:18px;color:'.$p['white'].'">'.esc_html($otp).'</div>
              <div style="margin-top:8px;color:'.$p['muted'].';font-size:12px">This code expires in 10 minutes.</div>
            </td>
          </tr>
          '.self::footer_rows().'
        </table>
      </td></tr>
    </table>';

    $headers = [
      'Content-Type: text/html; charset=UTF-8',
      'From: ' . sprintf('%s <%s>', $from_name, $from_email),
    ];
    return wp_mail($to, $subject, $html, $headers);
  }

  /* ---------- session / token helpers ---------- */
  private static function set_session($uid, $email): void {
    $payload = ['uid'=>(int)$uid,'email'=>$email,'exp'=> time()+self::COOKIE_TTL];
    $token = self::sign(json_encode($payload));
    setcookie(self::COOKIE_NAME, $token, [
      'expires'=>$payload['exp'],'path'=>'/','domain'=>defined('COOKIE_DOMAIN')?COOKIE_DOMAIN:'','secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Lax',
    ]);
  }
  private static function clear_session_cookie(): void {
    setcookie(self::COOKIE_NAME, '', time()-3600, '/', defined('COOKIE_DOMAIN')?COOKIE_DOMAIN:'', is_ssl(), true);
  }
  private static function get_session() {
    if (empty($_COOKIE[self::COOKIE_NAME])) return null;
    $raw = (string)$_COOKIE[self::COOKIE_NAME];
    $json = self::unsign($raw); if (!$json) return null;
    $data = json_decode($json, true);
    if (empty($data['exp']) || $data['exp'] < time()) return null;
    return $data;
  }
  private static function otp_key($email){ return 'st_otp_'.md5($email); }

  private static function get_hmac_key(){
    $key = get_option(self::HMAC_KEY_OPTION);
    if (!$key){ $key = wp_generate_password(64,true,true); update_option(self::HMAC_KEY_OPTION,$key,true); }
    return $key;
  }
  private static function sign($json){
    $b64 = rtrim(strtr(base64_encode($json), '+/','-_'), '=');
    $mac = hash_hmac('sha256', $b64, self::get_hmac_key());
    return $b64.'.'.$mac;
  }
  private static function unsign($blob){
    if (strpos($blob,'.')===false) return null;
    list($b64,$mac) = explode('.', $blob, 2);
    $calc = hash_hmac('sha256', $b64, self::get_hmac_key());
    if (!hash_equals($calc, $mac)) return null;
    return base64_decode(strtr($b64,'-_','+/'));
  }
  private static function generate_signed_token(array $payload, $ttl){
    $payload['exp'] = time() + (int)$ttl;
    return self::sign(wp_json_encode($payload));
  }
  private static function validate_signed_token($token, $single_use=false){
    $json = self::unsign($token); if (!$json) return null;
    $p = json_decode($json,true);
    if (!$p || empty($p['exp']) || $p['exp'] < time()) return null;
    if ($single_use){
      $hash = 'st_magic_'.md5($token);
      if (get_transient($hash)) return null;
      set_transient($hash, 1, self::MAGIC_TTL);
    }
    return $p;
  }
  private static function get_or_create_user($email){
    $u = get_user_by('email',$email);
    if ($u) return $u;
    $login = sanitize_user(current(explode('@',$email)), true);
    if (username_exists($login)) $login .= '_'.wp_generate_password(4,false);
    $id = wp_create_user($login, wp_generate_password(20), $email);
    if (is_wp_error($id)) return null;
    $u = get_user_by('id',$id);
    $u->set_role('subscriber');
    return $u;
  }
  private static function check_nonce($strict=true): void {
    $n = $_POST['acc_nonce'] ?? $_POST['_ajax_nonce'] ?? '';
    if (!$strict && !$n) return;
    if (!wp_verify_nonce($n, 'webtv_account')) self::json(['success'=>false,'error'=>'bad_nonce'], 403);
  }
  private static function json($arr, $code=200): void { wp_send_json($arr, $code); }
}
