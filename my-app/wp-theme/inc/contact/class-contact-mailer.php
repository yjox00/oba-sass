<?php
namespace WebTV\Contact;

use WebTV\Trials\Trial_Settings;

if (!defined('ABSPATH')) exit;

/**
 * Sends admin notification + user confirmation for CONTACT messages.
 * Visual system: same palette + components as Trial_Mailer.
 */
class Contact_Mailer {

  /* -----------------------------
     Helpers
  ------------------------------*/

  /** Absolute site URL with trailing slash */
  private static function site_url(): string { return home_url('/'); }

  /** Theme logo URL (from Site Identity) */
  private static function logo_url(): string {
    $logo_id = (int) get_theme_mod('custom_logo', 0);
    if ($logo_id) {
      $img = wp_get_attachment_image_src($logo_id, 'full');
      if ($img && !empty($img[0])) return $img[0];
    }
    return '';
  }

  /** Brand name (from translations → brand_name) or blog name */
  private static function brand(): string {
    $brand = function_exists('webtv_get_translations') ? (webtv_get_translations()['brand_name'] ?? '') : '';
    return $brand ?: get_bloginfo('name');
  }

  /** Get support channels (global – main blog) */
  private static function support_channels(): array {
    // WhatsApp
    $wa_raw = (string) get_theme_mod('support_whatsapp', '+447723818505');
    $wa_digits  = preg_replace('~\D+~','', $wa_raw);
    $wa_display = $wa_digits ? ('+' . $wa_digits) : $wa_raw;
    $wa_link    = $wa_digits ? ('https://wa.me/' . $wa_digits) : '';

    // Email
    $email = sanitize_email(get_theme_mod('support_email', 'contact@streamingtop.com'));
    $mailto = $email ? ('mailto:' . $email) : '';

    // Telegram
    $tg = ltrim(trim((string) get_theme_mod('support_telegram', '@streamingtop')), '@/');
    $tg_display = $tg ? '@' . $tg : '';
    $tg_link = $tg ? ('https://t.me/' . $tg) : '';

    return [
      'whatsapp' => ['label'=>'WhatsApp', 'display'=>$wa_display, 'url'=>$wa_link],
      'email'    => ['label'=>'Email',    'display'=>$email,     'url'=>$mailto],
      'telegram' => ['label'=>'Telegram', 'display'=>$tg_display,'url'=>$tg_link],
    ];
  }

  /** Simple placeholder filler {{TOKEN}} */
  private static function fill(string $s, array $map): string {
    return preg_replace_callback('/\{\{\s*([A-Z_]+)\s*\}\}/', function($m) use ($map){
      return $map[$m[1]] ?? $m[0];
    }, $s);
  }

  /** Common tokens / palette */
  private static function palette(): array {
    return [
      'bg'     => '#0b0d12',
      'panel'  => '#13172a',
      'panel2' => '#0e1220',
      'border' => '#23273a',
      'muted'  => '#a2acc7',
      'text'   => '#e9ecf6',
      'white'  => '#ffffff',
    ];
  }

  /** Head (logo + chip) used in both emails */
  private static function head_rows(string $badge_text = ''): string {
    $logo = esc_url(self::logo_url());
    $p = self::palette();
    $rows = '';

    if ($logo) {
      $rows .= '
        <tr>
          <td align="center" style="padding:26px 26px 12px;">
            <img src="'.$logo.'" alt="" width="72" height="72" style="display:block;border:0;border-radius:14px;">
          </td>
        </tr>';
    }
    if ($badge_text !== '') {
      $rows .= '
        <tr>
          <td style="padding:0 26px 6px;text-align:center;">
            <div style="display:inline-block;background:'.$p['panel2'].';border:1px solid '.$p['border'].';padding:8px 14px;border-radius:999px;font-weight:700;font-size:12px;letter-spacing:.02em;color:'.$p['muted'].';">
              '.esc_html($badge_text).'
            </div>
          </td>
        </tr>';
    }
    return $rows;
  }

