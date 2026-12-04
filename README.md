# MocaBonita — an MVC framework for WordPress plugins

**MocaBonita** is a small PHP framework that brings an MVC structure, routing, validation and the
[Eloquent ORM](https://laravel.com/docs/5.5/eloquent) to **WordPress plugin development**. It reuses battle-tested
components from **Laravel** (`illuminate/database`, `illuminate/http`, `illuminate/pagination`) and **Symfony**
(`HttpFoundation`, `VarDumper`), so every plugin built with it follows the same, predictable layout and is easier to
maintain.

> **Project status:** MocaBonita was written between 2016 and 2018 and is **not actively maintained**. It works with
> PHP 7.x and the WordPress versions of that time. Read the [roadmap](ROADMAP.md) before using it in a new project.
> Contributions to modernize it are welcome.

- [Documentation (guide)](docs/guide/README.md)
- [API reference (phpDocumentor)](https://jhorlima.github.io/wp-mocabonita/)
- [Example plugin: agenda-contatos](https://github.com/jhorlima/agenda-contatos), a contact book built with MocaBonita
- [Changelog](CHANGELOG.md) · [Roadmap and known issues](ROADMAP.md) · [Contributing](CONTRIBUTING.md)

## Why MocaBonita?

WordPress plugins usually mix hooks, SQL, HTML and request handling in the same files, and every plugin invents its
own structure. MocaBonita gives all your plugins the same shape:

- **MVC**: pages, actions, controllers and PHP template views (`.phtml`).
- **Routing**: `?page=<slug>&action=<name>` is dispatched to `<Name>Action()` in the page controller, through
  `admin.php`, `admin-post.php` or `admin-ajax.php`.
- **Access rules per action**: login, WordPress capability, HTTP method, AJAX-only, required query parameters.
- **Automatic responses**: return a view, a string, an array or a model. MocaBonita renders HTML or sends a JSON
  envelope with the right HTTP status code. It also handles exceptions, redirects and file downloads.
- **Eloquent ORM on top of `$wpdb`**: models, relations, query builder and pagination, without opening a second DB
  connection. It ships models for WordPress posts, post meta, users and user meta.
- **Schema builder (migrations)**: create, update and drop your tables from the activation, deactivation and
  uninstall hooks.
- **Validation** and sanitization rules for strings, numbers, booleans, arrays/JSON, dates, objects and files.
- **Shortcodes** handled by controllers, with their own views, assets and POST handling.
- **Lifecycle events** (before/after/exception for WordPress, pages, actions and shortcodes).
- **Assets**: enqueue CSS/JS globally, per plugin, per page or per shortcode.
- **Session and flash messages** (Symfony Session), admin notices.
- **Audit**: record the user, request, response and SQL queries of every request.
- Resources load lazily, and MocaBonita does not change the WordPress lifecycle outside its own pages.

## Requirements

| | Supported |
|---|---|
| PHP | 7.0 – 7.4 (`composer.json` says `>=5.5.9`; see the [roadmap](ROADMAP.md) for PHP 8) |
| WordPress | 4.x (later versions are untested) |
| Composer | required, to install MocaBonita into your plugin's `vendor/` folder |

## Quick start

```bash
cd wp-content/plugins
mkdir my-plugin && cd my-plugin
composer require jhorlima/wp-mocabonita
```

Create the plugin's main file. **It must be named `index.php`**, because MocaBonita uses that name to register the
activation hooks:

```php
<?php
/**
 * Plugin Name: My Plugin
 * Description: A WordPress plugin built with MocaBonita
 * Version:     1.0.0
 */

namespace MyPlugin;

use MocaBonita\MocaBonita;
use MocaBonita\tools\MbPage;
use MyPlugin\controller\ContactController;
use MyPlugin\model\Contact;

if (!defined('ABSPATH')) {
    die('Access denied!' . PHP_EOL);
}

// Composer autoload + PSR-4 for the plugin's own classes (namespace MyPlugin\ => plugin folder)
$pluginPath = plugin_dir_path(__FILE__);
$loader = require $pluginPath . 'vendor/autoload.php';
$loader->addPsr4(__NAMESPACE__ . '\\', $pluginPath);

// Optional: runs when the plugin is activated (a good place to create tables)
MocaBonita::active(function (MocaBonita $mocabonita) {
    Contact::createSchemaModel();
});

// Plugin configuration
MocaBonita::plugin(function (MocaBonita $mocabonita) {

    $page = MbPage::create('Contacts')            // slug: "contacts"
        ->setDashicon('dashicons-book')
        ->setController(ContactController::class);

    $page->addMbAction('create');                 // ContactController::createAction()
    $page->addMbAction('search')                  // ContactController::searchAction()
        ->setRequiresAjax(true)
        ->setRequiresMethod('GET');

    $mocabonita->addMbPage($page);
    $mocabonita->addMbShortcode('contacts', $page, 'list'); // [contacts] => ContactController::listShortcode()
});
```

A controller:

```php
<?php

namespace MyPlugin\controller;

use MocaBonita\controller\MbController;
use MocaBonita\tools\MbRequest;
use MocaBonita\tools\MbResponse;
use MyPlugin\model\Contact;

class ContactController extends MbController
{
    // wp-admin/admin.php?page=contacts  (renders view/contacts/index.phtml inside view/index.phtml)
    public function indexAction(MbRequest $mbRequest, MbResponse $mbResponse)
    {
        return $this->getMbView()->with('contacts', Contact::paginate(20));
    }

    // wp-admin/admin.php?page=contacts&action=create
    public function createAction(MbRequest $mbRequest, MbResponse $mbResponse)
    {
        if ($mbRequest->isMethod('POST')) {
            Contact::create($mbRequest->inputSource());   // validated by Contact::validation()
            return $mbResponse->redirect($mbRequest->urlAction('index'));
        }

        return $this->getMbView();                       // view/contacts/create.phtml
    }

    // wp-admin/admin-ajax.php?page=contacts&action=search&q=john  => {"meta": {...}, "data": [...]}
    public function searchAction(MbRequest $mbRequest, MbResponse $mbResponse)
    {
        return Contact::where('name', 'like', '%' . $mbRequest->query('q') . '%')->get();
    }
}
```

Recommended plugin layout:

```
my-plugin/
├── index.php            # plugin header + MocaBonita configuration (required name)
├── uninstall.php        # optional, MocaBonita::uninstall(...)
├── composer.json
├── controller/          # MbController subclasses
├── model/               # MbModel subclasses
├── event/               # MbEvent subclasses
├── view/
│   ├── index.phtml      # template for admin pages
│   ├── shortcode.phtml  # template for shortcodes
│   └── contacts/        # one folder per page slug
│       ├── index.phtml  # one file per action
│       └── create.phtml
├── public/              # css/, js/, images/ (see MbPath)
└── vendor/
```

Continue with the [guide](docs/guide/README.md).

## How a request flows

```
WordPress loads ──> plugins_loaded ──> your MocaBonita::plugin() callback (pages, actions, shortcodes, events)
                                    └─> START_WORDPRESS events, global assets, shortcodes registered
?page=<slug> is a MocaBonita page? ──> BEFORE_PAGE ──> plugin + page assets
   └─> action checks (login, capability, AJAX, HTTP method, required params)
       └─> BEFORE_ACTION ──> Controller::actionResolver() ──> <action>Action() ──> AFTER_ACTION / EXCEPTION_ACTION
           └─> MbResponse turns the return value into HTML or JSON ──> AFTER_PAGE / FINISH_PAGE
```

## Documentation

| Topic | |
|---|---|
| [Getting started](docs/guide/getting-started.md) | installation, plugin file, activation/deactivation/uninstall |
| [Pages](docs/guide/pages.md) | admin menus, subpages, capabilities, page structures |
| [Actions and routing](docs/guide/actions.md) | URLs, access rules, data/callback/controller actions |
| [Controllers and views](docs/guide/controllers-and-views.md) | controllers, `.phtml` views, templates, partials |
| [Request and response](docs/guide/request-and-response.md) | HTML/JSON responses, redirects, downloads, sessions, flash messages |
| [Database and models](docs/guide/database.md) | Eloquent on `$wpdb`, WordPress models, pagination, schema/migrations |
| [Validation](docs/guide/validation.md) | rules and their arguments |
| [Shortcodes](docs/guide/shortcodes.md) | shortcodes backed by controllers |
| [Events](docs/guide/events.md) | lifecycle events |
| [Assets and paths](docs/guide/assets-and-paths.md) | CSS/JS enqueueing, `MbPath` helpers |
| [Audit](docs/guide/audit.md) | request auditing |

## History

MocaBonita was created by [Jhordan Lima](https://github.com/jhorlima) at the *Núcleo de Tecnologia da Informação*
of the *Universidade Estadual do Maranhão* (UEMA, Brazil) to standardize the university's WordPress plugins. It was
also presented as the author's undergraduate thesis (TCC). *Moça bonita* means "pretty girl" in Portuguese.

## License

[MIT](LICENSE)
