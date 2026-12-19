# Silverleaf

Lightweight Laravel package to monitor and log executed database queries into separate log files per connection.

## Table of Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [How It Works](#how-it-works)
- [Log Files](#log-files)
- [Security & Production Notes](#security--production-notes)
- [Contributing](#contributing)
- [License](#license)

## Requirements

| Requirement | Version |
|-------------|---------|
| PHP         | ^8.3    |
| Laravel     | ^13.0   |

## Installation

Install the package via Composer:

```bash
composer require xumaflux/silverleaf
```

Laravel will automatically discover and register `Xumaflux\Silverleaf\SilverleafServiceProvider`.

## Configuration

Silverleaf is **disabled by default**. To enable it, add the following to your `.env` file:

```env
SILVERLEAF_ENABLED=true
```

By default, Silverleaf logs queries from **all** database connections. To monitor only specific connections, provide a
comma-separated list of connection names:

```env
SILVERLEAF_CONNECTIONS=mysql,pgsql
```

Leave `SILVERLEAF_CONNECTIONS` empty (or unset) to capture queries across all active connections.

> Note: Remember to run `php artisan config:clear` (or `php artisan config:cache` in production) after changing
> environment values when configuration caching is enabled.

## How It Works

When `silverleaf.enabled` is `true`, Silverleaf registers a single `DB::listen()` listener during application boot. For
every executed query on a monitored connection, it writes an `info` log entry containing:

- The raw SQL statement with bindings interpolated (`QueryExecuted::toRawSql()`).
- The execution duration in milliseconds (`time` context key).

## Log Files

Each monitored connection writes to its own single-file log under `storage/logs/queries/`:

```text
storage/logs/queries/{connection}.log
```

Examples:

- `storage/logs/queries/mysql.log`
- `storage/logs/queries/pgsql.log`
- `storage/logs/queries/sqlite.log`

The `storage/logs/queries` directory is created automatically on the first logged query.

### Example Output

```log
[2026-09-17 10:15:42] local.INFO: select * from `users` where `email` = 'john@example.com' limit 1 {"time":1.42}
```

### Viewing Logs

```bash
tail -f storage/logs/queries/mysql.log
```

## Security & Production Notes

- **Sensitive data:** Queries are logged using `toRawSql()`, meaning bound parameters (passwords, tokens, personal data,
  large payloads) are written in plain text. Avoid leaving Silverleaf enabled in production.
- **Log growth:** Logs use Laravel's `single` driver without built-in rotation. If you enable Silverleaf in long-running
  environments, configure external log rotation or ship and truncate files periodically (e.g. via `logrotate`).
- **Overhead:** Query logging adds filesystem I/O to every executed query. Keep `SILVERLEAF_ENABLED=false` when not
  actively debugging or profiling.

## Contributing

Found a bug or want to propose an improvement? Feel free to open an issue or submit a pull request.

## License

Silverleaf is open-sourced software licensed under the [MIT license](LICENSE).
