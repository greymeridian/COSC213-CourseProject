<?php

if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}

if (!class_exists('Forminator_API')) {
    WP_CLI::error('Forminator must be installed and active.');
}

$config_path = __DIR__ . '/contact-form.json';

if (!is_readable($config_path)) {
    WP_CLI::error('Contact form configuration is unavailable.');
}

try {
    $config = json_decode(
        file_get_contents($config_path),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
} catch (JsonException $exception) {
    WP_CLI::error($exception->getMessage());
}

$name = $config['name'];
$settings = $config['settings'];
$wrappers = $config['wrappers'];
$notifications = $config['notifications'];
$status = $config['status'];

$plugin = get_file_data(
    WP_PLUGIN_DIR . '/forminator/forminator.php',
    ['Version' => 'Version']
);

if ($plugin['Version'] !== $settings['version']) {
    WP_CLI::error(
        'Forminator version differs from the exported configuration.'
    );
}

// Resolve the contact page.

$pages = get_posts([
    'post_type'      => 'page',
    'post_status'    => 'publish',
    'name'           => 'contact',
    'posts_per_page' => -1
]);

if (count($pages) !== 1) {
    WP_CLI::error('Expected exactly one published contact page.');
}

$page = $pages[0];

// Resolve the existing contact form.

$forms = get_posts([
    'post_type'      => 'forminator_forms',
    'post_status'    => 'any',
    'title'          => $name,
    'posts_per_page' => -1
]);

if (count($forms) > 1) {
    WP_CLI::error('Multiple matching contact forms found.');
}

$id = count($forms) === 1 ? (int) $forms[0]->ID : 0;

$content = trim($page->post_content);

$expected = $id
    ? sprintf('[forminator_form id="%d"]', $id)
    : '';

// Protect unrelated page content.

if ($content !== '' && $content !== $expected) {
    WP_CLI::error(
        'Contact page contains unexpected content. No changes made.'
    );
}

// Create the form only when absent.

if (!$id) {

    $id = Forminator_API::add_form(
        $settings['formName'],
        $wrappers,
        $settings,
        Forminator_Form_Model::STATUS_DRAFT
    );

    if (is_wp_error($id)) {
        WP_CLI::error($id->get_error_message());
    }

    if (!$id) {
        WP_CLI::error('Contact form creation failed.');
    }

    WP_CLI::log("Created contact form: $id");

} else {

    WP_CLI::log("Reusing contact form: $id");

}

// Apply the complete configuration.

$settings['form_id'] = (string) $id;

$result = Forminator_API::update_form(
    $id,
    $wrappers,
    $settings,
    $status,
    $notifications
);

if (is_wp_error($result)) {
    WP_CLI::error($result->get_error_message());
}

if ((int) $result !== (int) $id) {
    WP_CLI::error('Contact form update failed.');
}

// Associate the form with the contact page.

$shortcode = sprintf('[forminator_form id="%d"]', $id);

if ($content !== $shortcode) {

    $result = wp_update_post([
        'ID'           => $page->ID,
        'post_content' => $shortcode
    ], true);

    if (is_wp_error($result)) {
        WP_CLI::error($result->get_error_message());
    }

    if (!$result) {
        WP_CLI::error('Contact page update failed.');
    }

}

WP_CLI::log("Contact page: {$page->ID}");
WP_CLI::log("Contact form: $id");

WP_CLI::success('GreyMeridian contact form provisioning complete.');
