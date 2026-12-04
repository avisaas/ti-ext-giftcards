<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Models;

use Igniter\Cart\Models\Order;
use Igniter\Flame\Database\Model;
use Igniter\Flame\Database\Traits\Purgeable;
use Igniter\Local\Models\Location;
use Igniter\User\Models\Customer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Gift Card Model
 *
 * @property int $gift_card_id
 * @property string $code
 * @property string $code_normalized
 * @property string $view_token
 * @property string|null $claim_token
 * @property string|null $pin_hash
 * @property int|null $template_id
 * @property int|null $order_id
 * @property int|null $order_menu_id
 * @property int|null $location_id
 * @property int|null $purchaser_customer_id
 * @property int|null $claimed_by_customer_id
 * @property string $currency_code
 * @property float $initial_balance
 * @property float $balance
 * @property string $status
 * @property string $delivery_mode
 * @property string $locale
 * @property string|null $recipient_name
 * @property string|null $recipient_email
 * @property string|null $sender_name
 * @property string|null $sender_email
 * @property string|null $personal_message
 * @property array|null $custom_design
 * @property Carbon|null $scheduled_send_at
 * @property Carbon|null $sent_at
 * @property Carbon|null $claimed_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $last_used_at
 * @property string|null $notes
 */
class GiftCard extends Model
{
    use Purgeable;

    public const string STATUS_PENDING_PAYMENT = 'pending_payment';
    public const string STATUS_SCHEDULED = 'scheduled';
    public const string STATUS_ACTIVE = 'active';
    public const string STATUS_CLAIMED_TO_WALLET = 'claimed_to_wallet';
    public const string STATUS_DEPLETED = 'depleted';
    public const string STATUS_EXPIRED = 'expired';
    public const string STATUS_VOIDED = 'voided';

    public const string DELIVERY_EMAIL = 'email';
    public const string DELIVERY_PRINT = 'print';
    public const string DELIVERY_BOTH = 'both';
    public const string DELIVERY_MANUAL = 'manual';

    protected $table = 'gift_cards';

    protected $primaryKey = 'gift_card_id';

    public $timestamps = true;

    protected $guarded = ['gift_card_id'];

    protected $purgeable = ['pin_input', 'send_email_now'];

    protected $casts = [
        'template_id' => 'integer',
        'order_id' => 'integer',
        'order_menu_id' => 'integer',
        'location_id' => 'integer',
        'purchaser_customer_id' => 'integer',
        'claimed_by_customer_id' => 'integer',
        'initial_balance' => 'float',
        'balance' => 'float',
        'custom_design' => 'array',
        'scheduled_send_at' => 'datetime',
        'sent_at' => 'datetime',
        'claimed_at' => 'datetime',
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];

    protected $hidden = ['pin_hash'];

    public $relation = [
        'belongsTo' => [
            'template' => [GiftCardTemplate::class, 'foreignKey' => 'template_id', 'otherKey' => 'template_id'],
            'order' => [Order::class, 'foreignKey' => 'order_id', 'otherKey' => 'order_id'],
            'location' => [Location::class, 'foreignKey' => 'location_id', 'otherKey' => 'location_id'],
            'purchaser' => [Customer::class, 'foreignKey' => 'purchaser_customer_id', 'otherKey' => 'customer_id'],
            'claimed_by' => [Customer::class, 'foreignKey' => 'claimed_by_customer_id', 'otherKey' => 'customer_id'],
        ],
        'hasMany' => [
            'transactions' => [GiftCardTransaction::class, 'foreignKey' => 'gift_card_id', 'otherKey' => 'gift_card_id'],
            'redemptions' => [GiftCardRedemption::class, 'foreignKey' => 'gift_card_id', 'otherKey' => 'gift_card_id'],
        ],
    ];

