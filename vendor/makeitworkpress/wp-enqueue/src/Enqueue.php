<?php
/**
 * Class wrapper for enqueing scripts and styles
 *
 * @author Make it WorkPress - https://makeitwork.press
 */
namespace MakeitWorkPress\WP_Enqueue;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Enqueue {

    /**
     * The array containing all assets
     * 
     * @var array 
     * @access public
     */
    public $assets;

    /**
     * Holding front-end assets
     * @var array
     * @access private
     */
    private $front_assets;

    /**
     * Holding admin assets
     * @var array
     * @access private
     */
    private $admin_assets;
    
    /**
     * Holding login assets
     * @var array
     * @access private
     */
    private $login_assets;
    
    /**
     * Holding block editor assets
     * @var array
     * @access private
     */
    private $block_editor_assets;   

    /**
     * Holding block assets
     * @var array
     * @access private
     */
    private $block_assets;    

    /**
     * Set the initial state of the class
     *
     * @param array $assets The array with the assets, namely scripts or styles, to be enqueued
     */
    public function __construct( array $assets = [] ) {
        $this->assets = $assets;
        $this->examine();
        $this->enqueue();
    }
    
    /**
     * Enqueues our scripts and styles, but only if we have them set.
     */
    private function enqueue(): void {
        
        if( isset($this->front_assets) ) {
            add_action('wp_enqueue_scripts', [$this, 'enqueue_front_assets'], 20);    
        }
        
        if( isset($this->admin_assets) ) {
            add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets'], 20, 1);    
        }
        
        if( isset($this->login_assets) ) {
            add_action('login_enqueue_scripts', [$this, 'enqueue_login_assets'], 20);    
        }

        if( isset($this->block_editor_assets) ) {
            add_action('enqueue_block_editor_assets', [$this, 'enqueue_block_editor_assets'], 20); 
        }

        if( isset($this->block_assets) ) {
            add_action('enqueue_block_assets', [$this, 'enqueue_block_assets'], 20);
        }        
        
    }
    
    /**
     * Examines the array of assets and formalize their properties
     */
    private function examine(): void {
        
        foreach( $this->assets as $asset ) {

            // Each asset should be an array with a handle
            if( ! is_array($asset) || empty($asset['handle']) || ! is_string($asset['handle']) ) {
                continue;
            }
            
            // Default values for each of the assets
            $defaults = array(
                'action'    => 'enqueue',   // The default action. Accepts enqueue, dequeue, register and deregister.
                'context'   => '',          // The context, in other words where to enqueue. Accepts admin, both and login. Defaults to front-end.
                'deps'      => array(),     // Dependencies for the script.
                'bare'      => false,       // If we only need to enqueue the script or style without any arguments (a bare action)
                'exclude'   => '',          // To exclude an asset somewhere. Accepts page names for admin, or conditionals such as array(is_page, id) for front-end.
                'include'   => '',          // To include an asset somewhere. Accepts page names for admin, or conditionals such as array(is_page, id) for front-end.
                'in_footer' => true,        // Whether to enqueue the script in the footer or not
                'localize'  => array(),     // If we need to add localized variables to our script
                'media'     => 'all',       // The media for which the style is
                'name'      => '',          // The object name that is used for localizing scripts
                'src'       => '',          // The source of the script or style. Not required for dequeueing or deregistering.
                'type'      => '',          // Enfore type of style or script. The script automatically looks to the suffix, but some sources do not have a .js or.css suffix.
                'ver'       => false        // Whether to include the version or not
            );
            
            $asset  = wp_parse_args($asset, $defaults); // Parse arguments
            
            // Dequeueing or deregistering without a type or source applies to both the script and the style with the handle
            $asset['both_types'] = in_array( $asset['action'], ['dequeue', 'deregister'], true ) && ! $asset['src'] && ! in_array( $asset['type'], ['script', 'style'], true );

            // Determine the type based upon the extension of the source, unless it is enforced
            if( ! $asset['type'] || ! in_array( $asset['type'], ['script', 'style'] ) ) {
                $asset['type']  = $this->is_script_source($asset['src']) ? 'script' : 'style';
            }

            // Only the actions supported by WordPress for scripts and styles can be used
            if( ! in_array( $asset['action'], ['enqueue', 'dequeue', 'register', 'deregister'], true ) ) {
                $this->doing_it_wrong( sprintf( 'The action "%s" for the asset "%s" is not supported. Use enqueue, dequeue, register or deregister.', $asset['action'], $asset['handle'] ) );
                continue;
            }

            $asset['function']  = 'wp_' . $asset['action'] . '_' . $asset['type'];
            $asset['mix']       = $asset['type'] == 'script' ? $asset['in_footer'] : $asset['media'];
                
            // Add the assets to their context. Assets for both contexts are added to the front-end and the admin.
            if( $asset['context'] == 'admin' || $asset['context'] == 'both' ) {
                $this->admin_assets[]   = $asset;      

                if( $asset['context'] == 'both' ) {
                    $this->front_assets[] = $asset;
                }
            } elseif( $asset['context'] == 'block-editor' ) {
                $this->block_editor_assets[] = $asset;
            } elseif( $asset['context'] == 'block-assets' ) {
                $this->block_assets[]   = $asset;
            } elseif( $asset['context'] == 'login' ) {
                $this->login_assets[]   = $asset;    
            } else {
                $this->front_assets[]   = $asset;    
            }   
        
        }
        
    }
    
