<?php
/**
 * Contains standard scripts
 */
defined( 'ABSPATH' ) or die( 'Go eat veggies!' );

// The theme version is added to our assets, so browsers do not use outdated files after an update
$version = wp_get_theme( get_template() )->get('Version');

$enqueue = [
    'style' => ['handle' => 'waterfall', 'src' => get_template_directory_uri() . '/assets/css/waterfall.min.css', 'ver' => $version],
];

// Both $lightbox and $slider are passed from classes/class-waterfall.php
if( $lightbox || $slider ) {
    $enqueue['script']      = [ 
        'handle'    => 'waterfall', 
        'src'       => get_template_directory_uri() . '/assets/js/waterfall.min.js', 
        'deps'      => ['jquery'],
        'ver'       => $version
    ];
}

// The labels for the lightbox. These use the translations of WordPress itself, so they are available in each language.
if( $lightbox ) {
    $enqueue['script']['name']      = 'waterfallLightbox';
    $enqueue['script']['localize']  = [
        'close'     => __('Close'),
        'image'     => __('Image'),
        'next'      => __('Next'),
        'previous'  => __('Previous')
    ];
}
