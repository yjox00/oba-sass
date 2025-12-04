<div class="entry-content o1-prose" itemprop="mainEntityOfPage">
  <?php if ( has_post_thumbnail() ) : ?>
    <a href="<?php the_post_thumbnail_url( 'full' ); ?>"
       title="<?php $attachment_id = get_post_thumbnail_id( $post->ID ); the_title_attribute( array( 'post' => get_post( $attachment_id ) ) ); ?>">
      <?php the_post_thumbnail( 'full', array( 'itemprop' => 'image', 'class' => 'rounded-2xl border border-white/10' ) ); ?>
    </a>
  <?php endif; ?>

  <meta itemprop="description" content="<?php echo esc_html( wp_strip_all_tags( get_the_excerpt(), true ) ); ?>">

  <?php the_content(); ?>

  <div class="entry-links"><?php wp_link_pages(); ?></div>
</div>

<style>
.o1-prose{font-size:1rem;line-height:1.75;color:rgba(255,255,255,.88)}
.o1-prose h2{font-size:1.45rem;margin:1.6rem 0 .75rem;font-weight:800;color:#fff}
.o1-prose h3{font-size:1.2rem;margin:1.2rem 0 .6rem;font-weight:700;color:#fff}
.o1-prose p{margin:.85rem 0;color:rgba(255,255,255,.86)}
.o1-prose a{color:#a5b4fc;text-decoration:underline}
.o1-prose img{margin:1rem auto;display:block}
</style>