    /**
     * Enqueues the front-end scripts and styles
     */
    public function enqueue_front_assets(): void {
        
        foreach( $this->front_assets as $asset ) {

            /**
             * For assets in both contexts, include and exclude may contain admin page hooks as well,
             * which are ignored on the front-end. Other invalid conditionals are reported.
             */
            $both       = $asset['context'] == 'both';
            $include    = $this->get_conditionals( $asset['include'], ! $both );
            $exclude    = $this->get_conditionals( $asset['exclude'], ! $both );
            
            // If we are not on a page where it should be included. An include without any valid conditional is never met.
            if( ($include && ! $this->is_conditional_met($include)) || ($asset['include'] && ! $include && ! $both) ) {
                continue;
            }
            
            // If we are on a page where an asset should be excluded
            if( $exclude && $this->is_conditional_met($exclude) ) {
                continue;
            }             
            
            $this->action($asset);
        }
        
    }
    
    /**
     * Enqueues the admin scripts and styles
     * 
     * @param string $hook The current admin screen we are viewing, such as index.php or edit.php
     */
    public function enqueue_admin_assets( $hook = '' ): void {
        
        foreach( $this->admin_assets as $asset ) {

            // Accepts an array or a single string with admin page hooks. For assets in both contexts, front-end conditionals are ignored.
            $include    = $this->get_admin_hooks( $asset['include'], $asset['context'] == 'both' );
            $exclude    = $this->get_admin_hooks( $asset['exclude'], $asset['context'] == 'both' );
            
            // If we are not on a page where it should be included.
            if( $include && ! in_array($hook, $include, true) ) {
                continue;
            }
            
            // If we are on a page where an asset should be excluded
            if( $exclude && in_array($hook, $exclude, true) ) {
                continue;
            }            
            
            $this->action($asset); 
            
        }
        
    } 
    
    /**
     * Enqueues the login scripts and styles
     */
    public function enqueue_login_assets(): void {
        
        foreach( $this->login_assets as $asset ) {
            
            $this->action($asset); 
            
        }
        
    } 

    /**
     * Enqueues the block editor scripts and styles
     */
    public function enqueue_block_editor_assets(): void {   
        foreach( $this->block_editor_assets as $asset ) {  
            $this->action($asset);  
        }  
    }
    
    /**
     * Enqueues the block scripts and styles
     */
    public function enqueue_block_assets(): void {   
        foreach( $this->block_assets as $asset ) {  
            $this->action($asset);  
        }
    }     
    
    /**
     * Executes the action itself
     *
     * @param array $asset The asset with the properties
     */
    private function action(array $asset): void {
        
        // Dequeueing and deregistering without a type or source, which applies to both the script and the style
        if( ! empty($asset['both_types']) ) {
            call_user_func( 'wp_' . $asset['action'] . '_script', $asset['handle'] );
            call_user_func( 'wp_' . $asset['action'] . '_style', $asset['handle'] );
            return;
        }

        // Enqueing, registering and dequeing. Dequeueing and deregistering only requires the handle.
        if( in_array($asset['action'], ['dequeue', 'deregister'], true) || $asset['bare'] ) {
            $asset['function']( $asset['handle'] );    
        } else {
            $asset['function']( $asset['handle'], $asset['src'], $asset['deps'], $asset['ver'], $asset['mix'] ); 
        } 
        
        // Localizing scripts, which is only useful for scripts that are enqueued or registered
        if( $asset['type'] == 'script' && $asset['localize'] && $asset['name'] && in_array($asset['action'], ['enqueue', 'register'], true) ) {
            wp_localize_script( $asset['handle'], $asset['name'], $asset['localize'] );    
        }
        
    }

