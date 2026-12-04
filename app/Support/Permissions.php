<?php

namespace App\Support;

/**
 * Role => permission matrix. "*" means every permission.
 */
class Permissions
{
    public const ROLES = ['admin', 'manager', 'storekeeper', 'viewer'];

    /** Every permission in the system, grouped for the roles screen. */
    public const ALL = [
        'catalog.view', 'catalog.manage',        // products, categories, units
        'partners.view', 'partners.manage',      // suppliers, customers
        'warehouses.view', 'warehouses.manage',  // warehouses and bins
        'stock.view', 'stock.move', 'stock.adjust', 'stock.transfer',
        'purchases.view', 'purchases.manage', 'purchases.receive',
        'sales.view', 'sales.manage', 'sales.dispatch',
        'stocktakes.view', 'stocktakes.manage',
        'reports.view', 'reports.export',
        'activity.view', 'users.manage', 'api.use',
    ];

    public static function forRole(string $role): array
    {
        $views = array_values(array_filter(self::ALL, fn ($p) => str_ends_with($p, '.view')));

        return match ($role) {
            'admin' => ['*'],
            'manager' => array_values(array_diff(self::ALL, ['users.manage'])),
            'storekeeper' => array_merge($views, [
                'stock.move', 'stock.adjust', 'stock.transfer',
                'purchases.receive', 'sales.dispatch', 'stocktakes.manage', 'api.use',
            ]),
            'viewer' => array_merge(array_diff($views, ['activity.view']), []),
            default => [],
        };
    }

    public static function roleHas(string $role, string $permission): bool
    {
        $perms = self::forRole($role);

        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }
}
