<?php
/**
 * Template Name: Generate WA Message (Trial / Subscription)
 * Description: Paste M3U + choose country + Trial/Subscription + (if subscription) duration.
 *              Produces WhatsApp-ready TEXT using translation keys per-country.
 */

if (!defined('ABSPATH')) exit;

/* ---------- Multisite helpers ---------- */
$network_home = function_exists('get_main_site_id')
  ? get_home_url(get_main_site_id(), '/')
  : network_home_url('/');

$network_path = rtrim(parse_url($network_home, PHP_URL_PATH) ?: '/', '/');

$slug_from_url = function (string $url) use ($network_path) : string {
  $path = rtrim(parse_url($url, PHP_URL_PATH) ?: '/', '/');
  $rel  = preg_replace('#^' . preg_quote($network_path, '#') . '#', '', $path);
  $seg  = trim($rel, '/');
  return ($seg === '') ? 'us' : $seg;
};

/** theme_mod with root fallback (like Trial_Mailer::gmod) */
function webtv_gmod_root(string $key, $default='') {
  $val = get_theme_mod($key, null);
  if ($val !== null && $val !== '' && $val !== []) return $val;
  if (function_exists('switch_to_blog')) {
    $cur = get_current_blog_id();
    $main = function_exists('get_main_site_id') ? (int) get_main_site_id() : 1;
    if ($cur !== $main) {
      switch_to_blog($main);
      $root = get_theme_mod($key, null);
      restore_current_blog();
      if ($root !== null && $root !== '' && $root !== []) return $root;
    }
  }
  return $default;
}

/** Current site translations (whatever your loader returns) */
function webtv_tx_all(): array {
  if (function_exists('webtv_get_translations')) {
    $t = webtv_get_translations();
    return is_array($t) ? $t : [];
  }
  return [];
}

/** Build a language pack from a given blog ID */
function webtv_build_pack_for_blog(int $blog_id, string $home_url): array {
  $cur = get_current_blog_id();
  if ($blog_id !== $cur) switch_to_blog($blog_id);
  $t = webtv_tx_all();
  if ($blog_id !== $cur) restore_current_blog();

  $tx = function(array $arr, string $k, string $fb=''){ return (isset($arr[$k]) && $arr[$k] !== '') ? (string)$arr[$k] : $fb; };

  return [
    'home'              => trailingslashit($home_url),
    // Trial texts
    'trial_heading'     => $tx($t,'trial_ready_heading','Your trial is ready'),
    'trial_intro'       => $tx($t,'trial_ready_intro','These are the credentials for your IP-TV trial request. Below are your trial login details.'),
    'trial_expires'     => $tx($t,'trial_ready_expires','This trial will expire in 12 hours from now.'),
    'trial_after_m3u'   => $tx($t,'trial_ready_after_m3u','When your trial expires, feel free to order your subscription here:'),
    'pricing_anchor'    => ltrim($tx($t,'pricing_anchor','#pricing'), '/'),

    // Subscription texts
    'sub_heading'       => $tx($t,'subscription_ready_heading','Your subscription is ready'),
    'sub_intro'         => $tx($t,'subscription_ready_intro','These are the credentials for your IP-TV subscription. Below are your login details.'),
    'subscription_after_m3u' => $tx($t,'subscription_after_m3u','When your subscription is close to end, feel free to renew here:'),

    'duration_label'    => $tx($t,'subscription_duration_label','Duration'),
    'd_3m_1'            => $tx($t,'subscription_3m_1','3 Months'),
    'd_6m_1'            => $tx($t,'subscription_6m_1','6 Months'),
    'd_12m_1'           => $tx($t,'subscription_12m_1','12 Months'),
    'd_12m_2'           => $tx($t,'subscription_12m_2','12 Months ×2 Devices'),

    // Shared labels
    'lbl_xtream'        => $tx($t,'trial_ready_xtream_title','Xtream Codes'),
    'lbl_playlist'      => $tx($t,'trial_ready_playlist_name_label','Playlist Name'),
    'lbl_user'          => $tx($t,'trial_ready_username_label','Username'),
    'lbl_pass'          => $tx($t,'trial_ready_password_label','Password'),
    'lbl_host'          => $tx($t,'trial_ready_host_label','Host'),
    'lbl_m3u'           => $tx($t,'trial_ready_m3u_title','M3U Link'),
    'hint_one'          => $tx($t,'trial_ready_alt_host_hint','If you face an authentication error, change the Host URL to this one :'),
    'hint_many'         => $tx($t,'trial_ready_alt_host_hint_many','If you face an authentication error, change the Host URL to one of those :'),
  ];
}

