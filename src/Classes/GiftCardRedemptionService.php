<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Classes;

use Igniter\Cart\Models\Order;
use Igniter\Flame\Exception\ApplicationException;
use Igniter\Local\Facades\Location;
use Igniter\User\Models\Customer;
use Illuminate\Support\Facades\DB;
use RossiniPaolo\GiftCards\CartConditions\GiftCard as GiftCardCondition;
use RossiniPaolo\GiftCards\Models\GiftCard;
use RossiniPaolo\GiftCards\Models\GiftCardRedemption;
use RossiniPaolo\GiftCards\Models\GiftCardTransaction;
use RossiniPaolo\GiftCards\Models\GiftCardWallet;
use RossiniPaolo\GiftCards\Models\Settings;

class GiftCardRedemptionService
{
    /**
     * Claim a Gift Card's full remaining balance into the customer's Account Wallet.
     */
    public static function claimCardToWallet(string $code, Customer $customer, ?string $pin = null): array
    {
        $normalized = GiftCard::normalizeCode($code);
        if ($normalized === '') {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.code_not_found'));
        }

        return DB::transaction(function () use ($normalized, $customer, $pin): array {
            /** @var ?GiftCard $card */
            $card = GiftCard::query()->where('code_normalized', $normalized)->lockForUpdate()->first();
            if (!$card) {
                throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.code_not_found'));
            }

            if ($card->status === GiftCard::STATUS_CLAIMED_TO_WALLET) {
                if ((int) $card->claimed_by_customer_id === (int) $customer->getKey()) {
                    throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.code_already_claimed_by_you'));
                }
                throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.code_already_claimed'));
            }

            if (!$card->isRedeemable()) {
                throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.code_not_redeemable'));
            }

            if (Settings::requirePin() && !$card->verifyPin($pin)) {
                throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.invalid_pin'));
            }

            $reserved = $card->reservedAmount();
            if ($reserved > 0) {
                throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.code_currently_reserved'));
            }

            $amount = round((float) $card->balance, 4);
            if ($amount <= 0) {
                throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.code_zero_balance'));
            }

            $wallet = GiftCardWallet::forCustomer((int) $customer->getKey());
            /** @var GiftCardWallet $lockedWallet */
            $lockedWallet = GiftCardWallet::query()->whereKey($wallet->wallet_id)->lockForUpdate()->firstOrFail();

            $lockedWallet->balance = round((float) $lockedWallet->balance + $amount, 4);
            $lockedWallet->lifetime_credited = round((float) $lockedWallet->lifetime_credited + $amount, 4);
            $lockedWallet->save();

            $card->balance = 0;
            $card->status = GiftCard::STATUS_CLAIMED_TO_WALLET;
            $card->claimed_by_customer_id = $customer->getKey();
            $card->claimed_at = now();
            $card->last_used_at = now();
            $card->save();

            GiftCardTransaction::create([
                'gift_card_id' => $card->gift_card_id,
                'wallet_id' => null,
                'customer_id' => $customer->getKey(),
                'type' => GiftCardTransaction::TYPE_CLAIM_TO_WALLET,
                'amount' => -$amount,
                'balance_after' => 0,
                'reference' => $card->code,
                'note' => 'Claimed to customer wallet #' . $lockedWallet->wallet_id,
                'created_at' => now(),
            ]);

            GiftCardTransaction::create([
                'gift_card_id' => $card->gift_card_id,
                'wallet_id' => $lockedWallet->wallet_id,
                'customer_id' => $customer->getKey(),
                'type' => GiftCardTransaction::TYPE_CLAIM_TO_WALLET,
                'amount' => $amount,
                'balance_after' => $lockedWallet->balance,
                'reference' => $card->code,
                'note' => 'Credited from gift card ' . $card->code,
                'created_at' => now(),
            ]);

            return [
                'card' => $card,
                'wallet' => $lockedWallet,
                'credited' => $amount,
            ];
        }, 3);
    }

    public static function claimByToken(string $token, Customer $customer): array
    {
        $card = GiftCard::query()
            ->where('claim_token', $token)
            ->orWhere('view_token', $token)
            ->first();

        if (!$card) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.code_not_found'));
        }

