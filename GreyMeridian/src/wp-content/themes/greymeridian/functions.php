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
