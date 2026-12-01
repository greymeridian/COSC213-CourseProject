<?php

if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}

$sidebar = 'footer-widgets';

if (!is_registered_sidebar($sidebar)) {
    WP_CLI::error('Footer widget area is not registered.');
}

$definitions = [
    'core/search' =>
        '<!-- wp:search {"label":"Search","placeholder":"Search GreyMeridian...","buttonText":"Search"} /-->',

    'core/latest-posts' =>
        '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2>Recent Journal Entries</h2><!-- /wp:heading --><!-- wp:latest-posts /--></div><!-- /wp:group -->',

    'core/categories' =>
        '<!-- wp:group --><div class="wp-block-group"><!-- wp:heading --><h2>Journal Categories</h2><!-- /wp:heading --><!-- wp:categories /--></div><!-- /wp:group -->'
];

$widgets = get_option('widget_block', []);
$sidebars = wp_get_sidebars_widgets();

$footer = $sidebars[$sidebar] ?? [];
$inactive = $sidebars['wp_inactive_widgets'] ?? [];

$available = array_merge($footer, $inactive);
$selected = [];

function greymeridian_contains_block($blocks, $name) {

    foreach ($blocks as $block) {

        if ($block['blockName'] === $name) {
            return true;
        }

        if (greymeridian_contains_block($block['innerBlocks'], $name)) {
            return true;
        }

    }

    return false;
}

foreach ($definitions as $name => $content) {

    $matches = [];

    foreach ($available as $widget_id) {

        if (!preg_match('/^block-(\d+)$/', $widget_id, $match)) {
            continue;
        }

        $number = (int) $match[1];

        if (!isset($widgets[$number]['content'])) {
            continue;
        }

        $blocks = parse_blocks($widgets[$number]['content']);

        if (greymeridian_contains_block($blocks, $name)) {
            $matches[] = $number;
        }

    }

    if (count($matches) > 1) {
        WP_CLI::error("Multiple matching widgets found for $name.");
    }

    if (count($matches) === 1) {

        $number = $matches[0];

    } else {

        $numbers = array_filter(array_keys($widgets), 'is_int');
        $number = max(array_merge([1], $numbers)) + 1;

    }

    $widget_id = "block-$number";

    if (in_array($widget_id, $selected, true)) {
        WP_CLI::error("Widget $widget_id matches multiple definitions.");
    }

    $widgets[$number]['content'] = $content;
    $selected[] = $widget_id;

    WP_CLI::log("$name: $widget_id");

}

$widgets['_multiwidget'] = 1;

$sidebars[$sidebar] = array_merge(
    $selected,
    array_values(array_diff($footer, $selected))
);

$sidebars['wp_inactive_widgets'] = array_values(
    array_diff($inactive, $selected)
);

update_option('widget_block', $widgets);
wp_set_sidebars_widgets($sidebars);

WP_CLI::success('GreyMeridian footer widget provisioning complete.');