    public static function normalizeCode(string $code): string
    {
        return (string) preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($code)));
    }

    public static function findByCode(string $code): ?self
    {
        $normalized = self::normalizeCode($code);
        if ($normalized === '') {
            return null;
        }

        return self::query()->where('code_normalized', $normalized)->first();
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_ACTIVE => 'lang:rossinipaolo.giftcards::default.statuses.active',
            self::STATUS_SCHEDULED => 'lang:rossinipaolo.giftcards::default.statuses.scheduled',
            self::STATUS_CLAIMED_TO_WALLET => 'lang:rossinipaolo.giftcards::default.statuses.claimed_to_wallet',
            self::STATUS_DEPLETED => 'lang:rossinipaolo.giftcards::default.statuses.depleted',
            self::STATUS_PENDING_PAYMENT => 'lang:rossinipaolo.giftcards::default.statuses.pending_payment',
            self::STATUS_EXPIRED => 'lang:rossinipaolo.giftcards::default.statuses.expired',
            self::STATUS_VOIDED => 'lang:rossinipaolo.giftcards::default.statuses.voided',
        ];
    }

    public static function deliveryModeOptions(): array
    {
        return [
            self::DELIVERY_EMAIL => 'lang:rossinipaolo.giftcards::default.delivery.email',
            self::DELIVERY_PRINT => 'lang:rossinipaolo.giftcards::default.delivery.print',
            self::DELIVERY_BOTH => 'lang:rossinipaolo.giftcards::default.delivery.both',
            self::DELIVERY_MANUAL => 'lang:rossinipaolo.giftcards::default.delivery.manual',
        ];
    }

    public function setPin(?string $pin): void
    {
        $clean = trim((string) $pin);
        $this->pin_hash = $clean !== '' ? Hash::make($clean) : null;
    }

    public function verifyPin(?string $pin): bool
    {
        if (empty($this->pin_hash)) {
            return true;
        }

        return is_string($pin) && $pin !== '' && Hash::check(trim($pin), $this->pin_hash);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isRedeemable(?int $locationId = null): bool
    {
        if (!in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_SCHEDULED], true)) {
            return false;
        }

        if ($this->status === self::STATUS_SCHEDULED && $this->scheduled_send_at && $this->scheduled_send_at->isFuture()) {
            return false;
        }

        if ($this->isExpired()) {
            return false;
        }

        if ((float) $this->balance <= 0) {
            return false;
        }

        if ($this->location_id && $locationId && (int) $this->location_id !== $locationId) {
            return false;
        }

        return true;
    }

    public function reservedAmount(?int $excludeOrderId = null): float
    {
        $query = GiftCardRedemption::query()
            ->where('gift_card_id', $this->gift_card_id)
            ->where('status', GiftCardRedemption::STATUS_RESERVED)
            ->where(function ($q): void {
                $q->whereNull('reserved_until')
                    ->orWhere('reserved_until', '>', now());
            });

        if ($excludeOrderId) {
            $query->where('order_id', '!=', $excludeOrderId);
        }

        return round((float) $query->sum('amount'), 4);
    }

    public function availableBalance(?int $excludeOrderId = null): float
    {
        return max(0.0, round((float) $this->balance - $this->reservedAmount($excludeOrderId), 4));
    }

    public function maskedCode(): string
    {
        $parts = explode('-', (string) $this->code);
        if (count($parts) <= 1) {
            $len = strlen((string) $this->code);

            return $len <= 4 ? (string) $this->code : str_repeat('*', $len - 4) . substr((string) $this->code, -4);
        }

        $last = array_pop($parts);
        $prefix = array_shift($parts);
        $maskedMiddle = array_map(static fn($seg): string => str_repeat('*', strlen($seg)), $parts);

        return implode('-', array_filter([$prefix, ...$maskedMiddle, $last]));
    }

    public function resolvedDesign(): array
    {
        $base = $this->template
            ? $this->template->toFrontendPayload($this->locale ?: 'en')
            : [
                'template_id' => null,
                'code' => 'golden-atelier',
                'category' => 'classic',
                'name' => 'Gift Card',
                'headline' => 'Gift Card',
                'badge_text' => 'GIFT CARD',
                'background_type' => 'gradient',
                'bg_primary' => '#181412',
                'bg_secondary' => '#3B2C1A',
                'accent_color' => '#EAB308',
                'text_color' => '#FFFFFF',
                'pattern' => 'gold_foil',
                'font_style' => 'serif',
                'artwork_svg' => 'gift',
                'cover_image_url' => null,
            ];

        $custom = is_array($this->custom_design) ? $this->custom_design : [];

        return array_merge($base, array_filter($custom, static fn($v) => $v !== null && $v !== ''));
    }

    public function viewUrl(): string
    {
        return url(Settings::storefrontSlug() . '/view/' . $this->view_token);
    }

    public function printUrl(): string
    {
        return url(Settings::storefrontSlug() . '/print/' . $this->view_token);
    }

    public function imageUrl(): string
    {
        return url(Settings::storefrontSlug() . '/card-image/' . $this->view_token . '.png');
    }

    public function claimUrl(): string
    {
        return url(Settings::storefrontSlug() . '/claim/' . ($this->claim_token ?: $this->view_token));
    }

    public function getMaskedCodeAttribute(): string
    {
        return $this->maskedCode();
    }

    public function getPurchaserNameAttribute(): string
    {
        if ($this->purchaser) {
            return trim($this->purchaser->first_name . ' ' . $this->purchaser->last_name);
        }

        return (string) ($this->sender_name ?: ($this->sender_email ?: '-'));
    }

    public function getClaimedCustomerNameAttribute(): string
    {
        if ($this->claimed_by) {
            return trim($this->claimed_by->first_name . ' ' . $this->claimed_by->last_name);
        }

        return '-';
    }

    public function getStatusLabelAttribute(): string
    {
        return lang('rossinipaolo.giftcards::default.statuses.' . $this->status);
    }
}
