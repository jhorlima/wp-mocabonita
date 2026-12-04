# Contributing to MocaBonita

Thanks for your interest! MocaBonita is not actively maintained, so contributions that modernize it are especially
welcome. Start with the [roadmap](ROADMAP.md), which lists known issues and a suggested modernization path.

## Getting the code

```bash
git clone https://github.com/jhorlima/wp-mocabonita.git
cd wp-mocabonita
composer install
```

To try changes in a real plugin, point the plugin's `composer.json` to your clone:

```json
{
    "repositories": [{"type": "path", "url": "../wp-mocabonita"}],
    "require": {"jhorlima/wp-mocabonita": "*@dev"}
}
```

The [agenda-contatos](https://github.com/jhorlima/agenda-contatos) plugin is a good playground. For a ready-made
local environment, [tcc-exemplo](https://github.com/jhorlima/tcc-exemplo) starts WordPress, MySQL, phpMyAdmin and PHP 7
with Xdebug through Docker Compose, with agenda-contatos installed (`docker-compose build && docker-compose up -d`,
then open http://localhost).

## Guidelines

- Keep backward compatibility within 3.x: don't rename public classes or methods. Deprecate them first
  (`@deprecated`) and keep the old name working.
- Write code, comments, docblocks and messages in English.
- Check syntax with `php -l` on every changed file. Add tests when you touch behavior (there is no test suite yet;
  starting one is the first item of the roadmap).
- Update the [guide](docs/guide/README.md) and the [changelog](CHANGELOG.md) together with the code.
- One topic per pull request, with a description of what changed and why.

## Reporting bugs

Open an issue with the PHP, WordPress and MocaBonita versions, the plugin configuration involved (pages, actions)
and the error message or unexpected output.
