<?php get_header(); ?>

<main id="main-content" class="search-layout">

    <h1>Search results for: <?php echo esc_html(get_search_query(false)); ?></h1>

    <?php get_search_form(); ?>

    <?php if (have_posts()) : ?>

        <div class="post-grid">
            <?php while (have_posts()) : the_post(); ?>
                <?php get_template_part('template-parts/post-card'); ?>
            <?php endwhile; ?>
        </div>

        <?php the_posts_pagination(); ?>

    <?php else : ?>

        <p>No matching entries were found.</p>

    <?php endif; ?>

</main>

<?php get_footer(); ?>
