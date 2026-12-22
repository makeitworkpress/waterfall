<?php
/**
 * Tests for the parts of Waterfall that change stored data: the synchronization of settings in a multisite,
 * and the switching of the layout settings between Waterfall and Elementor.
 *
 * The tests run against an installed WordPress site with Waterfall active, and remove the data they create.
 * Run them from the command line, with the path to wp-load.php (defaults to the WordPress root of this theme):
 *
 *     php tests/run.php [/path/to/wp-load.php] [host]
 *
 * The host is the domain of the main site in a multisite (defaults to localhost). Exits with 1 if a test fails.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}

$wp_load = $argv[1] ?? dirname(__DIR__, 4) . '/wp-load.php';
$_SERVER['HTTP_HOST'] = $argv[2] ?? 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SERVER_NAME'] = $_SERVER['HTTP_HOST'];
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

// The layout settings shared with Elementor are only configured in the admin
define('WP_ADMIN', true);

require $wp_load;

$waterfall_tests = [];
$waterfall_failures = 0;

/**
 * Registers a test
 */
function waterfall_test(string $name, callable $test): void
{
    global $waterfall_tests;
    $waterfall_tests[$name] = $test;
}

/**
 * Checks a condition within a test
 */
function waterfall_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID', 'blog_id' => get_current_blog_id()]);
$super_admins = is_multisite() ? get_super_admins() : [];
$admin = $super_admins ? get_user_by('login', $super_admins[0]) : ($admins ? get_user_by('id', $admins[0]) : null);

if (!$admin) {
    fwrite(STDERR, "No administrator found.\n");
    exit(1);
}

wp_set_current_user($admin->ID);

/**
 * 1. Synchronizing the settings keeps the menus, logos and additional css of the other site
 */
waterfall_test('sync keeps the menus, logos and css of another site', function () {
    if (!is_multisite()) {
        throw new LogicException('skipped: not a multisite');
    }

    $stylesheet = get_option('stylesheet');
    $domain = get_network()->domain;
    $site_id = wpmu_create_blog($domain, get_network()->path . 'waterfall-sync-test-' . time() . '/', 'Sync test', get_current_user_id());
    waterfall_assert(is_int($site_id), 'the test site could not be created');

    try {
        switch_to_blog($site_id);
        switch_theme($stylesheet);
        set_theme_mod('nav_menu_locations', ['header-menu' => 12345]);
        set_theme_mod('custom_css_post_id', 54321);
        set_theme_mod('custom_logo', 777);
        set_theme_mod('waterfall_customizer', ['footer_logo' => 888, 'logo_mobile' => 999, 'only_on_target' => 'kept']);
        update_option('waterfall_options', ['only_on_target' => 'kept']);
        restore_current_blog();

        $source_mods = get_theme_mods();
        $source_options = (array) get_option('waterfall_options', []);

        $ajax = new Waterfall_Ajax();
        waterfall_assert($ajax->sync_sites([$site_id]) === 1, 'the test site is not synchronized');

        switch_to_blog($site_id);
        $mods = get_option('theme_mods_' . $stylesheet);
        $options = get_option('waterfall_options');
        restore_current_blog();

        waterfall_assert(($mods['nav_menu_locations'] ?? null) === ['header-menu' => 12345], 'the menu locations are overwritten');
        waterfall_assert(($mods['custom_css_post_id'] ?? null) === 54321, 'the additional css post is overwritten');
        waterfall_assert(($mods['custom_logo'] ?? null) === 777, 'the custom logo is overwritten');
        waterfall_assert(($mods['waterfall_customizer']['footer_logo'] ?? null) === 888, 'the footer logo is overwritten');
        waterfall_assert(($mods['waterfall_customizer']['logo_mobile'] ?? null) === 999, 'the mobile logo is overwritten');
        waterfall_assert(($mods['waterfall_customizer']['only_on_target'] ?? null) === 'kept', 'settings of the site are removed');
        waterfall_assert(($options['only_on_target'] ?? null) === 'kept', 'options of the site are removed');

        foreach (['waterfall_layout', 'waterfall_colors', 'waterfall_typography'] as $key) {
            if (isset($source_mods[$key]) && is_array($source_mods[$key])) {
                foreach ($source_mods[$key] as $setting => $value) {
                    waterfall_assert(($mods[$key][$setting] ?? null) === $value, "the setting $key.$setting is not synchronized");
                }
            }
        }

        foreach ($source_options as $key => $value) {
            waterfall_assert(($options[$key] ?? null) === $value, "the option $key is not synchronized");
        }
    } finally {
        if (ms_is_switched()) {
            restore_current_blog();
        }

        require_once ABSPATH . 'wp-admin/includes/ms.php';
        wpmu_delete_blog($site_id, true);
    }
});

