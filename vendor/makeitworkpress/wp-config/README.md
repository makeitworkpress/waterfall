# wp-config
A class for setting up configurations in WordPress projects. 

WP Config is maintained by [Make it WorkPress](https://makeitwork.press/scripts/wp-config/).

## Usage
The WP Config class set-ups a single configurations object which can be used for your configuration files within custom theme and plugin development. You can use it to set-up a configurations object by injecting an array of configurations upon constructing.

To use this class, you must include this class inside your theme, plugin, require the src/Config.php file or load it using an autoloader or Composer. You can read more about autoloading in [the readme of wp-autoload](https://github.com/makeitworkpress/wp-autoload).

### Requirements
* PHP 7.1 or higher.
* WordPress. The class should be loaded within WordPress, because it exits if `ABSPATH` is not defined and uses WordPress functions such as `apply_filters` and `is_wp_error`.

### Installation
The Composer package is named `makeitworkpress/wp-config` and autoloads the `MakeitWorkPress\WP_Config` namespace from the `src` folder (PSR-4). The package is not published on Packagist, so add the GitHub repository first:

```
composer config repositories.wp-config vcs https://github.com/makeitworkpress/wp-config.git
composer require makeitworkpress/wp-config:dev-master
```

Without Composer, require the class file directly:

```php
require_once 'path/to/wp-config/src/Config.php';
```

### Initializing Configurations
Initialize the configurations object and pass your configuration. Your configurations array or string may be the default configurations.

```php
$configurations = new MakeitWorkPress\WP_Config\Config( string|array $configuration );
``` 

If a string is passed, it expects this string to be the filename of the file that returns an array with configurations. Thus, this file should return an array.

* The file is loaded with `require` (not `require_once`), so the same configuration file can be loaded by multiple instances.
* If the file does not exist or is not readable, the configurations are an empty array and a notice is given through `_doing_it_wrong` (only visible when `WP_DEBUG` is enabled).
* If the file does not return an array, the configurations are an empty array.
* If something else than a string or an array is passed, the configurations are an empty array. Without an argument, the configurations default to an empty array as well.

After initialisation, configurations become accessible through the public $configurations property. Hence, the following will return the current configurations:

```php
return $configurations->configurations;
``` 

### Modifying Configurations
Configurations can be modified using the add method. The add method will parse existing configurations with the ones you are adding in a multidimensional way.

```php
$configurations->add( string $type, array $configurations );
```

The parameter $type refers to the first level key of your original configurations array. The array configurations may be the configurations you want to add or alter. Please look to the example of how this works in practice.

The configurations are merged as follows:
* Values with string keys that are arrays on both sides are merged recursively.
* Other values with string keys are overwritten by the values you are adding.
* Values with numeric keys (lists) are appended: the existing items come first, followed by the items you are adding. Items that are already in the list (exactly the same value) are not added again, so adding the same list twice does not duplicate it. An existing list item can not be replaced by its index; use ``delete()`` to remove it first.
* If the type does not exist yet, or its current value is not an array, it is set to the configurations you are adding.
* If $type is empty, nothing is changed and a notice is given through `_doing_it_wrong` (only visible when `WP_DEBUG` is enabled).

#### Filter
After merging, the result is passed through the `wp_config_{$type}` filter before it is stored, so other code can alter the configurations of a type. For example, for the type `options`:

```php
add_filter( 'wp_config_options', function( array $configurations ) {
    $configurations['context'] = 'network';
    return $configurations;
} );
```

This filter is only applied by the add method, not to the configurations that are passed upon constructing. Hence, the filter should be added before add is called.

### Other Public Methods

**multi_parse_args( array $args, array $default ): array**
The helper that is used by the add method to merge two arrays in a multidimensional way, following the rules described above. The values in $args take precedence over the values in $default. It can also be used on its own:

```php
$merged = $configurations->multi_parse_args( ['context' => 'admin'], ['context' => 'front', 'fields' => []] );
// ['context' => 'admin', 'fields' => []]
```

**delete( string $type, array $configurations = [] ): void**
Deletes configurations. Without ``$configurations``, the complete type is removed. Otherwise, the given keys are removed from the type: nested arrays are handled recursively, and values with numeric keys are removed from lists by their (exact) value, after which the list is reindexed. An empty ``$type`` triggers ``_doing_it_wrong``.

```php
$config->delete( 'register', ['post_types' => ['book' => true]] );      // Removes only the book post type
$config->delete( 'register', ['image_sizes' => [['name' => 'square', 'width' => 500, 'height' => 500, 'crop' => true]]] ); // Removes this image size
$config->delete( 'register' );                                         // Removes all register configurations
```

### Example
The following example loads configurations directly from an array.

```php
$configurations = new MakeitWorkPress\WP_Config\Config( [
    'options' => [
        'context' => 'admin',
        'fields'  => [
            [
                'id'    => 'field_id',
                'label' => __('Field Label', 'textdomain'),
                'type'  => 'input'
            ]
        ]
    ]
] );
``` 

&nbsp;
And this example loads the configurations from a file.
```php
$configurations = new MakeitWorkPress\WP_Config\Config( get_template_directory() . '/config/settings.php' );
``` 

Where the file config/settings.php returns the configurations array:
```php
<?php
return [
    'options' => [
        'context' => 'admin',
        'fields'  => []
    ]
];
```

&nbsp;
The following example adds another field to our options defined within the configuration. Because WP Config parses in a multidimensional way, the earlier defined field and keys are preserved.
```php
$configurations->add( 'options', [
    'fields' => [
        [
            'id'    => 'field_id_two',
            'label' => __('Field Label Two', 'textdomain'),
            'type'  => 'input'            
        ]
    ]
] );
``` 

If we then return our configurations object, we may expect the following result.
```php
return $configurations->configurations;

// Result
[
    'options' => [
        'context' => 'admin',
        'fields'  => [
            [
                'id'    => 'field_id',
                'label' => __('Field Label', 'textdomain'),
                'type'  => 'input'
            ],
            [
                'id'    => 'field_id_two',
                'label' => __('Field Label Two', 'textdomain'),
                'type'  => 'input'            
            ]            
        ]
    ]    
]
``` 
