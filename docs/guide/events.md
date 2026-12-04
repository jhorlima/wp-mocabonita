# Events

Events let you run code at fixed points of the request lifecycle, for example to check permissions, log, change the
response or handle errors for every page. An event is a class that extends `MocaBonita\tools\MbEvent` (a singleton)
and overrides the dispatcher methods it needs.

```php
<?php

namespace MyPlugin\event;

use MocaBonita\tools\MbAction;
use MocaBonita\tools\MbEvent;
use MocaBonita\tools\MbRequest;
use MocaBonita\tools\MbResponse;

class LogEvent extends MbEvent
{
    public function beforeActionDispatcher(MbRequest $mbRequest, MbResponse $mbResponse, MbAction $mbAction)
    {
        error_log("Running {$mbAction->getMbPage()->getSlug()}/{$mbAction->getName()}");
    }

    public function exceptionActionDispatcher(MbRequest $mbRequest, MbResponse $mbResponse, \Exception $exception)
    {
        error_log($exception->getMessage());
    }
}
```

Register it for one or more dispatchers:

```php
use MocaBonita\tools\MbEvent;
use MyPlugin\event\LogEvent;

MocaBonita::plugin(function (MocaBonita $mocabonita) {
    $mocabonita->setMbEvent(LogEvent::getInstance(), [
        MbEvent::BEFORE_ACTION,
        MbEvent::EXCEPTION_ACTION,
    ]);
});
```

Only register the dispatchers you override: the default implementation of each method throws an `MbException`.

## Dispatchers

Every dispatcher receives `(MbRequest $mbRequest, MbResponse $mbResponse, $complement)`:

| Constant | Method | Complement | When |
|---|---|---|---|
| `START_WORDPRESS` | `startWpDispatcher` | `MocaBonita` | right after the plugin callback, on every request. You can still add pages here. |
| `FINISH_WORDPRESS` | `finishWpDispatcher` | `MocaBonita` | end of MocaBonita's processing (skipped when the page threw an exception) |
| `BEFORE_PAGE` | `beforePageDispatcher` | `MbPage` | before a MocaBonita page runs |
| `AFTER_PAGE` | `afterPageDispatcher` | `MbPage` | after the page ran successfully |
| `EXCEPTION_PAGE` | `exceptionPageDispatcher` | `\Exception` | the page threw an exception (e.g. a failed access rule) |
| `FINISH_PAGE` | `finishPageDispatcher` | `MbPage` | always, after the page |
| `BEFORE_ACTION` | `beforeActionDispatcher` | `MbAction` | before an action (also for shortcode actions) |
| `AFTER_ACTION` | `afterActionDispatcher` | `MbAction` | after the action ran successfully |
| `EXCEPTION_ACTION` | `exceptionActionDispatcher` | `\Exception` | the action threw an exception |
| `FINISH_ACTION` | `finishActionDispatcher` | `MbAction` | always, after the action |
| `BEFORE_SHORTCODE` | `beforeShortcodeDispatcher` | `MbShortCode` | before a shortcode runs |
| `AFTER_SHORTCODE` | `afterShortcodeDispatcher` | `MbShortCode` | after the shortcode ran |

The order for a page request:

```
START_WORDPRESS
  BEFORE_PAGE
    (access rules)
    BEFORE_ACTION -> action -> AFTER_ACTION | EXCEPTION_ACTION -> FINISH_ACTION
  AFTER_PAGE | EXCEPTION_PAGE
  FINISH_PAGE
FINISH_WORDPRESS
```

If a `START_WORDPRESS` event calls `$mbResponse->redirect(...)`, the page is not processed.

Next: [Assets and paths](assets-and-paths.md).
