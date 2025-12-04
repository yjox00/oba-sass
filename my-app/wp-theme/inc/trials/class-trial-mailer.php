<?php
namespace WebTV\Trials;

if (!defined('ABSPATH')) exit;

class Trial_Mailer {

  /** theme_mod with root-site fallback (shared creds) */
  private static function gmod(string $key, $default = '') {
    $val = get_theme_mod($key, null);
    if ($val !== null && $val !== '' && $val !== []) return $val;

    if (function_exists('switch_to_blog')) {
      $cur = get_current_blog_id();
      if ($cur !== 1) {
        switch_to_blog(1);
        $root = get_theme_mod($key, null);
        restore_current_blog();
        if ($root !== null && $root !== '' && $root !== []) return $root;
      }
    }
    return $default;
  }

  /** Full site URL with trailing slash */
  private static function site_url(): string { return home_url('/'); }

  /** Absolute logo URL — use static asset for emails */
  private static function logo_url(): string {
    return 'https://streamingtop.com/email-logo.png';
  }

  /** Brand (from translations, fallback to blog name) */
  private static function brand(): string {
    $brand = function_exists('webtv_get_translations') ? (webtv_get_translations()['brand_name'] ?? '') : '';
    if (!$brand) $brand = get_bloginfo('name');
    return $brand;
  }

  /** Replace {{PLACEHOLDER}} by map values */
  private static function fill(string $s, array $map): string {
    return preg_replace_callback('/\{\{\s*([A-Z_]+)\s*\}\}/', function ($m) use ($map) {
      $k = $m[1];
      return isset($map[$k]) ? (string)$map[$k] : $m[0];
    }, $s);
  }

  /** Shared palette */
  private static function palette(): array {
    return [
      'bg'     => '#0b0d12',
      'panel'  => '#13172a',
      'panel2' => '#0e1220',
      'border' => '#23273a',
      'muted'  => '#a2acc7',
      'text'   => '#e9ecf6',
      'white'  => '#ffffff',
      'purple' => '#8B5CF6',   // all URLs/anchors
      'wapp'   => '#25D366',   // WhatsApp label
      'tg'     => '#24A1DE',   // Telegram label
    ];
  }

  /**
   * Compact signature used in ALL emails.
   */
  private static function signature_html(callable $tx, string $site_url): string {
    $p = self::palette();

    $regards = $tx('mail_signature_regards',
              $tx('trial_ready_signature_regards',
              $tx('footer_best_regards', 'Best regards,')));

    $wa_raw = trim((string) self::gmod('trial_public_whatsapp', ''));
    $tg_raw = trim((string) self::gmod('trial_public_telegram', ''));

    $lbl_wa = $tx('footer_whatsapp_label', 'WhatsApp');
    $lbl_tg = $tx('footer_telegram_label', 'Telegram');

    $wa_href    = '';
    $wa_display = '';
if ($wa_raw !== '') {
  $clean_num  = preg_replace('/[^+\d]/', '', $wa_raw);
  $wa_display = (strpos($clean_num, '+') === 0 ? $clean_num : '+' . $clean_num);
  $wa_href    = 'https://wa.me/' . ltrim($clean_num, '+');
}
    $tg_href = $tg_raw !== '' ? $tg_raw : '';

    $html = '<tr><td style="padding:12px 24px 22px;color:'.$p['text'].';font-size:13px;line-height:1.7;">
      <div><strong>'.esc_html($regards).'</strong></div>
      <div><strong style="color:'.$p['white'].'">'.esc_html(self::brand()).'</strong></div>
      <div><a href="'.esc_url($site_url).'" style="color:'.$p['purple'].';text-decoration:none;font-weight:700;">'.esc_html($site_url).'</a></div>';

    if ($wa_href || $tg_href) {
      $html .= '<div style="margin-top:6px;">';
      if ($wa_href) {
        $html .= '<a href="'.esc_url($wa_href).'" style="color:'.$p['wapp'].';text-decoration:none;"><strong>'.esc_html($lbl_wa).'</strong></a>: '.esc_html($wa_display);
      }
      if ($wa_href && $tg_href) $html .= ' &nbsp;—&nbsp; ';
      if ($tg_href) {
        $html .= '<a href="'.esc_url($tg_href).'" style="color:'.$p['tg'].';text-decoration:none;"><strong>'.esc_html($lbl_tg).'</strong></a>';
      }
      $html .= '</div>';
    }

    $html .= '</td></tr>';
    return $html;
  }

