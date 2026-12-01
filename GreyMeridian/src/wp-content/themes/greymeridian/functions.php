<?php

function greymeridian_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');

    register_nav_menus([
        'primary' => 'Main Navigation'
    ]);
}

add_action('after_setup_theme', 'greymeridian_setup');

function greymeridian_assets() {
    wp_enqueue_style(
        'greymeridian-style',
        get_stylesheet_uri(), [], filemtime(get_stylesheet_directory() . "/style.css")
    );

    wp_enqueue_style(
        'greymeridian-site',
        get_theme_file_uri('/assets/css/site.css'),
        ['greymeridian-style'], filemtime(get_theme_file_path('/assets/css/site.css'))
    );
}

add_action('wp_enqueue_scripts', 'greymeridian_assets');

function greymeridian_demo_assets() {
    $base = '/assets/js/demos/';

    if (is_page_template('templates/guessing-game.php')) {
        wp_enqueue_style(
            'greymeridian-guessing-game',
            get_theme_file_uri('/assets/css/guessing-game.css'),
            ['greymeridian-site'], filemtime(get_theme_file_path('/assets/css/guessing-game.css'))
        );


        wp_enqueue_script(
            'greymeridian-game-main',
            get_theme_file_uri($base . 'guessing-game/main.js'),
            [],
            null,
            true
        );
    }

    if (is_page_template('templates/trail-explorer.php')) {
        wp_enqueue_style(
            'greymeridian-trail-explorer',
            get_theme_file_uri('/assets/css/trail-explorer.css'),
            ['greymeridian-site'], filemtime(get_theme_file_path('/assets/css/trail-explorer.css'))
        );


        wp_enqueue_script(
            'greymeridian-trail-main',
            get_theme_file_uri($base . 'trail-explorer/main.js'),
            [],
            null,
            true
        );
    }
}

add_action('wp_enqueue_scripts', 'greymeridian_demo_assets');

function greymeridian_module_tag($tag, $handle) {
    if (in_array($handle, ['greymeridian-game-main', 'greymeridian-trail-main'], true)) {
        $processor = new WP_HTML_Tag_Processor($tag);

        if ($processor->next_tag('script')) {
            $processor->set_attribute('type', 'module');
            return $processor->get_updated_html();
        }
    }

    return $tag;
}

add_filter('script_loader_tag', 'greymeridian_module_tag', 10, 2);

function greymeridian_widgets() {

    register_sidebar([
        'name'          => 'Footer Widgets',
        'id'            => 'footer-widgets',
        'description'   => 'Functional widgets displayed in the site footer.',
        'before_widget' => '<section id="%1$s" class="footer-widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h2 class="widget-title">',
        'after_title'   => '</h2>'
    ]);

}

add_action('widgets_init', 'greymeridian_widgets');

function greymeridian_contact_assets() {
    if (!is_page('contact')) {
        return;
    }

    wp_enqueue_style(
        'greymeridian-contact',
        get_theme_file_uri('/assets/css/contact.css'),
        ['greymeridian-site'],
        filemtime(get_theme_file_path('/assets/css/contact.css'))
    );

    wp_enqueue_script(
        'greymeridian-contact',
        get_theme_file_uri('/assets/js/contact.js'),
        [],
        filemtime(get_theme_file_path('/assets/js/contact.js')),
        true
    );
}

add_action('wp_enqueue_scripts', 'greymeridian_contact_assets');
