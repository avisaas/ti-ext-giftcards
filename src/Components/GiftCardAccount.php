<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Components;

use Igniter\Main\Traits\ConfigurableComponent;
use Igniter\User\Facades\Auth;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;
use RossiniPaolo\GiftCards\Models\GiftCard;
use RossiniPaolo\GiftCards\Models\GiftCardTransaction;
use RossiniPaolo\GiftCards\Models\GiftCardWallet;
use RossiniPaolo\GiftCards\Models\Settings;

class GiftCardAccount extends Component
{
    use ConfigurableComponent;

    public static function componentMeta(): array
    {
        return [
            'code' => 'rossinipaolo-giftcards::account',
            'name' => 'rossinipaolo.giftcards::default.components.account_title',
            'description' => 'rossinipaolo.giftcards::default.components.account_desc',
        ];
    }

    #[Override]
    public function render(): View
    {
        $customer = Auth::customer();
        $wallet = $customer ? GiftCardWallet::forCustomer((int) $customer->getKey()) : null;

        $purchasedCards = $customer
            ? GiftCard::query()
                ->where('purchaser_customer_id', $customer->getKey())
                ->orderByDesc('gift_card_id')
                ->get()
            : collect();

        $receivedCards = $customer
            ? GiftCard::query()
                ->where(function ($q) use ($customer): void {
                    $q->where('claimed_by_customer_id', $customer->getKey())
                        ->orWhere('recipient_email', $customer->email);
                })
                ->orderByDesc('gift_card_id')
                ->get()
            : collect();

        $transactions = $customer
            ? GiftCardTransaction::query()
                ->with('gift_card')
                ->where('customer_id', $customer->getKey())
                ->orderByDesc('transaction_id')
                ->limit(30)
                ->get()
            : collect();

        return view('rossinipaolo.giftcards::components.account', [
            'customer' => $customer,
            'wallet' => $wallet,
            'purchasedCards' => $purchasedCards,
            'receivedCards' => $receivedCards,
            'transactions' => $transactions,
            'requirePin' => Settings::requirePin(),
            'storefrontSlug' => Settings::storefrontSlug(),
        ]);
    }
}
