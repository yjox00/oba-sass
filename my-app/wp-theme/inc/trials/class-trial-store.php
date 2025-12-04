<?php
namespace WebTV\Trials;

if (!defined('ABSPATH')) exit;

class Trial_Store {

  /** Re-entrancy lock to avoid save loop when we call wp_update_post() */
  private static bool $updating_title = false;

  /** Keys we persist (order matters for CSV header) */
  private static array $fields = [
    '_order_id','_name','_email','_whatsapp','_device','_notes','_locale','_ip','_ua','_status',
    // Credentials (M3U-only input; others derived)
    '_m3u_url','_xt_host','_xt_user','_xt_pass',
    // Flags
    '_trial_ready_sent_at'
  ];

  /** ===== Register CPT ===== */
  public static function register_cpt(): void {
    register_post_type('trial_request', [
      'labels' => [
        'name'          => __('Trial Requests','blankslate'),
        'singular_name' => __('Trial Request','blankslate'),
        'add_new_item'  => __('Add Trial Request','blankslate'),
        'edit_item'     => __('Edit Trial Request','blankslate'),
        'menu_name'     => __('Trial Requests','blankslate'),
      ],
      'public'       => false,
      'show_ui'      => true,
      'show_in_menu' => true,
      'supports'     => ['title'],
      'menu_position'=> 25,
      'menu_icon'    => 'dashicons-clock',
      'capability_type' => 'post',
      'map_meta_cap' => true,
    ]);

    // Admin UI hooks
    add_action('add_meta_boxes',         [__CLASS__, 'add_metabox']);
    add_action('save_post_trial_request',[__CLASS__, 'save_metabox']);

    add_filter('manage_trial_request_posts_columns',       [__CLASS__, 'columns']);
    add_action('manage_trial_request_posts_custom_column', [__CLASS__, 'column_content'], 10, 2);
    add_filter('post_row_actions',                         [__CLASS__, 'row_actions'], 10, 2);

    // Export page under Tools
    add_action('admin_menu', [__CLASS__, 'add_export_page']);
    add_action('admin_post_webtv_export_trials', [__CLASS__, 'handle_export_csv']);
  }

  /** ===== Create a Trial post and return [post_id, order_id] ===== */
  public static function create(array $data, string $locale, string $ip, string $ua): array {
    $opt = 'webtv_trial_request_id';
    $id  = (int) get_site_option($opt, 1000);
    $id++;
    update_site_option($opt, $id);

    $title = 'Trial #'.$id.' — '.$data['email'];
    $pid = wp_insert_post([
      'post_type'   => 'trial_request',
      'post_status' => 'publish',
      'post_title'  => $title,
      'meta_input'  => [
        '_order_id' => $id,
        '_name'     => (string)($data['name'] ?? ''),
        '_email'    => (string)($data['email'] ?? ''),
        '_whatsapp' => (string)($data['whatsapp'] ?? ''),
        '_device'   => (string)($data['device'] ?? ''),
        '_notes'    => (string)($data['notes'] ?? ''),
        '_locale'   => (string)$locale,
        '_ip'       => (string)$ip,
        '_ua'       => (string)$ua,
        '_status'   => 'Trial',
        '_m3u_url'  => '',
        '_xt_host'  => '',
        '_xt_user'  => '',
        '_xt_pass'  => '',
      ],
    ]);

    return [$pid, (string) $id];
  }

  /* =========================================================================================
   * Admin Meta Box
   * =======================================================================================*/

  public static function add_metabox(): void {
    add_meta_box(
      'trial_request_details',
      __('Trial Details','blankslate'),
      [__CLASS__, 'render_metabox'],
      'trial_request',
      'normal',
      'high'
    );
  }

