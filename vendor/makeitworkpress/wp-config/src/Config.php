<?php
/**
 * This class set-ups a configuration class for use in plugins and themes
 * It can load configurations from an array or a file
 * If the configurations are loaded from a file, the file itself should return these configurations
 */
namespace MakeitWorkPress\WP_Config;
use WP_Error as WP_Error;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Config { 

    /**
     * Contains our modified configurations
     *
     * @access public
     */
    public $configurations;

    /**
     * Initializes and sets our configurations in the form of an array
     * Why do we keep the configurations in an array and not an object?
     * At first, this allows for easy looping through the data. Secondary, this limits the objects in memory.
     *
     * @param array|string $configuration The array with initial configurations, or the path to a file that returns an array with configurations
     * @return void
     */ 
    public function __construct( $configuration = [] ) {

        // If the configuration parameter is a string, we expect that it is a file path
        if( is_string($configuration) ) {
            
            $configurations = $this->load( $configuration );

            if( is_wp_error($configurations) ) {
                $this->doing_it_wrong( __FUNCTION__, $configurations->get_error_message() );
                $configurations = [];
            }

            $this->configurations = $configurations;

        } else {
            $this->configurations = is_array($configuration) ? $configuration : [];
        }

    }

    /**
     * Adds or modifies configuration to one of the keys in the overall configuration array
     * This enables plugins or child themes to add additional configurations to an existing entity 
     *
     * @todo Enable to adapt or modify configurations on a deeper level
     *
     * @param string    $type               The subtype of configurations to add. Refers to a direct key within the configurations.
     * @param array     $configurations     The configurations that you want to add to this type
     */
    public function add( string $type, array $configurations= [] ): void {
        
        // Type should be defined
        if( ! $type ) {
            $this->doing_it_wrong( __FUNCTION__, __('Please define a configuration type', 'wp-config') );
            return;
        }

        // If the configuration alreday exists for the array, we merge those arrays
        if( isset($this->configurations[$type]) && is_array($this->configurations[$type]) ) {
            $configurations = $this->multi_parse_args( $configurations, $this->configurations[$type] );    
        }

        // Now, set our configurations
        $this->configurations[$type] = apply_filters( 'wp_config_' . $type, $configurations );

    }

    /**
     * Deletes a certain set of configurations
     * Without configurations, the complete type is removed. Otherwise, the given keys are removed from the type.
     * Nested arrays are removed recursively, and values with numeric keys are removed from lists by their value.
     * For example, delete( 'register', ['post_types' => ['book' => true]] ) only removes the book post type.
     *
     * @param string    $type               The subtype of configurations to delete from. Refers to a direct key within the configurations.
     * @param array     $configurations     The configurations to delete
     */
    public function delete( string $type, array $configurations = [] ): void {

        if( ! $type ) {
            $this->doing_it_wrong( __FUNCTION__, __('Please define a configuration type', 'wp-config') );
            return;
        }

        if( ! isset($this->configurations[$type]) ) {
            return;
        }

        if( ! $configurations ) {
            unset( $this->configurations[$type] );
            return;
        }

        if( is_array($this->configurations[$type]) ) {
            $this->configurations[$type] = $this->multi_delete( $this->configurations[$type], $configurations );
        }

    }

    /**
     * Removes keys or list values from a multidimensional array
     *
     * @param array $array      The array to remove from
     * @param array $remove     The keys or values to remove
     *
     * @return array $array     The array without the removed keys and values
     */
    private function multi_delete( array $array, array $remove ): array {

        $is_list = false;

        foreach( $remove as $key => $value ) {

            // Values in lists are removed by their value
            if( is_integer($key) ) {
                foreach( $array as $array_key => $element ) {
                    if( is_integer($array_key) && $element === $value ) {
                        unset( $array[$array_key] );
                        $is_list = true;
                    }
                }
            } elseif( is_array($value) && $value && isset($array[$key]) && is_array($array[$key]) ) {
                $array[$key] = $this->multi_delete( $array[$key], $value );
            } else {
                unset( $array[$key] );
            }

        }

        // Lists are reindexed after removing values
        if( $is_list && $array === array_filter($array, 'is_integer', ARRAY_FILTER_USE_KEY) ) {
            $array = array_values( $array );
        }

        return $array;

    }    

    /**
     * Loads our configuration file
     *
     * @param string $configuration The uri to the configuration file
     * @return WP_Error|array Error if we can't load the file, the configuration if we succeed;
     */
    private function load( string $configuration ) {

        // Check's if we have a valid file and loads the configurations.
        if( ! is_file($configuration) || ! is_readable($configuration) ) {
            return new WP_Error( 'missing', __('Could not load the configuration file for your theme or plugin!', 'wp-config') );
        }

        // The file is required (not required once), so the same configuration file can be loaded by multiple instances
        $data = require $configuration;

        return is_array($data) ? $data : [];

    }

    /**
     * Allows us to parse arguments in a multidimensional array
     * 
     * @param array $args The arguments to parse
     * @param array $default The default arguments
     * 
     * @return array $array The merged array
     */
    public function multi_parse_args( array $args, array $default ): array {

        $array = [];

        // Loop through our multidimensional array
        foreach( [$default, $args] as $index => $elements ) {
            foreach( $elements as $key => $element ) {

                // If we have numbered keys, the element is added, unless the same element already exists (so adding the same list twice does not duplicate it)
                if( is_integer($key) ) {
                    if( $index === 0 || ! in_array($element, $array, true) ) {
                        $array[] = $element;
                    }
                } elseif( isset( $array[$key] ) && is_array( $array[$key] ) && is_array( $element ) ) {
                    $array[$key] = $this->multi_parse_args( $element, $array[$key] );
                } else {
                    $array[$key] = $element;
                }

            }
        }

        return $array;

    }

    /**
     * Notifies developers of a wrong usage. These messages are only displayed when WP_DEBUG is enabled,
     * so they never break the output of a page or the sending of headers.
     *
     * @param string $function  The function that is used wrongly
     * @param string $message   The message
     */
    private function doing_it_wrong( string $function, string $message ): void {
        if( function_exists('_doing_it_wrong') ) {
            _doing_it_wrong( esc_html(__CLASS__ . '::' . $function), esc_html($message), '' );
        }
    }

}