# Waterfall
Waterfall is a WordPress theme with extensive customizer settings, built to be extended by developers. It can also be used as a block theme, where the whole site is edited in the site editor. Its settings, post types, scripts and custom fields are defined in configuration arrays that child themes and plugins can modify, and its templates are composed of reusable components (atoms and molecules) from [WP Components](https://github.com/makeitworkpress/wp-components).

* **Version:** 4.0.0
* **Requires:** WordPress 6.9 or higher and PHP 8.1 or higher
* **Tested up to:** WordPress 7.2
* **License:** GPL v3 or later

## Features
* **Customizer:** panels for Colors, Layout and Typography, and sections for General settings, the site identity (including transparent, mobile and footer logos), Background and Social Media. Layout settings are available for the header, the footer, the search page, the 404 page and for each post type and its archive.
* **Theme settings:** an options page (Waterfall in the admin menu) with General, Advanced and Types tabs, for analytics, structured data, performance optimizations, synchronizing settings over a multisite network and registering custom post types and taxonomies.
* **Post settings:** a Custom Fields meta box for each post type to change the layout of a single post or page and to customize its title section.
* **Lightbox:** an optional lightbox for linked images, without dependencies, based on the native dialog element.
* **Blocks:** the atoms and molecules of WP Components are also available as blocks in the block editor.
* **Block theme:** an optional block theme, enabled per site in the theme settings. See [Block theme](#block-theme).
* **Developers:** configurations that can be extended, action and filter hooks in every template, and an [updater](https://github.com/makeitworkpress/wp-updater) that offers new releases from GitHub in the WordPress dashboard.

## Block theme
Waterfall is a classic PHP theme by default. Enable **Block Theme** under the theme settings, General, to turn it into a block theme for that site. The lay-out of the whole site is then edited in the site editor (Appearance, Editor), with block templates instead of the customizer, PHP hooks or a child theme.

* **Templates:** Index, All Archives, Search Results, Page: 404, Single Posts and Pages, and the Header and Footer template parts. They follow the default lay-out of the classic theme, with the blocks of WP Components: the header, footer and section blocks with inner blocks such as the logo, menu, title, image and copyright, and the content, posts and comments blocks. Groups with the classes of the theme, such as `main` and `main-content`, structure the page. Waterfall Reviews and Waterfall Events add the templates for their post types and taxonomies.
* **Styles:** the theme stylesheet is used on the front-end and in the editor. The `theme.json` (in the `block-theme` folder) contains the colors, typography and content widths, which can be changed under Styles in the site editor. The blocks of WP Components, such as the header, footer, sections, menu and title, and the blocks of the Waterfall plugins have colors (with gradients), a background image, typography, spacing and borders: for a single block in its settings, or for all blocks of a type under Styles, Blocks. The blocks of the plugins also have styles for their parts, such as the rating color or the registration button, which the customizer has for the classic theme.
* **Header behaviour:** the Header block in the Header template part has settings for a fixed, transparent, headroom or shrinking header and a container.
* **Customizer:** the Colors, Layout and Typography panels, the Waterfall sections and the lay-out settings of posts are hidden, and their saved values are no longer applied, also those of the Waterfall plugins. The values are kept, and are used again when the block theme is disabled. The site identity, menus, widgets and the theme settings remain available.
* **WooCommerce:** the block templates of WooCommerce are used instead of the PHP templates of the theme.

WordPress considers a theme a block theme if it has a `templates/index.html` file. As the same theme files are used by every site of a multisite network, Waterfall does not contain this file. When the block theme is enabled, the path to it and to `theme.json` are mapped to the `block-theme` folder, and the index template is registered from there. The other templates are in the `templates` folder, next to the PHP templates, and the template parts in the `parts` folder. Classic themes don't use these files.

Child themes can add or override templates in their own `templates` and `parts` folders, and add a `theme.json` that is merged with the one of Waterfall. A child theme with its own `templates/index.html` is always a block theme. Use the `waterfall_block_theme` filter to enable or disable the block theme from code, and `wf_is_block_theme()` to check whether it is enabled.

## Structured data
Waterfall describes the website as schema.org structured data in JSON-LD, using the structured data of WP Components. Each page has one graph, printed at the end of the page, with:

* the website (`WebSite`, with a search action) and, as set under Structured Data for Website Representation in the theme settings, the organization or person it represents, with its name and logo;
* the webpage: a `WebPage`, `CollectionPage` for archives or `SearchResultsPage` for search results, with its breadcrumbs and list of posts;
* the main post of post types with the blog schema (posts by default, see the `waterfall_blog_schema_post_types` filter) as `BlogPosting`, with its headline, dates, author, image and publisher. Other post types, such as pages, are described by the webpage;
* the data of the components on the page, such as the rating of a post, and of Waterfall Reviews and Waterfall Events, which describe the reviewed item and the event as the main entity of the page.

Disable Structured Data in the theme settings leaves out the webpage and the post for the selected post types. Microdata is no longer used. The `waterfall_singular_schema` and `waterfall_main_schema` filters still work: the type in their value is used for the post and the webpage. Add or change data with the `Schema` class and filters of [WP Components](https://github.com/makeitworkpress/wp-components#structured-data).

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

The tests cover the parts of the theme that change stored data: the synchronization of settings in a multisite and the switching of layout settings with Elementor. They run against a local WordPress installation with Waterfall active, and remove the data they create:

```bash
php tests/run.php /path/to/wp-load.php example.local   # the host of the (main) site, required for a multisite
```

## About
Waterfall is maintained by [Make it WorkPress](https://makeitwork.press).
