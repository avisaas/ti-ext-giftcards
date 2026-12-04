<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Models;

use Igniter\Flame\Database\Model;
use Igniter\System\Models\Currency;
use Igniter\User\Models\Customer;

/**
 * Customer Gift Card Wallet Model
 *
 * @property int $wallet_id
 * @property int $customer_id
 * @property string $currency_code
 * @property float $balance
 * @property float $lifetime_credited
 * @property float $lifetime_debited
 */
class GiftCardWallet extends Model
{
    protected $table = 'gift_card_wallets';

    protected $primaryKey = 'wallet_id';

    public $timestamps = true;

    protected $guarded = ['wallet_id'];

    protected $casts = [
        'customer_id' => 'integer',
        'balance' => 'float',
        'lifetime_credited' => 'float',
        'lifetime_debited' => 'float',
    ];

    public $relation = [
        'belongsTo' => [
            'customer' => [Customer::class, 'foreignKey' => 'customer_id', 'otherKey' => 'customer_id'],
        ],
        'hasMany' => [
            'transactions' => [GiftCardTransaction::class, 'foreignKey' => 'wallet_id', 'otherKey' => 'wallet_id'],
        ],
    ];

    public static function forCustomer(int $customerId): self
    {
        $defaultCurrency = Currency::getDefault()?->currency_code ?: 'USD';

        return self::query()->firstOrCreate(
            ['customer_id' => $customerId],
            [
                'currency_code' => $defaultCurrency,
                'balance' => 0,
                'lifetime_credited' => 0,
                'lifetime_debited' => 0,
            ],
        );
    }

    public function reservedAmount(?int $excludeOrderId = null): float
    {
        $query = GiftCardRedemption::query()
            ->where('wallet_id', $this->wallet_id)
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
}