  /* ======================================================================
   * ADMIN: New request notification
   * ====================================================================*/
  public static function email_admin($order_id, array $data): bool {
    $admin = self::gmod('trial_admin_email', get_option('admin_email'));
    if (!$admin) return false;

    $from_email = self::gmod('trial_from_email', get_option('admin_email'));
    $from_name  = self::gmod('trial_from_name', self::brand());
    $logo       = esc_url(self::logo_url());
    $site_url   = self::site_url();
    $p          = self::palette();

    $subject = "[Trial] New request #{$order_id} — {$site_url}";

    $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = function ($k, $fb) use ($t) { return (isset($t[$k]) && $t[$k] !== '') ? $t[$k] : $fb; };

    // Logo row — 26px tall, auto width, like header
    $logoRow = '';
    if ($logo) {
      $logoRow = '
        <tr>
          <td align="left" style="padding:22px 22px 8px;">
            <img src="' . $logo . '" alt="' . esc_attr(self::brand()) . '" height="26" style="display:block;border:0;height:26px;width:auto;">
          </td>
        </tr>';
    }

    $notes_val = trim((string)($data['notes'] ?? ''));
    if ($notes_val === '') $notes_val = '—';

    $html = '
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:' . $p['bg'] . ';padding:28px 0;">
      <tr><td align="center">
        <table role="presentation" width="640" cellpadding="0" cellspacing="0" style="background:' . $p['panel'] . ';border-radius:14px;border:1px solid ' . $p['border'] . ';color:' . $p['text'] . ';font-family:Poppins,Arial,Helvetica,sans-serif;">
          ' . $logoRow . '
          <tr>
            <td style="padding:0 26px 18px;text-align:left;">
              <div style="display:inline-block;background:' . $p['panel2'] . ';border:1px solid ' . $p['border'] . ';padding:8px 14px;border-radius:999px;font-weight:700;font-size:12px;letter-spacing:.02em;color:' . $p['muted'] . ';">
                New Trial Request #' . esc_html($order_id) . '
              </div>
              <h1 style="margin:14px 0 4px;font-size:24px;line-height:1.25;color:' . $p['white'] . ';">New trial submission</h1>
              <div style="font-size:13px;color:' . $p['muted'] . '">A new request has been received from your website.</div>
            </td>
          </tr>

          <tr><td style="padding:10px 26px 8px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $p['panel2'] . ';border:1px solid ' . $p['border'] . ';border-radius:10px;">
              <tr><td style="padding:12px 14px;border-bottom:1px solid ' . $p['border'] . ';width:180px;color:' . $p['muted'] . ';font-size:13px;">Name</td>
                  <td style="padding:12px 14px;color:' . $p['text'] . ';font-size:13px;">' . esc_html($data['name']) . '</td></tr>
              <tr><td style="padding:12px 14px;border-bottom:1px solid ' . $p['border'] . ';width:180px;color:' . $p['muted'] . ';font-size:13px;">Email</td>
                  <td style="padding:12px 14px;color:' . $p['text'] . ';font-size:13px;"><a href="mailto:' . esc_attr($data['email']) . '" style="color:' . $p['purple'] . ';text-decoration:none;">' . esc_html($data['email']) . '</a></td></tr>
              <tr><td style="padding:12px 14px;border-bottom:1px solid ' . $p['border'] . ';width:180px;color:' . $p['muted'] . ';font-size:13px;">WhatsApp</td>
                  <td style="padding:12px 14px;color:' . $p['text'] . ';font-size:13px;">' . esc_html($data['whatsapp'] ?? '—') . '</td></tr>
              <tr><td style="padding:12px 14px;border-bottom:1px solid ' . $p['border'] . ';width:180px;color:' . $p['muted'] . ';font-size:13px;">Device</td>
                  <td style="padding:12px 14px;color:' . $p['text'] . ';font-size:13px;">' . esc_html($data['device'] ?? '—') . '</td></tr>
              <tr><td style="padding:12px 14px;border-bottom:1px solid ' . $p['border'] . ';width:180px;color:' . $p['muted'] . ';font-size:13px;">Notes</td>
                  <td style="padding:12px 14px;color:' . $p['text'] . ';font-size:13px;">' . esc_html($notes_val) . '</td></tr>
              <tr><td style="padding:12px 14px;width:180px;color:' . $p['muted'] . ';font-size:13px;">From</td>
                  <td style="padding:12px 14px;color:' . $p['text'] . ';font-size:13px;"><a href="' . esc_url($site_url) . '" style="color:' . $p['purple'] . ';text-decoration:none;">' . esc_html($site_url) . '</a></td></tr>
            </table>
          </td></tr>

          ' . self::signature_html($tx, $site_url) . '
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

  /* ======================================================================
   * USER: initial autoresponder (request received)
   * ====================================================================*/
  public static function email_user($order_id, array $data): bool {
    $to = sanitize_email($data['email']);
    if (!$to || !is_email($to)) return false;

    $from_email = self::gmod('trial_from_email', get_option('admin_email'));
    $from_name  = self::gmod('trial_from_name', self::brand());
    $logo       = esc_url(self::logo_url());
    $site_url   = self::site_url();
    $p          = self::palette();

    $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = function ($k, $fb) use ($t) { return (isset($t[$k]) && $t[$k] !== '') ? $t[$k] : $fb; };
    $prices_slug = trim($tx('prices_slug', 'prices'), '/');

    $map = [
      'ORDER_ID' => $order_id,
      'NAME'     => $data['name'],
      'BRAND'    => self::brand(),
      'SITE'     => $site_url,
    ];

    $subject_tpl = $tx('trial_mail_subject_user', 'Your IP-TV trial request #{{ORDER_ID}}');
    $subject     = self::fill($subject_tpl, $map);

    $badge_tpl   = $tx('trial_mail_badge', 'Trial ID: #{{ORDER_ID}}');
    $badge       = self::fill($badge_tpl, $map);

    $greet_tpl   = $tx('trial_mail_greeting', '🎉 Dear {{NAME}}');
    $greeting    = self::fill($greet_tpl, $map);

    $title       = $tx('trial_mail_title_user', 'We’ve received your IP-TV trial request.');
    $line2       = $tx('trial_mail_line2_user', 'We’re preparing your credentials now. You’ll get them within a few minutes by email or WhatsApp.');
$cta_label      = $tx('trial_mail_cta_label', 'See plans & prices');
$pricing_anchor = ltrim((string)$tx('pricing_anchor', '#pricing'), '#/'); // remove possible leading # or /
$cta_url        = home_url('/#' . $pricing_anchor);



    // 26px header-style logo
    $logoRow = '';
    if ($logo) {
      $logoRow = '
        <tr>
          <td align="left" style="padding:26px 26px 10px;">
            <img src="' . $logo . '" alt="' . esc_attr(self::brand()) . '" height="26" style="display:block;border:0;height:26px;width:auto;">
          </td>
        </tr>';
    }

    $html = '
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:' . $p['bg'] . ';padding:30px 0;">
      <tr><td align="center">
        <table role="presentation" width="640" cellpadding="0" cellspacing="0" style="background:' . $p['panel'] . ';border:1px solid ' . $p['border'] . ';border-radius:16px;color:' . $p['text'] . ';font-family:Poppins,Arial,Helvetica,sans-serif;">
          ' . $logoRow . '

          <tr>
            <td style="padding:0 26px 6px;text-align:left;">
              <div style="display:inline-block;background:' . $p['panel2'] . ';border:1px solid ' . $p['border'] . ';padding:8px 14px;border-radius:999px;font-weight:700;font-size:12px;letter-spacing:.02em;color:' . $p['muted'] . ';">
                ' . esc_html($badge) . '
              </div>
            </td>
          </tr>

          <tr><td style="padding:6px 26px 4px;"><div style="font-size:16px;color:' . $p['white'] . ';font-weight:600">' . $greeting . '</div></td></tr>
          <tr><td style="padding:2px 26px 12px;"><h1 style="margin:6px 0 0;font-size:26px;line-height:1.25;color:' . $p['white'] . '">' . esc_html($title) . '</h1></td></tr>
          <tr><td style="padding:4px 26px 18px;color:' . $p['text'] . ';font-size:14px;line-height:1.6;">' . wp_kses_post($line2) . '</td></tr>

          <tr><td align="left" style="padding:4px 26px 22px;">
            <a href="' . esc_url($cta_url) . '" style="
              display:inline-block;background: linear-gradient(135deg, #6A11CB 0%, #2575FC 100%);
              color: ' . $p['white'] . ';text-decoration:none;font-weight:800;font-size:14px;border-radius:12px;padding:12px 22px;
              box-shadow:0 10px 22px rgba(106,17,203,.35);"> ' . esc_html($cta_label) . ' </a>
          </td></tr>

          <tr><td style="padding:10px 26px 0;"><hr style="border:0;height:1px;background:' . $p['border'] . ';margin:0;"></td></tr>

          ' . self::signature_html($tx, $site_url) . '
        </table>
      </td></tr>
    </table>';

    $headers = [
      'Content-Type: text/html; charset=UTF-8',
      'From: ' . sprintf('%s <%s>', $from_name, $from_email),
    ];

    return wp_mail($to, $subject, $html, $headers);
  }

  /* ======================================================================
   * USER: “Trial Ready” with credentials (M3U + Xtream)
   * ====================================================================*/
  public static function email_trial_ready($order_id, array $data): bool {
    $to = sanitize_email($data['email']);
    if (!$to || !is_email($to)) return false;

    $from_email = self::gmod('trial_from_email', get_option('admin_email'));
    $from_name  = self::gmod('trial_from_name', self::brand());
    $logo       = esc_url(self::logo_url());
    $site_url   = self::site_url();
    $p          = self::palette();

    // translations
    $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
    $tx = function ($k, $fb) use ($t) { return (isset($t[$k]) && $t[$k] !== '') ? $t[$k] : $fb; };

    // Values expected from Trial_Store
    $name = (string)($data['name'] ?? '');
    $m3u  = (string)($data['m3u_url'] ?? '');
    $host = (string)($data['xt_host'] ?? '');
    $user = (string)($data['xt_user'] ?? '');
    $pass = (string)($data['xt_pass'] ?? '');

    // Alternative hosts (0, 1, or 2)
    $alt1 = trim((string) self::gmod('trial_alt_xtream_host_1', ''));
    $alt2 = trim((string) self::gmod('trial_alt_xtream_host_2', ''));

    $map = [
      'ORDER_ID' => (int)$order_id,
      'NAME'     => $name,
      'BRAND'    => self::brand(),
      'SITE'     => $site_url,
    ];

    $subject_tpl = $tx('trial_ready_subject', 'Your IP-TV trial is ready! (#{{ORDER_ID}})');
    $subject     = self::fill($subject_tpl, $map);

    $greet_tpl   = $tx('trial_ready_greeting', 'Dear {{NAME}},');
    $greeting    = self::fill($greet_tpl, $map);

    $heading     = $tx('trial_ready_heading', 'Your trial is ready');
    $intro       = $tx('trial_ready_intro', 'These are the credentials for your IP-TV trial request. Below are your trial login details.');
    $expires     = $tx('trial_ready_expires', 'This trial will expire in 12 hours.');

    $xt_title    = $tx('trial_ready_xtream_title', 'Xtream Codes');
    $lbl_playlist= $tx('trial_ready_playlist_name_label', 'Playlist Name');
    $lbl_username= $tx('trial_ready_username_label', 'Username');
    $lbl_password= $tx('trial_ready_password_label', 'Password');
    $lbl_host    = $tx('trial_ready_host_label', 'Host');

    // Two different hints depending on number of alt hosts
    $alt_hint_one  = $tx('trial_ready_alt_host_hint_one',  'If you face an authentication error, change the Host URL to this one :');
    $alt_hint_many = $tx('trial_ready_alt_host_hint_many', 'If you face an authentication error, change the Host URL to one of those :');

    $m3u_title   = $tx('trial_ready_m3u_title', 'M3U Link');

    // Pricing anchor (language-aware). Default to "#pricing"
    $pricing_anchor = ltrim((string)$tx('pricing_anchor', '#pricing'), '/');
    $pricing_url    = home_url('/' . $pricing_anchor);
    $pricing_word   = $tx('trial_ready_pricing_label','link');

    // 26px header-style logo
    $logoRow = '';
    if ($logo) {
      $logoRow = '
        <tr>
          <td align="left" style="padding:26px 26px 10px;">
            <img src="' . $logo . '" alt="' . esc_attr(self::brand()) . '" height="26" style="display:block;border:0;height:26px;width:auto;">
          </td>
        </tr>';
    }

    // Ensure linkable hrefs (add scheme if missing)
    $host_href = $host;
    if ($host_href && !preg_match('~^https?://~i', $host_href)) $host_href = 'http://' . $host_href;

    $fmt_href = function($url){
      if ($url === '') return '';
      return preg_match('~^https?://~i', $url) ? $url : ('http://' . $url);
    };
    $alt1_href = $fmt_href($alt1);
    $alt2_href = $fmt_href($alt2);

    // Build alternative host line
    $alt_line = '';
    if ($alt1 || $alt2) {
      if ($alt1 && $alt2) {
        $alt_line = '
          <tr><td colspan="2" style="padding:6px 12px 12px;color:'.$p['muted'].';font-size:12px;">
            '.esc_html($alt_hint_many).'
            <a href="'.esc_url($alt1_href).'" style="color:'.$p['purple'].';text-decoration:none;font-family:Menlo,Consolas,monospace;font-size:12px;">'.esc_html($alt1).'</a>
            &nbsp;/&nbsp;
            <a href="'.esc_url($alt2_href).'" style="color:'.$p['purple'].';text-decoration:none;font-family:Menlo,Consolas,monospace;font-size:12px;">'.esc_html($alt2).'</a>
          </td></tr>';
      } else {
        $one  = $alt1 ?: $alt2;
        $oneH = $alt1 ? $alt1_href : $alt2_href;
        $alt_line = '
          <tr><td colspan="2" style="padding:6px 12px 12px;color:'.$p['muted'].';font-size:12px;">
            '.esc_html($alt_hint_one).' 
            <a href="'.esc_url($oneH).'" style="color:'.$p['purple'].';text-decoration:none;font-family:Menlo,Consolas,monospace;font-size:12px;">'.esc_html($one).'</a>
          </td></tr>';
      }
    }

    // Xtream block
    $xtream_block = '';
    if ($host && $user && $pass) {
      $xtream_block = '
        <tr><td style="padding:0 24px 12px;">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:'.$p['panel2'].';border:1px solid '.$p['border'].';border-radius:10px;">
            <tr><td colspan="2" style="padding:10px 12px;border-bottom:1px solid '.$p['border'].';color:'.$p['muted'].';font-size:12px;font-weight:700;">'.esc_html($xt_title).'</td></tr>
            <tr><td style="padding:10px 12px;color:'.$p['muted'].';font-size:12px;width:160px;">'.esc_html($lbl_playlist).'</td><td style="padding:10px 12px;color:'.$p['white'].';font-size:13px;">Any Name</td></tr>
            <tr><td style="padding:10px 12px;color:'.$p['muted'].';font-size:12px;">'.esc_html($lbl_username).'</td><td style="padding:10px 12px;color:'.$p['white'].';font-family:Menlo,Consolas,monospace;font-size:12px;">'. esc_html($user) .'</td></tr>
            <tr><td style="padding:10px 12px;color:'.$p['muted'].';font-size:12px;">'.esc_html($lbl_password).'</td><td style="padding:10px 12px;color:'.$p['white'].';font-family:Menlo,Consolas,monospace;font-size:12px;">'. esc_html($pass) .'</td></tr>
            <tr><td style="padding:10px 12px;color:'.$p['muted'].';font-size:12px;">'.esc_html($lbl_host).'</td><td style="padding:10px 12px;">
              <a href="'.esc_url($host_href).'" style="color:'.$p['purple'].';text-decoration:none;font-family:Menlo,Consolas,monospace;font-size:12px;word-break:break-all;">'.esc_html($host).'</a>
            </td></tr>'
            .$alt_line.
          '</table>
        </td></tr>';
    }

    // M3U block
    $m3u_block = '';
    if ($m3u) {
      $m3u_block = '
        <tr><td style="padding:0 24px 12px;">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:'.$p['panel2'].';border:1px solid '.$p['border'].';border-radius:10px;">
            <tr><td style="padding:10px 12px;border-bottom:1px solid '.$p['border'].';color:'.$p['muted'].';font-size:12px;font-weight:700;">'.esc_html($m3u_title).'</td></tr>
            <tr><td style="padding:12px;font-family:Menlo,Consolas,monospace;font-size:12px;word-break:break-all;">
              <a href="'.esc_url($m3u).'" style="color:'.$p['purple'].';text-decoration:none;">'.esc_html($m3u).'</a>
            </td></tr>
          </table>
        </td></tr>

        <tr><td style="padding:2px 24px 14px;color:'.$p['text'].';font-size:13px;line-height:1.6;">
          '.$tx('trial_ready_after_m3u', 'When your trial expires, feel free to order your subscription here:').'
          <strong><a href="'.esc_url($pricing_url).'" style="color:'.$p['purple'].';text-decoration:none;">'.esc_html($pricing_word).'</a></strong>
        </td></tr>';
    }

    $html = '
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:'.$p['bg'].';padding:30px 0;">
      <tr><td align="center">
        <table role="presentation" width="640" cellpadding="0" cellspacing="0" style="background:'.$p['panel'].';border:1px solid '.$p['border'].';border-radius:16px;color:'.$p['text'].';font-family:Poppins,Arial,Helvetica,sans-serif;">
          '.$logoRow.'

          <tr><td style="padding:8px 24px 4px;"><div style="font-size:16px;color:'.$p['white'].';font-weight:600">'.$greeting.'</div></td></tr>
          <tr><td style="padding:2px 24px 10px;"><h1 style="margin:6px 0 0;font-size:24px;line-height:1.25;color:'.$p['white'].'">'.esc_html($heading).'</h1></td></tr>
          <tr><td style="padding:6px 24px 6px;color:'.$p['text'].';font-size:14px;line-height:1.6;">'.wp_kses_post($intro).'</td></tr>
          <tr><td style="padding:0 24px 12px;color:'.$p['text'].';font-size:13px;">'.esc_html($expires).'</td></tr>

          '.$xtream_block.$m3u_block.'

          <tr><td style="padding:10px 24px 0;"><hr style="border:0;height:1px;background:'.$p['border'].';margin:0;"></td></tr>

          '. self::signature_html($tx, $site_url) .'
        </table>
      </td></tr>
    </table>';

    $headers = [
      'Content-Type: text/html; charset=UTF-8',
      'From: ' . sprintf('%s <%s>', $from_name, $from_email),
    ];

    try {
      return wp_mail($to, $subject, $html, $headers);
    } catch (\Throwable $e) {
      error_log('[Trial Ready] wp_mail exception: '.$e->getMessage());
      return false;
    }
  }
}
