<?php
/**
 * Contains all functionalities which determine the display of this theme
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Waterfall_Ajax {

    /**
     * Theme settings with the ids of media, which differ for each site and are not synchronized
     */
    const SITE_SPECIFIC_SETTINGS = ['logo_transparent', 'logo_mobile', 'logo_mobile_transparent', 'footer_logo'];

    /**
     * Contains our private actions
     * @access private;
     */
    private $private;

    
    /**
     * Determines if we are syncing
     * @access public;
     */ 
    public $syncing = false;     
    
    /**
     * Constructor
     */
    public function __construct() {
        
        $this->private = ['sync_multisite_options'];
                
        // Execute our hooks
        $this->hook();   
        
    }

    /**
     * Executes our hooked ajax actions
     */
    private function hook() {

        // Private actions
        foreach( $this->private as $action ) {

            if( ! method_exists($this, $action) ) {
                continue;
            }

            add_action( 'wp_ajax_' . $action, [$this, $action] );

        }


        /** 
         * The sanitize_option filter strips out the values of our options while synchronizing 
         * because we have a custom hook in our register_settings at WP Custom Fields. Hence, we need to filter it out.
         */
        $current_theme   = get_option( 'stylesheet' );
        
        foreach( ['waterfall_options', 'theme_mods_' . $current_theme] as $option ) {

            add_filter( 'sanitize_option_' . $option, function( $value, $option, $original ) {

                // Only apply while synchronizing
                if( $this->syncing ) {
                    return $original;
                }

                return $value;

            }, 20, 3 );
        
        }

    }

    /**
     * Syncs our settings over multiple sites in the network - taking the current site as a measure.
     */
    public function sync_multisite_options() {

        check_ajax_referer( 'wp-custom-fields', 'nonce' );

        if( ! is_multisite() ) {
            wp_send_json_error( __('This site is not a multisite!', 'waterfall') );
        }

        // This overwrites the settings of other sites, hence only network administrators are allowed to do so
        if( ! current_user_can('manage_network_options') ) {
            wp_send_json_error( __('You are not allowed to synchronize the settings for this network.', 'waterfall') );
        }

        $this->sync_sites();

        wp_send_json_success( __('Succesfully synced the options for each site in the network', 'waterfall') );

    }

    /**
     * Copies the options and theme settings of Waterfall from the current site to the other sites in the network with the same theme.
     * The settings are merged into the settings of each site. Settings with ids, such as menus, logos and additional css, are kept.
     *
     * @param array|null $site_ids Limits the synchronization to these sites, such as for tests. By default, all sites are synchronized.
     *
     * @return int The number of sites that are updated
     */
    public function sync_sites( $site_ids = null ): int {

        // We are syncing
        $this->syncing  = true;
        $updated        = 0;

        $current        = get_current_blog_id();
        $current_theme  = get_option( 'stylesheet' );
        $sites          = is_array($site_ids) ? array_map('intval', $site_ids) : get_sites( ['fields' => 'ids', 'number' => 0] ); // Without a number, only the first 100 sites are returned

        $customizer     = self::get_synced_theme_mods( (array) get_option('theme_mods_' . $current_theme, []) );
        $options        = (array) get_option( 'waterfall_options', [] );

        foreach( $sites as $site ) {

            $theme = get_blog_option( $site, 'stylesheet' );

            // Only update options for sites that have the same theme activated
            if( $current_theme !== $theme ) {
                continue;
            }

            // Skip our current site
            if( $current === $site ) {
                continue;
            }

            // The settings are merged into the existing settings of each site, so settings that are not synced are kept
            $site_options   = get_blog_option( $site, 'waterfall_options', [] );
            $site_mods      = get_blog_option( $site, 'theme_mods_' . $theme, [] );
            $site_options   = is_array($site_options) ? $site_options : [];
            $site_mods      = is_array($site_mods) ? $site_mods : [];

            foreach( $customizer as $key => $value ) {
                $site_mods[$key] = is_array($value) && isset($site_mods[$key]) && is_array($site_mods[$key]) ? array_merge($site_mods[$key], $value) : $value;
            }

            update_blog_option( $site, 'waterfall_options', array_merge($site_options, $options) );
            update_blog_option( $site, 'theme_mods_' . $theme, $site_mods );
            $updated++;

        }

        // Reset that we are syncing
        $this->syncing  = false;

        return $updated;

    }

    /**
     * Returns the theme settings that are synchronized: only the settings of Waterfall itself, without the media fields
     * (such as the logos), since these contain the ids of attachments, which differ for each site. Settings of WordPress,
     * such as the menu locations, custom logo and the post with additional css, also contain ids and are not synchronized.
     *
     * @param array $mods The theme settings of the current site
     *
     * @return array The settings to synchronize
     */
    public static function get_synced_theme_mods( array $mods ): array {

        $synced = [];

        foreach( $mods as $key => $value ) {

            if( ! is_string($key) || ! ( strpos($key, 'waterfall_') === 0 || in_array($key, ['woocommerce', 'bbpress'], true) ) ) {
                continue;
            }

            if( is_array($value) ) {
                $value = array_diff_key( $value, array_flip(self::SITE_SPECIFIC_SETTINGS) );
            }

            $synced[$key] = $value;

        }

        return $synced;

    }
    
}