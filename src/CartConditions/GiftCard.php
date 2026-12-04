<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\CartConditions;

use Igniter\Cart\CartCondition;
use Igniter\Cart\Classes\OrderManager;
use Igniter\Cart\Facades\Cart;
use Igniter\Local\Facades\Location;
use Igniter\System\Models\Currency;
use Igniter\User\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Override;
use RossiniPaolo\GiftCards\Classes\GiftCardCartHelper;
use RossiniPaolo\GiftCards\Models\GiftCard as GiftCardModel;
use RossiniPaolo\GiftCards\Models\GiftCardWallet;
use RossiniPaolo\GiftCards\Models\Settings;

class GiftCard extends CartCondition
{
    public bool $removeable = true;

    /**
     * Applied after Tip (100), Delivery (100), Coupon (200), Tax (300)
     * and before PaymentFee (600) so Gift Cards act as stored cash credit.
     */
    public ?int $priority = 500;

    /**
     * @var list<array<string, mixed>>
     */
    protected array $breakdown = [];

    #[Override]
    public function getLabel(): string
    {
        $codes = $this->appliedCodes();
        $useWallet = (bool) $this->getMetaData('use_wallet', false);

        if ($codes !== [] && !$useWallet && count($codes) === 1) {
            return sprintf(lang('rossinipaolo.giftcards::default.cart.condition_label_code'), $codes[0]);
        }

        if ($codes === [] && $useWallet) {
            return lang('rossinipaolo.giftcards::default.cart.condition_label_wallet');
        }

        return lang('rossinipaolo.giftcards::default.cart.condition_label');
    }

    #[Override]
    public function getValue(): int|float
    {
        return 0 - (float) ($this->calculatedValue ?? 0);
    }

    #[Override]
    public function onLoad(): void
    {
        $codes = $this->appliedCodes();
        if ($codes === []) {
            return;
        }

        $locationId = Location::getId();
        $currentOrderId = $this->resolveCurrentOrderId();
        $validCodes = [];
        $removed = [];

        foreach ($codes as $code) {
            $card = GiftCardModel::findByCode($code);
            if ($card && $card->isRedeemable($locationId ? (int) $locationId : null) && $card->availableBalance($currentOrderId) > 0) {
                $validCodes[] = $card->code;
            } else {
                $removed[] = $code;
            }
        }

        if ($removed !== []) {
            $this->setMetaData('codes', $validCodes);
            flash()->warning(sprintf(
                lang('rossinipaolo.giftcards::default.alerts.code_removed_unavailable'),
                implode(', ', $removed),
            ))->now();
        }
    }

    #[Override]
    public function beforeApply(): bool
    {
        if (!Settings::isEnabled()) {
            return false;
        }

        if (Cart::content()->isEmpty()) {
            return false;
        }

        if (!Settings::allowGiftCardToBuyGiftCard() && GiftCardCartHelper::cartContainsGiftCardPurchase()) {
            return false;
        }

        $codes = $this->appliedCodes();
        $useWallet = (bool) $this->getMetaData('use_wallet', false);

        if ($codes === [] && !$useWallet) {
            $this->breakdown = [];
            $this->persistBreakdown([]);

            return false;
        }

        return $this->totalAvailableCredit() > 0;
    }

