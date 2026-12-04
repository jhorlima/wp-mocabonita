# Validation

`MocaBonita\tools\validation\MbValidation` validates **and sanitizes** an array of data. Each attribute gets one or
more rules. A rule may transform the value (trim, cast, format, ...), and the transformed data is what you get back.

```php
use MocaBonita\tools\validation\MbValidation;
use MocaBonita\tools\validation\MbStringValidation;
use MocaBonita\tools\validation\MbNumberValidation;

$validation = MbValidation::validate($mbRequest->inputSource())
    ->setValidations('name', MbStringValidation::getInstance(), ['min' => 3, 'max' => 100, 'trim' => true])
    ->setValidations('age', MbNumberValidation::getInstance(), ['min' => 18])
    ->setNullable(['age'])      // attributes allowed to be missing/empty (they become null)
    ->setRemoveUnused();        // drop attributes that have no rule

if ($validation->check()) {     // true when there are errors
    $errors = $validation->getErrorMessages();   // ['name' => ["The attribute 'name' must have at least '3' character(s)!"]]
} else {
    $data = $validation->getData();              // validated and sanitized data
}

// or throw an MbException (code 400) with the messages per attribute:
$validation->check(true);
```

- An attribute that has rules but is missing or empty (`null`, `''`, `'0'`, `[]`) fails with "cannot be null",
  unless it is listed in `setNullable()`. Booleans and integers (including `false` and `0`) are never considered
  empty.
- `toArray()` returns `['error' => bool, 'messages' => [...], 'data' => [...]]`.
- Models run validation automatically when their `validation()` method returns an `MbValidation` (see
  [models](database.md#validation-on-save)).
- In AJAX actions, a thrown validation `MbException` is sent as `meta.message` + `data` (messages per attribute).

## Rules

Every rule accepts a `filter` argument: a callable or `Closure` applied to the value at the end.

### `MbStringValidation`

| Argument | Type | Description |
|---|---|---|
| `min` / `max` | int | Minimum / maximum length (`max` is only checked together with `min`) |
| `trim` | bool | Trim and collapse repeated whitespace |
| `striptags` | bool \| string \| string[] | Strip HTML tags. A string or array lists the allowed tags (`'<b><i>'`) |
| `str_lower` / `str_upper` | bool | Convert case |
| `html_escape` | bool | `htmlspecialchars()` |
| `alpha_numeric` | bool | Keep only `[a-zA-Z0-9]` |
| `email` | bool | Must be a valid e-mail |
| `regex` | string | Must match the regular expression |
| `mask` | string | Apply a mask, `#` = next character: `'(##) #####-####'` |
| `in_array` | array | Must be one of the values |
| `filter` | callable | Final transformation |

### `MbNumberValidation`

| Argument | Type | Description |
|---|---|---|
| `float` | bool | Cast to float (default: integer) |
| `min` / `max` | number | Minimum / maximum value (`max` is only checked together with `min`) |
| `in_array` | array | Must be one of the values |
| `filter` | callable | Final transformation |

### `MbBooleanValidation`

| Argument | Type | Description |
|---|---|---|
| `int` | bool | Also accept numeric values: `> 0` is `true`, anything else is `false` |

### `MbArrayValidation`

| Argument | Type | Description |
|---|---|---|
| `json` | bool | Accept a JSON string and decode it |
| `min` / `max` | int | Minimum / maximum number of elements (`max` is only checked together with `min`) |
| `callable` | callable | Function applied to every element; it must return truthy for each one |
| `filter` | callable | Final transformation |

### `MbDateValidation`

Returns a `Carbon` instance by default.

| Argument | Type | Description |
|---|---|---|
| `input_format` | string | Expected input format (`'d/m/Y'`). Without it, the value goes to `Carbon::parse()` |
| `timezone` | string | Timezone to convert to (default: the WordPress `timezone_string`, then `America/Fortaleza`) |
| `output_format` | string | Return a formatted string instead of `Carbon` |
| `output_timestamp` | bool | Return a UNIX timestamp |
| `filter` | callable | Final transformation |

### `MbObjectValidation`

| Argument | Type | Description |
|---|---|---|
| `instanceof` | string \| object | Must be an instance of this class |
| `filter` | callable | Final transformation |

### `MbFileValidation`

Validates `\SplFileInfo` objects, such as uploaded files from `$mbRequest->file('photo')` or `allSource()`.

| Argument | Type | Description |
|---|---|---|
| `mimetype` | string \| string[] | Allowed MIME types |
| `extension` | string \| string[] | Allowed extensions |
| `minSize` / `maxSize` | int | Size limits in KB |
| `arrayFiles` | bool | The value is an array of files; validate each one |
| `filter` | callable | Final transformation |

```php
MbValidation::validate($mbRequest->allSource())
    ->setValidations('photo', MbFileValidation::getInstance(), [
        'mimetype' => ['image/jpeg', 'image/png'],
        'maxSize'  => 2048,
    ])
    ->check(true);
```

## Writing your own rule

Extend `MbValidationBase`, return the (possibly transformed) value, or throw an exception with the message:

```php
use MocaBonita\tools\validation\MbValidationBase;

class CpfValidation extends MbValidationBase
{
    public function validate($value, array $arguments = [])
    {
        $digits = preg_replace('/\D/', '', $value);

        if (strlen($digits) !== 11) {
            throw new \Exception("The attribute '{$this->getAttribute()}' is not a valid CPF!");
        }

        return $digits;
    }
}

$validation->setValidations('cpf', CpfValidation::getInstance());
```

Next: [Shortcodes](shortcodes.md).
