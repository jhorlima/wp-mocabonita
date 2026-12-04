# MocaBonita guide

MocaBonita is an MVC framework for building WordPress plugins with Composer, Laravel's Eloquent ORM and Symfony
HttpFoundation. This guide covers every feature of the framework. For the list of classes and methods, see the
[API reference](https://jhorlima.github.io/wp-mocabonita/).

1. [Getting started](getting-started.md): install MocaBonita, write the plugin's `index.php`, plugin lifecycle
2. [Pages](pages.md): admin menus, subpages, hidden pages, capabilities, page structures
3. [Actions and routing](actions.md): how URLs map to actions, access rules, data/callback/controller actions
4. [Controllers and views](controllers-and-views.md): controllers, `.phtml` views, templates, partials, macros
5. [Request and response](request-and-response.md): HTML and JSON responses, status codes, redirects, downloads,
   sessions, flash messages, admin notices, errors
6. [Database and models](database.md): Eloquent on `$wpdb`, WordPress models, transactions, pagination, schema
7. [Validation](validation.md): `MbValidation` and every rule with its arguments
8. [Shortcodes](shortcodes.md): shortcodes handled by controllers, POST handling, views and assets
9. [Events](events.md): lifecycle events and how to listen to them
10. [Assets and paths](assets-and-paths.md): CSS/JS enqueueing and the `MbPath` helpers
11. [Audit](audit.md): recording the requests handled by the plugin

A complete working example is the [agenda-contatos](https://github.com/jhorlima/agenda-contatos) plugin (a
contact book, with code and identifiers in Portuguese).

## Glossary

| Term | Class | Meaning |
|---|---|---|
| Plugin | `MocaBonita\MocaBonita` | Singleton that holds the configuration and dispatches the request |
| Page | `MocaBonita\tools\MbPage` | Identified by its slug (`?page=slug`); usually an admin menu entry |
| Action | `MocaBonita\tools\MbAction` | A behavior of a page (`?action=name`), handled by a controller method |
| Controller | `MocaBonita\controller\MbController` | Class with the `xxxAction()` / `xxxShortcode()` methods of a page |
| View | `MocaBonita\view\MbView` | PHP template (`.phtml`) rendered as the response |
| Shortcode | `MocaBonita\tools\MbShortCode` | WordPress shortcode handled by a page controller |
| Event | `MocaBonita\tools\MbEvent` | Listener called at points of the request lifecycle |
| Asset | `MocaBonita\tools\MbAsset` | List of CSS/JS files to enqueue |
| Model | `MocaBonita\tools\eloquent\MbModel` | Eloquent model running on `$wpdb` |
