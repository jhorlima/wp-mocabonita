# Assets and paths

## Assets

`MocaBonita\tools\MbAsset` is a list of CSS and JavaScript files that MocaBonita enqueues with
`wp_enqueue_style()` / `wp_enqueue_script()`. There are four scopes:

| Scope | How to get it | Loaded |
|---|---|---|
| WordPress | `$mocabonita->getAssetsWordpress()` | on every request |
| Plugin | `$mocabonita->getAssetsPlugin()` | on every page of the plugin |
| Page | `$page->getMbAsset()` | on that page |
| Shortcode | `$shortcode->getMbAsset()` | where the shortcode is used (with the page and plugin assets) |

```php
use MocaBonita\tools\MbPath;

$mocabonita->getAssetsPlugin()
    ->setCss(MbPath::pCssDir('app.css'))
    ->setJs(MbPath::pJsDir('app.js'));               // setJs($url, $inTheFooter = true, $version = false)

$page->getMbAsset()
    ->setCss('https://cdn.example.com/lib.css')
    ->setJs(MbPath::pJsDir('contacts.js'), false, '1.2.0');
```

MocaBonita picks the enqueue hook from the request (`admin_enqueue_scripts`, `login_enqueue_scripts` or
`wp_enqueue_scripts`). To force one, call `setActionEnqueue('admin' | 'login' | 'front')`.

## Paths

`MocaBonita\tools\MbPath` builds paths and URLs inside the plugin. All methods are static and take an optional
`$complement` that is appended to the result:

| Method | Returns | Example |
|---|---|---|
| `pName()` | plugin folder name | `my-plugin` |
| `pBaseN()` | plugin basename | `my-plugin/index.php` |
| `pDir($c)` | plugin directory | `/var/www/wp-content/plugins/my-plugin` |
| `pUrl($c)` | plugin URL | `https://site/wp-content/plugins/my-plugin` |
| `pViewDir($c, $path = 'view')` | views directory | `.../my-plugin/view/` |
| `pCssDir($c, $path = 'public/css')` | CSS URL | `.../my-plugin/public/css/app.css` |
| `pJsDir($c, $path = 'public/js')` | JavaScript URL | `.../my-plugin/public/js/app.js` |
| `pImgDir($c, $path = 'public/images')` | images URL | `.../my-plugin/public/images/logo.png` |
| `pBwDir($c, $path = 'public/bower_components')` | Bower packages URL | `.../public/bower_components/jquery/dist/jquery.min.js` |

MbPath finds the plugin folder from the location of MocaBonita inside the plugin's `vendor/` folder, and it assumes
the main file is `index.php`.

Next: [Audit](audit.md).
