    <footer class="site-footer">
        <?php if (is_active_sidebar("footer-widgets")) : ?>

            <div class="footer-widgets">
                <?php dynamic_sidebar("footer-widgets"); ?>
            </div>

        <?php endif; ?>

        <nav class="social-links" aria-label="Social links">
            <a href="https://github.com/greymeridian"
               id="github-link"
               target="_blank"
               rel="noopener noreferrer">GitHub</a>

            <a href="https://steamcommunity.com/id/GreyMeridian"
               id="steam-link"
               target="_blank"
               rel="noopener noreferrer">Steam</a>

            <a href="https://www.linkedin.com/in/ronald-lorette/"
               id="linkedin-link"
               target="_blank"
               rel="noopener noreferrer">LinkedIn</a>
        </nav>
    </footer>

    <?php wp_footer(); ?>
</body>
</html>
