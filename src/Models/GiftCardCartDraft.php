<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Models;

use Igniter\Flame\Database\Model;
use Illuminate\Support\Carbon;

/**
 * Gift Card Cart Draft (bridges Customized Storefront Design -> Native CartItem -> OrderMenu -> Issued GiftCard)
 *
 * @property int $draft_id
 * @property string $token
 * @property string $cart_instance
 * @property string|null $cart_row_id
 * @property string|null $session_id
 * @property int|null $customer_id
 * @property int|null $template_id
 * @property int|null $order_id
 * @property int|null $order_menu_id
 * @property float $unit_amount
 * @property int $quantity
 * @property string $delivery_mode
 * @property string $locale
 * @property string|null $recipient_name
 * @property string|null $recipient_email
 * @property string|null $sender_name
 * @property string|null $personal_message
 * @property Carbon|null $scheduled_send_at
 * @property string|null $custom_image_path
 * @property array|null $design_payload
 * @property string $status
 */
class GiftCardCartDraft extends Model
{
    public const string STATUS_IN_CART = 'in_cart';
    public const string STATUS_ORDERED = 'ordered';
    public const string STATUS_ISSUED = 'issued';
    public const string STATUS_ABANDONED = 'abandoned';

    protected $table = 'gift_card_cart_drafts';

    protected $primaryKey = 'draft_id';

    public $timestamps = true;

    protected $guarded = ['draft_id'];

    protected $casts = [
        'customer_id' => 'integer',
        'template_id' => 'integer',
        'order_id' => 'integer',
        'order_menu_id' => 'integer',
        'unit_amount' => 'float',
        'quantity' => 'integer',
        'scheduled_send_at' => 'datetime',
        'design_payload' => 'array',
    ];

    public $relation = [
        'belongsTo' => [
            'template' => [GiftCardTemplate::class, 'foreignKey' => 'template_id', 'otherKey' => 'template_id'],
        ],
    ];

    public static function extractTokenFromComment(?string $comment): ?string
    {
        if (!$comment) {
            return null;
        }

        if (preg_match('/#([A-Z0-9]{6,16})\b/', $comment, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
