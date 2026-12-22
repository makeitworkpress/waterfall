<?php
/**
 * Turns Waterfall into a block theme, if this is enabled under Theme Options, General.
 *
 * WordPress considers a theme a block theme if it has a templates/index.html file. Because this is a setting per site,
 * and the same theme files are shared by all sites of a multisite network, that file is not present in the theme.
 * Instead, the path to it is mapped to the block-theme folder of the theme, which also contains the theme.json.
 * As a result, Waterfall stays a classic PHP theme when the setting is disabled, also for code that runs without the theme.
 *
 * The other block templates are in the templates folder (next to the PHP templates) and the template parts in the parts folder,
 * as WordPress only reads them from these folders. They are only used by block themes, so they don't affect the classic theme.
 */
defined('ABSPATH') or die('Go eat veggies!');

class Waterfall_Block_Theme
{
    /**
     * The folder within the theme with the files that turn it into a block theme
     */
    const FOLDER = 'block-theme';

    /**
     * The theme files that are mapped to the block theme folder
     */
    const FILES = ['templates/index.html', 'theme.json'];

    /**
     * Whether the block theme is enabled. Determined once per request.
     *
     * @var bool|null
     */
    private static $enabled = null;

    /**
     * Sets up the block theme if it is enabled
     */
    public function __construct()
    {
        if (self::is_enabled()) {
            add_filter('theme_file_path', [$this, 'theme_file_path'], 10, 2);
            add_action('init', [$this, 'register_templates']);
            add_action('init', [$this, 'register_patterns']);

            // The styles of the customizer and the lay-out settings of posts are replaced by the global styles of the site editor
            add_filter('pre_option_wpcf_customizer_css_fields', '__return_empty_array');
            add_filter('get_post_metadata', [$this, 'remove_post_styles'], 10, 3);
            add_action('after_setup_theme', [$this, 'theme_support'], 20);
            add_filter('body_class', [$this, 'body_class']);
            add_action('wp_enqueue_scripts', [$this, 'global_styles_order'], 999);
        }

        // WordPress determines whether a theme is a block theme once and caches it, also before the theme is loaded
        $this->refresh_theme_cache();
    }

    /**
     * Whether the block theme is enabled for the current site
     *
     * @return bool
     */
    public static function is_enabled(): bool
    {
        if (self::$enabled === null) {
            /**
             * Allows child themes and plugins to enable or disable the block theme, regardless of the setting.
             * Child themes are loaded before the parent theme, so they can add this filter in their functions.php.
             *
             * @param bool $enabled Whether the block theme is enabled under Theme Options, General.
             */
            $options = get_option('waterfall_options');

            self::$enabled = (bool) apply_filters('waterfall_block_theme', is_array($options) && !empty($options['block_theme']));
        }

        return self::$enabled;
    }

    /**
     * Maps the files that make Waterfall a block theme to the block theme folder.
     * A child theme with its own file, such as a theme.json, keeps using that file.
     *
     * @param string $path The path to the file
     * @param string $file The file that was requested, relative to the theme folder
     *
     * @return string The path to the file
     */
    public function theme_file_path($path, $file)
    {
        if (!in_array($file, self::FILES, true) || (is_string($path) && file_exists($path))) {
            return $path;
        }

        return get_template_directory() . '/' . self::FOLDER . '/' . $file;
    }

    /**
     * WordPress caches whether a theme is a block theme, which may be determined before this theme was loaded.
     * When the cached value is outdated, such as after changing the setting, the cache of the theme is cleared.
     */
    private function refresh_theme_cache()
    {
        $theme = wp_get_theme();

        // Child themes with their own index template are always block themes
        $is_block_theme = self::is_enabled();
        foreach (['templates/index.html', 'block-templates/index.html'] as $file) {
            if (is_readable(get_stylesheet_directory() . '/' . $file)) {
                $is_block_theme = true;
            }
        }

        if ($theme->is_block_theme() === $is_block_theme) {
            return;
        }

        $theme->cache_delete();

        if ($theme->parent()) {
            $theme->parent()->cache_delete();
        }

        wp_clean_theme_json_cache();
    }

    /**
     * Registers the index template. It can not be a file in the templates folder, as WordPress would always consider Waterfall a block theme.
     * Child themes may provide their own templates/index.html, which takes precedence over this template.
     */
    public function register_templates()
    {
        $file = get_template_directory() . '/' . self::FOLDER . '/templates/index.html';

        if (!function_exists('register_block_template') || !is_readable($file)) {
            return;
        }

        $template = register_block_template('waterfall//index', [
            'title'         => _x('Index', 'Template name', 'waterfall'),
            'description'   => __('Displays posts, and is used when no other template is available.', 'waterfall'),
            'content'       => (string) file_get_contents($file)
        ]);

        self::set_default_template($template);
    }