/**
 * Returns the module of the theme that switches settings with Elementor
 */
function waterfall_elementor_module()
{
    $modules = Waterfall::instance()->modules;

    if (empty($modules['elementor'])) {
        throw new LogicException('skipped: Elementor is not active');
    }

    return $modules['elementor'];
}

/**
 * Creates a page for the Elementor tests
 */
function waterfall_test_page(): int
{
    $post_id = wp_insert_post(['post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Waterfall test page']);
    waterfall_assert(is_int($post_id) && $post_id > 0, 'the test page could not be created');

    return $post_id;
}

/**
 * 2. Switching the settings keeps backslashes in the custom css of Elementor
 */
waterfall_test('a backslash in the Elementor custom css survives saving', function () {
    $elementor = waterfall_elementor_module();
    $post_id = waterfall_test_page();
    $css = '.icon:before { content: "\f101"; }';

    try {
        update_post_meta($post_id, '_elementor_page_settings', wp_slash(['custom_css' => $css]));
        update_post_meta($post_id, 'waterfall_meta', wp_slash(['header_disable' => true]));

        $elementor->save_page_settings_meta($post_id, 'waterfall_meta', '_elementor_page_settings');
        $settings = get_post_meta($post_id, '_elementor_page_settings', true);
        waterfall_assert(($settings['custom_css'] ?? null) === $css, 'the custom css is changed into ' . var_export($settings['custom_css'] ?? null, true));

        $elementor->save_page_settings_meta($post_id, '_elementor_page_settings', 'waterfall_meta');
        $settings = get_post_meta($post_id, '_elementor_page_settings', true);
        waterfall_assert(($settings['custom_css'] ?? null) === $css, 'the custom css is changed when saving from Elementor');
    } finally {
        wp_delete_post($post_id, true);
    }
});

/**
 * 3. The layout settings are copied from Waterfall to Elementor, and back
 */
waterfall_test('the layout settings copy both ways', function () {
    $elementor = waterfall_elementor_module();
    $post_id = waterfall_test_page();

    try {
        // From Waterfall to Elementor
        update_post_meta($post_id, 'waterfall_meta', ['header_disable' => true, 'footer_disable' => false]);
        $elementor->save_page_settings_meta($post_id, 'waterfall_meta', '_elementor_page_settings');
        $settings = get_post_meta($post_id, '_elementor_page_settings', true);
        waterfall_assert(($settings['header_disable'] ?? null) === 'yes', 'the disabled header is not copied to Elementor');
        waterfall_assert(($settings['footer_disable'] ?? null) === '', 'the footer is disabled in Elementor');

        // From Elementor to Waterfall
        update_post_meta($post_id, '_elementor_page_settings', ['header_disable' => '', 'footer_disable' => 'yes']);
        $elementor->save_page_settings_meta($post_id, '_elementor_page_settings', 'waterfall_meta');
        $meta = get_post_meta($post_id, 'waterfall_meta', true);
        waterfall_assert(($meta['header_disable'] ?? null) === false, 'the enabled header is not copied to Waterfall');
        waterfall_assert(($meta['footer_disable'] ?? null) === true, 'the disabled footer is not copied to Waterfall');
    } finally {
        wp_delete_post($post_id, true);
    }
});

/**
 * 4. Saving in WordPress copies the settings when the post types of Elementor were never saved
 */
waterfall_test('settings are copied without saved Elementor post types', function () {
    $elementor = waterfall_elementor_module();
    $post_id = waterfall_test_page();
    $saved = get_option('elementor_cpt_support', null);

    try {
        delete_option('elementor_cpt_support');
        update_post_meta($post_id, 'waterfall_meta', ['header_disable' => true]);

        $elementor->save_waterfall_meta($post_id);
        $settings = get_post_meta($post_id, '_elementor_page_settings', true);
        waterfall_assert(($settings['header_disable'] ?? null) === 'yes', 'the disabled header is not copied to Elementor');
    } finally {
        if ($saved !== null) {
            update_option('elementor_cpt_support', $saved);
        }

        wp_delete_post($post_id, true);
    }
});

foreach ($waterfall_tests as $name => $test) {
    try {
        $test();
        echo "PASS  $name\n";
    } catch (LogicException $exception) {
        echo "SKIP  $name (" . $exception->getMessage() . ")\n";
    } catch (Throwable $exception) {
        $waterfall_failures++;
        echo "FAIL  $name: " . $exception->getMessage() . "\n";
    }
}

exit($waterfall_failures ? 1 : 0);
