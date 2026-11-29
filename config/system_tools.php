<?php

return [
    'maintenance_commands' => [
        'optimize:clear' => 'Clear everything (cache, config, route, view, compiled)',
        'cache:clear' => 'Application cache clear',
        'config:clear' => 'Configuration cache clear',
        'route:clear' => 'Route cache clear',
        'view:clear' => 'Compiled view clear',
        'event:clear' => 'Event cache clear',
        'clear-compiled' => 'Compiled class clear',
    ],
    'diagnostic_commands' => ['env', 'migrate:status'],
    'php_cli_binary' => env('SYSTEM_TOOLS_PHP_CLI', PHP_BINDIR.DIRECTORY_SEPARATOR.(PHP_OS_FAMILY === 'Windows' ? 'php.exe' : 'php')),
];
