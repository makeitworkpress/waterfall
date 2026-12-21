# Waterfall
Waterfall is a WordPress theme with extensive customizer settings, built to be extended by developers. Its settings, post types, scripts and custom fields are defined in configuration arrays that child themes and plugins can modify, and its templates are composed of reusable components (atoms and molecules) from [WP Components](https://github.com/makeitworkpress/wp-components).

* **Version:** 3.1.1
* **Requires:** WordPress 6.9 or higher and PHP 8.1 or higher
* **Tested up to:** WordPress 7.0.4
* **License:** GPL v3 or later

## Features
* **Customizer:** panels for Colors, Layout and Typography, and sections for General settings, the site identity (including transparent, mobile and footer logos), Background and Social Media. Layout settings are available for the header, the footer, the search page, the 404 page and for each post type and its archive.
* **Theme settings:** an options page (Waterfall in the admin menu) with General, Advanced and Types tabs, for analytics, structured data, performance optimizations, synchronizing settings over a multisite network and registering custom post types and taxonomies.
* **Post settings:** a Custom Fields meta box for each post type to change the layout of a single post or page and to customize its title section.
* **Lightbox:** an optional lightbox for linked images, without dependencies, based on the native dialog element.
* **Blocks:** the atoms and molecules of WP Components are also available as blocks in the block editor.
* **Developers:** configurations that can be extended, action and filter hooks in every template, and an [updater](https://github.com/makeitworkpress/wp-updater) that offers new releases from GitHub in the WordPress dashboard.

## Supported plugins
* **WooCommerce:** templates for the shop and single products, a Woocommerce customizer panel, product sidebars and product gallery settings (zoom, slider and lightbox).
* **Elementor:** support for the theme locations of Elementor Pro, page settings that are synchronized with the Waterfall post settings, container alignment and section padding settings, and the Breadcrumbs and Terms widgets.
* **bbPress:** a forum template, a bbPress customizer panel and sidebars for forums, topics and replies.
* **The Events Calendar:** a template for events and a setting for a custom events page.
* **ElasticPress:** optionally finds related posts with ElasticPress.
* **Polylang:** the language taxonomies are ignored when determining related posts and archives.
* **Waterfall Events and Waterfall Reviews:** these plugins extend the theme with events and reviews.

## Installation
Download the ZIP file of the [latest release](https://github.com/makeitworkpress/waterfall/releases) and rename the folder inside it to `waterfall`. Upload this folder to the themes folder of your WordPress installation (`wp-content/themes`), or zip it again and upload it under Appearance, Themes, Add New Theme, Upload Theme. Then activate the theme. The compiled assets and composer dependencies are included, so no build step is needed.

## Child Theme
A [basic child theme](https://github.com/makeitworkpress/waterfall-child) is available for Waterfall. Use it to customize the theme and add configurations without changing the theme itself.

## Wiki
For details on the settings, the customizer, the configurations and the hooks of the theme, [visit the Wiki](https://github.com/makeitworkpress/waterfall/wiki).

## Dependencies
Waterfall uses the following packages from Make it WorkPress, included with composer:
* [WP Components](https://github.com/makeitworkpress/wp-components): the atoms and molecules used in the templates, also available as blocks.
* [WP Config](https://github.com/makeitworkpress/wp-config): stores the configurations of the theme.
* [WP Custom Fields](https://github.com/makeitworkpress/wp-custom-fields): the options page, the customizer settings and the meta boxes.
* [WP Enqueue](https://github.com/makeitworkpress/wp-enqueue): enqueues scripts and styles.
* [WP Optimize](https://github.com/makeitworkpress/wp-optimize): the optimizations in the theme settings.
* [WP Register](https://github.com/makeitworkpress/wp-register): registers post types, taxonomies, sidebars, menus and image sizes.
* [WP Router](https://github.com/makeitworkpress/wp-router): custom routes to templates.
* [WP Updater](https://github.com/makeitworkpress/wp-updater): updates the theme from GitHub.

For details on these dependencies, visit their repositories.

## Development
The styles are written in LESS (`assets/less`) and the scripts in JavaScript (`assets/js`). They are bundled with esbuild into `assets/css/waterfall.min.css` and `assets/js/waterfall.min.js`. This requires Node.js 20 or higher.

```bash
npm install
npm run build   # builds the minified css and js
npm run dev     # watches for changes, with inline source maps
```

The composer dependencies are committed in the `vendor` folder. To update them, run `composer update`.

## About
Waterfall is maintained by [Make it WorkPress](https://makeitwork.press).
