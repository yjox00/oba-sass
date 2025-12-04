<?php
// inc/account/class-account-mailer.php
namespace WebTV\Account;
if (!defined('ABSPATH')) exit;

class Account_Mailer {
  private static function site_url(): string { return home_url('/'); }
  private static function logo_url(): string {
    $id = (int) get_theme_mod('custom_logo', 0);
    if ($id) { $img = wp_get_attachment_image_src($id, 'full'); if ($img && !empty($img[0])) return $img[0]; }
    return '';
  }
  private static function brand(): string {
    $t = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $b = $t['brand_name'] ?? '';
    return $b ?: get_bloginfo('name');
  }
  private static function p(): array {
    return [
      'bg'=>'#0b0d12','panel'=>'#13172a','panel2'=>'#0e1220','border'=>'#23273a',
      'muted'=>'#a2acc7','text'=>'#e9ecf6','white'=>'#ffffff','g1'=>'#6d5cff','g2'=>'#8b7bff'
    ];
  }
  private static function tx($k,$fb){
    $t = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $v = $t[$k] ?? '';
    return ($v === '' ? $fb : $v);
  }

  /** Send the login email (SUBJECT always includes the code; no “magic link” wording). */
  public static function send_login(string $to, string $login_url, string $code): bool {
    $to = sanitize_email($to);
    if (!$to || !is_email($to)) return false;

    // From settings (reuse Trials/Contact configuration + SMTP)
    $from_email = (string) get_theme_mod('trial_from_email', get_option('admin_email'));
    $from_name  = (string) get_theme_mod('trial_from_name', self::brand());

    $p        = self::p();
    $logo     = esc_url(self::logo_url());
    $brand    = esc_html(self::brand());
    $site_url = esc_url(self::site_url());

    // SUBJECT (force shape even if translations forget placeholders)
    $tpl = self::tx('acc_mail_subject_code', '');
    if ($tpl === '' || strpos($tpl,'{{CODE}}') === false || strpos($tpl,'{{BRAND}}') === false) {
      $tpl = 'Your login code "{{CODE}}"• {{BRAND}}';
    }
    $subject = strtr($tpl, ['{{CODE}}'=>$code, '{{BRAND}}'=>$brand]);

    // log final subject for debugging
    @file_put_contents(rtrim(WP_CONTENT_DIR,'/').'/trials.log',
      '[Accounts '.date('Y-m-d H:i:s').'] mail_subject=' . $subject . PHP_EOL,
      FILE_APPEND);

    // Body copy (dark theme, consistent with Trials/Contact)
    $title = self::tx('acc_mail_title', 'Log in to').' '.$brand;
    $hint  = self::tx('acc_mail_hint_secure', 'Tap the secure login link or use the one-time code below.');
    $cta   = self::tx('acc_mail_cta', 'Log me in securely');
    $exp   = self::tx('acc_mail_exp', 'This code expires in 10 minutes.');
    $sign1 = self::tx('acc_mail_sign', 'Best regards');
    $sign2 = self::tx('acc_mail_team', 'Team');

    $logoRow = $logo ? '
      <tr><td align="center" style="padding:26px 26px 12px;">
        <img src="'.$logo.'" alt="" width="72" height="72" style="display:block;border:0;border-radius:14px;">
      </td></tr>' : '';

    $html = '
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:'.$p['bg'].';padding:30px 0;">
      <tr><td align="center">
        <table role="presentation" width="640" cellpadding="0" cellspacing="0" style="background:'.$p['panel'].';border:1px solid '.$p['border'].';border-radius:16px;color:'.$p['text'].';font-family:Poppins,Arial,Helvetica,sans-serif;">
          '.$logoRow.'
          <tr><td style="padding:6px 26px 10px;text-align:center;">
            <div style="display:inline-block;background:'.$p['panel2'].';border:1px solid '.$p['border'].';padding:8px 14px;border-radius:999px;font-weight:700;font-size:12px;color:'.$p['muted'].'">Account Login</div>
          </td></tr>
          <tr><td style="padding:0 26px 6px;text-align:center;">
            <h1 style="margin:8px 0 0;font-size:24px;line-height:1.25;color:'.$p['white'].'">'.esc_html($title).'</h1>
            <div style="font-size:13px;color:'.$p['muted'].'">'.esc_html($hint).'</div>
          </td></tr>
          <tr><td align="center" style="padding:12px 26px 12px;">
            <a href="'.esc_url($login_url).'" style="display:inline-block;text-decoration:none;color:#fff;font-weight:800;font-size:15px;border-radius:12px;padding:12px 22px;background:linear-gradient(135deg, '.$p['g1'].' 0%, '.$p['g2'].' 100%);box-shadow:0 10px 22px rgba(109,92,255,.35);">'.esc_html($cta).'</a>
          </td></tr>
          <tr><td align="center" style="padding:6px 26px 2px;">
            <div style="display:inline-block;background:'.$p['panel2'].';border:1px solid '.$p['border'].';border-radius:12px;padding:10px 16px;font-size:22px;letter-spacing:.24em;color:'.$p['white'].';">'.esc_html($code).'</div>
          </td></tr>
          <tr><td style="padding:12px 26px 4px;color:'.$p['muted'].';font-size:12px;text-align:center;">'.esc_html($exp).'</td></tr>
          <tr><td style="padding:10px 26px 0;"><hr style="border:0;height:1px;background:'.$p['border'].';margin:0;"></td></tr>
          <tr><td style="padding:14px 26px 24px;color:'.$p['muted'].';font-size:12px;">
            <div>'.esc_html($sign1).',<br>'.$brand.' '.esc_html($sign2).'</div>
            <div style="margin-top:6px;"><a href="'.$site_url.'" style="color:#ffffff;font-weight:700;text-decoration:none;">'.$site_url.'</a></div>
          </td></tr>
        </table>
      </td></tr>
    </table>';

    $headers = [
      'Content-Type: text/html; charset=UTF-8',
      'From: ' . sprintf('%s <%s>', $from_name, $from_email),
    ];

    return wp_mail($to, $subject, $html, $headers);
  }
}
