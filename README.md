# Silverleaf

A simple Laravel package for monitoring and logging executed database queries into separate log files per connection.

Instead of sifting through a single crowded application log or adding manual query listeners while debugging, you enable
Silverleaf and let the package capture queries automatically for each database connection.

## Table of Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Quick Start](#quick-start)
    - [1. Enable query logging](#1-enable-query-logging)
    - [2. Inspect the log files](#2-inspect-the-log-files)
- [Configuration](#configuration)
    - [Environment variables](#environment-variables)
    - [Monitoring specific connections](#monitoring-specific-connections)
    - [Publishing the configuration file](#publishing-the-configuration-file)
- [Log Files](#log-files)
    - [File location and naming](#file-location-and-naming)
    - [Log format](#log-format)
- [Production Considerations](#production-considerations)
- [Contributions](#contributions)
- [License](#license)

## Requirements

- PHP 8.3 or higher
- Laravel 13 or higher

## Installation

Install the package via Composer:

```bash
composer require xumaflux/silverleaf
```

Laravel will register the package automatically.

## Quick Start

### 1. Enable query logging

Silverleaf is disabled by default. To turn it on, add the following to your `.env` file:

```env
SILVERLEAF_ENABLED=true
```

### 2. Inspect the log files

Once enabled, Silverleaf listens for executed database queries and writes them to a separate log file per connection
under `storage/logs/queries/`.

You can follow a connection's queries in real time with `tail`:

```bash
tail -f storage/logs/queries/mysql.log
```

Each executed query is written as an `info` log entry containing the raw SQL statement and its execution time in
milliseconds:

```log
[2026-09-17 10:15:42] local.INFO: select * from `users` where `email` = 'john@example.com' limit 1 {"time":1.42}
```

## Configuration

### Environment variables

Silverleaf is configured through two environment variables:

- `SILVERLEAF_ENABLED` (default: `false`): enables or disables database query logging globally.
- `SILVERLEAF_CONNECTIONS` (default: empty): comma-separated list of database connections to monitor.

When `SILVERLEAF_ENABLED` is `false`, no database listener is registered and queries run with no logging overhead.

If your application uses configuration caching, run `php artisan config:clear` (or `php artisan config:cache` in
production) after changing environment variables.

### Monitoring specific connections

By default, Silverleaf logs queries from all active database connections. To monitor only specific connections, list
their names in `SILVERLEAF_CONNECTIONS` separated by commas:

```env
SILVERLEAF_CONNECTIONS=mysql,pgsql
```

Whitespace around connection names is trimmed automatically. Leave `SILVERLEAF_CONNECTIONS` empty or unset to capture
queries across all connections.

### Publishing the configuration file

If you want to customize the configuration directly, publish `config/silverleaf.php` using Artisan:

```bash
php artisan vendor:publish --provider="Xumaflux\Silverleaf\SilverleafServiceProvider"
```

This copies the default configuration file to `config/silverleaf.php`:

```php
return [
    'enabled' => filter_var(env('SILVERLEAF_ENABLED', false), FILTER_VALIDATE_BOOL),
    'connections' => is_string($connections = env('SILVERLEAF_CONNECTIONS', '')) ? explode(',', $connections) : [],
];
```

## Log Files

### File location and naming

Each monitored connection writes to its own log file inside `storage/logs/queries/` using Laravel's `single` log driver:

```text
storage/logs/queries/{connection}.log
```

The `storage/logs/queries` directory is created automatically the first time a query is logged.

Connection names are sanitized into safe filenames by replacing non-alphanumeric characters (other than underscores)
with `_` and trimming leading or trailing underscores:

| Connection name | Log file                                |
|-----------------|-----------------------------------------|
| `mysql`         | `storage/logs/queries/mysql.log`        |
| `pgsql`         | `storage/logs/queries/pgsql.log`        |
| `read-replica`  | `storage/logs/queries/read_replica.log` |

If a connection name contains no valid characters after sanitization, it falls back to `storage/logs/queries/unknown.log`.

### Log format

When `silverleaf.enabled` is `true`, Silverleaf registers a single `DB::listen()` listener during application boot. For
every query executed on a monitored connection, it writes an `info` entry containing:

- The raw SQL statement with bound parameters interpolated (`toRawSql()`).
- The execution duration in milliseconds under the `time` context key.

## Production Considerations

Because Silverleaf logs raw SQL queries directly to disk, keep the following in mind before enabling it outside local
development:

- Queries are logged using `toRawSql()`, so bound values such as passwords, tokens, personal data, or large payloads are
  written in plain text. Avoid leaving Silverleaf enabled in production.
- Log files use Laravel's `single` driver without built-in rotation. If you enable Silverleaf in a long-running
  environment, configure external log rotation or truncate files periodically.
- Writing every executed query adds filesystem I/O overhead. Keep `SILVERLEAF_ENABLED=false` when you are not actively
  debugging or profiling.

## Contributions

Found a bug or want to propose an improvement? Feel free to open an issue or submit a pull request.

## License

This package is open-sourced software licensed under the [MIT license](LICENSE).
