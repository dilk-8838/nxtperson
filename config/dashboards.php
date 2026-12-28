<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Role-Specific Dashboard Sidebar Registry (DASH-001)
    |--------------------------------------------------------------------------
    | Every entry references ONLY existing, authorized named routes.
    | Sidebar visibility NEVER replaces server-side authorization.
    */
    'sidebars' => [
        'warehouse' => [
            [
                'heading' => 'Operations',
                'items' => [
                    ['label' => 'All Facilities', 'route' => 'enterprise.index', 'icon' => 'package', 'match' => 'enterprise.index'],
                    ['label' => 'Disputes', 'route' => 'disputes.index', 'icon' => 'shield-check', 'match' => 'disputes.*'],
                ],
            ],
            [
                'heading' => 'Account',
                'items' => [
                    ['label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'bell', 'match' => 'notifications.*'],
                    ['label' => 'Profile & Settings', 'route' => 'profile.show', 'icon' => 'user', 'match' => 'profile.*'],
                ],
            ],
        ],
        'logistics' => [
            [
                'heading' => 'Operations',
                'items' => [
                    ['label' => 'Logistics Dashboard', 'route' => 'logistics.dashboard', 'icon' => 'truck', 'match' => 'logistics.dashboard'],
                    ['label' => 'Enterprise Portal', 'route' => 'enterprise.index', 'icon' => 'building', 'match' => 'enterprise.index'],
                    ['label' => 'Disputes', 'route' => 'disputes.index', 'icon' => 'shield-check', 'match' => 'disputes.*'],
                ],
            ],
            [
                'heading' => 'Account',
                'items' => [
                    ['label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'bell', 'match' => 'notifications.*'],
                    ['label' => 'Profile & Settings', 'route' => 'profile.show', 'icon' => 'user', 'match' => 'profile.*'],
                ],
            ],
        ],
        'finance' => [
            [
                'heading' => 'Finance',
                'items' => [
                    ['label' => 'Finance Workspace', 'route' => 'enterprise.index', 'icon' => 'landmark', 'match' => 'enterprise.index'],
                    ['label' => 'Invoices', 'route' => 'invoices.index', 'icon' => 'briefcase', 'match' => 'invoices.*'],
                    ['label' => 'Disputes', 'route' => 'disputes.index', 'icon' => 'shield-check', 'match' => 'disputes.*'],
                ],
            ],
            [
                'heading' => 'Account',
                'items' => [
                    ['label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'bell', 'match' => 'notifications.*'],
                    ['label' => 'Profile & Settings', 'route' => 'profile.show', 'icon' => 'user', 'match' => 'profile.*'],
                ],
            ],
        ],
        'buyer' => [
            [
                'heading' => 'Shortcuts',
                'items' => [
                    ['label' => 'Buyer Dashboard', 'route' => 'buyer.dashboard', 'icon' => 'home', 'match' => 'buyer.dashboard'],
                    ['label' => 'Buy Produce', 'route' => 'buyer.marketplace', 'icon' => 'shopping-cart', 'match' => 'buyer.marketplace*'],
                    ['label' => 'Enterprise Portal', 'route' => 'enterprise.index', 'icon' => 'building', 'match' => 'enterprise.index'],
                    ['label' => 'Invoices', 'route' => 'invoices.index', 'icon' => 'briefcase', 'match' => 'invoices.*'],
                    ['label' => 'Disputes', 'route' => 'disputes.index', 'icon' => 'shield-check', 'match' => 'disputes.*'],
                ],
            ],
            [
                'heading' => 'Account',
                'items' => [
                    ['label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'bell', 'match' => 'notifications.*'],
                    ['label' => 'Profile & Settings', 'route' => 'profile.show', 'icon' => 'user', 'match' => 'profile.*'],
                ],
            ],
        ],
        'supplier' => [
            [
                'heading' => 'Shortcuts',
                'items' => [
                    ['label' => 'Manage Products', 'route' => 'supplier.products.index', 'icon' => 'store', 'match' => 'supplier.products.*'],
                    ['label' => 'Disputes', 'route' => 'disputes.index', 'icon' => 'shield-check', 'match' => 'disputes.*'],
                ],
            ],
            [
                'heading' => 'Account',
                'items' => [
                    ['label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'bell', 'match' => 'notifications.*'],
                    ['label' => 'Profile & Settings', 'route' => 'profile.show', 'icon' => 'user', 'match' => 'profile.*'],
                ],
            ],
        ],
        'distributor' => [
            [
                'heading' => 'Shortcuts',
                'items' => [
                    ['label' => 'Manage Products', 'route' => 'supplier.products.index', 'icon' => 'store', 'match' => 'supplier.products.*'],
                    ['label' => 'Disputes', 'route' => 'disputes.index', 'icon' => 'shield-check', 'match' => 'disputes.*'],
                ],
            ],
            [
                'heading' => 'Account',
                'items' => [
                    ['label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'bell', 'match' => 'notifications.*'],
                    ['label' => 'Profile & Settings', 'route' => 'profile.show', 'icon' => 'user', 'match' => 'profile.*'],
                ],
            ],
        ],
        'fpo' => [
            [
                'heading' => 'FPO Operations',
                'items' => [
                    ['label' => 'FPO Dashboard', 'route' => 'fpo.dashboard', 'icon' => 'home', 'match' => 'fpo.dashboard'],
                    ['label' => 'Collective Listings', 'route' => 'fpo.collective.index', 'icon' => 'users', 'match' => 'fpo.collective.*'],
                    ['label' => 'Gate Entries', 'route' => 'fpo.gate-entries.index', 'icon' => 'truck', 'match' => 'fpo.gate-entries.*'],
                    ['label' => 'Disputes', 'route' => 'disputes.index', 'icon' => 'shield-check', 'match' => 'disputes.*'],
                ],
            ],
            [
                'heading' => 'Account',
                'items' => [
                    ['label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'bell', 'match' => 'notifications.*'],
                    ['label' => 'Profile & Settings', 'route' => 'profile.show', 'icon' => 'user', 'match' => 'profile.*'],
                ],
            ],
        ],
        'farmer' => [
            [
                'heading' => 'Farm Portal',
                'items' => [
                    ['label' => 'Farmer Dashboard', 'route' => 'farmer.dashboard', 'icon' => 'home', 'match' => 'farmer.dashboard'],
                    ['label' => 'Sell Produce', 'route' => 'farmer.sell.create', 'icon' => 'camera', 'match' => 'farmer.sell.*'],
                    ['label' => 'Shop Inputs', 'route' => 'farmer.shop', 'icon' => 'store', 'match' => 'farmer.shop*'],
                    ['label' => 'My Farm', 'route' => 'farmer.my-farm', 'icon' => 'tractor', 'match' => 'farmer.my-farm*'],
                ],
            ],
            [
                'heading' => 'Account',
                'items' => [
                    ['label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'bell', 'match' => 'notifications.*'],
                    ['label' => 'Profile & Settings', 'route' => 'profile.show', 'icon' => 'user', 'match' => 'profile.*'],
                ],
            ],
        ],
        'admin' => [
            [
                'heading' => 'Administration',
                'items' => [
                    ['label' => 'Admin Dashboard', 'route' => 'admin.index', 'icon' => 'shield-check', 'match' => 'admin.index'],
                    ['label' => 'Enterprise Ops', 'route' => 'admin.enterprise.index', 'icon' => 'building', 'match' => 'admin.enterprise.*'],
                    ['label' => 'Disputes', 'route' => 'disputes.index', 'icon' => 'shield-check', 'match' => 'disputes.*'],
                ],
            ],
            [
                'heading' => 'Account',
                'items' => [
                    ['label' => 'Notifications', 'route' => 'notifications.index', 'icon' => 'bell', 'match' => 'notifications.*'],
                    ['label' => 'Profile & Settings', 'route' => 'profile.show', 'icon' => 'user', 'match' => 'profile.*'],
                ],
            ],
        ],
    ],
];
