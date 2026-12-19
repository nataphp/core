# NataPHP

NataPHP is a PHP web framework: MVC with an ORM, routing, forms, Smarty
views, authentication, cache, email, file storage and console commands. It
started as a derivative of CakePHP and has grown its own way since; it is the
framework behind a set of production applications.

It is developed for those applications first. It is public and MIT-licensed,
but it is not on Packagist, the documentation is partial, and the API changes
when the applications need it: read the [CHANGELOG](CHANGELOG.md), its
**Breaking** sections in particular, before upgrading.

## Requirements

- PHP 8.1 or later (tested on 8.2), with the `intl`, `mbstring` and `pdo`
  extensions.
- Composer.

## Installation

The package is installed from this repository. In the application's
`composer.json`:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/nataphp/core" }
    ],
    "require": {
        "nataphp/core": "^1.7"
    },
    "scripts": {
        "post-install-cmd": ["@php vendor/nataphp/core/scripts/sync-nata-assets.php"],
        "post-update-cmd": ["@php vendor/nataphp/core/scripts/sync-nata-assets.php"]
    }
}
```

The scripts copy the framework's frontend assets (`frontend/dist`) to the
application's `public/nata/`.

## What is in `src/`

| Folder | |
| --- | --- |
| `Http`, `Routing`, `Controller` | Requests and responses, middleware, the router ([routing guide](src/Routing/README.md)), controllers and components |
| `Database`, `ORM` | Connections and the query builder (on Doctrine DBAL), tables, entities, associations and behaviors ([queries guide](docs/orm/queries.md)) |
| `Form` | Form building, elements and validation |
| `View` | Smarty views, helpers and templates |
| `Auth` | Authentication and authorization, password hashing |
| `Cache`, `Log` | Cache engines (File, Redis, APCu, Memcached...), rate limiting, logging |
| `Email` | Messages, addresses, SMTP transport, IMAP client |
| `FilesystemManager` | File storage on local disk or S3-compatible stores |
| `Console`, `Command`, `Cron`, `Service` | Console commands, scheduled jobs, long-running services |
| `I18n`, `Utility`, `Collection`, `Event`, `Async` | Translation and dates, helpers (Hash, Inflector, Validation, Security...), collections ([guide](src/Collection/README.md)), events, fibers |

[CLAUDE.md](CLAUDE.md) is a quick reference of what the framework does and how
it behaves where it is not obvious, written for coding agents. An
application loads it from its own `CLAUDE.md` with
`@vendor/nataphp/core/CLAUDE.md`.

## Tests

```sh
composer install
composer test
```

The tests run on SQLite in memory and need no database server.

## Versions and security

Versions follow the git tags (`vX.Y.Z`) and are described in the
[CHANGELOG](CHANGELOG.md). Security fixes are listed there under **Security**;
only the latest version receives fixes.

To report a vulnerability, please do not open a public issue: use
[private vulnerability reporting](https://github.com/nataphp/core/security/advisories/new)
on this repository.

## License

MIT, see [LICENSE](LICENSE). Parts of the code are derived from CakePHP,
Copyright (c) Cake Software Foundation, Inc., also under the MIT License.
