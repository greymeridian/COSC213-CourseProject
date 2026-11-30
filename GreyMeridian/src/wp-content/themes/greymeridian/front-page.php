<?php get_header(); ?>

    <main id="main-content" class="home-layout">
        <h1>Ronald James Lachlan Lorette</h1>
        <h2>Brief Overview</h2>
        <p>I am a dedicated student at Okanagan College pursuing a degree in Computer Science with a focus on software engineering and web development.</p>
        <figure>
            <img src="<?php echo esc_url(get_theme_file_uri('/assets/images/main_portrait.jpeg')); ?>"
                class="main-portrait"
                width="612"
                height="608"
                alt="A photo of Ronald James Lachlan Lorette">
            <figcaption>A photo of me.</figcaption>
        </figure>
        <h2>Current Goals</h2>
        <ol>
            <li>Complete my Bachelor's in Computer Science at Okanagan College.</li>
            <li>Gain experience in software engineering and web development.</li>
            <li>Build a portfolio of completed projects.</li>
            <li>Contribute to open-source projects.</li>
        </ol>
    </main>

<?php get_footer(); ?>
