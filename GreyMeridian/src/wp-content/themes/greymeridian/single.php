<?php get_header(); ?>

<main id="main-content" class="single-post-layout">

    <?php while (have_posts()) : the_post(); ?>

        <article <?php post_class(); ?>>

            <header class="post-header">
                <h1><?php the_title(); ?></h1>

                <time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>">
                    <?php echo esc_html(get_the_date()); ?>
                </time>
            </header>

            <?php if (has_post_thumbnail()) : ?>
                <?php the_post_thumbnail('large'); ?>
            <?php endif; ?>

            <div class="post-content">
                <?php the_content(); ?>
            </div>

            <footer class="post-meta">
                <?php the_category(', '); ?>
                <?php the_tags('<p class="post-tags">', ', ', '</p>'); ?>
            </footer>

        </article>

        <?php the_post_navigation(); ?>

    <?php endwhile; ?>

</main>

<?php get_footer(); ?>
