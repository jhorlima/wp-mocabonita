# Changelog

All notable changes to MocaBonita are listed here. Older entries were reconstructed from the git history (the
original commit messages are in Portuguese). Versions follow the `version` field of `composer.json`.

## Unreleased

### Changed
- All exception and validation messages are now in English (e.g. `"The attribute 'name' cannot be null!"`).
  If your plugin compares or shows these messages to end users, review it.
- HTML error output now reads `Error:` instead of `Erro:`.
- Rewritten documentation in English: new README, a [guide](docs/guide/README.md), [roadmap](ROADMAP.md) and
  class-level docblocks.

### Fixed
- `MocaBonita::enableSession($session)` stored `true` instead of the given session.
- `MbView::getFlash()` did not return the messages.
- `paginate()` ignored a custom page name (Eloquent and query builders).
- `MbPage::getMbAction()`, `MbPage::getSubPage()` and `MbValidation::getErrorMessages($attribute)` raised notices
  for unknown keys instead of returning `null` / `[]`.
- `MbValidation::check()` failed when no rule was set.
- `MocaBonita::VERSION` now matches `composer.json`.

## 3.3.6.x (March – May 2018)
- Audit mode (`MbAudit`): records user, request, response and queries of each request.
- Output buffer support for `admin-post.php` actions (`MbResponse::setBuffer()`).
- Fixes for redirects inside events, AJAX route detection, shortcode assets, file MIME type validation and the
  `MbPostMeta` model.
- Better validation error messages.

## 3.3.5.x (February – March 2018)
- Configurable flash message type and WordPress hook used to start the plugin (`MocaBonita::plugin(..., $tag)`).
- Main message included in `exceptionFlash()`.
- Shortcode pagination fix.

## 3.3.3 – 3.3.4 (February 2018)
- Controller hooks `actionResolver()` and `viewResolver()`.
- Page structures (`MbPageStructure`) to organize page configuration in classes.
- View macros (`MbView::macro()`).
- Shortcode flow improvements (`addPostAction()`), session support, multisite support.

## 3.3.1 – 3.3.2.x (January – February 2018)
- `MbPivot` for many-to-many relations; `utf8mb4` charset and collation for the PDO connection.
- Validation fixes (booleans, integer `0`, duplicated rules, error format).
- Shortcode event fixes; admin notice fixes.

## 3.3.0 (September – October 2017)
- Transactions with retry attempts, query log, MySQL grammar for the `$wpdb` connection.
- Date parsing with timezones in validation and models.
- Request and view improvements; empty values handled as `null` in validation.
