<div class="entry-summary">
  <?php if ( has_post_thumbnail() && !is_search() ) : ?>
    <a href="<?php the_permalink(); ?>" title="<?php the_title_attribute(); ?>" class="block rounded-2xl overflow-hidden border border-white/10 bg-white/[0.035] hover:bg-white/[0.06] transition">
      <div class="aspect-[16/9] overflow-hidden">
        <?php the_post_thumbnail('medium_large', ['class'=>'w-full h-full object-cover']); ?>
      </div>
    </a>
  <?php endif; ?>

  <div class="mt-3 text-white/80" itemprop="description">
    <?php the_excerpt(); ?>
  </div>

  <?php if ( is_search() ) : ?>
    <div class="entry-links"><?php wp_link_pages(); ?></div>
  <?php endif; ?>
</div>
