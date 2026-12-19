<?php

declare(strict_types=1);

namespace Xumaflux\Silverleaf;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;

class SilverleafLogger
{
    /**
     * The database connections that should be monitored.
     *
     * @var array<non-empty-string, true>
     */
    private readonly array $connections;

    /**
     * Whether the query listener has already been registered.
     *
     * @var bool
     */
    private bool $subscribed = false;

    /**
     * The cached logger instances for each connection.
     *
     * @var array<string, \Psr\Log\LoggerInterface>
     */
    private array $loggers = [];

    /**
     * Initialize the logger with database connections to monitor.
     *
     * @return void
     */
    public function __construct()
    {
        $this->connections = self::getConnections();
    }

    /**
     * Get database connections to monitor.
     *
     * @return array<non-empty-string, true>
     */
    private static function getConnections(): array
    {
        $connections = [];
        $identifiers = Config::array('silverleaf.connections', []);

        foreach ($identifiers as $connection) {
            if (is_string($connection) && ($connection = trim($connection)) !== '') {
                $connections[$connection] = true;
            }
        }

        return $connections;
    }

    /**
     * Register the database query listener to capture and log executed queries.
     *
     * @return void
     */
    public function subscribeEvent(): void
    {
        if ($this->subscribed) {
            return;
        }

        $this->subscribed = true;

        DB::listen(function (QueryExecuted $event): void {
            if ($this->shouldLogQuery($event)) {
                $this->getLoggerForConnection($event->connectionName)->info($event->toRawSql(), [
                    'time' => $event->time,
                ]);
            }
        });
    }

    /**
     * Determine if the query should be logged.
     *
     * @param \Illuminate\Database\Events\QueryExecuted $event
     * @return bool
     */
    private function shouldLogQuery(QueryExecuted $event): bool
    {
        return $this->connections === [] || isset($this->connections[$event->connectionName]);
    }

    /**
     * Resolves the absolute path for the connection log file.
     *
     * @param string $connection
     * @return string
     */
    private function resolveLogPath(string $connection): string
    {
        $filename = trim(preg_replace('/\W+/', '_', $connection) ?? '', '_');

        if ($filename === '') {
            $filename = 'unknown';
        }

        return App::storagePath("logs/queries/$filename.log");
    }

    /**
     * Gets or initializes the logger instance for the given connection.
     *
     * @param string $connection
     * @return \Psr\Log\LoggerInterface
     */
    private function getLoggerForConnection(string $connection): LoggerInterface
    {
        return $this->loggers[$connection] ??= Log::build([
            'driver' => 'single',
            'path' => $this->resolveLogPath($connection),
        ]);
    }
}
