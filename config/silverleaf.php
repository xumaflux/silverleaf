<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Enabled Status
    |--------------------------------------------------------------------------
    |
    | This value determines whether the query logging is globally active.
    | When set to false, no database events will be captured or logged.
    |
    */

    'enabled' => filter_var(env('SILVERLEAF_ENABLED', false), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Monitored Connections
    |--------------------------------------------------------------------------
    |
    | Here you may specify which database connections should be monitored.
    |
    | Provide a comma-separated list of connection names as defined in
    | your database config (e.g., 'mysql,pgsql'). If left empty, the package
    | will capture queries from all active connections.
    |
    */

    'connections' => is_string($connections = env('SILVERLEAF_CONNECTIONS', '')) ? explode(',', $connections) : [],

];
