# Getting started

> Before starting, it helps to know the basics of WordPress plugins:
> [Plugin Handbook](https://developer.wordpress.org/plugins/) and
> [header requirements](https://developer.wordpress.org/plugins/plugin-basics/header-requirements/).

## 1. Create the plugin folder

Inside `wp-content/plugins`, create a folder for your plugin, e.g. `my-plugin`. We recommend a PHP namespace that
matches the folder name in `UpperCamelCase` (`MyPlugin`).

## 2. Install MocaBonita

```bash
cd wp-content/plugins/my-plugin
composer require jhorlima/wp-mocabonita
```

MocaBonita is installed in the plugin's own `vendor/` folder. When you distribute the plugin, ship the `vendor/`
folder with it (or run `composer install --no-dev` while deploying).

## 3. Write `index.php`

The plugin's main file **must be called `index.php`**. `MbPath::pBaseN()` assumes that name to register the
activation, deactivation and uninstall hooks.

```php
<?php
/**
 * Plugin Name: My Plugin
 * Plugin URI:  https://example.com/my-plugin
 * Description: A WordPress plugin built with MocaBonita
 * Version:     1.0.0
 * Author:      Your Name
 * License:     MIT
 */

namespace MyPlugin;

use MocaBonita\MocaBonita;
use MocaBonita\tools\MbPage;
use MocaBonita\tools\MbPath;
use MyPlugin\controller\ExampleController;

// Never run outside WordPress
if (!defined('ABSPATH')) {
    die('Access denied!' . PHP_EOL);
}

// Load Composer and register the plugin's own namespace (MyPlugin\controller\X => controller/X.php)
$pluginPath = plugin_dir_path(__FILE__);
$loader = require $pluginPath . 'vendor/autoload.php';
$loader->addPsr4(__NAMESPACE__ . '\\', $pluginPath);

// Called when the plugin is activated (optional)
MocaBonita::active(function (MocaBonita $mocabonita) {
    // e.g. create tables: Example::createSchemaModel();
});

// Called when the plugin is deactivated (optional)
MocaBonita::deactive(function (MocaBonita $mocabonita) {
    //
});

// The plugin configuration
MocaBonita::plugin(function (MocaBonita $mocabonita) {

    $page = MbPage::create('Example')
        ->setMenuPosition(30)
        ->setDashicon('dashicons-admin-site')
        ->setController(ExampleController::class);

    $mocabonita->addMbPage($page);

    $mocabonita->getAssetsPlugin()
        ->setCss(MbPath::pCssDir('app.css'));
});
```

### `MocaBonita::plugin()` arguments

```php
MocaBonita::plugin(\Closure $pluginStructure, $audit = false, $tag = 'plugins_loaded');
```

| Argument | Description |
|---|---|
| `$pluginStructure` | Callback that receives the `MocaBonita` instance and configures pages, shortcodes, events and assets. |
| `$audit` | Enables [request auditing](audit.md). (Older docs described it as a "development mode" flag, which is wrong.) |
| `$tag` | WordPress action that runs the callback. The default `plugins_loaded` runs early enough for redirects and downloads. |

Exceptions thrown inside the callback are caught and become the response content (see
[error handling](request-and-response.md#errors)).

## 4. Plugin lifecycle callbacks

| Method | When | Notes |
|---|---|---|
| `MocaBonita::active(fn)` | plugin activation | On an exception, the plugin is deactivated and the message is shown with `wp_die()`. |
| `MocaBonita::deactive(fn)` | plugin deactivation | On an exception, the message is shown with `wp_die()`. |
| `MocaBonita::uninstall(fn)` | plugin removal | Must be called from the plugin's `uninstall.php`, see below. |

Inside these three callbacks MocaBonita opens a real PDO connection (`MbMigration::enablePdoConnection()`), so the
Laravel **schema builder** is available there to create, change and drop tables. See
[Database: schema](database.md#schema-migrations).

`uninstall.php`:

```php
<?php

namespace MyPlugin;

use MocaBonita\MocaBonita;
use MyPlugin\model\Example;

if (!defined('ABSPATH')) {
    die('Access denied!' . PHP_EOL);
}

$pluginPath = plugin_dir_path(__FILE__);
$loader = require $pluginPath . 'vendor/autoload.php';
$loader->addPsr4(__NAMESPACE__ . '\\', $pluginPath);

MocaBonita::uninstall(function (MocaBonita $mocabonita) {
    Example::dropSchemaModel();
});
```

`MocaBonita::uninstall()` stops with an error if `WP_UNINSTALL_PLUGIN` is not defined, so it can't run from
anywhere else.

## 5. Folder structure

| Folder | Content |
|---|---|
| `controller/` | Controllers (`extends MbController`) |
| `model/` | Models (`extends MbModel`) |
| `event/` | Events (`extends MbEvent`) |
| `view/` | Views and templates, see [views](controllers-and-views.md#views) |
| `public/css`, `public/js`, `public/images` | Static files, see [MbPath](assets-and-paths.md#paths) |

Remember to declare the namespace in every class (`namespace MyPlugin\controller;`).

## 6. Session and flash messages (optional)

```php
MocaBonita::plugin(function (MocaBonita $mocabonita) {
    $mocabonita->enableSession();   // Symfony Session available in $mbRequest->session()
    $mocabonita->enableFlash();     // also enables flash messages ($mbRequest->getFlashBag())
    // ...
});
```

Next: [Pages](pages.md).
