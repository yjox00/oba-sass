<?php
/**
 * Single Post Template — Streaming Top
 * - Reading-friendly background (gradient + aurora + top glow + top/bottom fades)
 * - Tables: rounded wrapper, dark head, subtle row + vertical column separators
 * - Buttons inside article styled
 * - Responsive YouTube embeds
 * - Chevron-chip prev/next navigation (proper right alignment for Next)
 * - Newsletter block with shake validation (no inline error text)
 * - Schema + multisite-aware SEO keywords
 * - Localized reading-time with translation keys + per-country fallback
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

/* ---------- Country SEO labels ---------- */
$seo_labels = [
  'us'=>'IPTV USA','uk'=>'IPTV UK','ca'=>'IPTV Canada','fr'=>'IPTV France','de'=>'IPTV Deutschland',
  'it'=>'IPTV Italia','es'=>'IPTV España','se'=>'IPTV Sverige','no'=>'IPTV Norge','nl'=>'IPTV Nederland',
];

/* ---------- Helpers ---------- */
function o1webtv_reading_time_minutes($post_id = null, $wpm = 220){
  $content = get_post_field('post_content', $post_id ?: get_the_ID());
  $words   = str_word_count( wp_strip_all_tags( (string)$content ) );
  return max(1, (int)ceil($words / max(120, (int)$wpm)));
}

/** Localize "X min read" with translations, fallback by country */
function o1webtv_reading_time_label_localized(int $minutes, string $slug, callable $tx): string {
  if ($minutes === 1) {
    $tpl1 = $tx('read_time_1', '');
    if ($tpl1 !== '') return $tpl1;
  } else {
    $tplN = $tx('read_time_n', '');
    if ($tplN !== '') return str_replace(['{n}','{N}','{{N}}'], (string)$minutes, $tplN);
  }
  $map = [
    'us'=>['1 min read','{n} min read'],'uk'=>['1 min read','{n} min read'],'ca'=>['1 min read','{n} min read'],
    'fr'=>['1 min de lecture','{n} min de lecture'],'de'=>['1 Min. Lesezeit','{n} Min. Lesezeit'],
    'it'=>['1 min di lettura','{n} min di lettura'],'es'=>['1 min de lectura','{n} min de lectura'],
    'se'=>['1 min läsning','{n} min läsning'],'no'=>['1 min lesetid','{n} min lesetid'],'nl'=>['1 min leestijd','{n} min leestijd'],
  ];
  $phr = $map[$slug] ?? $map['us'];
  return ($minutes === 1) ? $phr[0] : str_replace('{n}', (string)$minutes, $phr[1]);
}
?>
<main id="content" class="relative pt-20 md:pt-24 text-white isolate overflow-hidden">
  <!-- Background (reading-friendly) -->
  <div class="absolute inset-0 -z-10 pointer-events-none overflow-hidden">
    <!-- base vertical gradient -->
    <div class="absolute inset-0 bg-gradient-to-b from-[#0b0e15] via-[#0d111a] to-[#0a0d14]"></div>
    <!-- subtle top glow divider -->
    <div class="absolute top-0 left-0 right-0 h-px"
         style="background: linear-gradient(90deg, rgba(124,58,237,0) 0%, rgba(124,58,237,.45) 35%, rgba(56,189,248,.45) 65%, rgba(56,189,248,0) 100%);"></div>
    <!-- aurora blobs -->
    <div class="absolute -top-20 -left-16 w-[560px] h-[560px] rounded-full blur-3xl opacity-25"
         style="background: radial-gradient(closest-side, rgba(124,58,237,.5), rgba(124,58,237,0));"></div>
    <div class="absolute bottom-[-140px] right-[-120px] w-[640px] h-[640px] rounded-full blur-3xl opacity-25"
         style="background: radial-gradient(closest-side, rgba(99,102,241,.45), rgba(99,102,241,0));"></div>
    <!-- top & bottom fades for comfy reading -->
    <div class="absolute inset-x-0 top-0 h-24 pointer-events-none"
         style="background: linear-gradient(to bottom, rgba(11,14,21,0.9), rgba(11,14,21,0));"></div>
    <div class="absolute inset-x-0 bottom-0 h-28 pointer-events-none"
         style="background: linear-gradient(to top, rgba(10,13,20,0.95), rgba(10,13,20,0));"></div>
  </div>

