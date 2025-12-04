<?php
get_header();
?>

<main class="container mx-auto px-4 py-10">
  <?php if ( have_posts() ) : ?>
    <h1 class="text-3xl font-bold mb-6"><?php echo esc_html( get_the_archive_title() ?: 'Blog' ); ?></h1>

    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
      <?php while ( have_posts() ) : the_post(); ?>
        <article <?php post_class('p-6 border rounded-xl shadow-sm hover:shadow-md transition bg-white'); ?>>
          <?php if ( has_post_thumbnail() ) : ?>
            <a href="<?php the_permalink(); ?>" class="block mb-4 overflow-hidden rounded-md">
              <?php the_post_thumbnail('large', ['class' => 'w-full h-auto']); ?>
            </a>
          <?php endif; ?>

          <h2 class="text-xl font-semibold mb-2">
            <a href="<?php the_permalink(); ?>" class="hover:text-blue-600"><?php the_title(); ?></a>
          </h2>

          <div class="text-sm text-gray-500 mb-3">
            <?php echo esc_html( get_the_date() ); ?>
          </div>

          <p class="text-gray-700">
            <?php echo esc_html( wp_trim_words( get_the_excerpt(), 24, '…' ) ); ?>
          </p>

          <a href="<?php the_permalink(); ?>" class="inline-block mt-4 text-blue-600 hover:underline">
            <?php esc_html_e('Read more', 'blankslate'); ?>
          </a>
        </article>
      <?php endwhile; ?>
    </div>

    <div class="mt-10">
      <?php
      // Keep Blankslate’s pagination part if you like:
      if ( locate_template('nav-below.php') ) get_template_part('nav','below');
      ?>
    </div>

  <?php else : ?>
    <p class="text-gray-600"><?php esc_html_e('No posts found.', 'blankslate'); ?></p>
  <?php endif; ?>
</main>

<?php
get_footer();
