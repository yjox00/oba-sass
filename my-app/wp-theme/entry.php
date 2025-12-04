<?php
/**
 * Entry template (used by legacy loops)
 * - Renders a card in lists; full content when singular
 * - Includes meta and schema hints
 */
?>
<article id="post-<?php the_ID(); ?>" <?php post_class('relative'); ?> itemscope itemtype="https://schema.org/Article">
  <header class="mb-3">
    <?php if ( is_singular() ) : ?>
      <h1 class="entry-title text-2xl md:text-3xl font-extrabold tracking-tight" itemprop="headline">
        <?php the_title(); ?>
      </h1>
    <?php else : ?>
      <h2 class="entry-title text-xl font-bold">
        <a href="<?php the_permalink(); ?>" title="<?php the_title_attribute(); ?>" rel="bookmark" itemprop="url"><?php the_title(); ?></a>
      </h2>
    <?php endif; ?>
    <?php edit_post_link(); ?>
    <?php if ( !is_search() ) { get_template_part( 'entry', 'meta' ); } ?>
  </header>

  <?php
  // Summary on archives/search/home; content on singular
  get_template_part( 'entry', ( is_front_page() || is_home() || is_front_page() && is_home() || is_archive() || is_search() ? 'summary' : 'content' ) );
  ?>

  <?php if ( is_singular() ) { get_template_part( 'entry-footer' ); } ?>
</article>
