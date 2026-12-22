/**
 * Custom JS for the WaterFall theme
 */
import { initLightbox } from './lightbox.js';

var Waterfall = window.Waterfall = {

    init: function () {
        this.lightbox();
        this.woocommerceGallery();
    },

    // Set-up the lightbox
    lightbox: function () {
        initLightbox();
    },

    // Fixes height bug for gallery images inside a slider
    woocommerceGallery: function() {

        var slider = document.querySelector('.product .woocommerce-product-gallery');

        if( ! slider ) {
            return;
        }

        var slides = slider.querySelectorAll('.woocommerce-product-gallery__image');

        if( ! slides.length || ! slider.querySelector('.woocommerce-product-gallery__image .lazy') ) {
            return;
        }

        setTimeout( function() {

            var maxHeight = Array.prototype.reduce.call(slides, function(height, slide) {
                return slide.clientHeight !== slide.clientWidth ? Math.max(height, slide.clientHeight) : height;
            }, 0);

            var viewport = slider.querySelector('.flex-viewport');

            // All slides are square, or the gallery has no slider
            if( ! maxHeight || ! viewport ) {
                return;
            }

            viewport.style.maxHeight = maxHeight + 'px';

        }, 500);

    }
};

// The script does not depend on jQuery, so it also works if jQuery is disabled in the optimizations of the theme
if( document.readyState === 'loading' ) {
    document.addEventListener('DOMContentLoaded', function() {
        Waterfall.init();
    });
} else {
    Waterfall.init();
}
