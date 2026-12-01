<?php get_header(); ?>

    <main id="main-content" class="home-layout">

        <section class="home-hero">

            <div class="home-introduction">

                <p class="home-eyebrow">Computer Science &middot; Software Development</p>

                <h1>Ronald James Lachlan Lorette</h1>

                <p class="home-description">
                    I am a Computer Science student at Okanagan College
                    and an independent developer with a focus on software
                    engineering, web development, and game modifications.
                </p>

                <div class="home-actions">

                    <a class="home-action home-action-primary"
                        href="<?php echo esc_url(home_url('/projects/')); ?>">
                        Explore Projects
                    </a>

                    <a class="home-action home-action-secondary"
                        href="<?php echo esc_url(home_url('/contact/')); ?>">
                        Contact Me
                    </a>

                </div>

            </div>

            <figure class="home-portrait">

                <img src="<?php echo esc_url(get_theme_file_uri('/assets/images/main_portrait.jpeg')); ?>"
                    class="main-portrait"
                    width="612"
                    height="608"
                    alt="Portrait of Ronald James Lachlan Lorette">

            </figure>

        </section>

        <section class="home-section">

            <h2>Areas of Focus</h2>

            <div class="home-focus-grid">

                <article class="home-focus-card">

                    <img class="home-focus-image"
                        src="<?php echo esc_url(get_theme_file_uri('/assets/images/banners/software-engineering.webp')); ?>"
                        width="1672" height="941"
                        loading="lazy" decoding="async"
                        alt="Gothic software development workstation illuminated in crimson">

                    <h3>Software Engineering</h3>

                    <p>Object-oriented design, data structures,
                        algorithms, and maintainable software development.</p>

                </article>

                <article class="home-focus-card">

                    <img class="home-focus-image"
                        src="<?php echo esc_url(get_theme_file_uri('/assets/images/banners/web-development.webp')); ?>"
                        width="1672" height="941"
                        loading="lazy" decoding="async"
                        alt="Gothic data centre connected by illuminated network pathways">

                    <h3>Web Development</h3>

                    <p>Responsive interfaces, server-side applications,
                        relational databases, and web infrastructure.</p>

                </article>

                <article class="home-focus-card">

                    <img class="home-focus-image"
                        src="<?php echo esc_url(get_theme_file_uri('/assets/images/banners/game-modifications.webp')); ?>"
                        width="1672" height="941"
                        loading="lazy" decoding="async"
                        alt="Dark fantasy cathedral ruins beneath a crimson moon">


                    <h3>Game Modifications</h3>

                    <p>Independent mod development, gameplay systems,
                        and improvements to existing game mechanics.</p>

                </article>

            </div>

        </section>

        <section class="home-section home-goals">

            <h2>Current Goals</h2>

            <ol>

                <li>Complete my Bachelor's in Computer Science at Okanagan College.</li>

                <li>Gain experience in software engineering and web development.</li>

                <li>Build a portfolio of completed projects.</li>

                <li>Contribute to open-source projects.</li>

            </ol>

        </section>

    </main>

<?php get_footer(); ?>