/* ---------- Sites list ---------- */
$sites = get_sites(['archived'=>0,'deleted'=>0,'spam'=>0,'mature'=>0,'number'=>0]);
$locales = []; // slug => [id,url,name]
foreach ($sites as $s) {
  $url   = get_site_url($s->blog_id, '/');
  $slug  = $slug_from_url($url);
  $blog  = get_blog_details($s->blog_id);
  $locales[$slug] = ['id'=>(int)$s->blog_id, 'url'=>$url, 'name'=>$blog ? $blog->blogname : strtoupper($slug)];
}
if (!isset($locales['us'])) {
  $locales['us'] = [
    'id'   => function_exists('get_main_site_id') ? (int)get_main_site_id() : 1,
    'url'  => $network_home,
    'name' => get_bloginfo('name'),
  ];
}
$order = ['us','uk','ca','fr','de','it','es','nl','se','no'];
uksort($locales, function($a,$b) use ($order){
  $ia = array_search($a,$order,true); if ($ia===false) $ia = PHP_INT_MAX;
  $ib = array_search($b,$order,true); if ($ib===false) $ib = PHP_INT_MAX;
  return $ia <=> $ib;
});

$current_slug = (function() use ($network_path){
  $p = rtrim(parse_url(home_url('/'), PHP_URL_PATH) ?: '/', '/');
  $rel = preg_replace('#^' . preg_quote($network_path, '#') . '#', '', $p);
  $seg = trim($rel, '/');
  return ($seg === '') ? 'us' : $seg;
})();

/* ---------- Alt hosts (Customizer) ---------- */
$ALT1 = (string) webtv_gmod_root('trial_alt_xtream_host_1',''); // reuse trial keys
$ALT2 = (string) webtv_gmod_root('trial_alt_xtream_host_2','');

/* ======================================================================
 * Inline endpoint: fetch a pack for a given slug (avoids translation cache issues)
 * Call: ?wa_tx=es  (returns JSON)
 * ==================================================================== */
