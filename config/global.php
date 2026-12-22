<?php

use App\Models\Setting;

return [
    'roles' => [
        'users' => ['read', 'create', 'update', 'delete'],
        'roles' => ['read', 'create', 'update', 'delete'],
        'categories' => ['read', 'create', 'update', 'delete'],
        'collections' => ['read', 'create', 'update', 'delete'],
        'parent-collections' => ['read', 'create', 'update', 'delete'],
        'vendors' => ['read', 'create', 'update', 'delete'],
        'products' => ['read', 'create', 'update', 'delete'],
        'product-imports' => ['read', 'rollback'],
        'store' => ['update'],
        'store-logo' => ['update'],
        'store-phone' => ['update'],
        'store-description' => ['update'],
        'settings' => ['read', 'update'],
    ],
];
