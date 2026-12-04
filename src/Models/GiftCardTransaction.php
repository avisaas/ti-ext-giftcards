<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Models;

use Igniter\Cart\Models\Order;
use Igniter\Flame\Database\Model;
use Igniter\User\Models\Customer;
use Illuminate\Support\Carbon;

/**
 * Immutable Gift Card / Wallet Ledger Transaction Model
 *
 * @property int $transaction_id
 * @property int|null $gift_card_id
 * @property int|null $wallet_id
 * @property int|null $customer_id
 * @property int|null $order_id
 * @property int|null $admin_user_id
 * @property string $type
 * @property float $amount
 * @property float $balance_after
 * @property string|null $reference
 * @property string|null $note
 * @property array|null $meta
 * @property Carbon $created_at
 */
class GiftCardTransaction extends Model
{
    public const string TYPE_ISSUE = 'issue';
    public const string TYPE_CLAIM_TO_WALLET = 'claim_to_wallet';
    public const string TYPE_REDEEM = 'redeem';
    public const string TYPE_REFUND = 'refund';
    public const string TYPE_ADJUST = 'adjust';
    public const string TYPE_EXPIRE = 'expire';
    public const string TYPE_VOID = 'void';

    protected $table = 'gift_card_transactions';

    protected $primaryKey = 'transaction_id';

    public $timestamps = false;

    protected $guarded = ['transaction_id'];

    protected $casts = [
        'gift_card_id' => 'integer',
        'wallet_id' => 'integer',
        'customer_id' => 'integer',
        'order_id' => 'integer',
        'admin_user_id' => 'integer',
        'amount' => 'float',
        'balance_after' => 'float',
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    public $relation = [
        'belongsTo' => [
            'gift_card' => [GiftCard::class, 'foreignKey' => 'gift_card_id', 'otherKey' => 'gift_card_id'],
            'wallet' => [GiftCardWallet::class, 'foreignKey' => 'wallet_id', 'otherKey' => 'wallet_id'],
            'customer' => [Customer::class, 'foreignKey' => 'customer_id', 'otherKey' => 'customer_id'],
            'order' => [Order::class, 'foreignKey' => 'order_id', 'otherKey' => 'order_id'],
        ],
    ];

    public function getCardCodeAttribute(): string
    {
        return $this->gift_card?->code ?? ($this->wallet_id ? 'WALLET' : '-');
    }

    public function getCustomerNameAttribute(): string
    {
        if ($this->customer) {
            return trim($this->customer->first_name . ' ' . $this->customer->last_name);
        }

        return '-';
    }

    public function getTypeLabelAttribute(): string
    {
        return lang('rossinipaolo.giftcards::default.transaction_types.' . $this->type);
    }
}