<?php if ( have_posts() ) : while ( have_posts() ) : the_post();
  $post_id     = get_the_ID();
  $title       = get_the_title();
  $date_iso    = get_the_date('c');
  $date_human  = get_the_date();
  $author_id   = get_post_field('post_author', $post_id );
  $author_name = get_the_author_meta('display_name', $author_id);
  $cats        = get_the_category();
  $cat_primary = $cats ? $cats[0] : null;
  $tags        = get_the_tags();
  $minutes     = o1webtv_reading_time_minutes($post_id);
  $read_label  = o1webtv_reading_time_label_localized($minutes, $current_slug, $tx);
  $featured_id = get_post_thumbnail_id($post_id);
  $featured    = $featured_id ? wp_get_attachment_image_src($featured_id, 'large') : null;
  $feat_alt    = $featured_id ? get_post_meta($featured_id, '_wp_attachment_image_alt', true) : '';
  $site_name   = get_bloginfo('name');
  $logo_id     = get_theme_mod('custom_logo');
  $logo_src    = $logo_id ? wp_get_attachment_image_src($logo_id, 'full') : null;

  $kw = [];
  if (!empty($seo_labels[$current_slug])) $kw[] = $seo_labels[$current_slug];
  if ($cat_primary) $kw[] = $cat_primary->name;
  if ($tags) foreach ($tags as $tg) $kw[] = $tg->name;
  $kw = array_values(array_unique(array_filter(array_map('trim', $kw))));
  $keywords_str = implode(', ', $kw);
?>

