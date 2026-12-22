# wp-enqueue
The WP Enqueue class provides a wrapper to make enqueueing scripts and styles in WordPress more easily.

WP Enqueue is maintained by [Make it WorkPress](https://makeitwork.press/scripts/wp-enqueue/).

## Usage
Include the WP Enqueue class in your plugin, theme or child theme file or use an autoloader. You can read more about autoloading in [the readme of wp-autoload](https://github.com/makeitworkpress/wp-autoload). 

### Requirements
* PHP 7.1 or higher.
* WordPress. The class should be loaded within WordPress, because it exits if ``ABSPATH`` is not defined.

### Installation
The Composer package is named ``makeitworkpress/wp-enqueue`` and autoloads the ``MakeitWorkPress\WP_Enqueue`` namespace from the ``src`` folder (PSR-4). The package is not published on Packagist, so add the GitHub repository first:

```
composer config repositories.wp-enqueue vcs https://github.com/makeitworkpress/wp-enqueue.git
composer require makeitworkpress/wp-enqueue:dev-master
```

Without Composer, require the class file directly:

```php
require_once 'path/to/wp-enqueue/src/Enqueue.php';
```

### Add your scripts and styles as one array
You can add scripts and styles in one array, following the syntax as advised by WordPress. The script automatically recognizes whether you are adding a stylesheet or css file. In addition, you can add additional parameters to alter the behaviour of your scripts and styles.

A basic example of an array of assets:

```php
$assets = array(
    array('handle' => 'some-js', 'src' => get_stylesheet_directory_uri() . '/test.js', 'deps' => array(), 'ver' => NULL, 'in_footer' => true),
    array('handle' => 'some-css', 'src' => get_stylesheet_directory_uri() . '/test.css', 'deps' => array(), 'ver' => NULL, 'media' => 'all'),                
    array('handle' => 'some-css-front-and-admin', 'src' => get_stylesheet_directory_uri() . '/test.css', 'context' => 'both'),                
    array('handle' => 'some-admin-js', 'src' => get_stylesheet_directory_uri() . '/admin.js', 'context' => 'admin'),
    array('handle' => 'some-login-css', 'src' => get_stylesheet_directory_uri() . '/login.css', 'context' => 'login'),
    array('handle' => 'some-exluded-css', 'src' => get_stylesheet_directory_uri() . '/exclude.css', 'context' => 'admin', 'exclude' => array('edit.php')),
    array('handle' => 'some-included-css', 'src' => get_stylesheet_directory_uri() . '/include.css', 'context' => 'admin', 'include' => array('edit.php')),
    array('handle' => 'some-existing-css', 'action' => 'dequeue'),
    array('handle' => 'some-existing-js', 'action' => 'dequeue', 'type' => 'script'),
    array('handle' => 'some-front-css', 'src' => get_stylesheet_directory_uri() . '/front.css', 'exclude' => 'is_page'),
    array('handle' => 'some-page-css', 'src' => get_stylesheet_directory_uri() . '/page.css', 'include' => array('is_page', 'contact')),
    array('handle' => 'some-localized-js', 'src' => get_stylesheet_directory_uri() . '/app.js', 'name' => 'appData', 'localize' => array('ajaxUrl' => admin_url('admin-ajax.php'))),
    array('handle' => 'google-fonts', 'src' => 'https://fonts.googleapis.com/css2?family=Roboto', 'type' => 'style'),
    array('handle' => 'some-editor-js', 'src' => get_stylesheet_directory_uri() . '/editor.js', 'context' => 'block-editor', 'deps' => array('wp-blocks'))
);
```
            
All scripts and styles are enqueued with a priority of 20, which is later as the default usage. The actions are hooked in the following hooks, and only if there are assets for that context:

| Context | Hook |
| --- | --- |
| Front-end (default) and ``'both'`` | ``wp_enqueue_scripts`` |
| ``'admin'`` and ``'both'`` | ``admin_enqueue_scripts`` |
| ``'login'`` | ``login_enqueue_scripts`` |
| ``'block-editor'`` | ``enqueue_block_editor_assets`` |
| ``'block-assets'`` | ``enqueue_block_assets`` |

Because these hooks are added when the class is constructed, create the instance before these hooks run, for example directly in your functions.php or plugin file.

The script or style type is determined by the extension of the path of the source: a source ending with ``.js`` or ``.mjs`` (ignoring query strings and fragments) is a script, anything else is a style. When dequeueing or deregistering an asset without a source and without a ``'type'``, both the script and the style with that handle are dequeued or deregistered. Other assets without a source are treated as a style unless ``'type' => 'script'`` is set. Assets that are not an array, or that do not have a (string) handle, are skipped.

### Basic Properties
The basic properties follow the definitions as set by WordPress.

**handle (string)**
The handle to register your script or style with. Required.

**src (string)**
The uri to where the script or style can be found. Not required for dequeueing or deregistering. Defaults to an empty string.

**deps (array)**
The array with dependencies which need to be load if this script or style is enqueued. Defaults to an empty array.

**ver (string|bool|null)**
The version of the script or style. Defaults to ``false``, which lets WordPress add its own version number. Use ``null`` to add no version at all.

**in_footer (boolean)**
Whether the script should be load just before the closing of the body tag or in the head section. Only applies to scripts. Defaults to ``true``, so scripts are loaded in the footer by default.

**media (string)**
For which media the stylesheet is. Only applies to styles. Defaults to ``'all'``.

**type (string)**
Enforces the type enqueued (a script or style). Usefull if enqueuing scripts or styles that do not have a suffix, such as Google Fonts. Accepts ``'script'`` or ``'style'``. If it is empty or has another value, the type is determined by the extension of the source. This property is also needed to dequeue or deregister a script, because these assets have no source.

### Additional Properties
You can add additional properties in your array which extend the functionality of enqueueing.

**name (string)**
The name for the object if you want to localize data to a script using wp_localize_script. This is the name of the JavaScript variable used.

**localize (array)**
The array with data which you want to have localized. The ``'name'`` property is required and is the name of the variable. Data is only localized for scripts that are enqueued or registered, and only if both ``'name'`` and ``'localize'`` are not empty.

**bare (boolean)**
If ``true``, the WordPress function for the action is called with the handle only, without the source, dependencies, version and footer or media arguments. Useful for enqueueing a script or style that is already registered. Defaults to ``false``.

**action (string)**
Allows to determine the action by using ``'enqueue'``, ``'dequeue'``, ``'register'`` or ``'deregister'``. Dequeueing and deregistering only require a handle. Unsupported actions are skipped and reported through ``_doing_it_wrong`` when ``WP_DEBUG`` is enabled. Defaults to ``'enqueue'``. The action and type determine the WordPress function that is used, such as ``wp_enqueue_script`` or ``wp_deregister_style``. For example, if you add a css stylesheet with action register as key, this will result in the stylesheet being registered using wp_register_style.

**context (string)**
Allows you to specifically define the context in which something needs to be enqueued using ``'admin'``, ``'login'``, ``'block-editor'``, ``'block-assets'``, or ``'both'``. Only on the admin side, on the front-end, or on both? You can also add your assets to the login page, the Gutenberg Editor (``'block-editor'``) and Gutenberg Block Assets (``'block-assets'``). If the context is empty (the default) or has another value, the asset is enqueued on the front-end. See the table above for the hooks that are used per context.

**exclude (string|array)**
Excludes an asset on certain pages. Only applies to the front-end, admin and both contexts.
* Admin: an array with admin page hooks, such as ``array('edit.php', 'post.php')``, on which you want to exclude the enqueueing of admin scripts and styles. A single string is also accepted. Hooks are matched exactly.
* Front-end: a conditional function, such as ``'is_page'``, a conditional function with one argument, such as ``array('is_page', 'contact')``, or a list of conditionals, such as ``array('is_page', 'is_single')`` or ``array(array('is_page', 'contact'), 'is_home')``. The asset is excluded if one of the conditionals returns true.
An array is read as a list if its first item is an array, or if all its items are callable functions. Otherwise, the first item is the function and the second item its argument. A conditional that is not callable is reported through ``_doing_it_wrong`` when ``WP_DEBUG`` is enabled, and ignored.

**include (string|array)**
Only enqueues an asset on certain pages. Accepts the same values as exclude: admin page hooks for the admin, or one or more conditionals for the front-end. The asset is only enqueued if the hook matches or one of the conditionals returns true. For front-end assets, a conditional that is not callable is reported through ``_doing_it_wrong`` when ``WP_DEBUG`` is enabled. If none of the conditionals is valid, the asset is not enqueued.

For assets with the ``'both'`` context, include and exclude may mix admin page hooks and front-end conditionals, such as ``array('edit.php', 'is_single')``. In the admin, only the admin page hooks are used, and on the front-end only the conditional functions. Values that do not apply to a side are ignored and not reported. If an include has no values for a side, the asset is not restricted on that side: an include with only admin page hooks still loads the asset everywhere on the front-end.

### Create instance
Create a new instance of the WP_Enqueue class with your assets array as argument.

```php
$enqueue = new MakeitWorkPress\WP_Enqueue\Enqueue($assets);
```

The assets you passed remain available through the public ``$assets`` property (``$enqueue->assets``). The public methods ``enqueue_front_assets``, ``enqueue_admin_assets``, ``enqueue_login_assets``, ``enqueue_block_editor_assets`` and ``enqueue_block_assets`` are the callbacks for the hooks listed above and are not meant to be called directly.

### Example
A realistic example for a theme, loading the parent and child theme stylesheets and an admin script on the post edit screens.

```php
$enqueue = new MakeitWorkPress\WP_Enqueue\Enqueue( array(
    array('handle' => 'parent', 'src' => get_template_directory_uri() . '/style.css'),
    array('handle' => 'style', 'src' => get_stylesheet_directory_uri() . '/style.css', 'deps' => array('parent')),
    array('handle' => 'theme', 'src' => get_stylesheet_directory_uri() . '/assets/js/theme.js', 'name' => 'theme', 'localize' => array('restUrl' => esc_url_raw(rest_url()))),
    array('handle' => 'theme-admin', 'src' => get_stylesheet_directory_uri() . '/assets/js/admin.js', 'context' => 'admin', 'include' => array('post.php', 'post-new.php'))
) );
```
