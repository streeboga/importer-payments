<?php

declare(strict_types=1);

return [
    'target_php_version' => '8.4',
    'directory_list' => ['app', 'vendor'],
    'exclude_analysis_directory_list' => ['vendor/'],
    'suppress_issue_types' => [
        // Laravel's HasFactory/Factory generics and rector's bundled enum stubs trip Phan, not the app.
        'PhanTemplateTypeConstraintViolation',
        'PhanRedefinedInheritedInterface',
        // Resource::toArray(Request $request) signature is defined by Laravel.
        'PhanUnusedPublicFinalMethodParameter',
    ],
];
