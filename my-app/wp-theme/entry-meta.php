<?php
// Simple meta bar with author + date (schema-ready). Reading time can be added if needed.
?>
<div class="entry-meta text-white/70 text-sm flex items-center gap-3">
  <span class="author vcard" <?php echo is_single() ? 'itemprop="author" itemscope itemtype="https://schema.org/Person"' : ''; ?>>
    <i class="fa-solid fa-user text-white/60 mr-1"></i>
    <span <?php echo is_single() ? 'itemprop="name"' : ''; ?>><?php the_author_posts_link(); ?></span>
  </span>
  <span class="opacity-50">•</span>
  <time class="entry-date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>" title="<?php echo esc_attr( get_the_date() ); ?>" <?php echo is_single() ? 'itemprop="datePublished" pubdate' : ''; ?>>
    <i class="fa-regular fa-calendar text-white/60 mr-1"></i><?php the_time( get_option( 'date_format' ) ); ?>
  </time>
  <?php if ( is_single() ) : ?>
    <meta itemprop="dateModified" content="<?php echo esc_attr( get_the_modified_date( 'c' ) ); ?>">
  <?php endif; ?>
</div>
