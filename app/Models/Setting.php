<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** Key/value application settings (company info, currency, taxes, numbering, ...). */
class Setting extends Model
{
    protected $guarded = [];

    /** @var array<string, mixed>|null */
    protected static ?array $cache = null;

    public const DEFAULTS = [
        'company.name' => '', 'company.short_name' => '', 'company.tax_number' => '', 'company.commercial_register' => '',
        'company.phone' => '', 'company.email' => '', 'company.address' => '',
        'currency.code' => 'EGP', 'currency.symbol' => 'ج.م', 'currency.decimals' => 2,
        'tax.name' => 'VAT', 'tax.rate' => 14, 'tax.prices_include' => false,
        'invoice.sales_prefix' => 'SO', 'invoice.purchase_prefix' => 'PO', 'invoice.return_prefix' => 'RET', 'invoice.padding' => 6,
        'payment.methods' => [
            ['key' => 'cash', 'enabled' => true], ['key' => 'bank_transfer', 'enabled' => true],
            ['key' => 'credit_card', 'enabled' => true], ['key' => 'cheque', 'enabled' => false],
        ],
        'alerts.low_stock' => true, 'alerts.expiry' => true, 'alerts.orders' => true,
        'role_permissions' => [],
    ];

    public static function allValues(): array
    {
        if (static::$cache === null) {
            static::$cache = [];
            if (Schema::hasTable('settings')) {
                foreach (static::query()->get() as $row) {
                    static::$cache[$row->key] = json_decode((string) $row->value, true);
                }
            }
        }

        return static::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::allValues();

        return array_key_exists($key, $all) ? $all[$key] : ($default ?? (self::DEFAULTS[$key] ?? null));
    }

    public static function bool(string $key): bool
    {
        return (bool) static::get($key);
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE)]);
        static::$cache = null;
    }

    public static function forget(): void
    {
        static::$cache = null;
    }

    /** Format an amount with the configured currency, e.g. "1,250.00 ج.م". */
    public static function money(float|int|string|null $amount, bool $symbol = true): string
    {
        $text = number_format((float) $amount, (int) static::get('currency.decimals', 2));

        return $symbol ? $text.' '.static::get('currency.symbol') : $text;
    }
}
