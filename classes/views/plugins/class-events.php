<?php
/**
 * The view wrapper for displaying events
 */
namespace Views\Plugins;
use Tribe\Events\Views\V2\Template_Bootstrap;
use Elementor;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Events extends \Views\Base {

    /**
     * No properties are set for this template - we're not using the customizer
     */
    protected function set_properties() {
        $this->type = 'product_archive';
    }

    /**
     * Displays the single post or page content
     */
    public function content() {

        // Displays regular content if we're using Elementor
        if( is_singular('tribe_events') && $this->is_built_with_elementor() ) {
            
            echo apply_filters('the_content', '');

        // We're using the Events Calendar Display
        } elseif( class_exists('Tribe\Events\Views\V2\Template_Bootstrap') ) {
            echo tribe( Template_Bootstrap::class )->get_view_html(); 
        }

    }

    /**
     * Checks whether the current event is built with Elementor
     * 
     * @return bool
     */
    private function is_built_with_elementor() {

        if( ! class_exists('Elementor\Plugin') || empty(Elementor\Plugin::$instance->documents) ) {
            return false;
        }

        $document = Elementor\Plugin::$instance->documents->get( get_the_ID() );

        return $document && $document->is_built_with_elementor();

    }

}