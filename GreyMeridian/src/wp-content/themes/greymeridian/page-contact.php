<?php get_header(); ?>

<main id="main-content" class="contact-layout">
    <h1>Contact Me</h1>

    <section>
        <p>If you need to reach out to me, please feel free to contact me.</p>

        <?php while (have_posts()) : the_post(); ?>
            <?php the_content(); ?>
        <?php endwhile; ?>
    </section>
</main>

<?php get_footer(); ?>
