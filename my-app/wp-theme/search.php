<?php
/**
 * Search Results – pill-style list matching footer chips.
 * Also excludes the "Trial Requested" page/template from results.
 */
get_header();

/* ---- Exclude “trial requested” globally (extra guard) ---- */
add_action('pre_get_posts', function(\WP_Query $q){
  if (! $q->is_main_query() || ! $q->is_search() || is_admin()) return;
  $exclude = [];
  if ($p = get_page_by_path('trial-requested')) $exclude[] = (int)$p->ID;
  $tpl_ids = get_posts([
    'post_type'   => 'page',
    'fields'      => 'ids',
    'nopaging'    => true,
    'meta_key'    => '_wp_page_template',
    'meta_value'  => 'page-trial-requested.php',
    'post_status' => 'any',
  ]);
  if ($tpl_ids) $exclude = array_merge($exclude, $tpl_ids);
  if ($exclude) {
    $cur = (array) $q->get('post__not_in', []);
    $q->set('post__not_in', array_unique(array_merge($cur, array_map('intval', $exclude))));
  }
}, 0);

/* ---- Translations helper ---- */
$t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
$tx = function($k,$fb='') use ($t){ return (isset($t[$k]) && $t[$k] !== '') ? $t[$k] : $fb; };

$results_title = sprintf($tx('search_results_title','Search Results for: %s'), get_search_query());
$no_title = $tx('search_no_results_title','Nothing Found');
$no_msg   = $tx('search_no_results_msg','Sorry, nothing matched your search. Please try again.');
$search_ph= $tx('search_placeholder','Search…');
$search_sr= $tx('search_button','Search');
?>
<style>
  /* ====== Theme tokens ====== */
  #sr-section{ --bg:#0b0d12; --panel:#121622; --panel2:#0e1220; --muted:#a2acc7; --text:#e9ecf6;
               --primary:#6d5cff; --primary2:#8b7bff; --border:#22283a; position:relative; background:var(--bg); }
  #sr-section .bg-orb-top,#sr-section .bg-orb-bottom{
    position:absolute; left:0; right:0; height:300px; filter:blur(40px); pointer-events:none;
    background: radial-gradient(50% 40% at 20% 0%, rgba(141,126,255,.20) 0%, rgba(141,126,255,0) 65%),
                radial-gradient(55% 50% at 80% 0%, rgba(109,92,255,.18) 0%, rgba(109,92,255,0) 65%);
  }
  #sr-section .bg-orb-top{ top:0; opacity:1 } #sr-section .bg-orb-bottom{ bottom:-120px; opacity:.35 }
  #sr-section .bg-grid:before{
    content:""; position:absolute; inset:0;
    background-image: linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px);
    background-size:28px 28px,28px 28px; mask-image:radial-gradient(80% 70% at 50% 50%, black 0%, transparent 80%);
    opacity:.35; pointer-events:none;
  }

  /* Header + search bar */
  #sr-page .wrap{ max-width:1060px; margin:0 auto; padding:70px 20px 18px; position:relative }
  .sr-title{ color:var(--text); font-weight:800; font-size:30px; line-height:1.1; margin:0 0 14px }
  .sr-search{ max-width:900px; margin:6px auto 10px }
  .sr-search form{ display:flex; gap:10px; justify-content:center }
  .sr-search .search-field{
    flex:1; max-width:680px; background:var(--panel2); border:1px solid rgba(255,255,255,.08);
    color:var(--text); border-radius:14px; padding:14px 14px; outline:none; transition:.15s ease; font-size:14px
  }
  .sr-search .search-field:focus{ border-color:rgba(109,92,255,.6); box-shadow:0 0 0 3px rgba(109,92,255,.25) }
  .sr-search .search-submit{
    display:inline-flex; align-items:center; justify-content:center; gap:.5rem; border:none; cursor:pointer;
    border-radius:14px; padding:14px 16px; font-weight:800; color:#fff; font-size:15px;
    background: radial-gradient(120% 180% at 0% 0%, var(--primary2), var(--primary));
    box-shadow:0 10px 26px rgba(109,92,255,.35);
  }
  .sr-only{ position:absolute; left:-9999px }

  /* Results wrapper (no bottom gap before footer) */
  .sr-results{ max-width:1060px; margin:0 auto 0; padding:0 20px 24px }

  /* Pill item (matches footer chips) */
  .sr-pill{
    display:flex; align-items:center; justify-content:space-between; gap:14px;
    background:var(--panel2); color:var(--text); text-decoration:none;
    border:1px solid rgba(255,255,255,.08); border-radius:14px; padding:14px 16px;
    margin:10px 0; transition:transform .12s ease, box-shadow .15s ease, border-color .15s ease;
    box-shadow:0 10px 24px rgba(0,0,0,.25), inset 0 1px 0 rgba(255,255,255,.04);
  }
  .sr-pill:hover{ border-color:rgba(109,92,255,.6); box-shadow:0 12px 28px rgba(109,92,255,.18); transform:translateY(-1px) }
  .sr-pill .pill-left{ display:flex; align-items:center; gap:10px; min-width:0 }
  .sr-pill .pill-icon{
    width:34px; height:34px; border-radius:10px; display:grid; place-items:center;
    background:linear-gradient(135deg, rgba(255,255,255,.06), rgba(255,255,255,.02));
    border:1px solid rgba(255,255,255,.08); color:#cfd5ff; flex:0 0 auto;
  }
  .sr-pill .pill-title{ font-weight:800; font-size:15px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis }
  .sr-pill .pill-meta{ color:var(--muted); font-size:12px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; opacity:.85 }
  .sr-pill .pill-arrow{ color:#cfd5ff; opacity:.9 }
  .sr-group{ display:grid; grid-template-columns:1fr; gap:8px }
  @media(min-width:680px){ .sr-group{ grid-template-columns:1fr 1fr } }
  @media(min-width:1024px){ .sr-group{ grid-template-columns:1fr 1fr 1fr } }

  /* Empty state block */
  .sr-none{ max-width:880px; margin:8px auto 8px; border-radius:16px; padding:22px 20px; text-align:center;
            border:1px solid rgba(255,255,255,.08); background:linear-gradient(180deg, rgba(255,255,255,.02), rgba(255,255,255,.01)); }
  .sr-none h1{ margin:0 0 6px; font-size:24px; color:var(--text); font-weight:800 }
  .sr-none p{ opacity:.8; color:var(--muted); margin:0 0 10px }
  .sr-none .search-form{ display:flex; justify-content:center; gap:10px; margin-top:8px }
  .sr-none .search-field{
    flex:1; max-width:560px; background:var(--panel2); border:1px solid rgba(255,255,255,.08);
    color:var(--text); border-radius:14px; padding:12px 14px; outline:none; font-size:14px
  }
  .sr-none .search-submit{
    display:inline-flex; align-items:center; justify-content:center; gap:.5rem; border:none; cursor:pointer;
    border-radius:14px; padding:12px 16px; font-weight:800; color:#fff; font-size:15px;
    background: radial-gradient(120% 180% at 0% 0%, var(--primary2), var(--primary));
    box-shadow:0 10px 26px rgba(109,92,255,.35);
  }
</style>

<section id="sr-section">
  <div class="bg-orb-top"></div>
  <div class="bg-orb-bottom"></div>
  <div class="bg-grid"></div>

  <main id="sr-page">
    <div class="wrap">
      <h1 class="sr-title" itemprop="name"><?php echo esc_html($results_title); ?></h1>

      <div class="sr-search" role="search" aria-label="Site search">
        <form class="search-form" method="get" action="<?php echo esc_url(home_url('/')); ?>">
          <input class="search-field" type="search" name="s" value="<?php echo esc_attr(get_search_query()); ?>"
                 placeholder="<?php echo esc_attr($search_ph); ?>" />
          <button class="search-submit" type="submit">
            <i class="fas fa-search" aria-hidden="true"></i><span class="sr-only"><?php echo esc_html($search_sr); ?></span>
          </button>
        </form>
      </div>
    </div>

    <?php if ( have_posts() ) : ?>
      <div class="sr-results">
        <div class="sr-group">
          <?php
          while ( have_posts() ) : the_post();
            $id   = get_the_ID();
            $tpl  = get_page_template_slug($id);
            $slug = get_post_field('post_name', $id);
            if ($tpl === 'page-trial-requested.php' || $slug === 'trial-requested') continue; // guard

            $title = get_the_title();
            $perma = get_permalink();
            $meta  = get_post_type_object(get_post_type())?->labels?->singular_name ?? 'Page';
          ?>
            <a class="sr-pill" href="<?php echo esc_url($perma); ?>">
              <span class="pill-left">
                <span class="pill-icon"><i class="far fa-file-alt" aria-hidden="true"></i></span>
                <span>
                  <span class="pill-title"><?php echo esc_html($title ?: $perma); ?></span><br>
                  <span class="pill-meta"><?php echo esc_html($meta); ?></span>
                </span>
              </span>
              <span class="pill-arrow"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
            </a>
          <?php endwhile; ?>
        </div>
        <?php get_template_part('nav','below'); ?>
      </div>
    <?php else : ?>
      <article id="post-0" class="post no-results not-found sr-none">
        <header class="header">
          <h1 class="entry-title" itemprop="name"><?php echo esc_html($no_title); ?></h1>
        </header>
        <div class="entry-content" itemprop="mainContentOfPage">
          <p><?php echo esc_html($no_msg); ?></p>
          <form class="search-form" method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <input class="search-field" type="search" name="s" placeholder="<?php echo esc_attr($search_ph); ?>" />
            <button class="search-submit" type="submit">
              <i class="fas fa-search" aria-hidden="true"></i><span class="sr-only"><?php echo esc_html($search_sr); ?></span>
            </button>
          </form>
        </div>
      </article>
    <?php endif; ?>
  </main>
</section>

<?php get_footer(); ?>
