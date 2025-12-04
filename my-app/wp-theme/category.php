<?php
/**
 * Category Archive — Streaming Top
 * - 3-per-row grid
 * - 6 posts initially, "Load more" (+6) via REST
 * - Show Load More only if total posts >= 9
 * - Background matches homepage; no horizontal scroll
 * - Bottom spacing guaranteed under the button
 * - SEO: BreadcrumbList + per-card BlogPosting microdata
 */

get_header();

/* ---------- Translations ---------- */
if (!isset($tx) || !is_callable($tx)) {
  $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
  $tx = function($k,$d='') use ($t){ return esc_html($t[$k] ?? $d); };
}

/* ---------- Multisite / country (US = root) ---------- */
$flag_map = ['us'=>'us','uk'=>'gb','ca'=>'ca','fr'=>'fr','de'=>'de','it'=>'it','es'=>'es','se'=>'se','no'=>'no','nl'=>'nl'];
$network_home = function_exists('get_main_site_id') ? get_home_url(get_main_site_id(), '/') : network_home_url('/');
$network_path = rtrim(parse_url($network_home, PHP_URL_PATH) ?: '/', '/');
$slug_from_url = function (string $url) use ($network_path) : string {
  $path = rtrim(parse_url($url, PHP_URL_PATH) ?: '/', '/');
  $rel  = preg_replace('#^' . preg_quote($network_path, '#') . '#', '', $path);
  $seg  = trim($rel, '/'); return ($seg === '') ? 'us' : $seg;
};
$sites = get_sites(['public'=>1,'archived'=>0,'deleted'=>0]); $by_slug=[];
foreach ($sites as $site){ $u=get_site_url($site->blog_id,'/'); $s=$slug_from_url($u); $f=$flag_map[$s]??null; if(!$f)continue; $by_slug[$s]=['slug'=>$s,'flag'=>$f,'url'=>($s==='us')?$network_home:$u]; }
if(!isset($by_slug['us'])) $by_slug['us']=['slug'=>'us','flag'=>'us','url'=>$network_home];
$current_slug = $slug_from_url(home_url('/'));
$current_item = $by_slug[$current_slug] ?? $by_slug['us'];

/* ---------- Context ---------- */
$term         = get_queried_object();
$cat_id       = isset($term->term_id) ? (int)$term->term_id : 0;
$cat_name     = isset($term->name) ? $term->name : '';

