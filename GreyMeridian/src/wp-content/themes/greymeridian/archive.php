<?php get_header(); ?>

<main id="main-content" class="archive-layout">

    <?php the_archive_title('<h1>', '</h1>'); ?>
    <?php the_archive_description('<div class="archive-description">', '</div>'); ?>

    <?php if (have_posts()) : ?>

        <div class="post-grid">
            <?php while (have_posts()) : the_post(); ?>
                <?php get_template_part('template-parts/post-card'); ?>
            <?php endwhile; ?>
        </div>

        <?php the_posts_pagination(); ?>

    <?php else : ?>

        <p>No entries were found in this archive.</p>

    <?php endif; ?>

</main>

<?php get_footer(); ?>
