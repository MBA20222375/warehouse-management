<?php

namespace App\Support;

use App\Models\User;

class Menu
{
    /** Sidebar sections the given user is allowed to see. */
    public static function for(User $user): array
    {
        $sections = [
            'Main' => [
                ['Dashboard', 'dashboard', 'dashboard', null, 'home'],
                ['Scan', 'scan.index', 'scan.*', 'stock.view', 'qr-code'],
            ],
            'Catalog' => [
                ['Products', 'products.index', 'products.*', 'catalog.view', 'cube'],
                ['Categories', 'categories.index', 'categories.*', 'catalog.view', 'squares-2x2'],
                ['Units of measure', 'units.index', 'units.*', 'catalog.view', 'scale'],
                ['Labels', 'labels.index', 'labels.*', 'catalog.view', 'tag'],
            ],
            'Inventory' => [
                ['Warehouses', 'warehouses.index', 'warehouses.*', 'warehouses.view', 'building-storefront'],
                ['Bins / locations', 'locations.index', 'locations.*', 'warehouses.view', 'map-pin'],
                ['Stock movements', 'movements.index', 'movements.*', 'stock.view', 'arrows-right-left'],
                ['Adjustments', 'adjustments.index', 'adjustments.*', 'stock.adjust', 'adjustments-horizontal'],
                ['Transfers', 'transfers.index', 'transfers.*', 'stock.view', 'truck'],
                ['Stocktakes', 'stocktakes.index', 'stocktakes.*', 'stocktakes.view', 'clipboard-document-list'],
            ],
            'Purchasing' => [
                ['Suppliers', 'suppliers.index', 'suppliers.*', 'partners.view', 'truck'],
                ['Purchase orders', 'purchase-orders.index', 'purchase-orders.*', 'purchases.view', 'shopping-cart'],
                ['Reorder suggestions', 'reorder.index', 'reorder.*', 'purchases.view', 'arrow-path'],
            ],
            'Sales' => [
                ['Customers', 'customers.index', 'customers.*', 'partners.view', 'users'],
                ['Sales orders', 'sales-orders.index', 'sales-orders.*', 'sales.view', 'receipt-percent'],
                ['Returns', 'returns.index', 'returns.*', 'returns.view', 'arrow-uturn-left'],
            ],
            'Insights' => [
                ['Reports', 'reports.index', 'reports.*', 'reports.view', 'chart-bar'],
                ['Notifications', 'notifications.index', 'notifications.*', null, 'bell'],
                ['Activity log', 'activity.index', 'activity.*', 'activity.view', 'clock'],
            ],
            'Settings' => [
                ['Users & permissions', 'users.index', 'users.*', 'users.manage', 'shield-check'],
                ['Settings', 'settings.index', 'settings.*', 'settings.manage', 'cog-6-tooth'],
                ['API tokens', 'tokens.index', 'tokens.*', 'api.use', 'key'],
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