  public static function render_metabox(\WP_Post $post): void {
    wp_nonce_field('trial_request_save', '_trial_nonce');

    // Get meta
    $m = [];
    foreach (self::$fields as $k) $m[$k] = get_post_meta($post->ID, $k, true);
    $m['_status']  = $m['_status'] ?: 'Trial';
    $m['_locale']  = $m['_locale'] ?: 'us';

    ?>
    <style>
      .trial-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
      .trial-grid .wide{grid-column:1/-1}
      .trial-field label{display:block;font-weight:600;margin:6px 0 4px}
      .trial-field input[type="text"], .trial-field textarea, .trial-field select{
        width:100%;max-width:100%;box-sizing:border-box
      }
      .trial-mono{font-family:Menlo,Consolas,monospace;font-size:12px}
      .trial-hr{border:0;height:1px;background:#e2e8f0;margin:10px 0}
      .trial-badge{display:inline-block;padding:.15em .6em;border-radius:999px;background:#0ea5e9;color:#fff;font-size:11px;font-weight:700}
      .btn-copy{margin-left:6px;font-size:11px;line-height:1;border:1px solid #cbd5e1;border-radius:6px;padding:4px 7px;background:#fff;cursor:pointer}
      @media (max-width:1024px){ .trial-grid{grid-template-columns:1fr} }
    </style>

    <div class="trial-grid">
      <div class="trial-field">
        <label><?php _e('Order ID','blankslate'); ?></label>
        <input type="text" class="regular-text trial-mono" name="trial[_order_id]" value="<?php echo esc_attr($m['_order_id']); ?>" readonly />
      </div>
      <div class="trial-field">
        <label><?php _e('Status','blankslate'); ?></label>
        <select name="trial[_status]">
          <?php foreach (['Trial','Delivered','Activated','Expired','Cancelled'] as $st) {
            printf('<option value="%1$s"%2$s>%1$s</option>', esc_attr($st), selected($m['_status'], $st, false));
          } ?>
        </select>
      </div>

      <div class="trial-field">
        <label><?php _e('Name','blankslate'); ?></label>
        <input type="text" class="regular-text" name="trial[_name]" value="<?php echo esc_attr($m['_name']); ?>" />
      </div>
      <div class="trial-field">
        <label><?php _e('Email','blankslate'); ?></label>
        <input type="text" class="regular-text" name="trial[_email]" value="<?php echo esc_attr($m['_email']); ?>" />
      </div>

      <div class="trial-field">
        <label><?php _e('WhatsApp','blankslate'); ?></label>
        <input type="text" class="regular-text" name="trial[_whatsapp]" value="<?php echo esc_attr($m['_whatsapp']); ?>" />
      </div>
      <div class="trial-field">
        <label><?php _e('Device','blankslate'); ?></label>
        <select name="trial[_device]">
          <?php foreach (['m3u'=>'M3U','mag'=>'MAG Box','xtream'=>'Xtream Codes'] as $val => $lab) {
            printf('<option value="%s"%s>%s</option>', esc_attr($val), selected($m['_device'], $val, false), esc_html($lab));
          } ?>
        </select>
      </div>

      <div class="trial-field wide">
        <label><?php _e('Notes','blankslate'); ?></label>
        <textarea name="trial[_notes]" rows="4"><?php echo esc_textarea($m['_notes']); ?></textarea>
      </div>

      <div class="trial-field">
        <label><?php _e('Locale','blankslate'); ?></label>
        <input type="text" class="regular-text" name="trial[_locale]" value="<?php echo esc_attr($m['_locale']); ?>" />
      </div>
      <div class="trial-field">
        <label><?php _e('IP Address','blankslate'); ?></label>
        <input type="text" class="regular-text trial-mono" name="trial[_ip]" value="<?php echo esc_attr($m['_ip']); ?>" />
      </div>

      <div class="trial-field wide">
        <label><?php _e('User Agent','blankslate'); ?></label>
        <input type="text" class="large-text trial-mono" name="trial[_ua]" value="<?php echo esc_attr($m['_ua']); ?>" />
      </div>

      <div class="trial-field wide">
        <hr class="trial-hr" />
        <span class="trial-badge"><?php esc_html_e('Credentials (M3U only)','blankslate'); ?></span>
      </div>

      <!-- M3U URL (single editable field) -->
      <div class="trial-field wide">
        <label>
          <?php _e('M3U URL','blankslate'); ?>
          <button type="button" class="btn-copy" data-copy="#m3u_url"><?php _e('Copy','blankslate'); ?></button>
        </label>
        <input id="m3u_url" type="text" class="regular-text trial-mono" name="trial[_m3u_url]" value="<?php echo esc_attr($m['_m3u_url']); ?>" />
      </div>

      <!-- Derived (read-only) -->
      <div class="trial-field">
        <label><?php _e('Xtream Host (derived)','blankslate'); ?></label>
        <input type="text" class="regular-text trial-mono" value="<?php echo esc_attr($m['_xt_host']); ?>" readonly />
      </div>
      <div class="trial-field">
        <label><?php _e('Xtream Username (derived)','blankslate'); ?></label>
        <input type="text" class="regular-text trial-mono" value="<?php echo esc_attr($m['_xt_user']); ?>" readonly />
      </div>
      <div class="trial-field">
        <label><?php _e('Xtream Password (derived)','blankslate'); ?></label>
        <input type="text" class="regular-text trial-mono" value="<?php echo esc_attr($m['_xt_pass']); ?>" readonly />
      </div>

      <div class="trial-field wide">
        <hr class="trial-hr" />
        <label>
          <input type="checkbox" name="trial_send_ready" value="1" />
          <?php esc_html_e('Send “Trial Ready” email on update','blankslate'); ?>
        </label>
        <?php if(!empty($m['_trial_ready_sent_at'])): ?>
          <span class="trial-badge" style="background:#10b981;margin-left:8px">
            <?php echo esc_html__('Sent','blankslate') . ': ' . esc_html($m['_trial_ready_sent_at']); ?>
          </span>
        <?php endif; ?>
      </div>
    </div>

    <script>
      (function(){
        document.querySelectorAll('.btn-copy').forEach(function(btn){
          btn.addEventListener('click', function(){
            var sel = btn.getAttribute('data-copy');
            var inp = document.querySelector(sel);
            if (!inp) return;
            inp.select(); inp.setSelectionRange(0,99999);
            try { document.execCommand('copy'); btn.textContent = 'Copied'; setTimeout(function(){ btn.textContent='Copy'; }, 1200); } catch(e){}
          });
        });
      })();
    </script>
    <?php
  }

  /** Parse M3U URL → [host_base, username, password]; tolerant of odd characters */
  private static function parse_m3u_parts(string $url): array {
    $url = trim((string)$url);
    if ($url === '') return ['', '', ''];

    // Extract username/password from query even with extra params/encodings
    $user = '';
    $pass = '';
    if (preg_match('~[?&]username=([^&]+)~i', $url, $m)) $user = rawurldecode($m[1]);
    if (preg_match('~[?&]password=([^&]+)~i', $url, $m)) $pass = rawurldecode($m[1]);

    // Build base host (scheme://host[:port]); use parse_url to avoid WP kses oddities
    $base = '';
    $p = @parse_url($url);
    if (is_array($p) && !empty($p['scheme']) && !empty($p['host'])) {
      $base = $p['scheme'].'://'.$p['host'].(isset($p['port']) ? ':' . (int)$p['port'] : '');
    }

    return [$base, $user, $pass];
  }

  public static function save_metabox(int $post_id): void {
    // Prevent our own wp_update_post() below from re-entering this method
    if (self::$updating_title) return;

    if (!isset($_POST['_trial_nonce']) || !wp_verify_nonce($_POST['_trial_nonce'], 'trial_request_save')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) return;
    if (!current_user_can('edit_post', $post_id)) return;

    $already_sent = (string) get_post_meta($post_id, '_trial_ready_sent_at', true) !== '';
    $in = isset($_POST['trial']) && is_array($_POST['trial']) ? $_POST['trial'] : [];
    $clean = [];

    $clean['_order_id'] = (int)($in['_order_id'] ?? get_post_meta($post_id, '_order_id', true));
    $clean['_name']     = sanitize_text_field($in['_name'] ?? '');
    $clean['_email']    = sanitize_email($in['_email'] ?? '');
    $clean['_whatsapp'] = preg_replace('/[^+\d]/', '', (string)($in['_whatsapp'] ?? ''));
    $clean['_device']   = in_array(($in['_device'] ?? ''), ['m3u','mag','xtream'], true) ? $in['_device'] : 'm3u';
    $clean['_notes']    = sanitize_textarea_field($in['_notes'] ?? '');
    $clean['_locale']   = sanitize_text_field($in['_locale'] ?? 'us');
    $clean['_ip']       = sanitize_text_field($in['_ip'] ?? '');
    $clean['_ua']       = sanitize_text_field($in['_ua'] ?? '');
    $clean['_status']   = sanitize_text_field($in['_status'] ?? 'Trial');

    // M3U — DO NOT sanitize before parsing (esc_url_raw can blank valid IPTV links)
    $clean['_m3u_url']  = trim((string)($in['_m3u_url'] ?? ''));

    // Derive Host/User/Pass from the raw input
    [$host, $user, $pass] = self::parse_m3u_parts($clean['_m3u_url']);
    $clean['_xt_host'] = $host;
    $clean['_xt_user'] = $user;
    $clean['_xt_pass'] = $pass;

    // Optionally store a cleaned copy for display (won’t affect parsing above)
    if ($clean['_m3u_url'] !== '') {
      $maybe_clean = esc_url_raw($clean['_m3u_url']);
      if ($maybe_clean) $clean['_m3u_url'] = $maybe_clean;
    }

    foreach ($clean as $k => $v) update_post_meta($post_id, $k, $v);

    // Keep admin title in sync WITHOUT re-triggering infinite save loop
    $title_email = $clean['_email'] ?: get_post_meta($post_id, '_email', true);
    $new_title = 'Trial #'.$clean['_order_id'].' — '.$title_email;
    if (get_post_field('post_title', $post_id) !== $new_title) {
      self::$updating_title = true;
      try {
        wp_update_post([
          'ID'         => $post_id,
          'post_title' => $new_title,
        ]);
      } finally {
        self::$updating_title = false;
      }
    }

    // Send conditions
    $send_requested = !empty($_POST['trial_send_ready']);
    $has_valid_m3u  = ($clean['_m3u_url'] !== '' && $clean['_xt_host'] !== '' && $clean['_xt_user'] !== '' && $clean['_xt_pass'] !== '');

    if ($send_requested && !$already_sent && $has_valid_m3u) {
      $payload = [
        'order_id' => (int)$clean['_order_id'],
        'name'     => (string)$clean['_name'],
        'email'    => (string)$clean['_email'],
        'whatsapp' => (string)$clean['_whatsapp'],
        'device'   => (string)$clean['_device'],
        'notes'    => (string)$clean['_notes'],
        'locale'   => (string)$clean['_locale'],
        'm3u_url'  => (string)$clean['_m3u_url'],
        'xt_host'  => (string)$clean['_xt_host'],
        'xt_user'  => (string)$clean['_xt_user'],
        'xt_pass'  => (string)$clean['_xt_pass'],
        'post_id'  => $post_id,
      ];

      try {
        $ok = class_exists('\WebTV\Trials\Trial_Mailer')
          ? \WebTV\Trials\Trial_Mailer::email_trial_ready($payload['order_id'], $payload)
          : false;
        if ($ok) {
          update_post_meta($post_id, '_trial_ready_sent_at', current_time('mysql'));
          update_post_meta($post_id, '_status', 'Delivered');
          do_action('webtv_trial_ready_sent', $post_id, $payload);
        }
      } catch (\Throwable $e) {
        if (function_exists('webtv_trials_log')) {
          webtv_trials_log('trial_ready send failed: '.$e->getMessage());
        } else {
          error_log('[Trial Ready] send failed: '.$e->getMessage());
        }
      }
    }
  }

  /* =========================================================================================
   * Columns
   * =======================================================================================*/

  public static function columns(array $cols): array {
    return [
      'cb'        => $cols['cb'],
      'order'     => __('ID','#'),
      'name'      => __('Name','blankslate'),
      'email'     => __('Email','blankslate'),
      'wa'        => __('WhatsApp','blankslate'),
      'device'    => __('Device','blankslate'),
      'locale'    => __('Locale','blankslate'),
      'status'    => __('Status','blankslate'),
      'sent'      => __('Sent','blankslate'),
      'date'      => __('Date','blankslate'),
    ];
  }

  public static function column_content(string $col, int $post_id): void {
    switch ($col) {
      case 'order':  echo esc_html( get_post_meta($post_id, '_order_id', true) ); break;
      case 'name':   echo esc_html( get_post_meta($post_id, '_name', true) ); break;
      case 'email':
        $email = get_post_meta($post_id, '_email', true);
        if ($email) echo '<a href="mailto:'.esc_attr($email).'">'.esc_html($email).'</a>';
        break;
      case 'wa':
        $wa = get_post_meta($post_id, '_whatsapp', true);
        echo $wa ? '<code>'.esc_html($wa).'</code>' : '—';
        break;
      case 'device': echo esc_html( strtoupper(get_post_meta($post_id, '_device', true) ?: '—') ); break;
      case 'locale': echo esc_html( strtoupper(get_post_meta($post_id, '_locale', true) ?: 'US') ); break;
      case 'status':
        $st = get_post_meta($post_id, '_status', true) ?: 'Trial';
        $colors = ['Trial'=>'#6b7280','Delivered'=>'#2563eb','Activated'=>'#16a34a','Expired'=>'#b45309','Cancelled'=>'#dc2626'];
        $c = $colors[$st] ?? '#6b7280';
        echo '<span style="display:inline-block;padding:.2em .55em;border-radius:999px;background:'.$c.';color:#fff;font-size:11px;font-weight:700;">'.esc_html($st).'</span>';
        break;
      case 'sent':
        $when = get_post_meta($post_id, '_trial_ready_sent_at', true);
        echo $when ? '<span class="dashicons dashicons-yes" style="color:#16a34a"></span> <small>'.esc_html($when).'</small>' : '—';
        break;
    }
  }

  public static function row_actions(array $actions, \WP_Post $post): array {
    if ($post->post_type === 'trial_request') {
      $url = wp_nonce_url( admin_url('admin-post.php?action=webtv_export_trials&single='.$post->ID), 'webtv_export_trials' );
      $actions['export_csv'] = '<a href="'.$url.'">'.esc_html__('Export CSV','blankslate').'</a>';
    }
    return $actions;
  }

  /* =========================================================================================
   * CSV Export
   * =======================================================================================*/

  public static function add_export_page(): void {
    add_management_page(
      __('Export Trials','blankslate'),
      __('Export Trials','blankslate'),
      'manage_options',
      'webtv-export-trials',
      [__CLASS__, 'render_export_page']
    );
  }

  public static function render_export_page(): void {
    $url = wp_nonce_url( admin_url('admin-post.php?action=webtv_export_trials'), 'webtv_export_trials' );
    ?>
    <div class="wrap">
      <h1><?php esc_html_e('Export Trial Requests','blankslate'); ?></h1>
      <p><?php esc_html_e('Download a CSV containing all trial requests (current site).','blankslate'); ?></p>
      <a href="<?php echo esc_url($url); ?>" class="button button-primary"><?php esc_html_e('Download CSV','blankslate'); ?></a>
    </div>
    <?php
  }

  public static function handle_export_csv(): void {
    if (!current_user_can('manage_options')) wp_die('Not allowed');
    check_admin_referer('webtv_export_trials');

    $args = [
      'post_type'      => 'trial_request',
      'post_status'    => 'any',
      'posts_per_page' => -1,
      'orderby'        => 'date',
      'order'          => 'DESC',
      'fields'         => 'ids',
    ];
    if (!empty($_GET['single'])) $args['post__in'] = [ (int) $_GET['single'] ];
    $ids = get_posts($args);

    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    $fname = 'trial-requests-' . date('Ymd-His') . ( isset($_GET['single']) ? '-one' : '' ) . '.csv';
    header('Content-Disposition: attachment; filename="'.$fname.'"');

    $out = fopen('php://output', 'w');

    fputcsv($out, [
      'Post ID','Post Date','Order ID','Name','Email','WhatsApp','Device','Notes',
      'Locale','IP','User Agent','Status',
      'M3U URL','Xtream Host','Xtream User','Xtream Pass','Trial Ready Sent At'
    ]);

    foreach ($ids as $post_id) {
      $meta = [];
      foreach (self::$fields as $k) $meta[$k] = get_post_meta($post_id, $k, true);
      fputcsv($out, [
        $post_id,
        get_post_field('post_date', $post_id),
        $meta['_order_id'] ?? '',
        $meta['_name'] ?? '',
        $meta['_email'] ?? '',
        $meta['_whatsapp'] ?? '',
        $meta['_device'] ?? '',
        $meta['_notes'] ?? '',
        $meta['_locale'] ?? '',
        $meta['_ip'] ?? '',
        $meta['_ua'] ?? '',
        $meta['_status'] ?? 'Trial',
        $meta['_m3u_url'] ?? '',
        $meta['_xt_host'] ?? '',
        $meta['_xt_user'] ?? '',
        $meta['_xt_pass'] ?? '',
        $meta['_trial_ready_sent_at'] ?? '',
      ]);
    }

    fclose($out);
    exit;
  }
}
