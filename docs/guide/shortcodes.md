# Shortcodes

A MocaBonita shortcode is a [WordPress shortcode](https://developer.wordpress.org/plugins/shortcodes/) handled by
the controller of a page, much like an action. The page doesn't have to be added to MocaBonita for its shortcodes to
work.

```php
MocaBonita::plugin(function (MocaBonita $mocabonita) {
    $page = MbPage::create('Contacts')->setController(ContactController::class);

    // [contacts] => ContactController::listShortcode()
    $mocabonita->addMbShortcode('contacts', $page, 'list');

    // without a method name, the shortcode name is used: [contact-form] => contactFormShortcode()
    $mocabonita->addMbShortcode('contact-form', $page, null);
});
```

As with actions, the third argument can also be a `Closure` or static data.

## The controller method

Shortcode methods use the `Shortcode` suffix and receive the request, the response and the `MbShortCode`:

```php
use MocaBonita\tools\MbRequest;
use MocaBonita\tools\MbResponse;
use MocaBonita\tools\MbShortCode;

class ContactController extends MbController
{
    // [contacts limit="5"]
    public function listShortcode(MbRequest $mbRequest, MbResponse $mbResponse, MbShortCode $mbShortCode)
    {
        $parameters = $mbShortCode->getParameters();
        // ['attributes' => ['limit' => '5'], 'content' => null, 'tags' => 'contacts']

        $limit = (int) ($parameters['attributes']['limit'] ?? 10);

        return $this->getMbView()->with('contacts', Contact::limit($limit)->get());
    }
}
```

> The `agenda-contatos` example declares the method as `($attributes, $content, $tags)`. Those parameters actually
> receive the request, the response and the shortcode, so use the signature above.

The return value works like a normal (HTML) action: views are rendered, strings are printed, and exceptions print
their message. `$mbRequest->isShortcode()` is `true` while the shortcode runs.

## Views

By default a shortcode renders `view/shortcode/{shortcode-name}.phtml` inside the template `view/shortcode.phtml`.
A minimal template:

```php
<?php if (!defined('ABSPATH') || !$this instanceof \MocaBonita\view\MbView) die('Access denied!'); ?>
<?= $this->getContent(); ?>
```

To reuse an admin page view, change the page/action of the view:

```php
$this->getMbView()->setPage('contacts')->setAction('index');
```

## Handling form submissions

`addPostAction()` registers a second action that runs on POST requests **before** the shortcode action. Its return
value is available through `getPostData()`:

```php
$mocabonita->addMbShortcode('contact-form', $page, 'form')
    ->addPostAction('saveForm');            // => saveFormAction()

// ContactController
public function saveFormAction(MbRequest $mbRequest, MbResponse $mbResponse, MbShortCode $mbShortCode)
{
    return Contact::create($mbRequest->inputSource());
}

public function formShortcode(MbRequest $mbRequest, MbResponse $mbResponse, MbShortCode $mbShortCode)
{
    return $this->getMbView()->with('saved', $mbShortCode->getPostData());
}
```

## Assets

Each shortcode has its own `MbAsset`, loaded on the front end only when the shortcode is used. The page assets and
the plugin assets are loaded with it:

```php
$mocabonita->addMbShortcode('contacts', $page, 'list')
    ->getMbAsset()
    ->setCss(MbPath::pCssDir('contacts.css'))
    ->setJs(MbPath::pJsDir('contacts.js'));
```

Next: [Events](events.md).
