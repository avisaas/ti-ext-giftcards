<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Listeners;

use Igniter\Admin\DashboardWidgets\Statistics;
use RossiniPaolo\GiftCards\Models\GiftCard;
use RossiniPaolo\GiftCards\Models\GiftCardTransaction;
use RossiniPaolo\GiftCards\Models\GiftCardWallet;

class ExtendDashboardStats
{
    public function registerCards(): void
    {
        Statistics::registerCards(fn(): array => [
            'giftcard_sales' => [
                'label' => 'lang:rossinipaolo.giftcards::default.dashboard.total_issued',
                'icon' => ' text-warning fa fa-4x fa-gift',
                'permission' => 'RossiniPaolo.GiftCards.Manage',
                'valueFrom' => function (string $cardCode, $start, $end): string {
                    $sum = GiftCardTransaction::query()
                        ->where('type', GiftCardTransaction::TYPE_ISSUE)
                        ->when($start && $end, fn($q) => $q->whereBetween('created_at', [$start, $end]))
                        ->sum('amount');

                    return currency_format((float) $sum);
                },
            ],
            'giftcard_liability' => [
                'label' => 'lang:rossinipaolo.giftcards::default.dashboard.outstanding_balance',
                'icon' => ' text-info fa fa-4x fa-wallet',
                'permission' => 'RossiniPaolo.GiftCards.Manage',
                'valueFrom' => function (): string {
                    $cardBal = (float) GiftCard::query()
                        ->whereIn('status', [GiftCard::STATUS_ACTIVE, GiftCard::STATUS_SCHEDULED])
                        ->sum('balance');
                    $walletBal = (float) GiftCardWallet::query()->sum('balance');

                    return currency_format($cardBal + $walletBal);
                },
            ],
        ]);
    }
}
