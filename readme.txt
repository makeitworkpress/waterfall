=== Waterfall ===
Contributors: makeitworkpress
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 4.0.0
License: GPLv3 or later
License URI: http://www.gnu.org/licenses/gpl-3.0.html

== Description ==

Waterfall is a versatile theme with extensive settings in the customizer, from responsive logos and layouts for each post type to colors and typography.

Waterfall can also be used as a block theme. With the Block Theme setting enabled, the whole site is edited in the site editor, with block templates that follow the default lay-out of the theme. The customizer is then no longer used for the lay-out, colors and typography.

Waterfall works with the block editor and with Elementor, and supports WooCommerce, bbPress and The Events Calendar.

Waterfall is built for developers. Child themes and plugins can modify templates, add custom fields and options, register post types and taxonomies and enqueue scripts through its configurations. The templates use atoms and molecules from WP Components, so the layout can be changed without duplicating templates.

For documentation, see the wiki at https://github.com/makeitworkpress/waterfall/wiki.

== Installation ==
1. Go to https://github.com/makeitworkpress/waterfall/releases
2. Download the zip package of the latest release
3. Rename the folder inside the zip package to 'waterfall' and zip it again
4. Go to 'Appearance > Themes' and click 'Add New Theme'
5. Click 'Upload Theme'
6. Select the zip package from your computer and install it
7. Activate the theme

== Privacy ==
Waterfall does not use localStorage or cookies by default. If you add a Google Analytics ID or a Cloudflare Web Analytics token in the theme settings, the scripts of these services are loaded on the front-end.

== Changelog ==

= 4.0.0 =
* Added the Block Theme setting under Theme Settings, General. It turns Waterfall into a block theme, with templates and template parts for the site editor that follow the default lay-out of the theme and a theme.json with its colors and typography. The setting applies per site, also in a multisite network. With the setting disabled, the theme works as before.
* With the block theme, the customizer settings of Waterfall and its plugins and the lay-out settings of posts are hidden and no longer applied. Their saved values are kept, and are used again when the block theme is disabled.
* Added the wf_is_block_theme() function and the waterfall_block_theme filter.
* Structured data is added as JSON-LD instead of microdata: one graph with the website, the organization or person, the webpage, the main post and the data of the components. The waterfall_singular_schema and waterfall_main_schema filters still determine the types. The Singular::structured_data() method no longer outputs anything.
* Updated WP Components, with JSON-LD structured data and header, footer and section blocks with inner blocks.
* Security: the multisite settings synchronization verifies its nonce and requires the manage_network_options capability.
* Security: prevented PHP object injection when synchronizing post settings with Elementor, and escaped structured data, analytics ids and several texts.
* Replaced Swipebox by a lightbox without dependencies. The swipebox script handle is removed.
* Added the waterfall_blog_schema_post_types filter. The waterfall_blog_scheme_post_types filter is deprecated.
* Boxed Elementor containers align with the theme container width, and the Elementor section padding settings apply to sections and containers.
* Replaced the build by esbuild with LESS (npm run build, npm run dev).
* Theme assets are enqueued with the theme version.
* Fixed several bugs, including the Empty Page template not loading, Dribbble links not displaying and settings only being synchronized to the first 100 sites of a network.
* Updated the Make it WorkPress vendor packages.

= 2.7.0 =
* Released: July 28, 2021
* Added theme support for full-width alignment in Gutenberg blocks
* Added theme support for responsive blocks, block styles and automatic feed links
* Adjusted theme according to Theme Check
* Fixed some minor issues with textdomain and translations
* Updated WP_Enqueue and WP_Register components with additions for block enqueue and registration

For the changes in other versions, see https://github.com/makeitworkpress/waterfall/releases.

== Copyright ==

Waterfall, 2019-2026 Make it WorkPress
Waterfall is distributed under the terms of the GNU GPL.

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.