/* ---------- First 6 posts (server-rendered) ---------- */
$initial = new WP_Query([
  'post_type'           => 'post',
  'posts_per_page'      => 6,
  'paged'               => 1,
  'cat'                 => $cat_id,
  'ignore_sticky_posts' => true,
]);
$total_posts     = (int) $initial->found_posts;
$show_load_more  = $total_posts >= 9; // only show when 9 or more total
?>
<main id="content" class="relative pt-20 md:pt-24 pb-20 md:pb-28 text-white isolate overflow-hidden">
  <!-- Background like homepage components (clipped to avoid horizontal scroll) -->
  <div class="absolute inset-0 -z-10 overflow-hidden pointer-events-none">
    <div class="absolute inset-0 bg-gradient-to-b from-[#0c0e15] via-[#0e111a] to-[#0b0d14]"></div>
    <div class="absolute top-0 left-0 right-0 h-px"
         style="background: linear-gradient(90deg, rgba(124,58,237,0) 0%, rgba(124,58,237,.45) 35%, rgba(56,189,248,.45) 65%, rgba(56,189,248,0) 100%);"></div>
    <!-- aurora blobs (kept inside with overflow-hidden) -->
    <div class="absolute -top-16 -left-10 w-[520px] h-[520px] rounded-full blur-3xl opacity-25"
         style="background: radial-gradient(closest-side, rgba(124,58,237,.55), rgba(124,58,237,0));"></div>
    <div class="absolute -bottom-20 -right-10 w-[560px] h-[560px] rounded-full blur-3xl opacity-25"
         style="background: radial-gradient(closest-side, rgba(99,102,241,.45), rgba(99,102,241,0));"></div>
  </div>

  <!-- JSON-LD: Breadcrumb for archive (updated) -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "@id": <?php echo wp_json_encode( trailingslashit(get_category_link($cat_id)) . '#breadcrumb' ); ?>,
    "itemListElement": [
      {
        "@type":"ListItem",
        "position":1,
        "name":<?php echo wp_json_encode(get_bloginfo('name')); ?>,
        "item":<?php echo wp_json_encode(home_url('/')); ?>
      },
      {
        "@type":"ListItem",
        "position":2,
        "name":<?php echo wp_json_encode($cat_name); ?>,
        "item":<?php echo wp_json_encode(get_category_link($cat_id)); ?>
      }
    ]
  }
  </script>

  <!-- Optional JSON-LD: describe this archive page as a CollectionPage -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "CollectionPage",
    "@id": <?php echo wp_json_encode( trailingslashit(get_category_link($cat_id)) . '#collection' ); ?>,
    "name": <?php echo wp_json_encode( single_term_title('', false) ); ?>,
    "isPartOf": {
      "@type": "WebSite",
      "@id": <?php echo wp_json_encode( home_url('/#website') ); ?>,
      "name": <?php echo wp_json_encode( get_bloginfo('name') ); ?>
    },
    "inLanguage": <?php echo wp_json_encode( determine_locale() ); ?>
  }
  </script>

  <header class="max-w-6xl mx-auto px-4 mb-6 md:mb-8">
    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight"><?php single_term_title(); ?></h1>
    <?php if ($desc = get_the_archive_description()): ?>
      <p class="text-white/75 mt-2 max-w-3xl"><?php echo wp_kses_post($desc); ?></p>
    <?php endif; ?>
  </header>

  <?php if ($initial->have_posts()): ?>
    <!-- Added pb-14/md:pb-20 to guarantee bottom spacing -->
    <section class="max-w-6xl mx-auto px-4 pb-14 md:pb-20">
      <ul id="cat-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 md:gap-6">
        <?php while ($initial->have_posts()): $initial->the_post(); ?>
          <?php
            $thumb_id   = get_post_thumbnail_id();
            $thumb_src  = $thumb_id ? wp_get_attachment_image_src($thumb_id, 'medium_large') : null;
            $thumb_url  = $thumb_src ? $thumb_src[0] : '';
            $date_iso   = get_the_date('c');
          ?>
          <li class="post-card" itemscope itemtype="https://schema.org/BlogPosting">
            <meta itemprop="mainEntityOfPage" content="<?php the_permalink(); ?>">
            <a href="<?php the_permalink(); ?>" class="block rounded-2xl overflow-hidden border border-white/10 bg-white/[0.035] hover:bg-white/[0.06] hover:border-white/20 transition" itemprop="url">
              <?php if ($thumb_url): ?>
                <div class="aspect-[16/9] overflow-hidden">
                  <img src="<?php echo esc_url($thumb_url); ?>" alt="<?php echo esc_attr(get_the_title()); ?>" class="w-full h-full object-cover" loading="lazy" itemprop="image">
                </div>
              <?php endif; ?>
              <div class="p-4">
                <h2 class="text-[17px] font-semibold leading-snug line-clamp-2" itemprop="headline"><?php the_title(); ?></h2>
                <p class="text-white/70 text-sm mt-2 line-clamp-3" itemprop="description"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
                <div class="mt-3 flex items-center justify-between text-white/60 text-xs">
                  <time datetime="<?php echo esc_attr($date_iso); ?>" itemprop="datePublished"><?php echo esc_html(get_the_date()); ?></time>
                  <meta itemprop="dateModified" content="<?php echo esc_attr(get_the_modified_date('c')); ?>">
                  <span class="inline-flex items-center gap-1"><?php echo $tx('read_more','Read more'); ?> <i class="fa-solid fa-arrow-right text-[11px]"></i></span>
                </div>
              </div>
            </a>
          </li>
        <?php endwhile; wp_reset_postdata(); ?>
      </ul>

      <?php if ($show_load_more): ?>
      <div class="text-center mt-6 md:mt-8">
        <button id="load-more"
          class="inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-[14px] font-semibold text-white btn-cta"
          data-page="2"
          data-cat="<?php echo esc_attr($cat_id); ?>">
          <i class="fa-solid fa-rotate-right text-[14px]" aria-hidden="true"></i>
          <span class="btn-label"><?php echo $tx('load_more','Load more'); ?></span>
        </button>
      </div>
      <?php endif; ?>
    </section>

    <!-- final safety spacer so the button never kisses the footer -->
    <div class="h-8 md:h-12"></div>

  <?php else: ?>
    <p class="max-w-6xl mx-auto px-4 text-white/70"><?php echo $tx('no_posts','No posts found.'); ?></p>
  <?php endif; ?>
</main>

<?php get_footer(); ?>

<style>
/* cards */
.post-card{transition:transform .18s ease}
.post-card:hover{transform:translateY(-2px)}

/* updated: include standard `line-clamp` for lint compatibility */
.line-clamp-2{
  line-clamp: 2;                 /* standard */
  -webkit-line-clamp: 2;         /* legacy/webkit */
  -webkit-box-orient: vertical;
  display: -webkit-box;
  overflow: hidden;
}
.line-clamp-3{
  line-clamp: 3;                 /* standard */
  -webkit-line-clamp: 3;         /* legacy/webkit */
  -webkit-box-orient: vertical;
  display: -webkit-box;
  overflow: hidden;
}