    /**
     * Registers the patterns that are used by the templates. Patterns are used for texts, because templates can not be translated.
     */
    public function register_patterns()
    {
        if (!function_exists('register_block_pattern')) {
            return;
        }

        $title = [
            'attributes'    => ['class' => 'page-title nothing-title'],
            'tag'           => 'h1',
            'title'         => __('Woops! Nothing found here...', 'waterfall')
        ];

        $description = [
            'archive'       => false,
            'attributes'    => ['class' => 'nothing-description'],
            'description'   => __('Try visiting another page or searching.', 'waterfall')
        ];

        register_block_pattern('waterfall/nothing-found', [
            'title'         => __('Nothing Found', 'waterfall'),
            'description'   => __('The title section of pages that are not found, with a search form.', 'waterfall'),
            'inserter'      => false,
            'templateTypes' => ['404'],
            'content'       => $this->section(
                ['tag' => 'header', 'attributes' => ['class' => 'main-header nothing-header']],
                [
                    '<!-- wp:wpc/title ' . wp_json_encode($title) . ' /-->',
                    '<!-- wp:wpc/description ' . wp_json_encode($description) . ' /-->',
                    '<!-- wp:wpc/search /-->'
                ]
            )
        ]);
    }

    /**
     * Returns the block markup for a section block of WP Components, with the given blocks as inner blocks
     *
     * @param array $attributes The attributes of the section
     * @param array $blocks     The block markup within the section
     *
     * @return string The block markup
     */
    private function section(array $attributes, array $blocks)
    {
        return '<!-- wp:wpc/section ' . wp_json_encode($attributes) . " -->\n" . implode("\n", $blocks) . "\n<!-- /wp:wpc/section -->";
    }

    /**
     * Removes the styles of the lay-out settings of posts, as these settings are not available with the block theme
     *
     * @param mixed  $value     The value of the meta data, null by default
     * @param int    $object_id The id of the post
     * @param string $meta_key  The meta key
     *
     * @return mixed The value of the meta data
     */
    public function remove_post_styles($value, $object_id, $meta_key)
    {
        return $meta_key === 'wpcf_singular_css_fields' ? [[]] : $value;
    }

    /**
     * WordPress marks every registered template as custom template, because it checks the name including the namespace.
     * Custom templates can be selected for each post, so templates of the template hierarchy, such as single-{post_type}, are marked as such.
     * Child themes and plugins can use this for the templates they register.
     *
     * @param WP_Block_Template|WP_Error $template The registered template
     */
    public static function set_default_template($template)
    {
        if (!$template instanceof WP_Block_Template) {
            return;
        }

        if (array_key_exists($template->slug, get_default_block_template_types()) || preg_match('/^(single|archive|taxonomy)-[a-z0-9_-]+$/', $template->slug)) {
            $template->is_custom = false;
        }
    }

    /**
     * Adapts the theme support for the block theme. Customizer specific features are not used by the site editor.
     */
    public function theme_support()
    {
        remove_theme_support('custom-background');
        remove_theme_support('customize-selective-refresh-widgets');

        // The styles of the theme are used within the editor, so the editor matches the front-end
        add_theme_support('editor-styles');
        add_editor_style('assets/css/waterfall.min.css');
    }

    /**
     * Loads the global styles of the site editor after the other stylesheets, such as the theme stylesheet.
     * Changes made under Styles in the site editor then take precedence over the default styles of the theme.
     */
    public function global_styles_order()
    {
        $styles = wp_styles();
        $index  = array_search('global-styles', $styles->queue, true);

        if ($index === false) {
            return;
        }

        unset($styles->queue[$index]);
        $styles->queue[] = 'global-styles';
        $styles->queue = array_values($styles->queue);
    }

    /**
     * Adds body classes for the block theme
     *
     * @param array $classes The body classes
     *
     * @return array The body classes
     */
    public function body_class($classes)
    {
        $classes = is_array($classes) ? $classes : [];

        // The default sidebar class makes full width blocks span the whole screen, as with the classic theme
        $classes[] = 'waterfall-block-theme';
        $classes[] = apply_filters('waterfall_sidebar_class', 'waterfall-default-sidebar');

        return $classes;
    }
}
