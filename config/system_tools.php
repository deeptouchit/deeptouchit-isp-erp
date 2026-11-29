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
    // All registered Laravel Artisan commands are discovered dynamically.
    // These high-risk commands are never exposed through the owner terminal.
    'blocked_commands' => [
        'migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback',
        'db:wipe', 'db:seed', 'db:monitor', 'queue:clear', 'queue:flush',
        'queue:restart', 'horizon:terminate', 'config:clear',
        'route:clear', 'view:clear', 'event:clear', 'optimize:clear',
        'storage:link', 'down', 'up', 'key:generate', 'schedule:clear-cache',
    ],
];