    /**
     * Checks if a source refers to a JavaScript file, based on the extension of its path (ignoring query strings and fragments)
     *
     * @param   mixed $src The source of the asset
     * @return  bool  True if the source is a script
     */
    private function is_script_source( $src ): bool {

        if( ! is_string($src) || ! $src ) {
            return false;
        }

        $path = parse_url( $src, PHP_URL_PATH );
        $path = is_string($path) ? $path : $src;

        return (bool) preg_match( '/\.m?js$/i', $path );

    }

    /**
     * Normalizes front-end conditionals to a list of conditionals, each with a callback and optional argument.
     * Accepts a single conditional, such as 'is_page' or ['is_page', 5], or a list of conditionals,
     * such as ['is_page', 'is_single'] or [['is_page', 5], 'is_home'].
     *
     * @param   mixed   $conditionals   The conditionals
     * @param   bool    $report         Whether to report conditionals that are not callable
     * @return  array                   The list of conditionals, formatted as [callback, argument]
     */
    private function get_conditionals( $conditionals, bool $report ): array {

        if( ! $conditionals ) {
            return [];
        }

        $list = [];

        if( ! is_array($conditionals) ) {
            $list = [[$conditionals, '']];
        } elseif( $this->is_conditional_list($conditionals) ) {
            foreach( $conditionals as $conditional ) {
                $list[] = is_array($conditional) ? [reset($conditional), isset($conditional[1]) ? $conditional[1] : ''] : [$conditional, ''];
            }
        } else {
            $list = [[reset($conditionals), isset($conditionals[1]) ? $conditionals[1] : '']];
        }

        $valid = [];

        foreach( $list as $conditional ) {

            if( is_string($conditional[0]) && is_callable($conditional[0]) ) {
                $valid[] = $conditional;
            } elseif( $report ) {
                $this->doing_it_wrong( 'The include or exclude conditional for a front-end asset should be a callable function, such as is_page.' );
            }

        }

        return $valid;

    }

    /**
     * Checks if an array of conditionals is a list of conditionals, and not a single conditional with an argument such as ['is_page', 5].
     * This is the case if it contains a conditional with an argument, or if all values are callable functions.
     *
     * @param   array   $conditionals   The conditionals
     * @return  bool                    True if it is a list of conditionals
     */
    private function is_conditional_list( array $conditionals ): bool {

        $first = reset($conditionals);

        if( is_array($first) ) {
            return true;
        }

        if( count($conditionals) < 2 ) {
            return false;
        }

        foreach( $conditionals as $conditional ) {
            if( ! is_string($conditional) || ! is_callable($conditional) ) {
                return false;
            }
        }

        return true;

    }

    /**
     * Retrieves the admin page hooks from an include or exclude property
     *
     * @param   mixed   $hooks          The hooks
     * @param   bool    $skip_callable  Whether to skip front-end conditionals (callable functions), for assets in both contexts
     * @return  array                   The admin page hooks
     */
    private function get_admin_hooks( $hooks, bool $skip_callable ): array {

        $hooks = array_filter( (array) $hooks, 'is_string' );

        if( $skip_callable ) {
            $hooks = array_filter( $hooks, function( $hook ) { return ! is_callable($hook); } );
        }

        return array_values( $hooks );

    }

    /**
     * Checks if one of the front-end conditionals is met
     *
     * @param   array   $conditionals   The conditionals, as retrieved by get_conditionals
     * @return  bool                    True if one of the conditionals is met
     */
    private function is_conditional_met( array $conditionals ): bool {

        foreach( $conditionals as $conditional ) {
            if( call_user_func( $conditional[0], $conditional[1] ) ) {
                return true;
            }
        }

        return false;

    }

    /**
     * Notifies developers of a wrong usage, only displayed when WP_DEBUG is enabled
     *
     * @param string $message The message
     */
    private function doing_it_wrong( string $message ): void {
        if( function_exists('_doing_it_wrong') ) {
            _doing_it_wrong( esc_html(__CLASS__), esc_html($message), '' );
        }
    }

}