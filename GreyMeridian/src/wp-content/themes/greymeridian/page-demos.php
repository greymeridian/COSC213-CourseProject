<?php get_header(); ?>

    <main id="main-content" class="demos-layout">
        <h1>Interactive Demos</h1>
        <p>This page will contain various miscellaneous items related to my portfolio and projects.</p>
        <fieldset>
            <legend>Word Guessing Game</legend>
            <p>For COSC 219 Lab 4, I finished implementing a pre-provided skeleton for a word guessing game. <br />
                <b>You can play the game by following the link below</b></p>
            <a class="demo-link" href="<?php echo esc_url(home_url('/guessing-game/')); ?>" id="guessing-game-link"
                    >Play the Word Guessing Game</a>
        </fieldset>
        <fieldset>
            <legend>Okanagan Trail Explorer</legend>
            <p>Explore ten Okanagan trails, filter the trail catalog, or build your own saved trail list.</p>
            <a class="demo-link" href="<?php echo esc_url(home_url('/trail-explorer/')); ?>">Open Okanagan Trail Explorer</a>
        </fieldset>
    </main>

<?php get_footer(); ?>
