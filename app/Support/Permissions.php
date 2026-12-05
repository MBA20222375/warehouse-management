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
        'returns.view', 'returns.manage',
        'reports.view', 'reports.export',
        'activity.view', 'users.manage', 'settings.manage', 'api.use',
    ];

    /** Permission rows of the matrix, grouped by area: label => [permissions]. */
    public const GROUPS = [
        'Catalog' => ['catalog.view', 'catalog.manage'],
        'Suppliers and customers' => ['partners.view', 'partners.manage'],
        'Warehouses and bins' => ['warehouses.view', 'warehouses.manage'],
        'Stock' => ['stock.view', 'stock.move', 'stock.adjust', 'stock.transfer'],
        'Purchasing' => ['purchases.view', 'purchases.manage', 'purchases.receive'],
        'Sales' => ['sales.view', 'sales.manage', 'sales.dispatch'],
        'Returns' => ['returns.view', 'returns.manage'],
        'Stocktakes' => ['stocktakes.view', 'stocktakes.manage'],
        'Reports' => ['reports.view', 'reports.export'],
        'Administration' => ['activity.view', 'users.manage', 'settings.manage', 'api.use'],
    ];

    /** Permissions of a role. Admins always have everything; other roles can be customised on the permissions page. */
    public static function forRole(string $role): array
    {
        if ($role === 'admin') {
            return ['*'];
        }

        $custom = \App\Models\Setting::get('role_permissions', []);
        if (is_array($custom) && array_key_exists($role, $custom)) {
            return array_values(array_intersect(self::ALL, $custom[$role]));
        }

        return self::defaults($role);
    }

    public static function defaults(string $role): array
    {
        $views = array_values(array_filter(self::ALL, fn ($p) => str_ends_with($p, '.view')));

        return match ($role) {
            'admin' => ['*'],
            'manager' => array_values(array_diff(self::ALL, ['users.manage', 'settings.manage'])),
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