        return self::claimCardToWallet($card->code, $customer);
    }

    /**
     * Reserve Gift Card / Wallet funds atomically right before payment runs
     * to prevent concurrent double-spend across tabs/checkouts.
     */
    public static function reserveForOrder(Order $order, ?GiftCardCondition $condition = null): void
    {
        $giftCardTotal = $order->getOrderTotals()->firstWhere('code', 'giftcard');
        if (!$giftCardTotal || abs((float) $giftCardTotal->value) <= 0) {
            self::releaseOrderHolds($order);
            return;
        }

        $targetAmount = round(abs((float) $giftCardTotal->value), 4);
        $breakdown = $condition ? $condition->getBreakdown() : [];

        DB::transaction(function () use ($order, $targetAmount, $breakdown): void {
            // Release any prior temporary holds for this order before re-locking
            GiftCardRedemption::query()
                ->where('order_id', $order->order_id)
                ->where('status', GiftCardRedemption::STATUS_RESERVED)
                ->update(['status' => GiftCardRedemption::STATUS_RELEASED]);

            $alreadyRedeemed = GiftCardRedemption::query()
                ->where('order_id', $order->order_id)
                ->where('status', GiftCardRedemption::STATUS_REDEEMED)
                ->sum('amount');
            if ($alreadyRedeemed > 0) {
                return;
            }

            $ttl = (int) config('giftcards.reservation_ttl_minutes', 30);
            $reservedTotal = 0.0;

            foreach ($breakdown as $entry) {
                $amount = round((float) ($entry['amount'] ?? 0), 4);
                if ($amount <= 0) {
                    continue;
                }

                if (($entry['source_type'] ?? '') === GiftCardRedemption::SOURCE_CARD && !empty($entry['gift_card_id'])) {
                    /** @var ?GiftCard $card */
                    $card = GiftCard::query()->whereKey((int) $entry['gift_card_id'])->lockForUpdate()->first();
                    if (!$card || !$card->isRedeemable((int) $order->location_id) || $card->availableBalance((int) $order->order_id) + 0.0001 < $amount) {
                        throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.insufficient_balance_checkout'));
                    }

                    GiftCardRedemption::create([
                        'order_id' => $order->order_id,
                        'gift_card_id' => $card->gift_card_id,
                        'customer_id' => $order->customer_id,
                        'source_type' => GiftCardRedemption::SOURCE_CARD,
                        'amount' => $amount,
                        'status' => GiftCardRedemption::STATUS_RESERVED,
                        'reserved_until' => now()->addMinutes($ttl),
                    ]);

                    $reservedTotal += $amount;
                } elseif (($entry['source_type'] ?? '') === GiftCardRedemption::SOURCE_WALLET && !empty($entry['wallet_id'])) {
                    /** @var ?GiftCardWallet $wallet */
                    $wallet = GiftCardWallet::query()->whereKey((int) $entry['wallet_id'])->lockForUpdate()->first();
                    if (!$wallet || $wallet->availableBalance((int) $order->order_id) + 0.0001 < $amount) {
                        throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.insufficient_balance_checkout'));
                    }

                    GiftCardRedemption::create([
                        'order_id' => $order->order_id,
                        'wallet_id' => $wallet->wallet_id,
                        'customer_id' => $order->customer_id ?: $wallet->customer_id,
                        'source_type' => GiftCardRedemption::SOURCE_WALLET,
                        'amount' => $amount,
                        'status' => GiftCardRedemption::STATUS_RESERVED,
                        'reserved_until' => now()->addMinutes($ttl),
                    ]);

                    $reservedTotal += $amount;
                }
            }

            if ($breakdown !== [] && abs($reservedTotal - $targetAmount) > 0.02) {
                throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.insufficient_balance_checkout'));
            }
        }, 3);
    }

    /**
     * Finalize redemptions once order payment has succeeded. Idempotent per order_id.
     */
    public static function finalizeForOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $alreadyRedeemed = GiftCardRedemption::query()
                ->where('order_id', $order->order_id)
                ->where('status', GiftCardRedemption::STATUS_REDEEMED)
                ->exists();

            if ($alreadyRedeemed) {
                return;
            }

            $reservedRows = GiftCardRedemption::query()
                ->where('order_id', $order->order_id)
                ->where('status', GiftCardRedemption::STATUS_RESERVED)
                ->lockForUpdate()
                ->get();

            foreach ($reservedRows as $redemption) {
                $amount = round((float) $redemption->amount, 4);
                if ($amount <= 0) {
                    continue;
                }

                if ($redemption->source_type === GiftCardRedemption::SOURCE_CARD && $redemption->gift_card_id) {
                    /** @var ?GiftCard $card */
                    $card = GiftCard::query()->whereKey($redemption->gift_card_id)->lockForUpdate()->first();
                    if (!$card) {
                        continue;
                    }

                    $deduct = round(min((float) $card->balance, $amount), 4);
                    $card->balance = max(0.0, round((float) $card->balance - $deduct, 4));
                    $card->last_used_at = now();
                    if ($card->balance <= 0) {
                        $card->status = GiftCard::STATUS_DEPLETED;
                    }
                    $card->save();

                    GiftCardTransaction::create([
                        'gift_card_id' => $card->gift_card_id,
                        'customer_id' => $order->customer_id,
                        'order_id' => $order->order_id,
                        'type' => GiftCardTransaction::TYPE_REDEEM,
                        'amount' => -$deduct,
                        'balance_after' => $card->balance,
                        'reference' => 'Order #' . $order->order_id,
                        'note' => sprintf('Redeemed on Order #%d', $order->order_id),
                        'created_at' => now(),
                    ]);
                } elseif ($redemption->source_type === GiftCardRedemption::SOURCE_WALLET && $redemption->wallet_id) {
                    /** @var ?GiftCardWallet $wallet */
                    $wallet = GiftCardWallet::query()->whereKey($redemption->wallet_id)->lockForUpdate()->first();
                    if (!$wallet) {
                        continue;
                    }

                    $deduct = round(min((float) $wallet->balance, $amount), 4);
                    $wallet->balance = max(0.0, round((float) $wallet->balance - $deduct, 4));
                    $wallet->lifetime_debited = round((float) $wallet->lifetime_debited + $deduct, 4);
                    $wallet->save();

                    GiftCardTransaction::create([
                        'wallet_id' => $wallet->wallet_id,
                        'customer_id' => $wallet->customer_id,
                        'order_id' => $order->order_id,
                        'type' => GiftCardTransaction::TYPE_REDEEM,
                        'amount' => -$deduct,
                        'balance_after' => $wallet->balance,
                        'reference' => 'Order #' . $order->order_id,
                        'note' => sprintf('Wallet redeemed on Order #%d', $order->order_id),
                        'created_at' => now(),
                    ]);
                }

                $redemption->status = GiftCardRedemption::STATUS_REDEEMED;
                $redemption->reserved_until = null;
                $redemption->save();
            }
        }, 3);
    }

    public static function releaseOrderHolds(Order $order): void
    {
        GiftCardRedemption::query()
            ->where('order_id', $order->order_id)
            ->where('status', GiftCardRedemption::STATUS_RESERVED)
            ->update(['status' => GiftCardRedemption::STATUS_RELEASED]);
    }

    public static function refundOrderRedemptions(Order $order, ?string $reason = null): void
    {
        DB::transaction(function () use ($order, $reason): void {
            self::releaseOrderHolds($order);

            $redeemedRows = GiftCardRedemption::query()
                ->where('order_id', $order->order_id)
                ->where('status', GiftCardRedemption::STATUS_REDEEMED)
                ->lockForUpdate()
                ->get();

            foreach ($redeemedRows as $redemption) {
                $amount = round((float) $redemption->amount, 4);
                if ($amount <= 0) {
                    continue;
                }

                if ($redemption->source_type === GiftCardRedemption::SOURCE_CARD && $redemption->gift_card_id) {
                    /** @var ?GiftCard $card */
                    $card = GiftCard::query()->whereKey($redemption->gift_card_id)->lockForUpdate()->first();
                    if ($card) {
                        $card->balance = round((float) $card->balance + $amount, 4);
                        if ($card->status === GiftCard::STATUS_DEPLETED && $card->balance > 0) {
                            $card->status = GiftCard::STATUS_ACTIVE;
                        }
                        $card->save();

                        GiftCardTransaction::create([
                            'gift_card_id' => $card->gift_card_id,
                            'customer_id' => $order->customer_id,
                            'order_id' => $order->order_id,
                            'type' => GiftCardTransaction::TYPE_REFUND,
                            'amount' => $amount,
                            'balance_after' => $card->balance,
                            'reference' => 'Order #' . $order->order_id,
                            'note' => $reason ?: sprintf('Refund from canceled Order #%d', $order->order_id),
                            'created_at' => now(),
                        ]);
                    }
                } elseif ($redemption->source_type === GiftCardRedemption::SOURCE_WALLET && $redemption->wallet_id) {
                    /** @var ?GiftCardWallet $wallet */
                    $wallet = GiftCardWallet::query()->whereKey($redemption->wallet_id)->lockForUpdate()->first();
                    if ($wallet) {
                        $wallet->balance = round((float) $wallet->balance + $amount, 4);
                        $wallet->lifetime_credited = round((float) $wallet->lifetime_credited + $amount, 4);
                        $wallet->save();

                        GiftCardTransaction::create([
                            'wallet_id' => $wallet->wallet_id,
                            'customer_id' => $wallet->customer_id,
                            'order_id' => $order->order_id,
                            'type' => GiftCardTransaction::TYPE_REFUND,
                            'amount' => $amount,
                            'balance_after' => $wallet->balance,
                            'reference' => 'Order #' . $order->order_id,
                            'note' => $reason ?: sprintf('Wallet refund from canceled Order #%d', $order->order_id),
                            'created_at' => now(),
                        ]);
                    }
                }

                $redemption->status = GiftCardRedemption::STATUS_REFUNDED;
                $redemption->save();
            }
        }, 3);
    }

    public static function adjustCardBalance(GiftCard $card, float $delta, ?int $adminUserId, string $note): GiftCard
    {
        return DB::transaction(function () use ($card, $delta, $adminUserId, $note): GiftCard {
            /** @var GiftCard $locked */
            $locked = GiftCard::query()->whereKey($card->gift_card_id)->lockForUpdate()->firstOrFail();
            $newBalance = round((float) $locked->balance + $delta, 4);
            if ($newBalance < 0) {
                throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.negative_balance_not_allowed'));
            }

            $locked->balance = $newBalance;
            if ($newBalance <= 0 && $locked->status === GiftCard::STATUS_ACTIVE) {
                $locked->status = GiftCard::STATUS_DEPLETED;
            } elseif ($newBalance > 0 && $locked->status === GiftCard::STATUS_DEPLETED) {
                $locked->status = GiftCard::STATUS_ACTIVE;
            }
            $locked->save();

            GiftCardTransaction::create([
                'gift_card_id' => $locked->gift_card_id,
                'admin_user_id' => $adminUserId,
                'type' => GiftCardTransaction::TYPE_ADJUST,
                'amount' => $delta,
                'balance_after' => $locked->balance,
                'reference' => 'ADMIN',
                'note' => trim($note) !== '' ? $note : 'Manual admin balance adjustment',
                'created_at' => now(),
            ]);

            return $locked;
        }, 3);
    }

    public static function adjustWalletBalance(Customer $customer, float $delta, ?int $adminUserId, string $note): GiftCardWallet
    {
        return DB::transaction(function () use ($customer, $delta, $adminUserId, $note): GiftCardWallet {
            $wallet = GiftCardWallet::forCustomer((int) $customer->getKey());
            /** @var GiftCardWallet $locked */
            $locked = GiftCardWallet::query()->whereKey($wallet->wallet_id)->lockForUpdate()->firstOrFail();

            $newBalance = round((float) $locked->balance + $delta, 4);
            if ($newBalance < 0) {
                throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.negative_balance_not_allowed'));
            }

            $locked->balance = $newBalance;
            if ($delta > 0) {
                $locked->lifetime_credited = round((float) $locked->lifetime_credited + $delta, 4);
            } else {
                $locked->lifetime_debited = round((float) $locked->lifetime_debited + abs($delta), 4);
            }
            $locked->save();

            GiftCardTransaction::create([
                'wallet_id' => $locked->wallet_id,
                'customer_id' => $customer->getKey(),
                'admin_user_id' => $adminUserId,
                'type' => GiftCardTransaction::TYPE_ADJUST,
                'amount' => $delta,
                'balance_after' => $locked->balance,
                'reference' => 'ADMIN',
                'note' => trim($note) !== '' ? $note : 'Manual admin wallet adjustment',
                'created_at' => now(),
            ]);

            return $locked;
        }, 3);
    }
}
