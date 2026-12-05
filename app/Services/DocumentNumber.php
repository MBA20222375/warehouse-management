<?php

namespace App\Services;

use App\Models\Setting;

class DocumentNumber
{
    /** Next sequential number such as PO-000007. Prefix and length come from the invoice settings. */
    public static function next(string $prefix, string $modelClass): string
    {
        $prefix = match ($prefix) {
            'PO' => Setting::get('invoice.purchase_prefix', 'PO'),
            'SO' => Setting::get('invoice.sales_prefix', 'SO'),
            'RET' => Setting::get('invoice.return_prefix', 'RET'),
            default => $prefix,
        };
        $next = ((int) $modelClass::max('id')) + 1;

        return $prefix.'-'.str_pad((string) $next, max(1, (int) Setting::get('invoice.padding', 6)), '0', STR_PAD_LEFT);
    }
}
