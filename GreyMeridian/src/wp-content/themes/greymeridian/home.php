<?php get_header(); ?>

<main id="main-content" class="journal-layout">

    <h1><?php echo esc_html(get_the_title(get_option('page_for_posts'))); ?></h1>

    <?php if (have_posts()) : ?>

        <div class="post-grid">
            <?php while (have_posts()) : the_post(); ?>
                <?php get_template_part('template-parts/post-card'); ?>
            <?php endwhile; ?>
        </div>

        <?php the_posts_pagination(); ?>

    <?php else : ?>

        <p>No journal entries have been published yet.</p>

    <?php endif; ?>

</main>

<?php get_footer(); ?>
