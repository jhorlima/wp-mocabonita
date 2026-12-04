# Audit

MocaBonita can record what happens in each request handled by the plugin: who made it, what was sent, what was
returned and which SQL queries ran. You decide where to store the record.

## Enabling

Pass `true` as the second argument of `MocaBonita::plugin()` and set a storage callback:

```php
MocaBonita::plugin(function (MocaBonita $mocabonita) {

    $mocabonita->getMbAudit()
        ->setStorage(function (array $audit) {
            // store wherever you want: a table, a file, a logging service...
            AuditLog::create(['payload' => json_encode($audit)]);
        })
        ->setOnlyMbPage(true)     // default: only MocaBonita pages and shortcodes are recorded
        ->setStoreView(false);    // true: also store the rendered HTML and the view variables

    // ... pages, shortcodes
}, true);
```

The callback runs on WordPress' `shutdown` hook. While auditing is enabled, MocaBonita's query log is on.

## Recorded data

```php
[
    'time'             => 1522170000,              // UNIX timestamp
    'user'             => [...],                   // MbWpUser::getCurrentUser(true)->toArray() ("Anonymous" if not logged in)
    'request'          => [
        'query', 'server', 'header', 'source', 'files', 'method', 'ip', 'path',
    ],
    'response'         => [
        'type'   => 'html|ajax|redirect|download|debug|shortcode',
        'data'   => ...,                           // JSON envelope, HTML, redirect URL, file info or view info
        'header' => [...],
        'status' => 200,
    ],
    'mocabonita_query' => [...],                   // queries run through MbDatabase / models
    'wordpress_query'  => [...],                   // $wpdb->queries (requires SAVEQUERIES)
    'session_data'     => [...],                   // when the session is enabled
]
```

The request data includes server variables, headers and the request body, which can contain passwords, cookies and
personal data. Filter the array before storing it, and protect the storage accordingly.
