# Database and models

MocaBonita runs [Laravel's Eloquent ORM](https://laravel.com/docs/5.5/eloquent) and query builder **on top of
WordPress' `$wpdb`**. Queries reuse the connection WordPress already has, show up in WordPress' query log and
respect `$wpdb` settings. Bindings are escaped with `esc_sql()`.

## Models

```php
<?php

namespace MyPlugin\model;

use Illuminate\Database\Schema\Blueprint;
use MocaBonita\tools\eloquent\MbModel;
use MocaBonita\tools\validation\MbStringValidation;
use MocaBonita\tools\validation\MbValidation;

class Contact extends MbModel
{
    protected $fillable = ['name', 'email', 'phone'];

    // Table name: by default the snake_case plural of the class name ("contacts").
    // protected $table = 'my_contacts';          // explicit name
    protected $wordpressPrefix = true;            // prefix with $wpdb->prefix => "wp_contacts"

    // Called before every save(); see the validation guide
    protected function validation(array $attributes)
    {
        return MbValidation::validate($attributes)
            ->setValidations('name', MbStringValidation::getInstance(), ['min' => 3, 'max' => 100, 'trim' => true])
            ->setValidations('email', MbStringValidation::getInstance(), ['email' => true])
            ->setNullable(['phone'])
            ->setRemoveUnused();
    }

    // Used by Contact::createSchemaModel(), see "Schema" below
    public function createSchema(Blueprint $table)
    {
        $table->increments('id');
        $table->string('name', 100);
        $table->string('email');
        $table->string('phone')->nullable();
        $table->timestamps();
    }
}
```

Everything from Eloquent 5.5 works: `all()`, `find()`, `where()`, relations (`hasMany`, `belongsTo`,
`belongsToMany` with `MbPivot`), scopes, accessors/mutators, casts, soft deletes, events, and so on.

```php
$contact = Contact::create(['name' => 'John', 'email' => 'john@example.com']);
$contact->update(['phone' => '55-98999999999']);
Contact::where('name', 'like', 'J%')->orderBy('name')->get();
```

### Validation on save

When `validation()` returns an `MbValidation`, `save()` (and so `create()` and `update()`) runs
`check(true)`. On failure it throws an `MbException` with the messages for each attribute; on success it saves the
validated and sanitized data. `validation()` can also return an array (the attributes to save), or `null` to skip
validation. To skip validation for a single call:

```php
$contact->save(['validation' => false]);
```

## WordPress models

| Model | Table | Highlights |
|---|---|---|
| `MocaBonita\model\MbPost` | `{prefix}posts` | `MbPost::type('page')`, `->meta()`, `MbPost::attachFile(UploadedFile $file, $parentId)` uploads a file into the media library |
| `MocaBonita\model\MbPostMeta` | `{prefix}postmeta` | `->post()` |
| `MocaBonita\model\MbWpUser` | `{base_prefix}users` | `MbWpUser::getCurrentUser()` (throws if nobody is logged in; pass `true` to get an "Anonymous" user instead), `->metas()` |
| `MocaBonita\model\MbWpUserMeta` | `{base_prefix}usermeta` | |

On multisite, `MbPost` and `MbPostMeta` use the current blog's tables. Call `setBaseTable()` on the model to use
the main site's tables.

## Query builder and raw queries: `MbDatabase`

`MocaBonita\tools\eloquent\MbDatabase` is a facade for the `$wpdb` connection, the equivalent of Laravel's `DB`:

```php
use MocaBonita\tools\eloquent\MbDatabase;

global $wpdb;
MbDatabase::table($wpdb->options)->where('option_name', 'siteurl')->value('option_value');
MbDatabase::select('SELECT * FROM wp_contacts WHERE id = ?', [10]);
MbDatabase::raw('COUNT(*)');

MbDatabase::transaction(function () {
    // ... rolled back if an exception is thrown
});

MbDatabase::enableQueryLog();
MbDatabase::getQueryLog();   // [['query' => ..., 'bindings' => ..., 'time' => ms], ...]
```

## Pagination

`paginate()` (on models and on the query builder) reads the current page from the `pagination` query parameter,
and links point to the current URL:

```php
$contacts = Contact::orderBy('name')->paginate(20);   // ?page=contacts&pagination=2

$contacts->items();
$contacts->currentPage();
$contacts->lastPage();
$mbRequest->urlPagination($contacts->currentPage() + 1);   // URL of the next page
```

To use another parameter name: `MbDatabaseQueryBuilder::setPagination('p')`.

## Schema (migrations)

`$wpdb` can't run Laravel's schema builder, so MocaBonita opens a PDO connection (with the `DB_*` constants of
`wp-config.php`) **inside the `active`, `deactive` and `uninstall` callbacks**. That's where tables are created and
changed:

```php
MocaBonita::active(function () {
    Contact::createSchemaModel();        // CREATE TABLE if it doesn't exist (calls createSchema())
    // Contact::createSchemaModel(true); // drop and recreate
    // Contact::updateSchemaModel();     // ALTER TABLE (calls updateSchema(Blueprint $table))
});

MocaBonita::uninstall(function () {
    Contact::dropSchemaModel();          // DROP TABLE IF EXISTS
});
```

Tables are created with the InnoDB engine. For anything else, use the schema builder directly
([Laravel 5.5 migrations](https://laravel.com/docs/5.5/migrations)):

```php
use MocaBonita\tools\MbMigration;

MbMigration::schema()->table('wp_contacts', function (Blueprint $table) {
    $table->index('email');
});
```

To use the schema builder anywhere else, call `MbMigration::enablePdoConnection()` first.

Next: [Validation](validation.md).
