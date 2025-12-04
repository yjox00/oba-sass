<?php
/**
 * 404 – Not Found (clean, centered, no extra bottom gap)
 * Uses webtv_get_translations() -> $tx() for i18n (title, subtitle, search UI).
 */
get_header();

/** i18n */
$t  = function_exists('webtv_get_translations') ? (array) webtv_get_translations() : [];
$tx = function(string $key, string $fallback = '') use ($t) {
  // return raw (escaped on output) so placeholders/emoji are preserved
  return isset($t[$key]) && $t[$key] !== '' ? (string) $t[$key] : $fallback;
};

$brand     = $tx('brand_name', get_bloginfo('name'));
$title     = $tx('404_title', 'Oops! Page not found.');
$subtitle  = $tx('404_subtitle', 'The page you’re looking for doesn’t exist or was moved.');
$search_ph = $tx('404_search_placeholder', 'Search…');
$search_sr = $tx('404_search_button', 'Search');
?>
<style>
  #nf-section{ --bg:#0b0d12; --panel:#121622; --panel2:#0e1220; --muted:#a2acc7; --text:#e9ecf6;
               --primary:#6d5cff; --primary2:#8b7bff; --border:#22283a; position:relative; background:var(--bg); }
  #nf-section .bg-orb-top,#nf-section .bg-orb-bottom{
    position:absolute; left:0; right:0; height:320px; filter:blur(40px); pointer-events:none;
    background: radial-gradient(50% 40% at 20% 0%, rgba(141,126,255,.20) 0%, rgba(141,126,255,0) 65%),
                radial-gradient(55% 50% at 80% 0%, rgba(109,92,255,.18) 0%, rgba(109,92,255,0) 65%);
  }
  #nf-section .bg-orb-top{ top:0; opacity:1 } #nf-section .bg-orb-bottom{ bottom:-120px; opacity:.35 }
  #nf-section .bg-grid:before{
    content:""; position:absolute; inset:0;
    background-image: linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
    background-size:28px 28px,28px 28px; mask-image:radial-gradient(80% 70% at 50% 50%, black 0%, transparent 80%);
    opacity:.35; pointer-events:none;
  }

  #nf-page .wrap{ max-width:880px; margin:0 auto; padding:90px 20px 18px; position:relative }
  .nf-card{
    background: linear-gradient(180deg, rgba(255,255,255,.02), rgba(255,255,255,.01));
    border:1px solid rgba(255,255,255,.06); border-radius:18px; padding:28px 24px;
    box-shadow:0 20px 60px rgba(0,0,0,.35), inset 0 1px 0 rgba(255,255,255,.04); text-align:center;
  }
  .nf-badge{ display:inline-flex; align-items:center; gap:8px; padding:6px 12px; border-radius:999px;
             font-weight:800; font-size:12px; letter-spacing:.02em; color:rgba(233,236,246,.85);
             background:var(--panel2); border:1px solid rgba(255,255,255,.08) }
  .nf-title{ color:var(--text); font-weight:800; font-size:32px; line-height:1.1; margin:12px 0 6px }
  .nf-sub{ color:var(--muted); margin:0 0 14px; font-size:15px }

  .nf-search{ max-width:760px; margin:10px auto 0 }
  .nf-search form{ display:flex; gap:10px; justify-content:center }
  .nf-search .search-field{
    flex:1; max-width:620px; background:var(--panel2); border:1px solid rgba(255,255,255,.08);
    color:var(--text); border-radius:14px; padding:14px 14px; outline:none; transition:.15s ease; font-size:14px
  }
  .nf-search .search-field:focus{ border-color:rgba(109,92,255,.6); box-shadow:0 0 0 3px rgba(109,92,255,.25) }
  .nf-search .search-submit{
    display:inline-flex; align-items:center; justify-content:center; gap:.5rem; border:none; cursor:pointer;
    border-radius:14px; padding:14px 16px; font-weight:800; color:#fff; font-size:15px;
    background: radial-gradient(120% 180% at 0% 0%, var(--primary2), var(--primary));
    box-shadow:0 10px 26px rgba(109,92,255,.35);
  }
  .sr-only{ position:absolute; left:-9999px }
  @media (max-width:640px){ .nf-title{font-size:28px} .nf-search .search-field{max-width:100%} }
</style>

<section id="nf-section">
  <div class="bg-orb-top"></div>
  <div class="bg-orb-bottom"></div>
  <div class="bg-grid"></div>

  <main id="nf-page">
    <div class="wrap">
      <div class="nf-card">
        <div class="nf-badge" aria-hidden="true">
          <span>404</span><span>•</span><span><?php echo esc_html($brand); ?></span>
        </div>
        <h1 class="nf-title"><?php echo esc_html($title); ?></h1>
        <p class="nf-sub"><?php echo esc_html($subtitle); ?></p>

        <div class="nf-search" role="search" aria-label="<?php echo esc_attr($search_sr); ?>">
          <form method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <input class="search-field" type="search" name="s"
                   placeholder="<?php echo esc_attr($search_ph); ?>" />
            <button class="search-submit" type="submit">
              <i class="fas fa-search" aria-hidden="true"></i>
              <span class="sr-only"><?php echo esc_html($search_sr); ?></span>
            </button>
          </form>
        </div>
      </div>
    </div>
  </main>
</section>

<?php get_footer(); ?>