/* load more state */
#load-more[disabled]{opacity:.65; cursor:not-allowed}
/* prevent any accidental horizontal scroll */
html,body{overflow-x:hidden}
</style>

<script>
(function(){
  const btn  = document.getElementById('load-more');
  const grid = document.getElementById('cat-grid');
  if(!btn || !grid) return;

  const labelEl   = btn.querySelector('.btn-label');
  const LABEL_LOAD= <?php echo wp_json_encode( $tx('loading','Loading…') ); ?>;
  const LABEL_MORE= <?php echo wp_json_encode( $tx('load_more','Load more') ); ?>;

  function escHtml(str){ return (str||'').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[s])); }

  function cardHTML(p){
    let imgHTML = '';
    if (p._embedded && p._embedded['wp:featuredmedia'] && p._embedded['wp:featuredmedia'][0]) {
      const m = p._embedded['wp:featuredmedia'][0];
      const sizes = (m.media_details && m.media_details.sizes) || {};
      const src = (sizes.medium_large && sizes.medium_large.source_url) ||
                  (sizes.large && sizes.large.source_url) ||
                  m.source_url || '';
      if (src) imgHTML = `<div class="aspect-[16/9] overflow-hidden"><img src="${escHtml(src)}" alt="" class="w-full h-full object-cover" loading="lazy" itemprop="image"></div>`;
    }
    const dateIso   = p.date_gmt ? new Date(p.date_gmt + 'Z').toISOString() : p.date;
    const dateHuman = new Date(p.date).toLocaleDateString(undefined, {year:'numeric', month:'short', day:'numeric'});
    const title     = p.title?.rendered || '';
    const excerpt   = p.excerpt?.rendered ? p.excerpt.rendered.replace(/<[^>]+>/g,'').trim() : '';

    return `
      <li class="post-card" itemscope itemtype="https://schema.org/BlogPosting">
        <meta itemprop="mainEntityOfPage" content="${escHtml(p.link)}">
        <a href="${escHtml(p.link)}" class="block rounded-2xl overflow-hidden border border-white/10 bg-white/[0.035] hover:bg-white/[0.06] hover:border-white/20 transition" itemprop="url">
          ${imgHTML}
          <div class="p-4">
            <h2 class="text-[17px] font-semibold leading-snug line-clamp-2" itemprop="headline">${title}</h2>
            <p class="text-white/70 text-sm mt-2 line-clamp-3" itemprop="description">${escHtml(excerpt)}</p>
            <div class="mt-3 flex items-center justify-between text-white/60 text-xs">
              <time datetime="${escHtml(dateIso)}" itemprop="datePublished">${escHtml(dateHuman)}</time>
              <meta itemprop="dateModified" content="${escHtml(dateIso)}">
              <span class="inline-flex items-center gap-1"><?php echo esc_js($tx('read_more','Read more')); ?> <i class="fa-solid fa-arrow-right text-[11px]"></i></span>
            </div>
          </div>
        </a>
      </li>`;
  }

  btn.addEventListener('click', async () => {
    const page = parseInt(btn.dataset.page || '2', 10);
    const cat  = parseInt(btn.dataset.cat || '0', 10);
    if (!page || !cat) return;

    btn.disabled = true;
    if (labelEl) labelEl.textContent = LABEL_LOAD;

    try {
      const basePath = <?php echo wp_json_encode( rtrim(parse_url(home_url(), PHP_URL_PATH) ?: '', '/') ); ?>;
      const origin   = window.location.origin || '';
      const url = `${origin}${basePath}/wp-json/wp/v2/posts?categories=${cat}&per_page=6&page=${page}&_embed=1&_=${Date.now()}`;

      const res = await fetch(url, {credentials:'same-origin'});
      if (!res.ok) { btn.remove(); return; }

      const posts = await res.json();
      if (!Array.isArray(posts) || posts.length === 0) { btn.remove(); return; }

      const frag = document.createDocumentFragment();
      posts.forEach(p => {
        const wrap = document.createElement('div');
        wrap.innerHTML = cardHTML(p);
        frag.appendChild(wrap.firstElementChild);
      });
      grid.appendChild(frag);

      btn.dataset.page = String(page + 1);
      btn.disabled = false;
      if (labelEl) labelEl.textContent = LABEL_MORE;

      if (posts.length < 6) btn.remove();
    } catch (err) {
      console.error(err);
      btn.remove();
    }
  });
})();
</script>
