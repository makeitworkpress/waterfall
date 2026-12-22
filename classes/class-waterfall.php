<?php
/**
 * This class boots up the necessary theme functions
 */

defined("ABSPATH") or die("Go eat veggies!");

class Waterfall
{
    /**
     * Contains the ajax object, responsible for adding ajax functionalities
     *
     * @access public
     */
    public $ajax;

    /**
     * Contains the block theme object, which turns Waterfall into a block theme if this is enabled
     *
     * @access public
     */
    public $block_theme;

    /**
     * Contains the schema object, which adds the structured data of the theme as JSON-LD
     *
     * @access public
     */
    public $schema;

    /**
     * Contains the configurations object, containing all configurations for this theme
     *
     * @access public
     */
    public $config;

    /**
     * Determines whether a class has already been instanciated.
     *
     * @access private
     */
    private static $instance = null;

    /**
     * Contains the intialized vendor and plugin modules
     * @var array
     * @access public
     */
    public $modules;

    /**
     * Contains the view object that determines the display of templates and associated data
     *
     * @access public
     */
    public $view;

    /**
     * Gets the single instance. Applies Singleton Pattern
     */
    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Constructor. This allows the class to be only initialized once.
     */
    private function __construct()
    {
        // Sets our languages, deferred to after_setup_theme to avoid triggering translations too early
        $this->load_languages();

        // Loads utilityFunctions and other static dependencies
        $this->require_dependencies();

        // Turns the theme into a block theme, if enabled. This is done as early as possible, as WordPress checks this before the init hook
        $this->block_theme = new Waterfall_Block_Theme();

        // Boot the updater
        $this->boot_updater();

        // Loads and executes configurations, deferred to init
        $this->configure();

        // Flush rewrite rules
        $this->flush_rewrite_rules();

        // Setup Ajax related functions
        $this->setup_ajax();

        // Setup the view - loading templates, components and modifiying the front-end
        $this->setup_view();

        // Adds the structured data of the theme, such as the website and the main post, to the JSON-LD of the components
        $this->schema = new Waterfall_Schema();

        // Setup WooCommerce related functions
        $this->setup_woocommerce();

        // Setup bbPress related functions
        $this->setup_bbpress();

        // Setup Events Calendar related functions
        $this->setup_events_calendar();

        // Adapt some of the customizer sections
        $this->adapt_customizer();

        // Setup supportive functions for deprecated functionalities
        $this->deprecated_support();

        // Enable optimizations
        $this->enable_optimizations();
    }

    /**
     * Retrieves the theme configurations
     *
     * @deprecated 4.0.0 Use the public config property instead. Kept for child themes that may still call it.
     */
    public function getConfig()
    {
        _deprecated_function(__METHOD__, "4.0.0", "Waterfall::instance()->config");
        return $this->config;
    }

    /**
     * Loads our translations before loading anything else
     */
    private function load_languages()
    {
        if (is_dir(get_stylesheet_directory() . "/languages")) {
            $path = get_stylesheet_directory() . "/languages";
        } else {
            $path = get_template_directory() . "/languages";
        }

        load_theme_textdomain(
            "waterfall",
            apply_filters("waterfall_language_path", $path),
        );

        $this->load_early_translations();
    }

    /**
     * Our configurations are translated before after_setup_theme, as child themes and plugins adapt them from that moment.
     * WordPress gives a notice if translations are loaded just-in-time that early, so the same file is loaded explicitly here.
     */
    private function load_early_translations()
    {
        global $l10n, $wp_textdomain_registry;

        if (
            is_textdomain_loaded("waterfall") ||
            !is_object($wp_textdomain_registry) ||
            !method_exists($wp_textdomain_registry, "get")
        ) {
            return;
        }

        $locale = determine_locale();
        $path = $wp_textdomain_registry->get("waterfall", $locale);

        if ($path) {
            // Files in the general languages directory of WordPress are prefixed with the domain
            $in_theme =
                strpos($path, trailingslashit(get_template_directory())) === 0 ||
                strpos($path, trailingslashit(get_stylesheet_directory())) === 0;
            $file = $path . ($in_theme ? "" : "waterfall-") . $locale . ".mo";

            if (load_textdomain("waterfall", $file, $locale)) {
                return;
            }
        }

        // There is no translation for this locale. WordPress sets the same value after a failed just-in-time load.
        if (!isset($l10n["waterfall"])) {
            $l10n["waterfall"] = new NOOP_Translations();
        }
    }