    #[Override]
    public function calculate($subTotal): float
    {
        $runningTotal = max(0.0, (float) $subTotal);
        $precision = (int) (optional(Currency::getDefault())->decimal_position ?? 2);

        $this->breakdown = [];
        $this->calculatedValue = 0.0;

        if ($runningTotal <= 0) {
            $this->passed = false;
            $this->persistBreakdown([]);

            return $runningTotal;
        }

        $remainingToCover = $runningTotal;
        $locationId = Location::getId();
        $currentOrderId = $this->resolveCurrentOrderId();

        // 1) Apply explicitly entered Gift Card codes first (FIFO)
        foreach ($this->appliedCodes() as $code) {
            if ($remainingToCover <= 0) {
                break;
            }

            $card = GiftCardModel::findByCode($code);
            if (!$card || !$card->isRedeemable($locationId ? (int) $locationId : null)) {
                continue;
            }

            $avail = $card->availableBalance($currentOrderId);
            if ($avail <= 0) {
                continue;
            }

            $take = round(min($remainingToCover, $avail), $precision);
            if ($take <= 0) {
                continue;
            }

            $this->breakdown[] = [
                'source_type' => 'card',
                'gift_card_id' => $card->gift_card_id,
                'wallet_id' => null,
                'code' => $card->code,
                'amount' => $take,
                'available_before' => $avail,
            ];

            $remainingToCover = round(max(0.0, $remainingToCover - $take), $precision);
            $this->calculatedValue = round((float) $this->calculatedValue + $take, $precision);
        }

        // 2) Apply logged-in customer Gift Card Wallet balance if toggled
        if ($remainingToCover > 0 && (bool) $this->getMetaData('use_wallet', false)) {
            $customer = Auth::customer();
            if ($customer) {
                $wallet = GiftCardWallet::query()->where('customer_id', $customer->getKey())->first();
                if ($wallet) {
                    $availWallet = $wallet->availableBalance($currentOrderId);
                    $walletCap = $this->getMetaData('wallet_cap');
                    if (is_numeric($walletCap) && (float) $walletCap > 0) {
                        $availWallet = min($availWallet, (float) $walletCap);
                    }

                    $take = round(min($remainingToCover, $availWallet), $precision);
                    if ($take > 0) {
                        $this->breakdown[] = [
                            'source_type' => 'wallet',
                            'gift_card_id' => null,
                            'wallet_id' => $wallet->wallet_id,
                            'code' => 'WALLET',
                            'amount' => $take,
                            'available_before' => $availWallet,
                        ];

                        $remainingToCover = round(max(0.0, $remainingToCover - $take), $precision);
                        $this->calculatedValue = round((float) $this->calculatedValue + $take, $precision);
                    }
                }
            }
        }

        if ($this->calculatedValue <= 0) {
            $this->passed = false;
            $this->persistBreakdown([]);

            return $runningTotal;
        }

        $this->passed = true;
        $this->persistBreakdown($this->breakdown);

        return max(0.0, round($runningTotal - (float) $this->calculatedValue, $precision));
    }

    #[Override]
    public function getActions(): array
    {
        $precision = (int) (optional(Currency::getDefault())->decimal_position ?? 2);
        $amount = round((float) ($this->calculatedValue ?? 0), $precision);

        return [
            [
                'value' => '-' . number_format($amount, $precision, '.', ''),
                'valuePrecision' => $precision,
            ],
        ];
    }

    #[Override]
    public function clearMetaData(): void
    {
        parent::clearMetaData();
        $this->breakdown = [];
        $this->persistBreakdown([]);
    }

    /**
     * @return list<string>
     */
    public function appliedCodes(): array
    {
        $codes = $this->getMetaData('codes', []);
        if (!is_array($codes)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            static fn($c): string => trim((string) $c),
            $codes,
        ))));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getBreakdown(): array
    {
        if ($this->breakdown !== []) {
            return $this->breakdown;
        }

        $stored = Session::get($this->breakdownSessionKey(), []);

        return is_array($stored) ? $stored : [];
    }

    protected function totalAvailableCredit(): float
    {
        $total = 0.0;
        $locationId = Location::getId();
        $currentOrderId = $this->resolveCurrentOrderId();

        foreach ($this->appliedCodes() as $code) {
            $card = GiftCardModel::findByCode($code);
            if ($card && $card->isRedeemable($locationId ? (int) $locationId : null)) {
                $total += $card->availableBalance($currentOrderId);
            }
        }

        if ((bool) $this->getMetaData('use_wallet', false) && ($customer = Auth::customer())) {
            $wallet = GiftCardWallet::query()->where('customer_id', $customer->getKey())->first();
            if ($wallet) {
                $total += $wallet->availableBalance($currentOrderId);
            }
        }

        return round($total, 4);
    }

    protected function persistBreakdown(array $breakdown): void
    {
        Session::put($this->breakdownSessionKey(), $breakdown);
    }

    protected function breakdownSessionKey(): string
    {
        return 'giftcards.breakdown.' . Cart::currentInstance();
    }

    protected function resolveCurrentOrderId(): ?int
    {
        try {
            $id = resolve(OrderManager::class)->getCurrentOrderId();

            return is_numeric($id) && (int) $id > 0 ? (int) $id : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
