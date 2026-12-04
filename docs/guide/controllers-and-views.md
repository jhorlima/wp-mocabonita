# Controllers and views

## Controllers

A controller extends `MocaBonita\controller\MbController`. Each public `{action}Action()` method handles an action of
the page, and each `{shortcode}Shortcode()` method handles a [shortcode](shortcodes.md).

```php
<?php

namespace MyPlugin\controller;

use MocaBonita\controller\MbController;
use MocaBonita\tools\MbException;
use MocaBonita\tools\MbRequest;
use MocaBonita\tools\MbResponse;
use MyPlugin\model\Contact;

class ContactController extends MbController
{
    public function indexAction(MbRequest $mbRequest, MbResponse $mbResponse)
    {
        $this->getMbView()->with('contacts', Contact::all());

        return $this->getMbView();               // or simply return null
    }

    public function createAction(MbRequest $mbRequest, MbResponse $mbResponse)
    {
        $contact = new Contact($mbRequest->inputSource());

        $this->getMbView()
            ->setAction('form')                  // render view/{page}/form.phtml instead of create.phtml
            ->with('contact', $contact);

        if ($mbRequest->isMethod('POST')) {
            try {
                $contact->save();
                return $mbResponse->redirect($mbRequest->urlAction('index'));
            } catch (\Exception $e) {
                MbException::registerError($e);  // show the error as an admin notice
            }
        }

        return $this->getMbView();
    }
}
```

Action methods receive `(MbRequest $mbRequest, MbResponse $mbResponse, MbView $mbView)`. Inside the controller the
same objects are also available as `$this->mbRequest`, `$this->mbResponse` and `$this->mbView`, or through
`getMbRequest()`, `getMbResponse()` and `getMbView()`.

A controller is created once per request, the first time its page needs it. Calling a method that does not exist
throws an `MbException`.

### Hooks

Override these methods to run code for every action of a controller:

```php
class ContactController extends MbController
{
    // Runs before every action (and shortcode) of this controller
    public function actionResolver(MbAction $mbAction)
    {
        if ($mbAction->getName() !== 'index') {
            $this->getMbResponse()->disableCache();
        }
    }

    // Runs when the view is attached to the controller; customize the view for all actions
    public function viewResolver(MbView $mbView)
    {
        return $mbView->setTemplate('layouts/contacts');
    }
}
```

## Views

`MocaBonita\view\MbView` renders plain PHP files (`.phtml` by default) from the plugin's `view/` folder, in two
steps:

1. the **action view**, `view/{page-slug}/{action}.phtml`;
2. the **template**, `view/{template}.phtml` (`index` by default), which wraps the action view and prints it with
   `$this->getContent()`.

```
view/
├── index.phtml              # template for admin pages
├── shortcode.phtml          # template for shortcodes
└── contacts/
    ├── index.phtml          # ?page=contacts
    └── form.phtml           # used by the create/update actions
```

`view/index.phtml` (template):

```php
<?php if (!defined('ABSPATH') || !$this instanceof \MocaBonita\view\MbView) die('Access denied!'); ?>

<div class="wrap">
    <h1><?= esc_html($this->getMbRequest()->getMbPage()->getName()); ?></h1>
    <a href="<?= $this->getMbRequest()->urlAction('create'); ?>">New contact</a>

    <?= $this->getContent(); ?>
</div>
```

`view/contacts/index.phtml` (action view):

```php
<?php if (!defined('ABSPATH') || !$this instanceof \MocaBonita\view\MbView) die('Access denied!'); ?>

<table class="widefat">
    <?php foreach ($this->contacts as $contact): ?>
        <tr>
            <td><?= esc_html($contact->name); ?></td>
            <td><a href="<?= $this->getMbRequest()->urlAction('update', ['id' => $contact->id]); ?>">Edit</a></td>
        </tr>
    <?php endforeach; ?>
</table>
```

Inside a view, `$this` is the `MbView` instance:

| In the view | Description |
|---|---|
| `$this->name` | a variable set with `with('name', $value)` or `setAttribute()` (`null` if missing) |
| `$this->getAttribute()` | all variables |
| `$this->getMbRequest()` / `$this->getMbResponse()` | current request/response |
| `$this->getContent()` | output of the action view (in templates) |
| `$this->piece('partials/pagination')` | includes `view/partials/pagination.phtml` |

### Configuring the view

```php
$view = $this->getMbView();

$view->with('contacts', $contacts);          // one variable
$view->setAttributes(['a' => 1, 'b' => 2]);  // replace all variables
$view->setTemplate('blank');                 // view/blank.phtml as template
$view->setAction('form');                    // view/{page}/form.phtml
$view->setPage('shared');                    // view/shared/{action}.phtml
$view->setExtension('php');                  // .php instead of .phtml
$view->setViewPath(MbPath::pViewDir('admin/')); // views in view/admin/...
$view->setView('index', 'contacts', 'form', ['contact' => $c]); // all at once
```

If the action view or the template file doesn't exist, MocaBonita shows an admin notice with the missing path and
renders the rest.

### Macros

`MbView` uses Laravel's `Macroable` trait, so you can add helpers available to every view:

```php
MbView::macro('money', function ($value) {
    return 'R$ ' . number_format($value, 2, ',', '.');
});

// in a view
<?= $this->money($order->total); ?>
```

### Flash messages from the view object

With [flash messages](request-and-response.md#session-and-flash-messages) enabled:

```php
$this->getMbView()->successFlash('Contact saved!');
$this->getMbView()->errorFlash(['First error', 'Second error']);
$this->getMbView()->infoFlash('...');
$this->getMbView()->warnFlash('...');
$this->getMbView()->exceptionFlash($exception);   // MbException messages are listed per attribute

// in the view
<?php foreach ($this->getFlashes() as $type => $messages): ?> ... <?php endforeach; ?>
```

Next: [Request and response](request-and-response.md).
