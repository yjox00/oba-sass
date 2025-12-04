<?php
namespace WebTV\Newsletter;

if (!defined('ABSPATH')) exit;

/**
 * Newsletter subscribers as CPT + CSV export.
 * - Prevents duplicates by email (meta _email, unique-ish).
 * - Exposes Tools → Export Subscribers.
 */
class Subscriber_Store {

  /** Stored fields */
  private static array $fields = ['_email','_locale','_ip','_ua','_consent','_source'];

  public static function register(): void {
    // CPT
    register_post_type('subscriber', [
      'labels' => [
        'name'          => __('Subscribers','blankslate'),
        'singular_name' => __('Subscriber','blankslate'),
        'add_new_item'  => __('Add Subscriber','blankslate'),
        'edit_item'     => __('Edit Subscriber','blankslate'),
        'menu_name'     => __('Subscribers','blankslate'),
      ],
      'public'       => false,
      'show_ui'      => true,
      'show_in_menu' => true,
      'supports'     => ['title'],
      'menu_position'=> 26,
      'menu_icon'    => 'dashicons-email',
      'capability_type' => 'post',
      'map_meta_cap' => true,
    ]);

    // Columns
    add_filter('manage_subscriber_posts_columns',        [__CLASS__, 'columns']);
    add_action('manage_subscriber_posts_custom_column',  [__CLASS__, 'column_content'], 10, 2);

    // Export
    add_action('admin_menu', [__CLASS__, 'add_export_page']);
    add_action('admin_post_webtv_export_subscribers', [__CLASS__, 'handle_export_csv']);

    // AJAX endpoint to add (from your contact.php JS later if you hook it)
    add_action('wp_ajax_webtv_subscribe',      [__CLASS__, 'ajax_subscribe']);
    add_action('wp_ajax_nopriv_webtv_subscribe',[__CLASS__, 'ajax_subscribe']);
  }

  /** Create or return existing */
  public static function create_or_get(string $email, string $locale, string $ip, string $ua, int $consent=0, string $source=''): array {
    $email = sanitize_email($email);
    if (!$email || !is_email($email)) return [0,false];

    $existing = get_posts([
      'post_type'  => 'subscriber',
      'post_status'=> 'any',
      'fields'     => 'ids',
      'meta_query' => [[
        'key'   => '_email',
        'value' => $email,
      ]],
      'numberposts'=> 1,
    ]);

    if ($existing) {
      // Maybe update last seen/locale/source
      $pid = (int) $existing[0];
      update_post_meta($pid, '_locale', $locale);
      if ($source) update_post_meta($pid, '_source', $source);
      return [$pid, false];
    }

    $pid = wp_insert_post([
      'post_type'   => 'subscriber',
      'post_status' => 'publish',
      'post_title'  => $email,
      'meta_input'  => [
        '_email'   => $email,
        '_locale'  => $locale,
        '_ip'      => $ip,
        '_ua'      => $ua,
        '_consent' => $consent ? current_time('mysql') : '',
        '_source'  => $source,
      ],
    ]);
    return [$pid, true];
  }

  /* ===== Admin List ===== */

  public static function columns(array $cols): array {
    return [
      'cb'     => $cols['cb'],
      'email'  => __('Email','blankslate'),
      'locale' => __('Locale','blankslate'),
      'ip'     => __('IP','blankslate'),
      'consent'=> __('Consent At','blankslate'),
      'source' => __('Source','blankslate'),
      'date'   => __('Date','blankslate'),
    ];
  }

  public static function column_content(string $col, int $post_id): void {
    switch ($col) {
      case 'email':
        $email = get_post_meta($post_id, '_email', true);
        echo $email ? '<a href="mailto:'.esc_attr($email).'">'.esc_html($email).'</a>' : '—';
        break;
      case 'locale':
        echo esc_html(strtoupper(get_post_meta($post_id, '_locale', true) ?: 'US'));
        break;
      case 'ip':
        echo esc_html(get_post_meta($post_id, '_ip', true) ?: '—');
        break;
      case 'consent':
        echo esc_html(get_post_meta($post_id, '_consent', true) ?: '—');
        break;
      case 'source':
        echo esc_html(get_post_meta($post_id, '_source', true) ?: '—');
        break;
    }
  }

  /* ===== CSV Export ===== */

  public static function add_export_page(): void {
    add_management_page(
      __('Export Subscribers','blankslate'),
      __('Export Subscribers','blankslate'),
      'manage_options',
      'webtv-export-subscribers',
      [__CLASS__, 'render_export_page']
    );
  }

  public static function render_export_page(): void {
    $url = wp_nonce_url( admin_url('admin-post.php?action=webtv_export_subscribers'), 'webtv_export_subscribers' );
    ?>
    <div class="wrap">
      <h1><?php esc_html_e('Export Subscribers','blankslate'); ?></h1>
      <p><?php esc_html_e('Download a CSV containing all newsletter subscribers (current site).','blankslate'); ?></p>
      <a href="<?php echo esc_url($url); ?>" class="button button-primary">
        <?php esc_html_e('Download CSV','blankslate'); ?>
      </a>
    </div>
    <?php
  }

  public static function handle_export_csv(): void {
    if (!current_user_can('manage_options')) wp_die('Not allowed');
    check_admin_referer('webtv_export_subscribers');

    $ids = get_posts([
      'post_type'      => 'subscriber',
      'post_status'    => 'any',
      'posts_per_page' => -1,
      'orderby'        => 'date',
      'order'          => 'DESC',
      'fields'         => 'ids',
    ]);

    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="subscribers-'.date('Ymd-His').'.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Post ID','Post Date','Email','Locale','IP','User Agent','Consent At','Source']);

    foreach ($ids as $post_id) {
      $row = [
        $post_id,
        get_post_field('post_date', $post_id),
        get_post_meta($post_id, '_email', true),
        get_post_meta($post_id, '_locale', true),
        get_post_meta($post_id, '_ip', true),
        get_post_meta($post_id, '_ua', true),
        get_post_meta($post_id, '_consent', true),
        get_post_meta($post_id, '_source', true),
      ];
      fputcsv($out, $row);
    }

    fclose($out);
    exit;
  }

  /* ===== AJAX Subscribe ===== */

  public static function ajax_subscribe(): void {
    $email   = isset($_POST['email']) ? trim(wp_unslash($_POST['email'])) : '';
    $consent = !empty($_POST['consent']) ? 1 : 0;

    if (!$email || !is_email($email)) {
      wp_send_json(['success'=>false,'errors'=>['email'=>__('Please enter a valid email','blankslate')]]);
    }

    $locale = function_exists('webtv_current_locale') ? webtv_current_locale() : 'us';
    $ua     = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ip     = $_SERVER['REMOTE_ADDR'] ?? '';
    $src    = sanitize_text_field($_POST['source'] ?? 'contact_component');

    [$pid, $created] = self::create_or_get($email, $locale, $ip, $ua, $consent, $src);

    if ($created) {
      wp_send_json(['success'=>true,'message'=>__('You’re on the list! 🎉','blankslate')]);
    } else {
      wp_send_json(['success'=>true,'already'=>true,'message'=>__('You are already subscribed.','blankslate')]);
    }
  }
}
