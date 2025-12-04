<?php
/**
 * Page Template — Streaming Top
 * - Reading-friendly background (gradient + aurora + top/bottom fades)
 * - Consistent typography & components with single/category
 * - Responsive media (images, YouTube iframes)
 * - Tables wrapped in rounded card with separators
 * - Schema.org (WebPage) + breadcrumb JSON-LD
 */

get_header();

/* ---------- Translations (optional, safe no-op) ---------- */
if (!isset($tx) || !is_callable($tx)) {
  $t  = function_exists('webtv_get_translations') ? webtv_get_translations() : [];
  $tx = function($k,$d='') use ($t){ return esc_html($t[$k] ?? $d); };
}
?>
<main id="content" class="relative pt-20 md:pt-24 text-white isolate overflow-hidden">

  <!-- Background (shared look & feel) -->
  <div class="absolute inset-0 -z-10 pointer-events-none overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-b from-[#0b0e15] via-[#0d111a] to-[#0a0d14]"></div>
    <div class="absolute top-0 left-0 right-0 h-px"
         style="background: linear-gradient(90deg, rgba(124,58,237,0) 0%, rgba(124,58,237,.45) 35%, rgba(56,189,248,.45) 65%, rgba(56,189,248,0) 100%);"></div>
    <div class="absolute -top-20 -left-16 w-[560px] h-[560px] rounded-full blur-3xl opacity-25"
         style="background: radial-gradient(closest-side, rgba(124,58,237,.5), rgba(124,58,237,0));"></div>
    <div class="absolute bottom-[-140px] right-[-120px] w-[640px] h-[640px] rounded-full blur-3xl opacity-25"
         style="background: radial-gradient(closest-side, rgba(99,102,241,.45), rgba(99,102,241,0));"></div>
    <div class="absolute inset-x-0 top-0 h-24 pointer-events-none"
         style="background: linear-gradient(to bottom, rgba(11,14,21,0.9), rgba(11,14,21,0));"></div>
    <div class="absolute inset-x-0 bottom-0 h-28 pointer-events-none"
         style="background: linear-gradient(to top, rgba(10,13,20,0.95), rgba(10,13,20,0));"></div>
  </div>

<?php if ( have_posts() ) : while ( have_posts() ) : the_post();
  $title      = get_the_title();
  $date_iso   = get_the_date('c');
  $date_mod   = get_the_modified_date('c');
  $page_url   = get_permalink();
  $site_name  = get_bloginfo('name');
  $logo_id    = get_theme_mod('custom_logo');
  $logo_src   = $logo_id ? wp_get_attachment_image_src($logo_id, 'full') : null;
  $thumb_id   = get_post_thumbnail_id();
  $thumb_src  = $thumb_id ? wp_get_attachment_image_src($thumb_id, 'large') : null;
  $thumb_alt  = $thumb_id ? get_post_meta($thumb_id, '_wp_attachment_image_alt', true) : '';
