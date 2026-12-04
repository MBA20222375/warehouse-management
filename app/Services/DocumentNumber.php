<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;

class DocumentNumber
{
    /** Next sequential number such as PO-000007. */
    public static function next(string $prefix, string $modelClass): string
    {
        /** @var Model $model */
        $model = new $modelClass;
        $next = ((int) $modelClass::max('id')) + 1;

        return $prefix.'-'.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
