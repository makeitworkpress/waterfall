<?php
/**
 * Contains all bbPress related options
 */
namespace Plugins;
use Waterfall_Base as Waterfall_Base;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Waterfall_bbPress extends Waterfall_Base {

    /**
     * Initialize our WooCommerce functions
     */
    public function initialize() { 
        
        $this->actions      = [
            ['template_redirect', 'restrict_private', 1]
        ];

        $this->filters      = [
            ['bbp_get_bbpress_template', 'modify_template'],
            ['request', 'restrict_private_feeds', 9] // bbPress outputs its feeds in the request filter, at priority 10
        ];

    } 
    

    /**
     * Adds support for arrow and dot navigation in the carousel
     * 
     * @param Array {$args} The template arguments
     * @return Array {$args} The modified template arguments
     */
    public function modify_template( $args ) {
        
        array_unshift($args, 'templates/bbpress/bbpress-template.php');
        
        return $args;

    }

    /**
     * Sends visitors that are not logged-in to the login page if the forums, topics, replies or profiles they request are private.
     * This runs before any page or feed is rendered, so it also applies to feeds, block themes and templates of other plugins,
     * such as the single templates of Elementor Pro.
     */
    public function restrict_private() {

        if( is_user_logged_in() ) {
            return;
        }

        $this->redirect_private( self::get_requested_types() );

    }

    /**
     * Sends visitors that are not logged-in to the login page if they request a feed of bbPress and the forums are private.
     * bbPress outputs its feeds while parsing the request, before the template_redirect hook.
     *
     * @param array $query_vars The query variables of the request
     * @return array The unchanged query variables
     */
    public function restrict_private_feeds( $query_vars ) {

        if( ! is_array($query_vars) || empty($query_vars['feed']) || is_user_logged_in() ) {
            return $query_vars;
        }

        $post_types = isset($query_vars['post_type']) ? (array) $query_vars['post_type'] : [];
        $bbpress    = [
            function_exists('bbp_get_forum_post_type') ? bbp_get_forum_post_type() : 'forum',
            function_exists('bbp_get_topic_post_type') ? bbp_get_topic_post_type() : 'topic',
            function_exists('bbp_get_reply_post_type') ? bbp_get_reply_post_type() : 'reply'
        ];
        $view       = function_exists('bbp_get_view_rewrite_id') ? bbp_get_view_rewrite_id() : 'bbp_view';

        if( array_intersect($post_types, $bbpress) || ! empty($query_vars[$view]) ) {
            $this->redirect_private( ['forum_archive', 'forum', 'topic', 'reply'] );
        }

        return $query_vars;

    }

    /**
     * Redirects to the login page if one of the given bbPress types is private
     *
     * @param array $types The types of the request, such as forum or topic
     */
    private function redirect_private( array $types ) {

        if( ! $types ) {
            return;
        }

        // The setting is read from the saved theme settings, as block themes do not use the theme settings for their display
        $mods       = get_option( 'theme_mods_' . get_option('stylesheet'), [] );
        $settings   = isset($mods['bbpress']) && is_array($mods['bbpress']) ? $mods['bbpress'] : [];
        $private    = false;

        foreach( $types as $type ) {
            if( ! empty($settings[$type . '_private']) ) {
                $private = true;
                break;
            }
        }

        if( ! apply_filters('waterfall_bbpress_is_private', $private, $types) ) {
            return;
        }

        do_action( 'waterfall_bbpress_private_redirect', $types );

        $request = isset($_SERVER['REQUEST_URI']) ? home_url( wp_unslash($_SERVER['REQUEST_URI']) ) : home_url('/');

        nocache_headers();
        wp_safe_redirect( apply_filters('waterfall_bbpress_private_redirect_url', wp_login_url($request), $types) );
        exit;

    }

    /**
     * Returns the bbPress types of the current request, being forum_archive, forum, topic, reply or user
     *
     * @return array The types
     */
    private static function get_requested_types() {

        $is = function( $function ) {
            return function_exists($function) && call_user_func($function);
        };

        // Feeds are handled by restrict_private_feeds(), as bbPress outputs these before this check
        if( is_feed() ) {
            return [];
        }

        foreach( ['bbp_is_single_user', 'bbp_is_single_user_edit', 'bbp_is_single_user_topics', 'bbp_is_single_user_replies', 'bbp_is_single_user_engagements', 'bbp_is_favorites', 'bbp_is_subscriptions'] as $function ) {
            if( $is($function) ) {
                return ['user'];
            }
        }

        if( $is('bbp_is_single_reply') || $is('bbp_is_reply_edit') ) {
            return ['reply'];
        }

        if( $is('bbp_is_single_topic') || $is('bbp_is_topic_edit') || $is('bbp_is_topic_merge') || $is('bbp_is_topic_split') ) {
            return ['topic'];
        }

        if( $is('bbp_is_single_forum') || $is('bbp_is_forum_edit') ) {
            return ['forum'];
        }

        if( $is('bbp_is_forum_archive') || $is('bbp_is_topic_archive') || $is('bbp_is_topic_tag') || $is('bbp_is_single_view') || $is('bbp_is_search') ) {
            return ['forum_archive'];
        }

        return [];

    }

}
