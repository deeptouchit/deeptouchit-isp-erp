<?php

return [
    // All registered Laravel Artisan commands are discovered dynamically.
    // These high-risk commands are never exposed through the owner terminal.
    'blocked_commands' => [
        'migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback',
        'db:wipe', 'db:seed', 'db:monitor', 'queue:clear', 'queue:flush',
        'queue:restart', 'horizon:terminate', 'cache:clear', 'config:clear',
        'route:clear', 'view:clear', 'event:clear', 'optimize:clear',
        'storage:link', 'down', 'up', 'key:generate', 'schedule:clear-cache',
    ],
];
