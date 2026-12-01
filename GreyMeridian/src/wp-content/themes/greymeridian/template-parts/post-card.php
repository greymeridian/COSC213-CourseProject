<article <?php post_class('post-card'); ?>>

    <?php if (has_post_thumbnail()) : ?>
        <a class="post-thumbnail" href="<?php the_permalink(); ?>">
            <?php the_post_thumbnail('large'); ?>
        </a>
    <?php endif; ?>

    <h2 class="post-title">
        <a href="<?php the_permalink(); ?>">
            <?php the_title(); ?>
        </a>
    </h2>

    <?php if (get_post_type() === 'post') : ?>
        <time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>">
            <?php echo esc_html(get_the_date()); ?>
        </time>
    <?php endif; ?>

    <div class="post-excerpt">
        <?php the_excerpt(); ?>
    </div>

</article>
