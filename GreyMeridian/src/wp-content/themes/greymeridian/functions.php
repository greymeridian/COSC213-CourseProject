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
        get_stylesheet_uri()
    );

    wp_enqueue_style(
        'greymeridian-site',
        get_theme_file_uri('/assets/css/site.css'),
        ['greymeridian-style']
    );
}

add_action('wp_enqueue_scripts', 'greymeridian_assets');

function greymeridian_demo_assets() {
    $base = '/assets/js/demos/';

    if (is_page_template('templates/guessing-game.php')) {
        wp_enqueue_style(
            'greymeridian-guessing-game',
            get_theme_file_uri('/assets/css/guessing-game.css'),
            ['greymeridian-site']
        );

        wp_enqueue_script(
            'greymeridian-game',
            get_theme_file_uri($base . 'guessing-game/game.js'),
            [],
            null,
            true
        );

        wp_enqueue_script(
            'greymeridian-game-main',
            get_theme_file_uri($base . 'guessing-game/main.js'),
            ['greymeridian-game'],
            null,
            true
        );
    }

    if (is_page_template('templates/trail-explorer.php')) {
        wp_enqueue_script(
            'greymeridian-trail-catalog',
            get_theme_file_uri($base . 'trail-explorer/catalog-data.js'),
            [],
            null,
            true
        );

        wp_enqueue_script(
            'greymeridian-trail-analysis',
            get_theme_file_uri($base . 'trail-explorer/analysis.js'),
            ['greymeridian-trail-catalog'],
            null,
            true
        );

        wp_enqueue_script(
            'greymeridian-trail-main',
            get_theme_file_uri($base . 'trail-explorer/main.js'),
            ['greymeridian-trail-analysis'],
            null,
            true
        );
    }
}

add_action('wp_enqueue_scripts', 'greymeridian_demo_assets');

function greymeridian_module_tag($tag, $handle) {
    if ($handle === 'greymeridian-trail-main') {
        $processor = new WP_HTML_Tag_Processor($tag);

        if ($processor->next_tag('script')) {
            $processor->set_attribute('type', 'module');
            return $processor->get_updated_html();
        }
    }

    return $tag;
}

add_filter('script_loader_tag', 'greymeridian_module_tag', 10, 2);
