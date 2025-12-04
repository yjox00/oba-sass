<?php
/**
 * Template Name: Blog (StreamingTop)
 * Description: Country-aware blog index with centered category grid. Uses WP category description.
 */

get_header();

/* ---------- Translations helper ---------- */
if (!isset($tx) || !is_callable($tx)) {
  $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
  $tx = function($k,$d='') use ($t){ return esc_html($t[$k] ?? $d); };
}

/* ---------- Country label ---------- */
$network_home = function_exists('get_main_site_id') ? get_home_url(get_main_site_id(), '/') : network_home_url('/');
$network_path = rtrim(parse_url($network_home, PHP_URL_PATH) ?: '/', '/');
$slug_from_url = function (string $url) use ($network_path) : string {
  $path = rtrim(parse_url($url, PHP_URL_PATH) ?: '/', '/');
  $rel  = preg_replace('#^' . preg_quote($network_path, '#') . '#', '', $path);
  $seg  = trim($rel, '/'); return ($seg === '') ? 'us' : $seg;
};
$current_slug = $slug_from_url(home_url('/'));
$seo_labels = [
  'us'=>'IPTV USA','uk'=>'IPTV UK','ca'=>'IPTV Canada','fr'=>'IPTV France','de'=>'IPTV Deutschland',
  'it'=>'IPTV Italia','es'=>'IPTV España','se'=>'IPTV Sverige','no'=>'IPTV Norge','nl'=>'IPTV Nederland',
];
$country_label = $seo_labels[$current_slug] ?? $seo_labels['us'];
?>
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Blog",
  "name": <?php echo wp_json_encode( get_bloginfo('name') . ' — ' . $country_label ); ?>,
  "description": <?php echo wp_json_encode( $tx('blog_meta_desc', 'StreamingTop blog: IPTV tips, setup guides and news to get better streams and deals.') ); ?>,
  "url": <?php echo wp_json_encode( home_url('/') ); ?>,
  "inLanguage": <?php echo wp_json_encode( get_locale() ); ?>
}
</script>

<main id="content" class="relative pt-20 md:pt-24 text-white isolate overflow-hidden">
  <!-- Background -->
  <div class="absolute inset-0 -z-10 pointer-events-none overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-b from-[#0b0e15] via-[#0d111a] to-[#0a0d14]"></div>
    <div class="absolute top-0 left-0 right-0 h-px"
         style="background:linear-gradient(90deg,rgba(124,58,237,0) 0%,rgba(124,58,237,.45) 35%,rgba(56,189,248,.45) 65%,rgba(56,189,248,0) 100%);"></div>
    <div class="absolute -top-24 -left-16 w-[580px] h-[580px] rounded-full blur-3xl opacity-25"
         style="background:radial-gradient(closest-side, rgba(124,58,237,.5), rgba(124,58,237,0));"></div>
    <div class="absolute bottom-[-160px] right-[-120px] w-[680px] h-[680px] rounded-full blur-3xl opacity-25"
         style="background:radial-gradient(closest-side, rgba(99,102,241,.45), rgba(99,102,241,0));"></div>
    <div class="absolute inset-x-0 top-0 h-24 pointer-events-none"
         style="background:linear-gradient(to bottom, rgba(11,14,21,0.9), rgba(11,14,21,0));"></div>
    <div class="absolute inset-x-0 bottom-0 h-28 pointer-events-none"
         style="background:linear-gradient(to top, rgba(10,13,20,0.95), rgba(10,13,20,0));"></div>
  </div>

  <!-- Hero -->
  <section class="max-w-4xl mx-auto px-4 text-center">
    <h1 class="text-2xl md:text-4xl font-extrabold tracking-tight leading-tight">
      <?php
        $title_tpl = $tx('blog_title', '{country}: IPTV Guides, Deals & App Tips');
        echo esc_html( str_replace(['{country}','{{country}}'], $country_label, $title_tpl) );
      ?>
    </h1>

    <p class="mt-3 text-white/85 max-w-3xl mx-auto">
      <?php
        $sub_tpl = $tx(
          'blog_sub_long',
          'Practical IPTV tutorials for {country}: app setup (Smart TV, Fire TV, Android TV/Box), playlist & EPG guides, buffering fixes and device optimization. Compare IPTV apps, learn the best settings for 4K/60fps, and discover pro tips for sports, movies and series.'
        );
        echo esc_html( str_replace(['{country}','{{country}}'], $country_label, $sub_tpl) );
      ?>
    </p>

    <p class="mt-4 text-white/75 text-sm">
      <?php
        echo esc_html(
          $tx(
            'blog_seo_line',
            'Ready to watch right away? Our IPTV plans offer fast activation, multi-device access and stable streams. Explore the guides below to get the best performance in your region.'
          )
        );
      ?>
    </p>
  </section>

  <!-- Categories -->
  <section class="max-w-6xl mx-auto mt-12 md:mt-14 px-4 pb-24 md:pb-32">
    <h2 class="text-lg md:text-xl font-bold mb-6 text-center">
      <?php echo $tx('blog_categories_title', 'Browse blog categories'); ?>
    </h2>
    <?php
      $categories = get_categories([
        'taxonomy'   => 'category',
        'orderby'    => 'name',
        'order'      => 'ASC',
        'hide_empty' => false,
      ]);
    ?>

    <?php if (!empty($categories)): ?>
      <ul class="grid justify-center gap-5 md:gap-6"
          style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
        <?php
        // allow a safe subset of tags in descriptions
        $allowed = [
          'a'      => ['href'=>[], 'title'=>[], 'rel'=>[], 'target'=>[]],
          'strong' => [], 'b'=>[], 'em'=>[], 'i'=>[], 'br'=>[], 'span'=>['class'=>[]],
        ];
        foreach ($categories as $cat):
          $desc_raw = trim((string)$cat->description);
          $has_desc = $desc_raw !== '';
          $desc     = $has_desc ? wp_kses($desc_raw, $allowed) : '';
          $link     = get_category_link($cat);
        ?>
        <li>
          <a href="<?php echo esc_url($link); ?>"
             class="cat-card group block rounded-2xl border border-white/10 bg-white/[0.035]
                    hover:border-white/20 hover:bg-white/[0.06]
                    shadow-[0_8px_22px_rgba(2,6,23,.35)] transition-transform duration-200 overflow-hidden
                    <?php echo $has_desc ? 'has-desc' : 'no-desc'; ?>">
            <div class="inner">
              <div class="text-wrap">
                <h3 class="title"><?php echo esc_html($cat->name); ?></h3>
                <?php if ($has_desc): ?>
                  <div class="desc line-clamp-2"><?php echo $desc; ?></div>
                <?php endif; ?>
              </div>
              <div class="icon">
                <i class="fa-solid fa-plus"></i>
              </div>
            </div>
            <span class="glow"></span>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <div class="rounded-xl border border-white/10 bg-white/[0.035] p-6 text-white/70 text-center">
        <?php echo $tx('blog_categories_empty', 'No blog categories yet.'); ?>
      </div>
    <?php endif; ?>

    <div class="mt-12 h-14 md:h-20" aria-hidden="true"></div>
  </section>