    /**
     * Loads utilityFunctions and other static dependencies
     *  Include basic utility functions, so that these are available throughout the theme
     */
    private function require_dependencies()
    {
        require_once get_template_directory() . "/functions/utilities.php";
    }

    /**
     * Enables our theme to be updated through an external repository, in this case github
     */
    private function boot_updater()
    {
        $this->modules["updater"] = MakeitWorkPress\WP_Updater\Boot::instance();
        $this->modules["updater"]->add([
            "source" => "https://github.com/makeitworkpress/waterfall",
            "type" => "theme",
        ]);
    }

    /**
     * Flush our rewrite rules for new posts
     */
    private function flush_rewrite_rules()
    {
        add_action("after_switch_theme", function () {
            flush_rewrite_rules();
        });

        // Post types and taxonomies added or changed in the options need new rewrite rules, which WordPress builds when these are deleted
        $types_changed = function ($old_value, $value = null) {
            $old_value = is_array($old_value) ? $old_value : [];
            $value = is_array($value) ? $value : [];

            foreach (["post_types", "taxonomies"] as $type) {
                if (($old_value[$type] ?? []) != ($value[$type] ?? [])) {
                    delete_option("rewrite_rules");
                    return;
                }
            }
        };

        add_action("update_option_waterfall_options", $types_changed, 10, 2);
        add_action("add_option_waterfall_options", function ($option, $value) use ($types_changed) {
            $types_changed([], $value);
        }, 10, 2);

        // Post types and taxonomies with a slug that is too long can't be registered by WordPress
        add_action("admin_notices", function () {
            if (!current_user_can("manage_options")) {
                return;
            }

            foreach (wf_get_invalid_type_slugs() as $slug => $max) {
                echo '<div class="notice notice-error"><p>' .
                    sprintf(
                        esc_html__('Waterfall: the post type or taxonomy "%1$s" is not registered, because its slug has more than %2$d characters. Change its slug in the Types settings of Waterfall.', "waterfall"),
                        esc_html($slug),
                        (int) $max,
                    ) .
                    "</p></div>";
            }
        });
    }

    /**
     * Initializes our ajax actions
     */
    private function setup_ajax()
    {
        $this->ajax = new Waterfall_Ajax();
    }

    /**
     * Initializes the view component so components and templates are load and additional settings are added
     */
    private function setup_view()
    {
        $this->view = new Waterfall_View();

        // The tagline of the site describes the front page. Other pages get their description from an SEO plugin.
        add_action("wp_head", [$this, "meta_description"], 1);
    }

    /**
     * Prints the tagline of the site as the meta description of the front page, unless an SEO plugin adds descriptions
     */
    public function meta_description()
    {
        $seo_plugin = defined("WPSEO_VERSION") || defined("RANK_MATH_VERSION") || defined("AIOSEO_VERSION") || defined("SEOPRESS_VERSION") || defined("THE_SEO_FRAMEWORK_VERSION");
        $description = is_front_page() && !$seo_plugin ? get_bloginfo("description", "display") : "";
        $description = apply_filters("waterfall_meta_description", $description);

        if ($description) {
            echo '<meta name="description" content="' . esc_attr(wp_strip_all_tags($description)) . '" />' . "\n";
        }
    }

    /**
     * Initializes the optimizations component
     */
    private function enable_optimizations()
    {
        $optimizations = wf_get_data("options", "optimize");

        if (is_array($optimizations)) {
            $this->modules[
                "optimize"
            ] = new MakeitWorkPress\WP_Optimize\Optimize($optimizations);
        }
    }

    /**
     * Initializes all WooCommerce related functions
     */
    private function setup_woocommerce()
    {
        if (class_exists("WooCommerce")) {
            $this->modules["woocommerce"] = new Plugins\Waterfall_WooCommerce();
        }
    }

    /**
     * Provides bbPress compatibility
     */
    private function setup_bbpress()
    {
        if (class_exists("bbPress")) {
            $this->modules["bbPress"] = new Plugins\Waterfall_bbPress();
        }
    }

    /**
     * Initializes all Elementor Related functions
     */
    private function setup_elementor()
    {
        if (did_action("elementor/loaded")) {
            $this->modules["elementor"] = new Plugins\Waterfall_Elementor(
                $this->config->configurations,
            );
        }
    }

    /**
     * Initializes all Event Calendar Related functions
     */
    private function setup_events_calendar()
    {
        if (class_exists("Tribe__Events__Main")) {
            $this->modules["events"] = new Plugins\Waterfall_Events();
        }
    }

