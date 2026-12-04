<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Models;

use Igniter\Cart\Models\Order;
use Igniter\Flame\Database\Model;
use Igniter\User\Models\Customer;
use Illuminate\Support\Carbon;

/**
 * Gift Card Order Redemption / Hold Record
 *
 * @property int $redemption_id
 * @property int $order_id
 * @property int|null $gift_card_id
 * @property int|null $wallet_id
 * @property int|null $customer_id
 * @property string $source_type
 * @property float $amount
 * @property string $status
 * @property Carbon|null $reserved_until
 */
class GiftCardRedemption extends Model
{
    public const string STATUS_RESERVED = 'reserved';
    public const string STATUS_REDEEMED = 'redeemed';
    public const string STATUS_RELEASED = 'released';
    public const string STATUS_REFUNDED = 'refunded';

    public const string SOURCE_CARD = 'card';
    public const string SOURCE_WALLET = 'wallet';

    protected $table = 'gift_card_redemptions';

    protected $primaryKey = 'redemption_id';

    public $timestamps = true;

    protected $guarded = ['redemption_id'];

    protected $casts = [
        'order_id' => 'integer',
        'gift_card_id' => 'integer',
        'wallet_id' => 'integer',
        'customer_id' => 'integer',
        'amount' => 'float',
        'reserved_until' => 'datetime',
    ];

    public $relation = [
        'belongsTo' => [
            'order' => [Order::class, 'foreignKey' => 'order_id', 'otherKey' => 'order_id'],
            'gift_card' => [GiftCard::class, 'foreignKey' => 'gift_card_id', 'otherKey' => 'gift_card_id'],
            'wallet' => [GiftCardWallet::class, 'foreignKey' => 'wallet_id', 'otherKey' => 'wallet_id'],
            'customer' => [Customer::class, 'foreignKey' => 'customer_id', 'otherKey' => 'customer_id'],
        ],
    ];
}
