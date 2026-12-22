<?php
/**
 * Registers our custom elementor widgets
 */
namespace Plugins;
use Elementor as Elementor;
use Waterfall_Base as Waterfall_Base;

defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

class Waterfall_Elementor extends Waterfall_Base {

    /**
     * Remembers if we're saving in Elementor
     */
    private $saving_in_elementor = false;

    /**
     * Contains shared fields between elementor and Waterfall meta
     */
    private $shared_meta = [];

    /**
     * Contains the class references to our custom widgets
     * @access private
     */
    private $widgets;

    /**
     * Initializes the class
     * 
     * @return void
     */
    public function initialize() {

        // Passed on from the inherited parent class
        $this->widgets = isset($this->options['elementor']) ? $this->options['elementor'] : [];

        // Set our shared meta fields
        $this->set_shared_meta();

        // Filter hooks
        $this->filters = [
            ['template_include', 'load_header_footer', 20]
        ];

        // Filter actions
        $this->actions = [
            ['elementor/editor/after_enqueue_scripts', 'enqueue_editor_scripts'],
            ['save_post', 'save_waterfall_meta', 15],
            ['elementor/editor/after_save', 'save_elementor_meta', 10, 2],
            ['elementor/theme/register_locations', 'support_theme_builder'],
            ['elementor/documents/register_controls', 'register_document_controls'],
        ];

        // Extra actions if we have widgets
        if( $this->widgets ) {
            $this->actions[] = ['elementor/elements/categories_registered', 'register_widget_categories'];
            $this->actions[] = ['elementor/widgets/register', 'register_widgets'];   
        }

    }

    /**
     * Enqueues our custom editor scripts
     */
    public function enqueue_editor_scripts() {
        wp_enqueue_script('waterfall-elementor', get_template_directory_uri() . '/assets/js/plugins/waterfall-elementor-editor.js');  

        // Lets the editor know which header settings come from the customizer, so the preview only toggles what the page adds
        wp_localize_script('waterfall-elementor', 'waterfallElementor', [
            'headerTransparent' => wf_get_data('layout', 'header_transparent') ? '1' : ''
        ]);
    }

    /**
     * Sets the shared post meta between Waterfall and Elementor
     * 
     * @return void
     */
    private function set_shared_meta() {

        $meta = [
            'content_width', 
            'header_disable', 
            'transparent_header', 
            'content_header_disable', 
            'content_sidebar_disable', 
            'content_related_disable', 
            'content_footer_disable', 
            'footer_disable'
        ];
        $fields = isset($this->options['options']['post_meta']['fields']['sections']['layout']['fields']) && $this->options['options']['post_meta']['fields']['sections']['layout']['fields'] ? $this->options['options']['post_meta']['fields']['sections']['layout']['fields'] : [];

        foreach($fields as $field ) {
            if( ! isset($field['id']) || ! in_array($field['id'], $meta) ) {
                continue;
            }

            $this->shared_meta[$field['id']] = [
                'label' => isset($field['title']) ? $field['title'] : '',
                'description' => isset($field['description']) ? $field['description'] : ''
            ];
        }
    }   

    /**
     * Automatically save the meta in the elementor settings field if we save from Elementor
     * 
     * @param int $post_id The post id for the saved post
     * @return void
     */
    public function save_waterfall_meta($post_id) {

        // This hook is also triggered when elementor saves, so ignores it
        if( $this->saving_in_elementor || (isset($_POST['action']) && $_POST['action'] === 'elementor_ajax' ) ) {
            return;
        }

        $post_type = get_post_type($post_id);

        // Post types should match these supported by Elementor
        // Without saved settings, Elementor supports pages and posts
        $elementor_post_types = get_option('elementor_cpt_support', ['page', 'post']);
        if( ! $elementor_post_types || (is_array($elementor_post_types) && ! in_array($post_type, $elementor_post_types)) ) {
            return;
        }

        // And those supported by Waterfall
        $waterfall_post_types = array_keys( wf_get_post_types(true) );
        if( ! in_array($post_type, $waterfall_post_types) ) {
            return;
        }

        $this->save_page_settings_meta($post_id, 'waterfall_meta', '_elementor_page_settings');

    }    

    /**
     * Automatically saves the waterfall meta if we save some values within elementor
     * 
     * @param int $post_id The post id for the saved post
     * @param array $editor_data The array of editor elements
     * @return void
     */
    public function save_elementor_meta($post_id, $editor_data) {
        $this->saving_in_elementor = true;
        $this->save_page_settings_meta($post_id, '_elementor_page_settings', 'waterfall_meta');
    }