?>

  <!-- JSON-LD: WebPage + Breadcrumb -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "WebPage",
    "headline": <?php echo wp_json_encode($title); ?>,
    "url": <?php echo wp_json_encode($page_url); ?>,
    "datePublished": <?php echo wp_json_encode($date_iso); ?>,
    "dateModified": <?php echo wp_json_encode($date_mod); ?>,
    "isPartOf": {
      "@type": "WebSite",
      "name": <?php echo wp_json_encode($site_name); ?>
      <?php if ($logo_src): ?>,
      "publisher": {
        "@type": "Organization",
        "name": <?php echo wp_json_encode($site_name); ?>,
        "logo": { "@type":"ImageObject", "url": <?php echo wp_json_encode($logo_src[0]); ?> }
      }<?php endif; ?>
    }
    <?php if ($thumb_src): ?>,
    "image": { "@type":"ImageObject", "url": <?php echo wp_json_encode($thumb_src[0]); ?> }<?php endif; ?>
  }
  </script>
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": [
      {"@type":"ListItem","position":1,"name":<?php echo wp_json_encode(get_bloginfo('name')); ?>,"item":<?php echo wp_json_encode(home_url('/')); ?>},
      {"@type":"ListItem","position":2,"name":<?php echo wp_json_encode($title); ?>,"item":<?php echo wp_json_encode($page_url); ?>}
    ]
  }
  </script>

  <article id="post-<?php the_ID(); ?>" <?php post_class('relative'); ?> itemscope itemtype="https://schema.org/WebPage">
    <header class="max-w-3xl lg:max-w-4xl mx-auto px-4">
      <h1 class="text-2xl md:text-4xl font-extrabold tracking-tight leading-[1.15]" itemprop="name">
        <?php echo esc_html($title); ?>
      </h1>
      <?php edit_post_link( '<span class="inline-block mt-3 text-sm text-white/70 underline">Edit</span>' ); ?>
    </header>

    <?php if ( has_post_thumbnail() ): ?>
      <figure class="max-w-5xl mx-auto mt-6 md:mt-8 px-4" itemprop="image" itemscope itemtype="https://schema.org/ImageObject">
        <img src="<?php echo esc_url($thumb_src[0]); ?>" alt="<?php echo esc_attr($thumb_alt ?: $title); ?>"
             class="w-full h-auto rounded-2xl border border-white/10 object-cover">
        <meta itemprop="url" content="<?php echo esc_url($thumb_src[0]); ?>">
      </figure>
    <?php endif; ?>

    <div class="max-w-3xl lg:max-w-4xl mx-auto mt-6 md:mt-8 px-4 o1-prose" itemprop="mainContentOfPage">
      <?php
        /* Enhance content to match design system */
        add_filter('the_content', function($c){
          // Images -> rounded, bordered, responsive
          $c = preg_replace('/<img(.*?)class="(.*?)"/i', '<img$1class="$2 max-w-full h-auto rounded-xl border border-white/10"', $c);
          $c = preg_replace('/<img(?!.*class=)(.*?)>/i', '<img class="max-w-full h-auto rounded-xl border border-white/10"$1>', $c);

          // Tables -> wrapped card + class
          $c = preg_replace('/<table\b([^>]*)>/i', '<div class="o1-table-wrap"><table$1>', $c);
          $c = preg_replace('/<\/table>/i', '</table></div>', $c);
          $c = preg_replace_callback('/<table(.*?)>/i', function($m){
            $attr = $m[1];
            if (stripos($attr, 'class=') !== false) {
              return '<table' . preg_replace('/class=("|\')(.*?)\\1/i', 'class="$2 o1-table"', $attr) . '>';
            }
            return '<table class="o1-table"'.$attr.'>';
          }, $c);

          // Buttons (Gutenberg + generic .btn)
          $c = preg_replace('/<a\s+([^>]*class=("|\')(.*?)(wp-block-button__link|btn)(.*?)(\\2)[^>]*)>/i', '<a $1 data-o1btn="1">', $c);

          // Responsive YouTube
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

        // Pagination for very long pages
        echo '<div class="entry-links text-white/80 mt-6">';
        wp_link_pages([
          'before' => '<div class="inline-flex items-center gap-2 rounded-lg bg-white/[0.06] border border-white/10 px-3 py-1 text-sm">',
          'after'  => '</div>',
        ]);
        echo '</div>';
      ?>
    </div>
  </article>

  <?php if ( comments_open() && ! post_password_required() ) { comments_template( '', true ); } ?>

<?php endwhile; endif; ?>

  <!-- Breathing room so footer never hugs content -->
  <div class="o1-bottom-spacer" aria-hidden="true"></div>
</main>

<?php get_footer(); ?>

<style>
/* -------- Prose typography (shared) -------- */
.o1-prose{font-size:1rem;line-height:1.75;color:rgba(255,255,255,.88)}
.o1-prose h2{font-size:1.45rem;margin:1.6rem 0 .75rem;font-weight:800;color:#fff}
.o1-prose h3{font-size:1.2rem;margin:1.2rem 0 .6rem;font-weight:700;color:#fff}
.o1-prose p{margin:.85rem 0;color:rgba(255,255,255,.86)}
.o1-prose a{color:#a5b4fc;text-decoration:underline}
.o1-prose img{margin:1rem auto;display:block}

/* -------- TABLE card -------- */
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

/* Footer spacing guarantee */
.o1-bottom-spacer{height:4rem}
@media (min-width:768px){.o1-bottom-spacer{height:6rem}}
</style>
