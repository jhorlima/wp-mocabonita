# Roadmap, known issues and modernization notes

MocaBonita was last developed in 2018. This document records the current state of the code (reviewed in December
2026) so that anyone who wants to continue the project knows where to start.

## Current state

- About 8,700 lines of PHP in `src/`, organized as `MocaBonita` (entry point), `tools/` (pages, actions, request,
  response, assets, events, shortcodes, paths), `tools/eloquent/` (Eloquent on `$wpdb`), `tools/validation/`,
  `controller/`, `view/`, `model/` (WordPress tables) and `audit/`.
- There are **no automated tests**.
- `composer.json` declares `php >= 5.5.9`, `illuminate/* ~5`, `nesbot/carbon ~1.20` and `symfony/var-dumper ~3`.
  Composer resolves these to Illuminate 5.5, Symfony 3.4 and Carbon 1.39, all end-of-life.
- Code and messages are in English. Class and method names (`Mb*`) are unchanged since 3.x.

## Known issues

### Compatibility

1. **PHP 8.2+**: Carbon 1.x crashes when parsing dates (`Carbon::setLastErrors(): Argument #1 must be of type
   array, false given`). This breaks `MbDateValidation` and Eloquent date attributes (timestamps). Illuminate 5.5
   also emits many deprecation notices on PHP 8.x. **Use PHP 7.x**, or upgrade the dependencies (see below).
2. **Security advisories**: `composer audit` reports advisories for `illuminate/database` 5.5, `nesbot/carbon` 1.x
   and `symfony/http-foundation` 3.4. None of these releases receives fixes anymore.
3. `require-dev` (`johnpbloch/wordpress 4.2`, `phpdocumentor/phpdocumentor 2.9`, `phpunit ~4`) cannot be installed
   with Composer 2. Remove or update it before running `composer update`.

### Design limitations

4. **One MocaBonita plugin per site** (a limitation already noted in the 2019 thesis). Every plugin bundles its own copy of MocaBonita in `vendor/`, but the classes
   share the same namespace. With two MocaBonita plugins active, the copy loaded first wins: `MbPath` detects the
   plugin folder from MocaBonita's own location, and the `MocaBonita` singleton is shared. Solutions: install
   MocaBonita once as a must-use plugin, or prefix each copy with a tool such as
   [PHP-Scoper](https://github.com/humbug/php-scoper) or [Strauss](https://github.com/BrianHenryIE/strauss).
5. The plugin's main file must be named `index.php` (`MbPath::pBaseN()`).
6. **Shortcode output is echoed, not returned.** WordPress expects shortcode callbacks to return their HTML, so the
   output can appear before the rest of the post content.
7. The `$wpdb` connection emulates parameter binding with `vsprintf()` and `esc_sql()` (`MbDatabaseManager::bindParams()`).
   It works for the queries Eloquent generates, but `$wpdb->prepare()` or real prepared statements would be safer.
8. `MbDatabaseManager::pretend()` is not implemented, and the schema builder needs a separate PDO connection
   (`MbMigration`).
9. `MbDateValidation` falls back to the `America/Fortaleza` timezone when WordPress has no `timezone_string`
   (only a UTC offset). `wp_timezone()` would be the right source today.
10. Unless the session is enabled, flash helpers (`MbView::successFlash()`, ...) fail because no session exists.
11. With the default `illuminate/pagination` setup, `$paginator->links()` has no view factory. Build pagination
    links with `MbRequest::urlPagination()` instead.
12. The generated API reference in `docs/` (phpDocumentor 2) dates from March 2018. It still lists the removed
    `MbSession` class and does not include the English messages and docblocks. Regenerate it after upgrading
    phpDocumentor.

## The author's plans (2019)

The thesis that presented MocaBonita ends with this future work, which was never carried out:

- rewrite the core for the latest PHP version, using the language's native type checks to make it faster and
  safer (the 3.x code adds many manual checks to support old PHP versions);
- turn the framework into a **standalone WordPress plugin**, so that several plugins can use it at the same time
  (issue 4 above);
- keep compatibility with existing plugins while making the framework more secure and stable;
- write better documentation for the community (done in December 2026: README and `docs/guide`).

The thesis also notes that the convenience layer makes a MocaBonita plugin somewhat slower than a hand-written one.
Measuring and reducing that overhead is still an open task.

## Suggested modernization path

1. **Tests first**: add PHPUnit with [WorDBless](https://github.com/Automattic/wordbless) or
   [wp-phpunit](https://github.com/wp-phpunit/wp-phpunit), starting with validation, routing (`runCurrentPage`),
   and response formatting (`MbResponse::ajaxContent/htmlContent`).
2. **CI**: GitHub Actions matrix with PHP 7.4 and 8.x.
3. **Dependencies**: move to `illuminate/*` 8+ (or 10+/11+), `nesbot/carbon` 2+/3+, `symfony/*` 5.4+/6+, and set
   `"php": ">=7.4"` or higher. The places most affected:
   - `MbDatabaseManager` must implement the newer `ConnectionInterface` methods (`scalar()`, `selectFromWriteConnection()`, ...);
   - `MbDatabaseQueryBuilder::paginate()` / `MbDatabaseEloquentBuilder::paginate()` signatures;
   - `MbPivot` (Laravel changed its pivot classes several times);
   - `MbRequest::session()` and the Symfony Session API.
4. **Namespacing**: solve issue 4, e.g. by documenting a Strauss/PHP-Scoper setup in the getting-started guide.
5. **Shortcodes**: return the output instead of echoing it.
6. **Coding standards**: PSR-12 + PHPStan; replace `Mb*` getters/setters only behind a major version.
7. **Docs**: regenerate the API reference with phpDocumentor 3 (or Doctum) in CI and publish the guide with GitHub
   Pages.
8. **Releases**: tag versions in git (`v3.3.6.10`, ...) so Packagist exposes stable releases, and drop the
   `version` field from `composer.json`.