<article <?php post_class('relative'); ?> itemscope itemtype="https://schema.org/Article">
  <!-- Schema (updated JSON-LD) -->
  <script type="application/ld+json">
  {
    "@context":"https://schema.org",
    "@type":"Article",
    "@id": <?php echo wp_json_encode( get_permalink() . '#article' ); ?>,
    "mainEntityOfPage": { "@type":"WebPage", "@id": <?php echo wp_json_encode( get_permalink() ); ?> },
    "headline": <?php echo wp_json_encode( mb_substr($title, 0, 110) ); ?>,
    "name": <?php echo wp_json_encode($title); ?>,
    "description": <?php echo wp_json_encode( wp_strip_all_tags( get_the_excerpt($post_id) ) ); ?>,
    "datePublished": <?php echo wp_json_encode($date_iso); ?>,
    "dateModified": <?php echo wp_json_encode(get_the_modified_date('c')); ?>,
    "keywords": <?php echo wp_json_encode($keywords_str); ?>,
    "articleSection": <?php echo wp_json_encode( $cat_primary ? $cat_primary->name : '' ); ?>,
    "inLanguage": <?php echo wp_json_encode( determine_locale() ); ?>,
    "isAccessibleForFree": true,
    "wordCount": <?php echo (int) str_word_count( wp_strip_all_tags( get_post_field('post_content', $post_id) ) ); ?>,
    "author": {
      "@type": "Person",
      "@id": <?php echo wp_json_encode( get_author_posts_url($author_id) . '#author' ); ?>,
      "name": <?php echo wp_json_encode($author_name); ?>
    },
    "publisher": {
      "@type": "Organization",
      "@id": <?php echo wp_json_encode( home_url('/#organization') ); ?>,
      "name": <?php echo wp_json_encode($site_name); ?><?php if($logo_src): ?>,
      "logo": {
        "@type": "ImageObject",
        "url": <?php echo wp_json_encode($logo_src[0]); ?>,
        "width": <?php echo (int) $logo_src[1]; ?>,
        "height": <?php echo (int) $logo_src[2]; ?>
      }<?php endif; ?>
    }<?php if($featured): ?>,
    "image": [{
      "@type":"ImageObject",
      "url": <?php echo wp_json_encode($featured[0]); ?>,
      "width": <?php echo (int) $featured[1]; ?>,
      "height": <?php echo (int) $featured[2]; ?>
    }]<?php endif; ?>
  }
  </script>

  <!-- Microdata companions for broader compatibility -->
  <meta itemprop="headline" content="<?php echo esc_attr($title); ?>">
  <meta itemprop="datePublished" content="<?php echo esc_attr($date_iso); ?>">
  <meta itemprop="dateModified" content="<?php echo esc_attr(get_the_modified_date('c')); ?>">
  <?php if ($keywords_str): ?><meta itemprop="keywords" content="<?php echo esc_attr($keywords_str); ?>"><?php endif; ?>
  <span class="hidden" itemprop="author" itemscope itemtype="https://schema.org/Person">
    <meta itemprop="name" content="<?php echo esc_attr($author_name); ?>">
  </span>
  <span class="hidden" itemprop="publisher" itemscope itemtype="https://schema.org/Organization">
    <meta itemprop="name" content="<?php echo esc_attr($site_name); ?>">
    <?php if ($logo_src): ?><span itemprop="logo" itemscope itemtype="https://schema.org/ImageObject">
      <meta itemprop="url" content="<?php echo esc_url($logo_src[0]); ?>">
    </span><?php endif; ?>
  </span>

  <!-- Header -->
  <header class="max-w-3xl lg:max-w-4xl mx-auto px-4">
    <?php if ($cat_primary): ?>
      <div class="mt-2 mb-3">
        <a href="<?php echo esc_url(get_category_link($cat_primary)); ?>"
           class="inline-flex items-center gap-2 rounded-full bg-white/[0.06] border border-white/10 px-3 py-1 text-[12px] font-semibold tracking-wide hover:bg-white/[0.1] transition">
          <i class="fa-solid fa-folder-open text-[12px] text-white/80"></i>
          <span class="text-white/90"><?php echo esc_html($cat_primary->name); ?></span>
        </a>
      </div>
    <?php endif; ?>
    <h1 class="text-2xl md:text-4xl font-extrabold tracking-tight leading-[1.15]" itemprop="name">
      <?php echo esc_html($title); ?>
    </h1>
    <ul class="mt-4 flex flex-wrap items-center gap-4 text-white/80 text-[13px]">
      <li class="inline-flex items-center gap-2"><i class="fa-solid fa-user text-white/70"></i><?php echo esc_html($author_name); ?></li>
      <li class="inline-flex items-center gap-2"><i class="fa-regular fa-calendar text-white/70"></i>
        <time datetime="<?php echo esc_attr($date_iso); ?>" itemprop="datePublished"><?php echo esc_html($date_human); ?></time>
      </li>
      <li class="inline-flex items-center gap-2"><i class="fa-regular fa-clock text-white/70"></i>
        <?php echo esc_html($read_label); ?>
      </li>
    </ul>
  </header>

  <!-- Featured -->
  <?php if ($featured): ?>
  <figure class="max-w-5xl mx-auto mt-6 md:mt-8 px-4" itemprop="image" itemscope itemtype="https://schema.org/ImageObject">
    <img src="<?php echo esc_url($featured[0]); ?>" alt="<?php echo esc_attr($feat_alt ?: $title); ?>"
         class="w-full h-auto rounded-2xl border border-white/10 object-cover">
    <meta itemprop="url" content="<?php echo esc_url($featured[0]); ?>">
  </figure>
  <?php endif; ?>

  <!-- Content -->
  <div class="max-w-3xl lg:max-w-4xl mx-auto mt-6 md:mt-8 px-4" itemprop="articleBody">
    <div class="o1-prose">
      <?php
        /* Enhance content */
        add_filter('the_content', function($c){
          $c = preg_replace('/<img(.*?)class="(.*?)"/i', '<img$1class="$2 max-w-full h-auto rounded-xl border border-white/10"', $c);
          $c = preg_replace('/<img(?!.*class=)(.*?)>/i', '<img class="max-w-full h-auto rounded-xl border border-white/10"$1>', $c);
          $c = preg_replace('/<table\b([^>]*)>/i', '<div class="o1-table-wrap"><table$1>', $c);
          $c = preg_replace('/<\/table>/i', '</table></div>', $c);
          $c = preg_replace_callback('/<table(.*?)>/i', function($m){
            $attr = $m[1];
            if (stripos($attr, 'class=') !== false) {
              return '<table' . preg_replace('/class=("|\')(.*?)\\1/i', 'class="$2 o1-table"', $attr) . '>';
            }
            return '<table class="o1-table"'.$attr.'>';
          }, $c);
          $c = preg_replace('/<a\s+([^>]*class=("|\')(.*?)(wp-block-button__link|btn)(.*?)(\\2)[^>]*)>/i', '<a $1 data-o1btn="1">', $c);
          $c = preg_replace_callback('#<iframe[^>]+src=["\']([^"\']+)["\'][^>]*></iframe>#i', function($m){
            $src = $m[1];
            if (strpos($src,'youtube.com')!==false || strpos($src,'youtu.be')!==false) {
              return '<div class="o1-embed"><iframe src="'.$src.'" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe></div>';
            }
            return $m[0];
          }, $c);
          return $c;
        }, 1);

        the_content();
      ?>
    </div>

    <!-- Tags -->
    <?php if ($tags): ?>
    <div class="mt-8 flex flex-wrap gap-2">
      <?php foreach ($tags as $tag): ?>
        <a href="<?php echo esc_url(get_tag_link($tag)); ?>"
           class="inline-flex items-center gap-2 rounded-full bg-white/[0.05] border border-white/10 px-3 py-1 text-[12px] hover:bg-white/[0.08] transition">
          <i class="fa-solid fa-hashtag text-[11px] text-white/70"></i>
          <span class="text-white/85"><?php echo esc_html($tag->name); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Share -->
    <?php $url = urlencode(get_permalink()); $txt = urlencode($title); ?>
    <div class="mt-6 flex flex-wrap items-center gap-3" aria-label="Share">
      <span class="text-white/70 text-sm"><?php echo $tx('share','Share'); ?>:</span>
      <a href="https://twitter.com/intent/tweet?url=<?php echo $url; ?>&text=<?php echo $txt; ?>" target="_blank" rel="noopener" class="share-btn"><i class="fa-brands fa-x-twitter"></i> X</a>
      <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $url; ?>" target="_blank" rel="noopener" class="share-btn"><i class="fa-brands fa-facebook"></i> Facebook</a>
      <a href="https://t.me/share/url?url=<?php echo $url; ?>&text=<?php echo $txt; ?>" target="_blank" rel="noopener" class="share-btn"><i class="fa-brands fa-telegram"></i> Telegram</a>
      <a href="https://wa.me/?text=<?php echo $txt; ?>%20<?php echo $url; ?>" target="_blank" rel="noopener" class="share-btn"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
      <a href="https://pinterest.com/pin/create/button/?url=<?php echo $url; ?>&media=<?php echo $featured ? esc_url($featured[0]) : ''; ?>&description=<?php echo $txt; ?>" target="_blank" rel="noopener" class="share-btn"><i class="fa-brands fa-pinterest"></i> Pinterest</a>
    </div>
  </div>

  <!-- Divider -->
  <div class="max-w-5xl mx-auto mt-8 px-4"><div class="h-px w-full bg-white/10"></div></div>

  <!-- Newsletter / Deals box -->
  <section class="max-w-3xl lg:max-w-4xl mx-auto px-4 mt-8 mb-10 md:mb-14">
    <div id="newsbox" class="rounded-2xl bg-white/[0.035] border border-white/10 p-6 md:p-7 transition-all duration-300">
      <h3 class="text-xl font-bold" id="news-title"><?php echo $tx('post_news_title','Get deals & new channel alerts'); ?></h3>
      <p class="text-white/75 mt-2 text-sm" id="news-sub">
        <?php echo $tx('post_news_sub','Join our mailing list for exclusive promos, new app tips and weekly IPTV highlights.'); ?>
      </p>

      <!-- Inline success (hidden until submit ok) -->
      <div id="news-success" class="hidden mt-4 rounded-xl border border-emerald-500/35 bg-emerald-600/15 px-4 py-3">
        <h4 class="text-emerald-400 font-semibold">
          <?php echo $tx('post_news_success_title','You’re on the list! 🎉'); ?>
        </h4>
        <p class="text-emerald-300 text-sm mt-1" id="news-success-text">
          <?php echo $tx('post_news_success_msg','Thanks for subscribing. You’ll get our next update soon.'); ?>
        </p>
      </div>

      <form id="news-form" class="mt-4 space-y-3" novalidate>
        <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
        <div class="grid grid-cols-1 sm:grid-cols-[1fr_auto] gap-3">
          <div class="relative">
            <input id="news-email" type="email" name="email" required
                   placeholder="<?php echo esc_attr($tx('post_news_email_ph','you@example.com')); ?>"
                   class="w-full rounded-xl bg-white/5 border border-white/15 px-4 py-2.5 outline-none focus:border-violet-400/60 text-[15px] transition">
          </div>
          <button id="news-submit" type="submit"
                  class="btn-cta inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-[14px] font-semibold text-white">
            <i class="fa-solid fa-paper-plane text-[14px]" aria-hidden="true"></i>
            <span><?php echo $tx('post_news_cta','Subscribe'); ?></span>
          </button>
        </div>
        <label id="consent-wrap" class="flex items-start gap-2 text-sm rounded-md">
          <input id="news-consent" type="checkbox" name="consent" value="1" class="mt-1 accent-[#7c3aed]">
          <span class="text-white/75"><?php echo $tx('post_news_consent','I agree to receive news and promotional emails.'); ?></span>
        </label>
      </form>
    </div>
  </section>


  <!-- Prev/Next (chevron-chip) -->
  <?php $prev = get_previous_post(); $next = get_next_post(); if ($prev || $next): ?>
  <nav class="max-w-5xl mx-auto px-4 mt-6 grid grid-cols-1 md:grid-cols-2 gap-4" aria-label="Post">
    <?php if ($prev): ?>
    <a href="<?php echo esc_url(get_permalink($prev)); ?>" class="nav-card nav-prev flex items-center gap-3">
      <span class="nav-chip"><i class="fa-solid fa-chevron-left"></i></span>
      <div>
        <div class="text-[12px] text-white/60 mb-1"><?php echo $tx('previous','Previous'); ?></div>
        <p class="font-semibold"><?php echo esc_html(get_the_title($prev)); ?></p>
      </div>
    </a>
    <?php endif; ?>
    <?php if ($next): ?>
    <a href="<?php echo esc_url(get_permalink($next)); ?>" class="nav-card nav-next flex items-center gap-3 justify-end">
      <div class="text-right">
        <div class="text-[12px] text-white/60 mb-1"><?php echo $tx('next','Next'); ?></div>
        <p class="font-semibold"><?php echo esc_html(get_the_title($next)); ?></p>
      </div>
      <span class="nav-chip"><i class="fa-solid fa-chevron-right"></i></span>
    </a>
    <?php endif; ?>
  </nav>
  <?php endif; ?>

  <!-- Related -->
  <?php if ($cat_primary):
    $rel = new WP_Query(['post_type'=>'post','posts_per_page'=>3,'post__not_in'=>[$post_id],'cat'=>$cat_primary->term_id,'ignore_sticky_posts'=>true]);
    if ($rel->have_posts()): ?>
    <section class="max-w-5xl mx-auto mt-8 px-4 mb-12">
      <h2 class="text-lg font-bold mb-3"><?php echo $tx('related','Related'); ?></h2>
      <ul class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <?php while($rel->have_posts()): $rel->the_post(); ?>
        <li class="related-card">
          <a href="<?php the_permalink(); ?>">
            <?php if (has_post_thumbnail()): ?>
              <div class="aspect-[16/9]"><?php the_post_thumbnail('medium_large',['class'=>'w-full h-full object-cover']); ?></div>
            <?php endif; ?>
            <div class="p-3">
              <h3 class="text-[15px] font-semibold line-clamp-2"><?php the_title(); ?></h3>
              <p class="text-[12px] text-white/60 mt-1"><?php echo esc_html(get_the_date()); ?></p>
            </div>
          </a>
        </li>
      <?php endwhile; wp_reset_postdata(); ?>
      </ul>
    </section>
  <?php endif; endif; ?>
