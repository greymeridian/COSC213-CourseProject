<?php get_header(); ?>

<main id="main-content" class="error-layout">

    <h1>404 — Page Not Found</h1>

    <p>The requested page could not be found.</p>

    <p>
        <a href="<?php echo esc_url(home_url('/')); ?>">
            Return to the homepage
        </a>
    </p>

    <?php get_search_form(); ?>

</main>

<?php get_footer(); ?>