    /**
     * Adapt some of the customizer sections with custom names
     */
    private function adapt_customizer()
    {
        // The block theme does not use the customizer for its lay-out
        if (wf_is_block_theme()) {
            return;
        }

        add_action(
            "customize_register",
            function ($wp_customize) {
                // These sections may be removed by plugins or child themes
                $background = $wp_customize->get_section("background_image");
                if ($background) {
                    $background->title = __("Background", "waterfall");
                    $background->priority = 110;
                }

                $front_page = $wp_customize->get_section("static_front_page");
                if ($front_page) {
                    $front_page->title = __("General", "waterfall");
                    $front_page->priority = 1;
                }

                $wp_customize->remove_section("colors");
            },
            20,
        );

        add_action("customize_preview_init", [$this, "customizer_preview_scripts"]);
    }

    /**
     * Adds live preview scripts for customizer settings that can not be handled by a selector of wp-custom-fields
     */
    public function customizer_preview_scripts()
    {
        $settings = [];

        foreach (array_keys(wf_get_post_types(true, true)) as $type) {
            $settings[] = "waterfall_layout[" . $type . "_footer_comments_reply]";
        }

        if (!$settings) {
            return;
        }

        /**
         * The reply title also contains the cancel reply link, and the comment-reply script expects the title text to be the first text node.
         * Hence, only this text node is updated.
         */
        $script =
            "( function( api ) {
            " . wp_json_encode($settings) . ".forEach( function( setting ) {
                api( setting, function( value ) {
                    value.bind( function( newValue ) {
                        document.querySelectorAll( '.main-footer .comment-reply-title' ).forEach( function( title ) {
                            var text = new DOMParser().parseFromString( newValue, 'text/html' ).body.textContent;

                            if( title.firstChild && title.firstChild.nodeType === Node.TEXT_NODE ) {
                                title.firstChild.textContent = text + title.firstChild.textContent.match( /\s*$/ )[0];
                            } else {
                                title.insertBefore( document.createTextNode( text ), title.firstChild );
                            }
                        } );
                    } );
                } );
            } );
        } )( wp.customize );";

        wp_add_inline_script("customize-preview", $script);
    }

    /**
     * Supportive functions for deprecated functionalities
     */
    private function deprecated_support()
    {
        /**
         * Older themes still use the customizer value for the main logo, and before version 2.3.9, the layout was saved under
         * the customizer theme mod. These values are transferred once, so a logo or layout that is removed afterwards stays removed.
         */
        if (!get_theme_mod("waterfall_migrated_customizer")) {
            $logo = wf_get_data("customizer", "logo");
            if ($logo && !get_theme_mod("custom_logo")) {
                set_theme_mod("custom_logo", $logo);
            }

            $updated_layout_ids = [
                "layout",
                "layout_width",
                "layout_boxed_width",
                "border_radius",
                "layout_elementor_padding_top",
                "layout_elementor_padding_bottom",
            ];

            // Only transfer the old values if none of the new values are set
            if (!array_filter(wf_get_data("layout", $updated_layout_ids))) {
                $original_layout_values = wf_get_data("customizer", $updated_layout_ids);

                // Without any original values there is nothing to transfer
                if (array_filter($original_layout_values)) {
                    $customizer_values = wf_get_data("layout");

                    foreach ($original_layout_values as $key => $value) {
                        $customizer_values[$key] = $value;
                    }

                    set_theme_mod("waterfall_layout", $customizer_values);
                }
            }

            set_theme_mod("waterfall_migrated_customizer", true);
        }

        /**
         * Before 2.7.9, meta keys for visibility, transparent headers and more were stored in a key with a boolean value.
         * After, they are stored as single values without an extra key. This is converted in batches in the admin.
         */
        if (!get_option("waterfall_updated_meta")) {
            add_action("admin_init", [$this, "convert_legacy_meta"]);
        }
    }

    /**
     * Converts the post meta of before version 2.7.9 for a batch of posts (of any status), and marks the conversion as done
     * after the last batch. A lock prevents simultaneous requests from converting the same batch.
     */
    public function convert_legacy_meta()
    {
        global $wpdb;

        $batch = 50;
        $lock = (int) get_option("waterfall_updated_meta_lock", 0);

        if ($lock && $lock > time() - 300) {
            return;
        }

        // Adding an option fails if it exists, so only one request gets the lock. A lock older than five minutes is left by a failed request.
        if ($lock) {
            delete_option("waterfall_updated_meta_lock");
        }

        if (!add_option("waterfall_updated_meta_lock", time(), "", false)) {
            return;
        }

        $last = (int) get_option("waterfall_updated_meta_last", 0);
        $post_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = 'waterfall_meta' AND post_id > %d ORDER BY post_id ASC LIMIT %d",
                $last,
                $batch,
            ),
        );

        $updated_meta_array = [
            "content_width" => "full",
            "transparent_header" => "transparent",
            "header_disable" => "disable",
            "footer_disable" => "disable",
            "content_header_disable" => "disable",
            "content_sidebar_disable" => "disable",
            "content_related_disable" => "disable",
            "content_footer_disable" => "disable",
        ];

        foreach ($post_ids as $post_id) {
            $post_id = (int) $post_id;
            $waterfall_meta = get_post_meta($post_id, "waterfall_meta", true);

            // Posts without meta do not need to be converted
            if (!is_array($waterfall_meta) || !$waterfall_meta) {
                continue;
            }

            $converted = false;

            foreach ($updated_meta_array as $key => $subkey) {
                if (isset($waterfall_meta[$key]) && is_array($waterfall_meta[$key]) && array_key_exists($subkey, $waterfall_meta[$key])) {
                    $waterfall_meta[$key] = $waterfall_meta[$key][$subkey];
                    $converted = true;
                }
            }

            if (!$converted) {
                continue;
            }

            update_post_meta($post_id, "waterfall_meta", wp_slash($waterfall_meta));

            if (did_action("elementor/loaded")) {
                $elementor_page_meta = get_post_meta($post_id, "_elementor_page_settings", true);
                $elementor_page_meta = is_array($elementor_page_meta) ? $elementor_page_meta : [];

                foreach ($updated_meta_array as $meta_key => $subkey) {
                    if (array_key_exists($meta_key, $waterfall_meta)) {
                        $elementor_page_meta[$meta_key] = $waterfall_meta[$meta_key] ? "yes" : "";
                    }
                }

                update_post_meta($post_id, "_elementor_page_settings", wp_slash($elementor_page_meta));
            }
        }

        if (count($post_ids) < $batch) {
            update_option("waterfall_updated_meta", true);
            delete_option("waterfall_updated_meta_last");
        } else {
            update_option("waterfall_updated_meta_last", (int) end($post_ids), false);
        }

        delete_option("waterfall_updated_meta_lock");
    }

    /**
     * Loads and set-up our configurations
     */
    private function configure()
    {
        // Load our basic configurations file. The customizer settings, such as the lightbox, are not used by the block theme.
        $block_theme = wf_is_block_theme();
        $lightbox = $block_theme ? false : wf_get_data("customizer", "lightbox");
        $sidebars = wf_get_data("layout", "footer_sidebars")
            ? wf_get_data("layout", "footer_sidebars")
            : "third";
        $slider = wf_get_data("woocommerce", "product_content_slider");

        // The above variables are used in below configuratoins
        require_once get_template_directory() . "/configurations/enqueue.php";
        require_once get_template_directory() . "/configurations/register.php";

        $configurations = [
            "elementor" => [
                "Views\Elementor_Widgets\Breadcrumbs",
                "Views\Elementor_Widgets\Terms",
            ],
            "enqueue" => $enqueue,
            "register" => $register,
            "options" => [],
        ];

        // The custom fields options are only loaded in admin or customizer contexts to ensure better front-end performance
        if (is_admin()) {
            // Load the custom fields configuration files
            require_once get_template_directory() .
                "/configurations/options.php";
            require_once get_template_directory() .
                "/configurations/postmeta.php";

            $configurations["options"] = [
                "params" => [
                    "google_maps_key" => wf_get_data("options", "maps_api_key"),
                ],
                "post_meta" => ["frame" => "meta", "fields" => $postmeta],
                "options" => ["frame" => "options", "fields" => $options],
            ];

            // The lay-out settings of posts are replaced by the templates of the site editor
            if ($block_theme) {
                unset($configurations["options"]["post_meta"]);
            }
        }

        // The custom fields options are only loaded in admin or customizer contexts to ensure better front-end performance
        // The block theme uses the site editor instead of the customizer
        if (is_customize_preview() && !$block_theme) {
            require_once get_template_directory() .
                "/configurations/customizer.php";

            $configurations["options"]["customizer_general"] = [
                "frame" => "customizer",
                "fields" => $customizer,
            ];
            $configurations["options"]["colors_panel"] = [
                "frame" => "customizer",
                "fields" => $colors,
            ];
            $configurations["options"]["layout_panel"] = [
                "frame" => "customizer",
                "fields" => $layout,
            ];
            $configurations["options"]["typography_panel"] = [
                "frame" => "customizer",
                "fields" => $typography,
            ];

            // Woocommerce configurations
            if (class_exists("WooCommerce")) {
                require_once get_template_directory() . "/configurations/customizer/woocommerce.php";
                $configurations["options"]["woocommerce"] = [
                    "frame" => "customizer",
                    "fields" => $woocommerce,
                ];
            }

            // bbPress configurations
            if (class_exists("bbPress")) {
                require_once get_template_directory() . "/configurations/customizer/bbpress.php";
                $configurations["options"]["bbpress"] = [
                    "frame" => "customizer",
                    "fields" => $bbpress,
                ];
            }
        }

        /**
         * Set-up our configurations
         */
        $this->config = new MakeitWorkPress\WP_Config\Config($configurations);

        /**
         * The execution of our configurations is hooked in after_setup_theme,
         * so (child) themes can add configurations if they want on an earlier point.
         * This executes all our custom modules, such as custom fields and post types
         */
        add_action("after_setup_theme", [$this, "execute_configuration"], 10);
    }

    /**
     * Executes all configuration registrations, so that the configurations have effect. This is hooked on after_theme_setup.
     *
     * @param string $type If defined, executes a specific registration, otherwise executes all
     */
    public function execute_configuration($type = "")
    {
        /**
         * General filter for changing configurations upon execution.
         * Filtered here so it is accessible by external code
         */
        $this->config = apply_filters(
            "waterfall_configurations",
            $this->config,
        );

        /**
         * Execute our class actions
         */
        $methods = apply_filters("waterfall_execute_methods", [
            "enqueue" => "MakeitWorkPress\WP_Enqueue\Enqueue",
            "register" => "MakeitWorkPress\WP_Register\Register",
            "routes" => "MakeitWorkPress\WP_Router\Router",
            "options" => "MakeitWorkPress\WP_Custom_Fields\Framework",
        ]);

        /**
         * Loop through our configurations and execute given methods
         */
        foreach ($this->config->configurations as $key => $configurations) {
            // If we have a type executed, it should match a key
            if ($type && $type != $key) {
                continue;
            }

            // The method should be set
            if (!isset($methods[$key])) {
                continue;
            }

            // And the class should exist
            if (!class_exists($methods[$key])) {
                continue;
            }

            if ($key === "options") {
                // Custom Fields framework
                $params = isset(
                    $this->config->configurations["options"]["params"],
                )
                    ? $this->config->configurations["options"]["params"]
                    : [];
                $custom_fields = MakeitWorkPress\WP_Custom_Fields\Framework::instance(
                    $params,
                );

                // Walk through all the option types for the back-end
                if (is_admin() || is_customize_preview()) {
                    foreach (
                        $this->config->configurations["options"]
                        as $key => $options
                    ) {
                        if( $key === 'params' || ! isset($options['frame']) || ! isset($options['fields']) ) {
                            continue;
                        }

                        // The block theme does not use the customizer, also not for settings added by plugins and child themes
                        if( $options['frame'] === 'customizer' && wf_is_block_theme() ) {
                            continue;
                        }

                        $custom_fields->add(
                            $options["frame"],
                            $options["fields"],
                        );
                    }
                }
            } else {
                $this->modules[$key] = new ($methods[$key])(
                    $this->config->configurations[$key],
                );
            }
        }

        /**
         * Save our additional post types to the database, so we can modify them later
         * This is done on this location because before the configurations are executed, these post types are not available.
         */
        if (is_admin()) {
            $this->save_post_types();
        }

        /**
         * Setup Elementor related functions
         * The function is hooked at this point, so that configuration from child themes are still taken into account
         */
        $this->setup_elementor();
    }

    /**
     * Saves the available public post types to the database so we can access them at an earlier point, such as in the configurations
     */
    private function save_post_types()
    {
        add_action(
            "init",
            function () {
                $commons = apply_filters("waterfall_exlude_post_types", [
                    "attachment",
                    "elementor_library",
                    "product",
                    "tribe_events",
                    "affiliate-links",
                    "forum",
                    "topic",
                    "reply",
                    "e-landing-page",
                ]);
                $initial = get_post_types(["public" => true]);
                $types = [];

                // Exlude common post types
                foreach ($commons as $common) {
                    unset($initial[$common]);
                }

                foreach ($initial as $type) {
                    $object = get_post_type_object($type);

                    $types[$type]["singular"] = $object->labels->singular_name;
                    $types[$type]["name"] = $object->labels->name;
                }

                update_option("waterfall_post_types", $types);
            },
            20,
        );
    }
}
