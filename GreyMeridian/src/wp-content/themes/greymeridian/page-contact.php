<?php get_header(); ?>

<main id="main-content" class="contact-layout">
    <h1>Contact Me</h1>

    <p class="contact-intro">
        Get in touch regarding professional opportunities,
        development projects or general inquiries.
    </p>

    <div class="contact-grid">
        <section class="contact-panel contact-email">
            <h2>Email Me</h2>

            <p>Send me a message using the form below.</p>

            <?php while (have_posts()) : the_post(); ?>
                <?php the_content(); ?>
            <?php endwhile; ?>
        </section>

        <div class="contact-alternatives">
            <section class="contact-panel">
                <h2>Discord</h2>

                <p>Connect with me directly on Discord.</p>

                <a class="contact-link"
                   id="discord-contact"
                   href="https://discord.com/users/181263167714885632"
                   data-app-uri="discord://-/users/181263167714885632">
                    Open Discord
                </a>

                <a class="contact-fallback"
                   href="https://discord.com/users/181263167714885632">
                    Open in browser instead
                </a>
            </section>

            <section class="contact-panel">
                <h2>SMS</h2>

                <p>Reach me directly by text message.</p>

                <a class="contact-link" href="sms:+14383003995">
                    Send Text Message
                </a>
            </section>
        </div>
    </div>
</main>

<?php get_footer(); ?>
