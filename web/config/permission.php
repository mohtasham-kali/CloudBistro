<?php

return [
    // Spatie Permission teams are the restaurant boundary for staff roles.
    'teams' => true,
    'column_names' => [
        'role_pivot_key' => 'role_id',
        'permission_pivot_key' => 'permission_id',
        'model_morph_key' => 'model_id',
        'team_foreign_key' => 'tenant_id',
    ],
];
