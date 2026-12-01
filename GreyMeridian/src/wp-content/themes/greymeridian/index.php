<?php get_header(); ?>

<main id="main-content" class="index-layout">

    <h1><?php bloginfo('name'); ?></h1>

    <?php if (have_posts()) : ?>

        <div class="post-grid">
            <?php while (have_posts()) : the_post(); ?>
                <?php get_template_part('template-parts/post-card'); ?>
            <?php endwhile; ?>
        </div>

        <?php the_posts_pagination(); ?>

    <?php else : ?>

        <p>No entries were found.</p>

    <?php endif; ?>

</main>

<?php get_footer(); ?>
