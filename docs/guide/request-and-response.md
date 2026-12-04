# Request and response

## MbRequest

`MocaBonita\tools\MbRequest` extends Laravel's `Illuminate\Http\Request`, so everything from the
[Laravel 5.5 request](https://laravel.com/docs/5.5/requests) is available (`query()`, `input()`, `file()`,
`isMethod()`, `ip()`, `header()`, ...). On top of that it adds WordPress-aware helpers:

| Method | Description |
|---|---|
| `query($key = null, $default = null)` | Query string parameters (`$_GET`) |
| `inputSource($key = null, $default = null)` | The request payload: form data or JSON body (for GET requests, the query string). Supports dot notation. |
| `allSource()` | `inputSource()` merged with the uploaded files |
| `hasQuery($key \| [$keys])` | Query parameters are present and not empty |
| `isAjax()` | Request made through `admin-ajax.php` (or `X-Requested-With`) |
| `isLogged()` | A WordPress user is logged in |
| `isAdmin()` | `is_admin()` |
| `isBlogAdmin()` | Request for an admin screen (`admin.php`) |
| `isLoginPage()` | `wp-login.php` / `wp-register.php` |
| `isShortcode()` | Currently rendering a MocaBonita shortcode |
| `isMocaBonitaPage()` | `?page=` is one of the plugin's pages |
| `getMbPage()` / `getMbAction()` | Current page and action |
| `isCurrentPage($slug)` / `isCurrentAction($name)` | Compare with `?page=` / `?action=` |
| `urlAction($action, array $query = [])` | Current URL with another action (and extra parameters) |
| `urlPagination($page, array $query = [])` | Current URL with another pagination page |
| `urlQuery(array $query)` | Current URL with exactly these parameters |
| `adminUrlQuery(array $query, $adminPage = 'admin.php')` | `admin_url()` with parameters |
| `homeUrlQuery(array $query, $homePage = '/')` | `home_url()` with parameters |
| `session()` / `getFlashBag()` | Session and flash bag (see below) |

## MbResponse

`MocaBonita\tools\MbResponse` extends `Illuminate\Http\Response`. MocaBonita fills it with the value returned by the
action, so normally you only use it for redirects, downloads, headers and notices.

### HTML responses

On `admin.php` (inside the dashboard), on `admin-post.php` and in shortcodes, the value returned by the action is
converted like this:

- `MbView`, other `Renderable` objects and strings are printed as they are;
- `null` renders the controller's view;
- `\SplFileInfo` sends a file download (not on admin screens; use `admin-post.php`);
- any other value is printed with Symfony VarDumper, which helps while debugging;
- exceptions print `<strong>Error:</strong> message`. On admin screens they show as an admin notice instead.

The status code is 200 for GET/DELETE, 201 for POST/PUT, 205 for other methods and 400 for exceptions.

### JSON responses (AJAX)

On `admin-ajax.php`, every response uses the same envelope, sent with `wp_send_json()`:

```json
{
    "meta": {
        "code": 200,
        "message": null
    },
    "data": [
        {"id": 1, "name": "John"}
    ]
}
```

- arrays are sent as `data`;
- `Arrayable` objects (models, collections, paginators) are converted with `toArray()`;
- strings are sent as `{"content": "..."}`;
- exceptions set `meta.code` to the exception code (400 if the code is below 300) and `meta.message` to the
  message. For an `MbException`, `data` holds its messages (e.g. validation errors per field);
- anything else (including `null` and views) is a 400 error: "No valid content has been submitted!".

Example with jQuery:

```js
jQuery.getJSON(ajaxurl, {page: 'contacts', action: 'search', q: 'john'})
    .done(function (response) { console.log(response.data); })
    .fail(function (xhr) { alert(xhr.responseJSON.meta.message); });
```

### Redirects

```php
return $mbResponse->redirect($mbRequest->urlAction('index'));
return $mbResponse->redirect(admin_url('admin.php'), ['page' => 'contacts'], 303);   // url, params, status
```

The redirect is sent right after the action and stops the request (`exit`), so the plugin callback has to run
before any output (the default `plugins_loaded` hook does).

### Downloads

Return an `\SplFileInfo` (e.g. `new \SplFileInfo($path)`) from an action called through `admin-post.php`, or call
`$mbResponse->downloadFile($file)`. The MIME type, size and `Content-Disposition` headers are set for you.

### Output buffer

On `admin-post.php`, `$mbResponse->setBuffer(true)` makes everything the action `echo`es the response content. This
does not work on admin screens, AJAX or shortcodes, where it throws an exception.

### Other helpers

```php
$mbResponse->disableCache();                         // no-cache headers
$mbResponse->header('X-Custom', 'value');            // any header
$mbResponse->adminNotice('Saved!', 'success');       // success | error | warning | info
```

## Errors

Throw an exception and MocaBonita turns it into the response (HTML or JSON, see above):

```php
use MocaBonita\tools\MbException;

throw new MbException('Contact not found', 404);

// with data and a list of messages (sent in "data" for AJAX requests)
throw new MbException('Invalid data', 422, null, ['email' => ['The e-mail is required']]);
```

`MbException::registerError($e)` shows any exception as an admin notice without interrupting the action.

## Session and flash messages

Enable them in the plugin callback:

```php
MocaBonita::plugin(function (MocaBonita $mocabonita) {
    $mocabonita->enableSession();                         // a Symfony\Component\HttpFoundation\Session\Session
    // or $mocabonita->enableSession($mySession);
    $mocabonita->enableFlash();                           // enables the session too, if needed
});
```

```php
$mbRequest->session()->set('step', 2);
$mbRequest->session()->get('step');

$mbRequest->getFlashBag()->add('success', 'Contact saved!');
$this->getMbView()->successFlash('Contact saved!');       // same thing, from the view object
```

Flash messages survive a redirect and are removed once they are read.

Next: [Database and models](database.md).