  /** Footer with channel links (only WhatsApp + Telegram) */
  private static function channels_footer_rows(): string {
    $p   = self::palette();
    $ch  = self::support_channels();

    // Translations
    $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = fn($k,$fb)=> (($t[$k] ?? '') !== '' ? $t[$k] : $fb);

    $intro = esc_html( $tx('contact_mail_footer_intro', 'You can reach us via:') );
    $labW  = esc_html( $tx('contact_mail_footer_whatsapp_label', 'WhatsApp') );
    $labT  = esc_html( $tx('contact_mail_footer_telegram_label', 'Telegram') );

    // Build only WhatsApp & Telegram lines
    $lines = [];
    if (!empty($ch['whatsapp']['display'])) {
      $lines[] = '<div><strong>'.$labW.':</strong> <a href="'.esc_url($ch['whatsapp']['url']).'" style="color:#ffffff;text-decoration:none;">'.esc_html($ch['whatsapp']['display']).'</a></div>';
    }
    if (!empty($ch['telegram']['display'])) {
      $lines[] = '<div><strong>'.$labT.':</strong> <a href="'.esc_url($ch['telegram']['url']).'" style="color:#ffffff;text-decoration:none;">'.esc_html($ch['telegram']['display']).'</a></div>';
    }

    if (!$lines) return '';

    return '
      <tr><td style="padding:10px 26px 0;"><hr style="border:0;height:1px;background:'.$p['border'].';margin:0;"></td></tr>
      <tr>
        <td style="padding:14px 26px 8px;color:'.$p['text'].';font-size:13px;line-height:1.6;">
          <div style="margin:0 0 6px;color:'.$p['muted'].';">'.$intro.'</div>
          '.implode("\n", $lines).'
        </td>
      </tr>';
  }


  /* -----------------------------
     ADMIN NOTIFICATION
  ------------------------------*/
  public static function email_admin(array $data): bool {
    $admin = (string) Trial_Settings::g('trial_admin_email', get_option('admin_email'));
    if (!$admin) return false;

    // From (same mechanism as trials)
    $from_email = (string) get_theme_mod('trial_from_email', get_option('admin_email'));
    $from_name  = (string) get_theme_mod('trial_from_name', self::brand());

    $p        = self::palette();
    $site_url = self::site_url();
    $badge    = 'New Contact Message';
    $subject  = sprintf('[Contact] %s — %s', ($data['name'] ?: 'New message'), $site_url);

    $html = '
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:'.$p['bg'].';padding:30px 0;">
      <tr><td align="center">
        <table role="presentation" width="640" cellpadding="0" cellspacing="0" style="background:'.$p['panel'].';border:1px solid '.$p['border'].';border-radius:16px;color:'.$p['text'].';font-family:Poppins,Arial,Helvetica,sans-serif;">
          '.self::head_rows($badge).'
          <tr>
            <td style="padding:6px 26px 10px;text-align:center;">
              <h1 style="margin:8px 0 2px;font-size:24px;line-height:1.25;color:'.$p['white'].';">'.esc_html($site_url).'</h1>
              <div style="font-size:13px;color:'.$p['muted'].'">A visitor sent you a message.</div>
            </td>
          </tr>

          <tr><td style="padding:10px 26px 8px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:'.$p['panel2'].';border:1px solid '.$p['border'].';border-radius:10px;">
              <tr>
                <td style="padding:12px 14px;border-bottom:1px solid '.$p['border'].';width:180px;color:'.$p['muted'].';font-size:13px;">Name</td>
                <td style="padding:12px 14px;color:'.$p['text'].';font-size:13px;">'.esc_html($data['name']).'</td>
              </tr>
              <tr>
                <td style="padding:12px 14px;border-bottom:1px solid '.$p['border'].';width:180px;color:'.$p['muted'].';font-size:13px;">Email</td>
                <td style="padding:12px 14px;color:'.$p['text'].';font-size:13px;">'.esc_html($data['email']).'</td>
              </tr>
              <tr>
                <td style="padding:12px 14px;border-bottom:1px solid '.$p['border'].';width:180px;color:'.$p['muted'].';font-size:13px;">Message</td>
                <td style="padding:12px 14px;color:'.$p['text'].';font-size:13px;">'.nl2br(esc_html($data['message'] ?: '—')).'</td>
              </tr>
              <tr>
                <td style="padding:12px 14px;width:180px;color:'.$p['muted'].';font-size:13px;">From</td>
                <td style="padding:12px 14px;color:'.$p['text'].';font-size:13px;">'.esc_html($site_url).'</td>
              </tr>
            </table>
          </td></tr>

          <tr><td style="height:16px;"></td></tr>
        </table>
      </td></tr>
    </table>';

    $headers = [
      'Content-Type: text/html; charset=UTF-8',
      'From: ' . sprintf('%s <%s>', $from_name, $from_email),
      'Reply-To: ' . sprintf('%s <%s>', $data['name'], $data['email']),
    ];

    return wp_mail($admin, $subject, $html, $headers);
  }

