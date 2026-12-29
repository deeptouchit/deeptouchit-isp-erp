<?php

return [
    'optimize_commands' => [
        'optimize' => 'Cache config, routes, events, and views for production speed',
        'config:cache' => 'Compile configuration files into a single cache file',
        'route:cache' => 'Compile routes into a fast lookup cache',
        'view:cache' => 'Pre-compile all Blade templates',
        'event:cache' => 'Cache discovered event listeners',
    ],
    'maintenance_commands' => [
        'optimize:clear' => 'Clear all caches (config, route, view, event, compiled)',
        'cache:clear' => 'Clear application cache store',
        'config:clear' => 'Remove cached configuration file',
        'route:clear' => 'Remove cached routes file',
        'view:clear' => 'Remove compiled Blade view files',
        'event:clear' => 'Remove cached events file',
        'clear-compiled' => 'Remove compiled class file',
    ],
    'diagnostic_commands' => ['env', 'migrate:status'],
    'php_cli_binary' => env('SYSTEM_TOOLS_PHP_CLI', PHP_BINDIR.DIRECTORY_SEPARATOR.(PHP_OS_FAMILY === 'Windows' ? 'php.exe' : 'php')),
];
