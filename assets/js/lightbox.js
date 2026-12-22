/**
 * A small lightbox for links to images, based on the native dialog element.
 * It applies to links inside an element with the waterfall-lightbox class, which is added to the body if enabled in the customizer.
 */
const IMAGE = /\.(avif|gif|jpe?g|png|svg|webp)$/i;
const GALLERY = '.gallery, .wp-block-gallery';

const labels = Object.assign(
    { close: 'Close', image: 'Image', next: 'Next', previous: 'Previous' },
    window.waterfallLightbox
);

let dialog, image, caption, previous, next;
let links = [];
let current = 0;

/**
 * Determines if a link should open in the lightbox
 */
function isLightboxLink(link) {

    if( ! /^https?:$/.test(link.protocol) || ! IMAGE.test(link.pathname) || link.hasAttribute('download') ) {
        return false;
    }

    if( ! link.closest('.waterfall-lightbox') ) {
        return false;
    }

    // WooCommerce has its own setting and lightbox for product galleries
    if( link.closest('.woocommerce-product-gallery') ) {
        return false;
    }

    // Elementor opens these links in its own lightbox
    const elementor = link.dataset.elementorOpenLightbox;
    if( elementor === 'yes' ) {
        return false;
    }

    return elementor === 'no' || ! window.elementorFrontend?.getKitSettings?.('global_image_lightbox');

}

/**
 * Retrieves the links that can be browsed together: those in the same gallery, or all links outside of galleries
 */
function getGroup(link) {

    const gallery = link.closest(GALLERY);

    return Array.from( (gallery || document).querySelectorAll('a[href]') ).filter( (item) => {
        return item.closest(GALLERY) === gallery && isLightboxLink(item);
    } );

}

function createButton(name, label, onClick) {

    const button = document.createElement('button');

    button.type = 'button';
    button.className = 'waterfall-lightbox-' + name;
    button.setAttribute('aria-label', label);
    button.addEventListener('click', onClick);

    return button;

}

/**
 * Creates the dialog, only once and when it is needed for the first time
 */
function createDialog() {

    dialog = document.createElement('dialog');
    dialog.className = 'waterfall-lightbox-dialog';

    image = document.createElement('img');
    caption = document.createElement('p');
    caption.className = 'waterfall-lightbox-caption';

    previous = createButton('previous', labels.previous, () => show(current - 1));
    next = createButton('next', labels.next, () => show(current + 1));

    dialog.append( createButton('close', labels.close, () => dialog.close()), previous, image, next, caption );

    image.addEventListener('load', () => dialog.classList.remove('is-loading'));
    image.addEventListener('error', () => dialog.classList.remove('is-loading'));

    // Clicking next to the image closes the lightbox. Closing by the escape key is handled by the browser.
    dialog.addEventListener('click', (event) => {
        if( event.target === dialog ) {
            dialog.close();
        }
    });

    dialog.addEventListener('keydown', (event) => {
        if( event.key === 'ArrowLeft' ) {
            show(current - 1);
        } else if( event.key === 'ArrowRight' ) {
            show(current + 1);
        }
    });

    // Swiping on touch devices, but not when zooming with multiple fingers
    let start = null;
    dialog.addEventListener('touchstart', (event) => {
        start = event.touches.length === 1 ? event.touches[0].clientX : null;
    }, { passive: true });
    dialog.addEventListener('touchend', (event) => {
        const distance = start === null ? 0 : event.changedTouches[0].clientX - start;
        start = null;
        if( Math.abs(distance) > 50 ) {
            show(current + (distance < 0 ? 1 : -1));
        }
    }, { passive: true });

    document.body.append(dialog);

}

/**
 * Displays an image from the current group, continuing at the other end of the group
 */
function show(index) {

    const target = (index + links.length) % links.length;

    // With a single image there is nothing to browse
    if( target === current && image.src === links[target].href ) {
        return;
    }

    current = target;

    const link = links[current];
    const thumbnail = link.querySelector('img');
    const text = link.title || link.closest('figure, .gallery-item')?.querySelector('figcaption, .gallery-caption')?.textContent.trim() || '';

    dialog.classList.add('is-loading');
    image.alt = thumbnail?.alt || text;
    dialog.setAttribute('aria-label', image.alt || labels.image);
    image.src = link.href;
    caption.textContent = text;
    caption.hidden = ! text;

}

function open(link) {

    if( ! dialog ) {
        createDialog();
    }

    links = getGroup(link);
    previous.hidden = next.hidden = links.length < 2;

    show( links.indexOf(link) );
    dialog.showModal();

}

let initialized = false;

/**
 * Listens on the document, so images that are added later (such as by ajax pagination) are supported as well
 */
export function initLightbox() {

    if( initialized ) {
        return;
    }

    initialized = true;

    document.addEventListener('click', (event) => {

        // Respects other scripts, and opening links in a new tab or window
        if( event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) {
            return;
        }

        const link = event.target.closest?.('a[href]');

        if( link instanceof HTMLAnchorElement && isLightboxLink(link) ) {
            event.preventDefault();
            open(link);
        }

    });

}