    /**
     * Helper function that helps to switch post meta between waterfall and elementor
     * 
     * @param int $post_id The post id to save for
     * @param string $origin The origin to get the meta values from
     * @param string $target The destination to set the meta value for
     * @return void
     */
    public function save_page_settings_meta($post_id, $origin, $target) {

        // The shared fields are only known in the admin. Without these, there is nothing to switch.
        if( ! $this->shared_meta ) {
            return;
        }

        // This can only be executed with the right capabilities for this specific post
        if( ! current_user_can('edit_post', $post_id) ) {
            return;
        }  
        
        $origin_post_meta = $this->get_meta_array($post_id, $origin);
        $updated_meta = [];

        // Removes junk numeric keys from the origin as well, if the origin has these
        $origin_raw_meta = get_post_meta($post_id, $origin, true);
        if( is_array($origin_raw_meta) && count($origin_raw_meta) !== count($origin_post_meta) ) {
            update_post_meta($post_id, $origin, wp_slash($origin_post_meta)); // Meta is unslashed when saved, which removes backslashes in custom css
        }

        foreach( $this->shared_meta as $meta_key => $values ) {
            if( isset($origin_post_meta[$meta_key]) && $origin_post_meta[$meta_key] && ! is_array($origin_post_meta[$meta_key]) ) {
                $updated_meta[$meta_key] = $target === 'waterfall_meta' ? true : 'yes';
            } else {
                $updated_meta[$meta_key] = $target === 'waterfall_meta' ? false : '';
            }
        }
        
        $target_meta = $this->get_meta_array($post_id, $target);
        foreach($updated_meta as $key => $value) {
            $target_meta[$key] = $value;   
        }

        update_post_meta($post_id, $target, wp_slash($target_meta));

    }

    /**
     * Retrieves post meta as an array. Supports meta that has been serialized twice, but never unserializes objects:
     * the meta can be altered by anyone who can edit the post, so this would allow PHP object injection.
     * 
     * @param int $post_id The post id to get the meta for
     * @param string $key The meta key
     * @return array The meta values, empty if there are none
     */
    private function get_meta_array($post_id, $key) {

        $meta = get_post_meta($post_id, $key, true);

        if( is_string($meta) && is_serialized($meta) ) {
            $meta = @unserialize( trim($meta), ['allowed_classes' => false] );
        }

        if( ! is_array($meta) ) {
            return [];
        }

        /**
         * Both meta arrays only have named keys. Older versions could save junk numeric keys, such as an empty value under 0.
         * These are ignored, so they are removed the next time the meta is saved.
         */
        return array_filter($meta, function($meta_key) {
            return ! is_int($meta_key);
        }, ARRAY_FILTER_USE_KEY);

    }


    /**
     * Indicates that this theme supports Elementor
     * 
     * @param Object $elementor_theme_manager The Elements Theme Manager object
     * @return void
     */
    public function support_theme_builder($elementor_theme_manager) {
        $elementor_theme_manager->register_all_core_location();
    }

    /**
     * Add additional settings to the elementor document settings
     * 
     * @param \Elementor\Core\DocumentTypes\PageBase $document The PageBase document instance.
     * @return void
     */
    public function register_document_controls( $document ) {

        if ( ! $document instanceof \Elementor\Core\DocumentTypes\PageBase || ! $document::get_property( 'has_elements' ) ) {
            return;
        }

        $document->start_controls_section(
            'waterfall_settings',
            [
                'label' => __( 'Layout Settings', 'waterfall' ),
                'tab' => \Elementor\Controls_Manager::TAB_SETTINGS,
            ]
        );

        $document->add_control(
            'waterfall_settings_description',
            [
                'type'          => \Elementor\Controls_Manager::RAW_HTML,
                'raw'           => '<div class="elementor-control-field-description">' . __('Elementor Settings for the Waterfall theme. If disabled sections do not-reappear, reload the editor after saving.', 'waterfall') . '</div>',
                'separator'     => 'after'
            ]
        );           

        foreach( $this->shared_meta as $meta_key => $values ) {
            $document->add_control(
                $meta_key,
                [
                    'label'         => $values['label'],
                    'type'          => \Elementor\Controls_Manager::SWITCHER,
                    'description'   => $values['description']
                ]
            );         
        }
    
        $document->end_controls_section();        

    }

    /**
     * Prevent elementor inserting weird header and footer templates, but use the ones from waterfall instead
     * 
     * @param String $template The template being included
     * @return String $template The string to the template file returned
     */
    public function load_header_footer($template) {

        // Other plugins may return an empty template
        if( ! is_string($template) ) {
            return $template;
        }

        /**
         * We need to overwrite the elementor basic template display with our own, so the correct
         * header and footer is rendered for the theme builder templates.
         */
        if( strpos($template, 'elementor/modules/page-templates/templates/header-footer.php') ) {
            
            $template = '/templates/elementor/header-footer.php';
            
            // Check if our file exists
            if ( file_exists( get_stylesheet_directory() . $template ) ) {
                $template = get_stylesheet_directory() . $template;
            } elseif ( file_exists( get_template_directory() . $template ) ) {
                $template = get_template_directory() . $template;
            }

        }

        return $template;

    }

    /**
     * Registers custom widget categories for elementor
     * 
     * @param \Elementor\Elements_Manager $elements_manager The Elements Manager object
     * @return void
     */
    public function register_widget_categories($elements_manager) {
            
        $elements_manager->add_category(
            'waterfall-widgets',
            [
                'title' => __( 'Waterfall', 'waterfall' ),
                'icon' => 'fa fa-plug',
            ]
        );

    }

    /**
     * Registers our new widgets
     * 
     * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
     * @return void
     */
    public function register_widgets( $widgets_manager ) {
      
        foreach( $this->widgets as $widget ) {

            if( ! class_exists($widget) ) {
                continue;
            }
            
            $widgets_manager->register( new $widget() );

        }

    }

}