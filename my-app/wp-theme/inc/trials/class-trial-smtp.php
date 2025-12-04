<?php
namespace WebTV\Trials;
if (!defined('ABSPATH')) exit;

class Trial_SMTP {
  /**
   * Configure PHPMailer using GLOBAL SMTP creds from main site.
   * Signature untyped for compatibility with different PHPMailer classes.
   */
  public static function configure($phpmailer): void {
    if (!is_object($phpmailer)) return;

    // Shared toggle & creds from blog 1
    $enabled = (bool) Trial_Settings::g('trial_smtp_enable', false);
    if (!$enabled) return;

    $host = (string) Trial_Settings::g('trial_smtp_host', '');
    $enc  = (string) Trial_Settings::g('trial_smtp_encryption', 'tls'); // none|ssl|tls
    $port = (int)    Trial_Settings::g('trial_smtp_port', ($enc==='ssl'?465:587));
    $user = (string) Trial_Settings::g('trial_smtp_username', '');
    $pass = (string) Trial_Settings::g('trial_smtp_password', '');

    if (!$host || !$user || !$pass) return;

    $phpmailer->isSMTP();
    $phpmailer->Host       = $host;
    $phpmailer->SMTPAuth   = true;
    $phpmailer->Username   = $user;
    $phpmailer->Password   = $pass;
    $phpmailer->Port       = $port ?: ($enc==='ssl'?465:587);
    $phpmailer->SMTPSecure = ($enc==='ssl' ? 'ssl' : ($enc==='tls' ? 'tls' : ''));
    if (property_exists($phpmailer, 'SMTPAutoTLS')) {
      $phpmailer->SMTPAutoTLS = ($enc === 'tls');
    }

    // From details can remain per-site (localizable)
    $from_email = get_theme_mod('trial_from_email', get_option('admin_email'));
    $from_name  = get_theme_mod('trial_from_name', get_bloginfo('name').' IP-TV');

    if ($from_email && method_exists($phpmailer,'setFrom')) {
      $phpmailer->setFrom($from_email, $from_name, false);
    } elseif ($from_email) {
      $phpmailer->From     = $from_email;
      $phpmailer->FromName = $from_name;
    }
  }
}
