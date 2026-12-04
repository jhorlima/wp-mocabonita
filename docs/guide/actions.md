# Actions and routing

Actions (`MocaBonita\tools\MbAction`) are what a page does. The `action` query parameter selects the action, and
`index` is the default.

## URLs

The same page and action can be reached in three ways:

| URL | Use | Response |
|---|---|---|
| `wp-admin/admin.php?page=contacts&action=create` | admin screen (inside the WordPress dashboard) | HTML inside the admin layout |
| `wp-admin/admin-post.php?page=contacts&action=create` | form posts, downloads, pages without the admin layout | raw HTML / file |
| `wp-admin/admin-ajax.php?page=contacts&action=create` | AJAX | JSON (see [JSON responses](request-and-response.md#json-responses-ajax)) |

For `admin-post.php` and `admin-ajax.php`, MocaBonita registers the WordPress hooks it needs: `admin_post_{action}`,
`admin_post_nopriv_{action}`, `wp_ajax_{action}` and `wp_ajax_nopriv_{action}`. Use `MbRequest` to build URLs:

```php
$mbRequest->urlAction('update', ['id' => 10]);  // current URL with action=update&id=10
$mbRequest->adminUrlQuery(['page' => 'contacts', 'action' => 'search'], 'admin-ajax.php');
```

## Adding actions

```php
$page->addMbAction('search-all');   // calls searchAllAction() on the page controller
```

The action name is converted to camelCase and suffixed with `Action`: `search-all` becomes `searchAllAction()`.
If someone requests an action that was never added, MocaBonita still runs it when the controller has a public method
with the matching name.

A new action comes with these defaults:

```php
$action = $page->addMbAction('search-all');

$action->setMbPage($page);
$action->setName('search-all');
$action->setFunctionName('searchAll');      // method name without the suffix
$action->setFunctionComplement('Action');   // method suffix (null = no suffix)
$action->setRequiresLogin(true);
$action->setRequiresAjax(false);
$action->setRequiresMethod(null);           // null = any HTTP method
$action->setShortcode(false);
$action->setRequiredParams([]);
$action->setCapability(null);               // null = use the page capability
```

## Three kinds of actions

The second argument of `addMbAction()` decides what the action runs:

```php
// 1) Controller method: a string is the method name (camelCase + "Action")
$page->addMbAction('list', 'findAll');      // => findAllAction()

// 2) Closure: receives (MbRequest $mbRequest, MbResponse $mbResponse, MbView $mbView)
$page->addMbAction('create', function (MbRequest $mbRequest) {
    return Contact::create($mbRequest->inputSource());
});
// or: $page->addMbAction('create')->setCallback(function (...) { ... });

// 3) Static data: anything else is returned as-is
$page->addMbAction('statuses', ['active', 'inactive']);
// or: $page->addMbAction('statuses')->setData([...]);
```

The order of precedence is: data (if not `null`), then callback, then controller method.

## Access rules

All setters return the action, so you can chain them:

```php
$page->addMbAction('delete')
    ->setRequiresMethod('DELETE')       // HTTP method (uppercase)
    ->setRequiredParam('id');           // ?id= must be present and not empty

$page->addMbAction('update')
    ->setRequiresMethod('PUT')
    ->setRequiredParams(['id', 'user_id']);

$page->getMbAction('index')
    ->setRequiresAjax(true)             // only through admin-ajax.php
    ->setRequiresMethod('GET')
    ->setRequiresLogin(false);          // public action (wp_ajax_nopriv_* / admin_post_nopriv_*)

$page->addMbAction('export')
    ->setCapability('edit_posts');      // capability for this action only
```

Before running an action, MocaBonita checks these rules in order. The first one that fails throws an `MbException`
(HTTP 400), which becomes the response:

1. the action exists (it was added, or the controller has the method);
2. **login**: if `requiresLogin`, a user must be logged in;
3. **capability**: if `requiresLogin`, `current_user_can($capability)` must be true;
4. **AJAX**: if `requiresAjax`, the request must be an AJAX request;
5. **HTTP method**: if `requiresMethod` is set, it must match the request method;
6. **required params**: every required query parameter must be present and not empty.

## What an action can return

| Return value | Normal request (HTML) | AJAX request (JSON `data`) |
|---|---|---|
| `null` | the controller's `MbView` is rendered | error 400 "No valid content has been submitted!" |
| `MbView` / any `Renderable` | rendered | error 400 |
| `string` | printed | `{"content": "..."}` |
| `array` | dumped (debug, via VarDumper) | the array |
| `Arrayable` (model, collection, paginator) | dumped (debug) | `toArray()` |
| `\SplFileInfo` (outside the admin) | file download | error 400 |
| `\Exception` / thrown exception | `Error: message` (admin notice in the dashboard), status 400 | `meta.message`; status = exception code (codes below 300 become 400) |
| `true` after `$mbResponse->redirect()` | redirect | redirect |

Details in [Request and response](request-and-response.md).

Next: [Controllers and views](controllers-and-views.md).
