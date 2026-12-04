<?php

namespace App\Support;

use App\Models\User;

class Menu
{
    /** Sidebar sections the given user is allowed to see. */
    public static function for(User $user): array
    {
        $sections = [
            'Overview' => [
                ['Dashboard', 'dashboard', 'dashboard', null],
                ['Scan', 'scan.index', 'scan.*', 'stock.view'],
            ],
            'Catalog' => [
                ['Products', 'products.index', 'products.*', 'catalog.view'],
                ['Categories', 'categories.index', 'categories.*', 'catalog.view'],
                ['Units of measure', 'units.index', 'units.*', 'catalog.view'],
                ['Labels', 'labels.index', 'labels.*', 'catalog.view'],
            ],
            'Inventory' => [
                ['Warehouses', 'warehouses.index', 'warehouses.*', 'warehouses.view'],
                ['Bins / locations', 'locations.index', 'locations.*', 'warehouses.view'],
                ['Stock movements', 'movements.index', 'movements.*', 'stock.view'],
                ['Adjustments', 'adjustments.index', 'adjustments.*', 'stock.adjust'],
                ['Transfers', 'transfers.index', 'transfers.*', 'stock.view'],
                ['Stocktakes', 'stocktakes.index', 'stocktakes.*', 'stocktakes.view'],
            ],
            'Purchasing' => [
                ['Suppliers', 'suppliers.index', 'suppliers.*', 'partners.view'],
                ['Purchase orders', 'purchase-orders.index', 'purchase-orders.*', 'purchases.view'],
                ['Reorder suggestions', 'reorder.index', 'reorder.*', 'purchases.view'],
            ],
            'Sales' => [
                ['Customers', 'customers.index', 'customers.*', 'partners.view'],
                ['Sales orders', 'sales-orders.index', 'sales-orders.*', 'sales.view'],
            ],
            'Insights' => [
                ['Reports', 'reports.index', 'reports.*', 'reports.view'],
                ['Activity log', 'activity.index', 'activity.*', 'activity.view'],
            ],
            'Administration' => [
                ['Users & roles', 'users.index', 'users.*', 'users.manage'],
                ['API tokens', 'tokens.index', 'tokens.*', 'api.use'],
            ],
        ];

        $out = [];
        foreach ($sections as $title => $items) {
            $visible = array_values(array_filter($items, fn ($i) => $i[3] === null || $user->hasPermission($i[3])));
            if ($visible) {
                $out[$title] = $visible;
            }
        }

        return $out;
    }
}