</article>
<?php endwhile; endif; ?>

<!-- Spacer so footer never hugs content -->
<div class="o1-bottom-spacer" aria-hidden="true"></div>
</main>

<?php get_footer(); ?>

<style>
/* -------- Prose typography -------- */
.o1-prose{font-size:1rem;line-height:1.75;color:rgba(255,255,255,.88)}
.o1-prose h2{font-size:1.45rem;margin:1.6rem 0 .75rem;font-weight:800;color:#fff}
.o1-prose h3{font-size:1.2rem;margin:1.2rem 0 .6rem;font-weight:700;color:#fff}
.o1-prose p{margin:.85rem 0;color:rgba(255,255,255,.86)}
.o1-prose a{color:#a5b4fc;text-decoration:underline}
.o1-prose img{margin:1rem auto;display:block}

/* -------- TABLE -------- */
.o1-table-wrap{
  border-radius:12px;border:1px solid rgba(255,255,255,.12);
  background:rgba(255,255,255,.03);overflow:hidden;
  box-shadow:0 8px 24px rgba(2,6,23,.35);margin:1rem 0;
}
.o1-prose .o1-table{width:100%;border-collapse:separate;border-spacing:0;background:transparent}
.o1-prose .o1-table th,.o1-prose .o1-table td{padding:1rem 1.25rem;border:none;vertical-align:middle;text-align:left}
.o1-prose .o1-table thead th{font-weight:800;color:#fff;background:rgba(255,255,255,.06)}
.o1-prose .o1-table tbody tr + tr td{border-top:1px solid rgba(255,255,255,.06)}
.o1-prose .o1-table th:not(:last-child),.o1-prose .o1-table td:not(:last-child){border-right:1px solid rgba(255,255,255,.06)}
.o1-prose .o1-table tbody tr:hover{background:rgba(255,255,255,.04)}

/* -------- Buttons inside content -------- */
.o1-prose a[data-o1btn="1"],
.o1-prose .wp-block-button .wp-block-button__link,
.o1-prose a.btn,
.o1-prose button,.o1-prose input[type=button],.o1-prose input[type=submit]{
  display:inline-flex;align-items:center;gap:.5rem;padding:.55rem .9rem;font-weight:600;font-size:.9375rem;text-decoration:none!important;
  color:#fff!important;background:linear-gradient(90deg,#6366f1,#7c3aed);
  border:1px solid rgba(255,255,255,.16);border-radius:.75rem;box-shadow:0 6px 18px rgba(99,102,241,.22);
  transition:transform .15s ease, opacity .15s ease;
}
.o1-prose a[data-o1btn="1"]:hover,
.o1-prose .wp-block-button .wp-block-button__link:hover,
.o1-prose a.btn:hover,
.o1-prose button:hover,.o1-prose input[type=button]:hover,.o1-prose input[type=submit]:hover{transform:translateY(-1px)}

/* -------- Responsive YouTube embeds -------- */
.o1-embed{position:relative;width:100%;padding-top:56.25%;border-radius:1rem;overflow:hidden;border:1px solid rgba(255,255,255,.10);background:#0e1320}
.o1-embed iframe{position:absolute;inset:0;width:100%;height:100%;border:0}

/* -------- Share / Cards -------- */
.share-btn{display:inline-flex;align-items:center;gap:.5rem;padding:.4rem .75rem;border-radius:.5rem;border:1px solid rgba(255,255,255,.1);
  background:rgba(255,255,255,.05);font-size:13px;color:#fff;transition:.2s}
.share-btn:hover{background:rgba(255,255,255,.08)}
.post-card:hover,.related-card:hover{transform:translateY(-2px)}
.related-card{border:1px solid rgba(255,255,255,.1);border-radius:.75rem;overflow:hidden;background:rgba(255,255,255,.03);transition:.2s}

/* updated: include standard `line-clamp` for lint compatibility */
.line-clamp-2{
  line-clamp: 2;                 /* standard */
  -webkit-line-clamp: 2;         /* legacy/webkit */
  -webkit-box-orient: vertical;
  display: -webkit-box;
  overflow: hidden;
}
/* (not currently used here, but handy if needed later) */
.line-clamp-3{
  line-clamp: 3;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  display: -webkit-box;
  overflow: hidden;
}

/* -------- Prev/Next nav -------- */
.nav-card{
  border:1px solid rgba(255,255,255,.1);border-radius:.9rem;
  background:rgba(255,255,255,.03);transition:.2s;padding:1rem;
}
.nav-card:hover{background:rgba(255,255,255,.06)}
.nav-chip{
  display:inline-flex;align-items:center;justify-content:center;
  width:36px;height:36px;border-radius:.65rem;
  background:linear-gradient(135deg,#6366f1 0%,#7c3aed 100%);
  box-shadow:0 6px 18px rgba(99,102,241,.25);
  border:1px solid rgba(255,255,255,.18);
}
.nav-chip i{font-size:.9rem}

/* --- newsletter invalid + shake feedback --- */
.invalid-ring{border-color:rgba(239,68,68,.9)!important;box-shadow:0 0 0 2px rgba(239,68,68,.65)}
.invalid-outline{outline:2px solid rgba(239,68,68,.9);outline-offset:2px}
@keyframes shakeX{10%,90%{transform:translateX(-2px)}20%,80%{transform:translateX(4px)}30%,50%,70%{transform:translateX(-6px)}40%,60%{transform:translateX(6px)}}
.shake{animation:shakeX .36s ease}

/* Guaranteed breathing room below content */
.o1-bottom-spacer{height:4rem}
@media (min-width:768px){.o1-bottom-spacer{height:6rem}}
</style>

<script>
(function(){
  const AJAX_URL = <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;

  // Helpers
  const isEmail = v => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(String(v).trim());
  const shake   = el => { el.classList.add('shake'); setTimeout(()=>el.classList.remove('shake'), 400); };
  const markBad = el => { el.classList.add('invalid-ring'); shake(el); };
  const clearBad= el => el.classList.remove('invalid-ring');

  // Newsletter (same behavior as contact component)
  const form   = document.getElementById('news-form');
  if (!form) return;

  const email  = document.getElementById('news-email');
  const consent= document.getElementById('news-consent');
  const cwrap  = document.getElementById('consent-wrap');
  const btn    = document.getElementById('news-submit');
  const okBox  = document.getElementById('news-success');
  const okText = document.getElementById('news-success-text');

  email.addEventListener('input', ()=> clearBad(email));
  consent.addEventListener('change', ()=> cwrap.classList.remove('invalid-outline'));

  form.addEventListener('submit', async (e)=>{
    e.preventDefault();

    clearBad(email); cwrap.classList.remove('invalid-outline');

    // Shake-on-error validation
    if (!isEmail(email.value)) { markBad(email); email.focus(); return; }
    if (!consent.checked) { cwrap.classList.add('invalid-outline'); shake(cwrap); consent.focus(); return; }

    try {
      const resp = await fetch(AJAX_URL, {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},
        body: new URLSearchParams({
          action: 'webtv_subscribe',
          email : email.value.trim(),
          consent: 1,
          source: 'single_post'
        })
      });
      const data = await resp.json().catch(()=>({success:false}));

      if (data && data.success) {
        okBox.classList.remove('hidden');
        if (data.already && okText) {
          okText.textContent = <?php echo wp_json_encode(__('You are already subscribed.', 'blankslate')); ?>;
        }
        btn.disabled = true; btn.style.opacity = .75;
      } else {
        markBad(email);
      }
    } catch (err) {
      markBad(email);
    }
  }, {passive:false});
})();
</script>
