# Pages

A page (`MocaBonita\tools\MbPage`) is the unit of routing in MocaBonita. It is identified by its **slug**, which is
the value of the `page` query parameter (`?page=example`). Unless hidden, it also shows up in the WordPress admin
menu. A page has:

- a **controller** (`setController()`),
- a list of **actions** (`addMbAction()`); every page starts with an `index` action,
- its own **assets** (`getMbAsset()`),
- optional **subpages**.

## Creating a page

```php
use MocaBonita\tools\MbPage;

$page = MbPage::create('Example');   // name "Example", slug "example"
```

These are the defaults of a new page:

```php
$page->setName('Example');                    // also sets the slug: sanitize_title($name)
$page->setSlug('example');                    // setSlug($slug, $sanitize = true)
$page->setCapability('manage_options');       // capability required to see the menu / run actions
$page->setDashicon('dashicons-editor-code');  // https://developer.wordpress.org/resource/dashicons/
$page->setHideMenu(false);
$page->setMbAsset(new MbAsset());
$page->setMainMenu(true);
$page->setSubMenu(false);
$page->setMenuPosition(1);
$page->addMbAction('index');
```

`setName()` also overwrites the slug, so call `setSlug()` **after** `setName()` if you want a custom slug.

After configuring a page, register it:

```php
$mocabonita->addMbPage($page);
```

A page that is not added to MocaBonita can't be opened. Its shortcodes still work.

Pages can be created in the `MocaBonita::plugin()` callback or in a `START_WORDPRESS` [event](events.md).

## Common settings

| Method | Description |
|---|---|
| `setController(string\|MbController $controller)` | Controller class name (instantiated lazily) or instance. |
| `setCapability(string $capability)` | [Capability](https://wordpress.org/documentation/article/roles-and-capabilities/) needed to see the menu. Actions inherit it unless they set their own. It is only checked for actions that require login. |
| `setDashicon(string $dashicon)` | Menu icon (dashicon class or image URL). |
| `setMenuPosition(int $position)` | Position in the admin menu. |
| `setHideMenu(bool $hide = true)` | Registers the page without a menu entry. The page stays reachable via `admin.php?page=slug`. |
| `setRemovePageSubmenu(bool $remove = true)` | For pages with subpages: removes the duplicate first submenu entry that WordPress adds for the parent page. |
| `getMbAsset()` | CSS/JS loaded only on this page. See [assets](assets-and-paths.md). |

## Subpages

A subpage is a regular page shown as a submenu of another page. Add subpages **before** calling `addMbPage()` on the
parent; the parent registers its subpages itself, so you don't add them separately.

```php
$parent = MbPage::create('Contacts');

// 1) create the page and attach it
$reports = MbPage::create('Reports')->setController(ReportController::class);
$parent->setSubPage($reports);

// 2) or create it straight from the parent (name, optional slug)
$settings = $parent->addSubPage('Settings', 'contacts-settings')
    ->setController(SettingsController::class);

$parent->setRemovePageSubmenu();   // optional
$mocabonita->addMbPage($parent);   // also adds "Reports" and "Settings"
```

## Page structures

As a plugin grows, `index.php` gets crowded. `MbPageStructure` moves the configuration of a page into its own class:

```php
namespace MyPlugin\structure;

use MocaBonita\tools\MbPage;
use MocaBonita\tools\MbPageStructure;
use MyPlugin\controller\ContactController;

class ContactsPage extends MbPageStructure
{
    public function structure(MbPage $mbPage)
    {
        $mbPage->setController(ContactController::class)
            ->setDashicon('dashicons-book');

        $mbPage->addMbAction('create');

        // shortcode bound to this page
        $this->shortCode('contacts', 'list');

        // $this->getMbRequest(), $this->getMbResponse() and $this->getMocaBonita() are available here

        // call $this->disablePage() to only register the shortcodes, without adding the page
    }
}
```

```php
MocaBonita::plugin(function (MocaBonita $mocabonita) {
    $mocabonita->addMbPageStructure('Contacts', ContactsPage::getInstance());
});
```

Next: [Actions and routing](actions.md).