</main>

<?php get_footer(); ?>

<style>
/* --- Category cards layout/padding --- */
.cat-card .inner{
  display:flex; align-items:center; justify-content:space-between; gap:18px;
  min-height: 92px; /* compact but comfy */
  padding: 14px 18px; /* base padding for no-desc */
}
.cat-card.has-desc .inner{
  /* tighter vertical rhythm when description exists */
  align-items: flex-start;
  min-height: 108px;
  padding: 16px 22px;        /* ⟵ tuned padding for has-desc */
}
@media (min-width:768px){
  .cat-card .inner{ padding:16px 22px; }
  .cat-card.has-desc .inner{ padding:18px 24px; min-height:114px; }
}

.cat-card .text-wrap{ flex:1 1 auto; min-width:0; }
.cat-card .title{
  font-size: 18px; font-weight: 800; line-height: 1.2; color:#fff; margin:0;
}
.cat-card.has-desc .title{ margin-bottom: 4px; }

.cat-card .desc{
  color: rgba(255,255,255,.78);
  font-size: 14.5px; line-height: 1.55;
}
.line-clamp-2{
  display:-webkit-box; -webkit-box-orient:vertical; -webkit-line-clamp:2; overflow:hidden;
}

/* plus icon box — perfectly centered no matter the content height */
.cat-card .icon{
  flex:0 0 auto; width:40px; height:40px; border-radius:12px;
  display:flex; align-items:center; justify-content:center;
}
.cat-card .icon i{
  font-size: 18px; color: rgba(255,255,255,.9);
  transform: translateX(0); transition: transform .18s ease;
}
.cat-card:hover .icon i{ transform: translateX(2px); }

/* subtle bottom glow on hover */
.cat-card .glow{
  display:block; height:1px; width:100%;
  background:linear-gradient(90deg, transparent, rgba(255,255,255,.16), transparent);
  opacity:0; transition:opacity .28s ease;
}
.cat-card:hover .glow{ opacity:1; }

/* hover lift */
.cat-card:hover{ transform: translateY(-2px); }

/* crisp icon */
.fa-plus{ -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }
</style>