if (isset($_GET['wa_tx'])) {
  $slug = strtolower(preg_replace('~[^a-z0-9\-]~','', $_GET['wa_tx']));
  if (!isset($locales[$slug])) {
    wp_send_json(['ok'=>false,'error'=>'unknown slug'], 404);
  }
  $meta = $locales[$slug];
  $pack = webtv_build_pack_for_blog($meta['id'], $meta['url']);

  // prevent caches
  nocache_headers();
  header('Content-Type: application/json; charset=utf-8');
  echo wp_json_encode(['ok'=>true,'pack'=>$pack], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

get_header();
?>
<main id="content" class="relative pt-20 md:pt-24 text-white isolate overflow-hidden">
  <!-- background (match page.php) -->
  <div class="absolute inset-0 -z-10 pointer-events-none overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-b from-[#0b0e15] via-[#0d111a] to-[#0a0d14]"></div>
    <div class="absolute top-0 left-0 right-0 h-px"
         style="background:linear-gradient(90deg,rgba(124,58,237,0) 0%,rgba(124,58,237,.45) 35%,rgba(56,189,248,.45) 65%,rgba(56,189,248,0) 100%);"></div>
    <div class="absolute -top-20 -left-16 w-[560px] h-[560px] rounded-full blur-3xl opacity-25"
         style="background:radial-gradient(closest-side, rgba(124,58,237,.5), rgba(124,58,237,0));"></div>
    <div class="absolute bottom-[-140px] right-[-120px] w-[640px] h-[640px] rounded-full blur-3xl opacity-25"
         style="background:radial-gradient(closest-side, rgba(99,102,241,.45), rgba(99,102,241,0));"></div>
    <div class="absolute inset-x-0 top-0 h-24 pointer-events-none"
         style="background:linear-gradient(to bottom, rgba(11,14,21,0.9), rgba(11,14,21,0));"></div>
    <div class="absolute inset-x-0 bottom-0 h-28 pointer-events-none"
         style="background:linear-gradient(to top, rgba(10,13,20,0.95), rgba(10,13,20,0));"></div>
  </div>

  <section class="max-w-3xl mx-auto px-4">
    <header class="text-center">
      <h1 class="text-2xl md:text-4xl font-extrabold tracking-tight leading-[1.15]">Generate WhatsApp Message</h1>
      <p class="text-white/80 mt-2">Country-aware translations. Trial or Subscription. Clean copy format.</p>
    </header>

    <div class="mt-6 rounded-2xl bg-white/[0.04] border border-white/10 p-5 md:p-6 shadow-[0_20px_60px_rgba(0,0,0,.35)]">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
          <label class="block text-sm font-semibold mb-2">Country / Site</label>
          <select id="i_country" class="o1-input">
            <?php foreach ($locales as $slug => $meta): ?>
              <option value="<?php echo esc_attr($slug); ?>" <?php selected($slug, $current_slug); ?>>
                <?php echo esc_html(strtoupper($slug).' — '.$meta['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="md:col-span-2">
          <label class="block text-sm font-semibold mb-2">Type</label>
          <div class="flex gap-3">
            <label class="inline-flex items-center gap-2">
              <input type="radio" name="i_type" value="trial" class="o1-radio" checked>
              <span>Trial</span>
            </label>
            <label class="inline-flex items-center gap-2">
              <input type="radio" name="i_type" value="sub" class="o1-radio">
              <span>Subscription</span>
            </label>
          </div>
        </div>

        <div class="md:col-span-2">
          <label class="block text-sm font-semibold mb-2">M3U Playlist URL</label>
          <input id="i_m3u" type="text" class="o1-input" placeholder="http://host.tld/get.php?username=...&password=...&type=m3u_plus&output=ts" autocomplete="off">
        </div>

        <div id="wrap_plan" class="md:col-span-2">
          <label class="block text-sm font-semibold mb-2">Subscription Duration</label>
          <select id="i_plan" class="o1-input">
            <option value="3m_1">3 Months</option>
            <option value="6m_1">6 Months</option>
            <option value="12m_1">12 Months</option>
            <option value="12m_2">12 Months ×2 Devices</option>
          </select>
        </div>
      </div>

      <div class="mt-5 flex flex-col sm:flex-row gap-3">
        <button id="btn_gen" class="btn-cta inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3 text-[15px] font-semibold text-white">
          <i class="fa-solid fa-wand-magic-sparkles text-[15px]"></i><span>Generate</span>
        </button>
        <button id="btn_copy" class="inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3 text-[15px] font-semibold text-white bg-white/[0.08] border border-white/10 hover:bg-white/[0.12]">
          <i class="fa-solid fa-copy text-[15px]"></i><span>Copy</span>
        </button>
      </div>

      <div class="mt-5">
        <label class="block text-sm font-semibold mb-2">Preview</label>
        <textarea id="o_msg" class="o1-textarea" rows="22" placeholder="Message will appear here…"></textarea>
      </div>
    </div>

    <div class="o1-bottom-spacer" aria-hidden="true"></div>
  </section>
</main>

<script>
(function(){
  const $ = s => document.querySelector(s);

  const ALT1  = <?php echo wp_json_encode($ALT1, JSON_UNESCAPED_SLASHES); ?>;
  const ALT2  = <?php echo wp_json_encode($ALT2, JSON_UNESCAPED_SLASHES); ?>;

  const locales = <?php echo wp_json_encode($locales, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE); ?>;
  let P = null; // current language pack

  const els = {
    country: $('#i_country'),
    typeRadios: Array.from(document.querySelectorAll('input[name="i_type"]')),
    m3u: $('#i_m3u'),
    planWrap: $('#wrap_plan'),
    plan: $('#i_plan'),
    gen: $('#btn_gen'),
    copy: $('#btn_copy'),
    out: $('#o_msg'),
  };

  function getType(){ const r = els.typeRadios.find(x => x.checked); return r ? r.value : 'trial'; }
  function togglePlan(){ els.planWrap.style.display = (getType() === 'sub') ? '' : 'none'; }
  els.typeRadios.forEach(r => r.addEventListener('change', togglePlan));
  togglePlan();

  async function loadPack(slug){
    const url = new URL(window.location.href);
    url.searchParams.set('wa_tx', slug);
    const res = await fetch(url.toString(), { credentials:'same-origin', cache: 'no-store' });
    if (!res.ok) throw new Error('Load failed');
    const data = await res.json();
    if (!data.ok) throw new Error('Invalid pack');
    P = data.pack;
  }

  function parseM3U(u){
    const res = { url: (u||'').trim(), host:'', username:'', password:'' };
    if (!res.url) return res;
    try{
      const url = new URL(res.url);
      res.host = url.hostname;
      const q = url.searchParams;
      res.username = q.get('username') || q.get('user') || '';
      res.password = q.get('password') || q.get('pass') || '';
    }catch(e){
      const m = res.url.match(/^https?:\/\/([^\/?#]+)/i);
      res.host = m ? m[1] : '';
      const u2 = res.url.match(/[?&](username|user)=([^&#]+)/i); res.username = u2 ? decodeURIComponent(u2[2]) : '';
      const p2 = res.url.match(/[?&](password|pass)=([^&#]+)/i); res.password = p2 ? decodeURIComponent(p2[2]) : '';
    }
    return res;
  }

  function buildPricingUrl(){
    const home = (P.home || '').replace(/\/+$/,'/') || '/';
    const anchor = P.pricing_anchor || '#pricing';
    if (anchor.startsWith('#')) return home + anchor;
    return home + anchor.replace(/^\/+/, '');
  }

  const sep = () => '------------------------------';
  const line = (label, value) => `${label} = ${value}`;

  function build(){
    if (!P){ return ''; }

    const type = getType(); // 'trial' | 'sub'
    const m3u  = parseM3U(els.m3u.value.trim());
    const user = m3u.username || '(username)';
    const pass = m3u.password || '(password)';
    const host = m3u.host     || '';
    const pricingUrl = buildPricingUrl();

    let out = '';

    if (type === 'trial'){
      out += `${P.trial_heading || 'Your trial is ready'}\n\n`;
      out += `${P.trial_intro   || 'These are the credentials for your IP-TV trial request. Below are your trial login details.'}\n`;
      out += `${P.trial_expires || 'This trial will expire in 12 hours from now.'}\n\n`;
    } else {
      out += `${P.sub_heading || 'Your subscription is ready'}\n\n`;
      out += `${P.sub_intro   || 'These are the credentials for your IP-TV subscription. Below are your login details.'}\n\n`;
    }

    out += sep() + '\n\n';

    out += `${P.lbl_xtream || 'Xtream Codes'}\n\n`;
    out += line(P.lbl_playlist || 'Playlist Name', 'Any Name') + "\n";
    out += line(P.lbl_user || 'Username', user) + "\n";
    out += line(P.lbl_pass || 'Password', pass) + "\n";
    if (host){
      const httpHost = host ? `http://${host}` : '';
      out += line(P.lbl_host || 'Host', httpHost) + "\n";
    }

    const alts = [ALT1, ALT2].filter(Boolean);
    if (alts.length === 1){
      out += "\n" + (P.hint_one || 'If you face an authentication error, change the Host URL to this one :') + " " + alts[0] + "\n";
    } else if (alts.length >= 2){
      out += "\n" + (P.hint_many || 'If you face an authentication error, change the Host URL to one of those :') + " " + alts[0] + " / " + alts[1] + "\n";
    }

    out += "\n" + sep() + "\n\n";

    out += `${P.lbl_m3u || 'M3U Link'}\n\n`;
    out += (m3u.url || '') + "\n\n";

    if (type === 'trial') {
      out += sep() + "\n\n";
      out += (P.trial_after_m3u || 'When your trial expires, feel free to order your subscription here:') + " " + pricingUrl + "\n";
    } else {
      const plans = {
        '3m_1': P.d_3m_1 || '3 Months',
        '6m_1': P.d_6m_1 || '6 Months',
        '12m_1': P.d_12m_1 || '12 Months',
        '12m_2': P.d_12m_2 || '12 Months ×2 Devices',
      };
      const planKey = els.plan.value || '12m_1';
      out += sep() + "\n\n";
      out += line(P.duration_label || 'Duration', plans[planKey]) + "\n\n";
      out += sep() + "\n\n";
      out += (P.subscription_after_m3u || 'When your subscription is close to end, feel free to renew here:') + " " + pricingUrl + "\n";
    }

    return out.trim() + '\n';
  }

  async function refreshPack(){
    const slug = els.country.value;
    try {
      await loadPack(slug);
    } catch(e){
      // Fallback to US if something went wrong
      await loadPack('us');
    }
  }

  // Load initial pack
  refreshPack();

  // Reload pack when country changes
  els.country.addEventListener('change', async () => {
    await refreshPack();
    // Optional: auto-regenerate preview if M3U already filled
    if (els.m3u.value.trim()) {
      els.out.value = build();
    }
  });

  document.getElementById('btn_gen').addEventListener('click', async () => {
    if (!P) await refreshPack();
    els.out.value = build();
    els.out.focus(); els.out.select();
  });

  document.getElementById('btn_copy').addEventListener('click', async () => {
    if (!els.out.value) {
      if (!P) await refreshPack();
      els.out.value = build();
    }
    try {
      await navigator.clipboard.writeText(els.out.value);
      const btn = document.getElementById('btn_copy');
      btn.innerHTML = '<i class="fa-solid fa-check"></i><span>Copied</span>';
      setTimeout(() => { btn.innerHTML = '<i class="fa-solid fa-copy"></i><span>Copy</span>'; }, 1200);
    } catch(e) {
      els.out.focus(); els.out.select();
      alert('Copied selection. If not, press Ctrl/Cmd+C.');
    }
  });
})();
</script>

<style>
.o1-input{
  width:100%; background:#0e1320; border:1px solid rgba(255,255,255,.10); color:#fff;
  border-radius:.75rem; padding:.65rem .8rem; outline:none; transition:.15s ease;
}
.o1-input:focus{ border-color:rgba(109,92,255,.6); box-shadow:0 0 0 3px rgba(109,92,255,.25); }
.o1-radio{ width:16px; height:16px; accent-color:#6d5cff; }
.o1-textarea{
  width:100%; background:#0e1320; border:1px solid rgba(255,255,255,.10); color:#fff;
  border-radius:1rem; padding:1rem 1.1rem; outline:none; min-height:380px;
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
  white-space:pre; line-height:1.6;
}
.btn-cta{
  background:linear-gradient(90deg,#6366f1,#7c3aed);
  box-shadow:0 10px 28px rgba(23,23,23,.35), inset 0 1px 0 rgba(255,255,255,.12);
  transition:transform .15s ease, box-shadow .2s ease;
}
.btn-cta:hover{ transform:translateY(-1px); }
.o1-bottom-spacer{ height:4rem }
@media (min-width:768px){ .o1-bottom-spacer{ height:6rem } }
</style>

<?php get_footer(); ?>
