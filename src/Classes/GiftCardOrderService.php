<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Classes;

use Igniter\Cart\Models\Order;
use Igniter\Cart\Models\OrderMenu;
use Igniter\System\Models\Currency;
use Illuminate\Support\Facades\DB;
use RossiniPaolo\GiftCards\Models\GiftCard;
use RossiniPaolo\GiftCards\Models\GiftCardCartDraft;
use RossiniPaolo\GiftCards\Models\GiftCardTransaction;
use RossiniPaolo\GiftCards\Models\Settings;

class GiftCardOrderService
{
    public static function attachDraftsToOrder(Order $order): void
    {
        $menuId = Settings::systemMenuId();
        if (!$menuId) {
            return;
        }

        $order->loadMissing('menus');

        foreach ($order->menus as $orderMenu) {
            /** @var OrderMenu $orderMenu */
            if ((int) $orderMenu->menu_id !== $menuId) {
                continue;
            }

            $token = GiftCardCartDraft::extractTokenFromComment($orderMenu->comment);
            if (!$token) {
                continue;
            }

            $draft = GiftCardCartDraft::query()->where('token', $token)->first();
            if (!$draft) {
                continue;
            }

            $draft->order_id = $order->order_id;
            $draft->order_menu_id = $orderMenu->order_menu_id;
            $draft->quantity = max(1, (int) $orderMenu->quantity);
            $draft->customer_id = $order->customer_id ?: $draft->customer_id;
            if ($draft->status === GiftCardCartDraft::STATUS_IN_CART) {
                $draft->status = GiftCardCartDraft::STATUS_ORDERED;
            }
            $draft->save();
        }
    }

    public static function issuePurchasedCardsForOrder(Order $order): void
    {
        self::attachDraftsToOrder($order);

        $menuId = Settings::systemMenuId();
        if (!$menuId) {
            return;
        }

        $order->loadMissing('menus');
        $currency = Currency::getDefault()?->currency_code ?: 'USD';
        $expiryDays = Settings::expiryDays();
        $issuedCards = [];

        DB::transaction(function () use ($order, $menuId, $currency, $expiryDays, &$issuedCards): void {
            foreach ($order->menus as $orderMenu) {
                if ((int) $orderMenu->menu_id !== $menuId) {
                    continue;
                }

                $token = GiftCardCartDraft::extractTokenFromComment($orderMenu->comment);
                $draft = $token
                    ? GiftCardCartDraft::query()->where('token', $token)->lockForUpdate()->first()
                    : GiftCardCartDraft::query()->where('order_menu_id', $orderMenu->order_menu_id)->lockForUpdate()->first();

                $qty = max(1, (int) $orderMenu->quantity);
                $existingCount = GiftCard::query()
                    ->where('order_id', $order->order_id)
                    ->where('order_menu_id', $orderMenu->order_menu_id)
                    ->count();

                $toCreate = $qty - $existingCount;
                if ($toCreate <= 0) {
                    continue;
                }

                $unitAmount = $draft ? (float) $draft->unit_amount : (float) $orderMenu->price;
                if ($unitAmount <= 0) {
                    continue;
                }

                $isScheduledFuture = $draft && $draft->scheduled_send_at && $draft->scheduled_send_at->isFuture();
                $expiresAt = $expiryDays > 0 ? now()->addDays($expiryDays) : null;

                for ($i = 0; $i < $toCreate; $i++) {
                    $card = GiftCard::create([
                        'code' => GiftCardCodeGenerator::generateCardCode(),
                        'code_normalized' => '', // set cleanly below
                        'view_token' => GiftCardCodeGenerator::generateViewToken(),
                        'claim_token' => GiftCardCodeGenerator::generateClaimToken(),
                        'template_id' => $draft?->template_id,
                        'order_id' => $order->order_id,
                        'order_menu_id' => $orderMenu->order_menu_id,
                        'location_id' => null,
                        'purchaser_customer_id' => $order->customer_id,
                        'currency_code' => $currency,
                        'initial_balance' => $unitAmount,
                        'balance' => $unitAmount,
                        'status' => $isScheduledFuture ? GiftCard::STATUS_SCHEDULED : GiftCard::STATUS_ACTIVE,
                        'delivery_mode' => $draft?->delivery_mode ?: GiftCard::DELIVERY_EMAIL,
                        'locale' => $draft?->locale ?: 'en',
                        'recipient_name' => $draft?->recipient_name,
                        'recipient_email' => $draft?->recipient_email,
                        'sender_name' => $draft?->sender_name ?: trim($order->first_name . ' ' . $order->last_name),
                        'sender_email' => $order->email,
                        'personal_message' => $draft?->personal_message,
                        'custom_design' => $draft?->design_payload,
                        'scheduled_send_at' => $draft?->scheduled_send_at,
                        'expires_at' => $expiresAt,
                    ]);

                    $card->code_normalized = GiftCard::normalizeCode($card->code);
                    $card->save();

                    GiftCardTransaction::create([
                        'gift_card_id' => $card->gift_card_id,
                        'customer_id' => $order->customer_id,
                        'order_id' => $order->order_id,
                        'type' => GiftCardTransaction::TYPE_ISSUE,
                        'amount' => $unitAmount,
                        'balance_after' => $unitAmount,
                        'reference' => 'Order #' . $order->order_id,
                        'note' => sprintf('Issued from Order #%d', $order->order_id),
                        'created_at' => now(),
                    ]);

                    $issuedCards[] = $card;
                }

                if ($draft) {
                    $draft->status = GiftCardCartDraft::STATUS_ISSUED;
                    $draft->save();
                }
            }
        }, 3);

        // Send emails outside transaction
        foreach ($issuedCards as $card) {
            if ($card->status === GiftCard::STATUS_ACTIVE
                && in_array($card->delivery_mode, [GiftCard::DELIVERY_EMAIL, GiftCard::DELIVERY_BOTH], true)
                && !empty($card->recipient_email)
            ) {
                GiftCardMailService::sendRecipientGiftCard($card);
            }

            if (!empty($order->email)) {
                GiftCardMailService::sendBuyerConfirmation($card, $order->email, trim($order->first_name . ' ' . $order->last_name));
            }
        }
    }

