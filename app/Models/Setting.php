<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

#[Fillable([
    'key',
    'value',
])]
class Setting extends Model
{
    /**
     * Retrieve a setting value by key with a fallback default.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            if (! Schema::hasTable('settings')) {
                return $default;
            }

            $record = static::query()->where('key', $key)->first();

            return $record !== null ? $record->value : $default;
        } catch (Throwable) {
            return $default;
        }
    }

    /**
     * Create or update a setting key-value pair.
     */
    public static function setValue(string $key, mixed $value): self
    {
        return static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value !== null ? (string) $value : null]
        );
    }

    /**
     * Return all store delivery, COD, and admin order alert email settings with defaults.
     *
     * @return array{
     *     delivery_charge: float,
     *     free_shipping_threshold: float,
     *     cod_enabled: bool,
     *     cod_charge: float,
     *     admin_order_email: string
     * }
     */
    public static function deliveryConfig(): array
    {
        $defaultShippingFee = (float) config('services.shoestore.default_shipping_fee', 99);
        $defaultFreeThreshold = (float) config('services.shoestore.free_shipping_threshold', 499);
        $defaultAdminEmail = (string) config('mail.from.address', 'admin@shoestore.com');

        $deliveryCharge = (float) static::getValue('delivery_charge', $defaultShippingFee);
        $freeShippingThreshold = (float) static::getValue('free_shipping_threshold', $defaultFreeThreshold);
        $codEnabledRaw = static::getValue('cod_enabled', '1');
        $codCharge = (float) static::getValue('cod_charge', 0);
        $adminOrderEmail = (string) static::getValue('admin_order_email', $defaultAdminEmail);

        return [
            'delivery_charge' => max(0.0, round($deliveryCharge, 2)),
            'free_shipping_threshold' => max(0.0, round($freeShippingThreshold, 2)),
            'cod_enabled' => in_array((string) $codEnabledRaw, ['1', 'true', 'yes', 'on'], true),
            'cod_charge' => max(0.0, round($codCharge, 2)),
            'admin_order_email' => trim($adminOrderEmail) !== '' ? trim($adminOrderEmail) : $defaultAdminEmail,
        ];
    }
}