  /* -----------------------------
     USER CONFIRMATION (localized)
  ------------------------------*/
  public static function email_user(array $data): bool {
    $to = sanitize_email($data['email']);
    if (!$to || !is_email($to)) return false;

    $from_email = (string) get_theme_mod('trial_from_email', get_option('admin_email'));
    $from_name  = (string) get_theme_mod('trial_from_name', self::brand());
    $p          = self::palette();
    $site_url   = self::site_url();

    // Translations
    $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = fn($k,$fb)=> (($t[$k] ?? '') !== '' ? $t[$k] : $fb);

    $subject = $tx('contact_mail_subject_user', 'We’ve received your message');
    $title   = $tx('contact_mail_title_user', 'Thanks for contacting us!');
    $line1   = $tx('contact_mail_line1_user', 'Your message is in our queue and a support specialist will reply shortly.');
    $line2   = $tx('contact_mail_line2_user', 'Need faster help? Reach us on the channels below.');

    $html = '
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:'.$p['bg'].';padding:30px 0;">
      <tr><td align="center">
        <table role="presentation" width="640" cellpadding="0" cellspacing="0" style="background:'.$p['panel'].';border:1px solid '.$p['border'].';border-radius:16px;color:'.$p['text'].';font-family:Poppins,Arial,Helvetica,sans-serif;">
          '.self::head_rows().'

          <tr>
            <td style="padding:6px 26px 4px;">
              <div style="font-size:16px;color:'.$p['white'].';font-weight:600">'.esc_html(self::brand()).'</div>
            </td>
          </tr>

          <tr>
            <td style="padding:2px 26px 10px;">
              <h1 style="margin:6px 0 0;font-size:24px;line-height:1.3;color:'.$p['white'].'">'.esc_html($title).'</h1>
            </td>
          </tr>

          <tr>
            <td style="padding:2px 26px 2px;color:'.$p['text'].';font-size:14px;line-height:1.6;">'.wp_kses_post($line1).'</td>
          </tr>
          <tr>
            <td style="padding:2px 26px 12px;color:'.$p['text'].';font-size:14px;line-height:1.6;">'.wp_kses_post($line2).'</td>
          </tr>

          '.self::channels_footer_rows().'

          <tr><td style="padding:10px 26px 0;"><hr style="border:0;height:1px;background:'.$p['border'].';margin:0;"></td></tr>
          <tr>
            <td style="padding:14px 26px 24px;color:'.$p['muted'].';font-size:12px;">
              <div>Best regards,<br>'.esc_html(self::brand()).' Team</div>
              <div style="margin-top:6px;">
                <a href="'.esc_url($site_url).'" style="color:#ffffff;font-weight:700;text-decoration:none;">'.esc_html($site_url).'</a>
              </div>
            </td>
          </tr>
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