    public static function handleOrderCanceled(Order $order): void
    {
        if (!Settings::autoRefundOnCancel()) {
            GiftCardRedemptionService::releaseOrderHolds($order);

            return;
        }

        GiftCardRedemptionService::refundOrderRedemptions($order);

        // Void untouched gift cards issued by this order
        $purchased = GiftCard::query()
            ->where('order_id', $order->order_id)
            ->whereIn('status', [GiftCard::STATUS_ACTIVE, GiftCard::STATUS_SCHEDULED, GiftCard::STATUS_PENDING_PAYMENT])
            ->get();

        foreach ($purchased as $card) {
            if ((float) $card->balance >= (float) $card->initial_balance) {
                $prev = (float) $card->balance;
                $card->balance = 0;
                $card->status = GiftCard::STATUS_VOIDED;
                $card->save();

                GiftCardTransaction::create([
                    'gift_card_id' => $card->gift_card_id,
                    'order_id' => $order->order_id,
                    'type' => GiftCardTransaction::TYPE_VOID,
                    'amount' => -$prev,
                    'balance_after' => 0,
                    'reference' => 'Order #' . $order->order_id,
                    'note' => sprintf('Auto-voided after Order #%d cancellation', $order->order_id),
                    'created_at' => now(),
                ]);
            }
        }
    }

    public static function dispatchDueScheduledCards(): int
    {
        $due = GiftCard::query()
            ->where('status', GiftCard::STATUS_SCHEDULED)
            ->where(function ($q): void {
                $q->whereNull('scheduled_send_at')
                    ->orWhere('scheduled_send_at', '<=', now());
            })
            ->limit(50)
            ->get();

        $sentCount = 0;
        foreach ($due as $card) {
            $card->status = GiftCard::STATUS_ACTIVE;
            $card->save();

            if (in_array($card->delivery_mode, [GiftCard::DELIVERY_EMAIL, GiftCard::DELIVERY_BOTH], true)
                && !empty($card->recipient_email)
                && $card->sent_at === null
            ) {
                if (GiftCardMailService::sendRecipientGiftCard($card)) {
                    $sentCount++;
                }
            }
        }

        return $sentCount;
    }

    public static function expireOverdueCards(): int
    {
        $overdue = GiftCard::query()
            ->where('status', GiftCard::STATUS_ACTIVE)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->limit(100)
            ->get();

        $count = 0;
        foreach ($overdue as $card) {
            $card->status = GiftCard::STATUS_EXPIRED;
            $card->save();
            $count++;
        }

        return $count;
    }
}
