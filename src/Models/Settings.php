<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Models;

use Igniter\Flame\Database\Model;
use Igniter\System\Actions\SettingsModel;
use Illuminate\Support\Facades\Schema;

/**
 * Gift Card Extension Settings
 *
 * @method static mixed get(string $key, mixed $default = null)
 * @method static bool set(string|array $key, mixed $value = null)
 * @mixin SettingsModel
 */
class Settings extends Model
{
    public array $implement = [SettingsModel::class];

    public string $settingsCode = 'rossinipaolo_giftcards_settings';

    public string $settingsFieldsConfig = 'settings';

    public static function getSafe(string $key, mixed $default = null): mixed
    {
        try {
            if (!Schema::hasTable('extension_settings')) {
                return $default;
            }

            $value = self::get($key);

            return $value !== null ? $value : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function isEnabled(): bool
    {
        return (bool) self::getSafe('enable_giftcards', true);
    }

    public static function storefrontSlug(): string
    {
        $slug = trim((string) self::getSafe('storefront_slug', 'gift-cards'), '/');

        return $slug !== '' ? $slug : 'gift-cards';
    }

    public static function minAmount(): float
    {
        return max(1.0, (float) self::getSafe('min_amount', 5));
    }

    public static function maxAmount(): float
    {
        return max(self::minAmount(), (float) self::getSafe('max_amount', 1000));
    }

    /**
     * @return list<float>
     */
    public static function presetAmounts(): array
    {
        $raw = self::getSafe('preset_amounts', '15, 25, 50, 100, 150');
        if (is_array($raw)) {
            $values = $raw;
        } else {
            $values = preg_split('/[\s,;]+/', (string) $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }

        $min = self::minAmount();
        $max = self::maxAmount();

        $parsed = array_values(array_unique(array_filter(
            array_map(static fn($v): float => round((float) $v, 2), $values),
            static fn(float $v): bool => $v >= $min && $v <= $max,
        )));

        sort($parsed);

        return $parsed !== [] ? $parsed : [15.0, 25.0, 50.0, 100.0, 150.0];
    }

    public static function codePrefix(): string
    {
        $prefix = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) self::getSafe('code_prefix', 'GC')));

        return $prefix !== '' ? substr($prefix, 0, 6) : 'GC';
    }

    public static function expiryDays(): int
    {
        return max(0, (int) self::getSafe('default_expiry_days', 365));
    }

    public static function allowCustomAmount(): bool
    {
        return (bool) self::getSafe('allow_custom_amount', true);
    }

    public static function allowCustomUpload(): bool
    {
        return (bool) self::getSafe('allow_custom_upload', true);
    }

    public static function allowGiftCardToBuyGiftCard(): bool
    {
        return (bool) self::getSafe('allow_giftcard_to_buy_giftcard', false);
    }

    public static function excludeCouponsOnGiftCards(): bool
    {
        return (bool) self::getSafe('exclude_coupons_on_giftcards', true);
    }

    public static function skipDeliveryForGiftCardOnly(): bool
    {
        return (bool) self::getSafe('skip_delivery_for_giftcard_only', true);
    }

    public static function requirePin(): bool
    {
        return (bool) self::getSafe('require_pin', false);
    }

    public static function activationMode(): string
    {
        $mode = (string) self::getSafe('activation_mode', 'payment_processed');

        return in_array($mode, ['payment_processed', 'completed_status'], true) ? $mode : 'payment_processed';
    }

    public static function disallowCodForPurchase(): bool
    {
        return (bool) self::getSafe('disallow_cod_for_purchase', false);
    }

    public static function showInCartBox(): bool
    {
        return (bool) self::getSafe('show_in_cartbox', true);
    }

    public static function showInCheckout(): bool
    {
        return (bool) self::getSafe('show_in_checkout', true);
    }

    public static function showInAccount(): bool
    {
        return (bool) self::getSafe('show_in_account', true);
    }

    public static function autoRefundOnCancel(): bool
    {
        return (bool) self::getSafe('auto_refund_on_cancel', true);
    }

    public static function systemMenuId(): ?int
    {
        $id = self::getSafe('system_menu_id');

        return is_numeric($id) && (int) $id > 0 ? (int) $id : null;
    }

    public static function setSystemMenuId(int $menuId): void
    {
        self::set('system_menu_id', $menuId);
    }
}
