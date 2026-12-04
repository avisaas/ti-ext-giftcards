<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Classes;

use Facades\Igniter\System\Helpers\MailHelper;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use RossiniPaolo\GiftCards\Models\GiftCard;
use Symfony\Component\Mime\Address;
use Throwable;

class GiftCardMailService
{
    public static function sendRecipientGiftCard(GiftCard $card): bool
    {
        if (empty($card->recipient_email) || !filter_var($card->recipient_email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        return self::withLocale($card->locale ?: 'en', function () use ($card): bool {
            try {
                $vars = self::buildMailVars($card);
                $toEmail = $card->recipient_email;
                $toName = $card->recipient_name ?: $card->recipient_email;

                MailHelper::sendTemplate('rossinipaolo.giftcards::mail.recipient', $vars, function ($message) use ($toEmail, $toName): void {
                    $message->to(new Address($toEmail, (string) $toName));
                });

                $card->sent_at = now();
                $card->save();

                return true;
            } catch (Throwable $ex) {
                Log::warning('GiftCardMailService::sendRecipientGiftCard failed: ' . $ex->getMessage(), [
                    'gift_card_id' => $card->gift_card_id,
                ]);

                return false;
            }
        });
    }

    public static function sendBuyerConfirmation(GiftCard $card, string $buyerEmail, ?string $buyerName = null): bool
    {
        if ($buyerEmail === '' || !filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        return self::withLocale($card->locale ?: 'en', function () use ($card, $buyerEmail, $buyerName): bool {
            try {
                $vars = self::buildMailVars($card);
                MailHelper::sendTemplate('rossinipaolo.giftcards::mail.buyer', $vars, function ($message) use ($buyerEmail, $buyerName): void {
                    $message->to(new Address($buyerEmail, (string) ($buyerName ?: $buyerEmail)));
                });

                return true;
            } catch (Throwable $ex) {
                Log::warning('GiftCardMailService::sendBuyerConfirmation failed: ' . $ex->getMessage(), [
                    'gift_card_id' => $card->gift_card_id,
                ]);

                return false;
            }
        });
    }

    public static function buildMailVars(GiftCard $card): array
    {
        $design = $card->resolvedDesign();

        return [
            'card' => $card,
            'card_code' => $card->code,
            'card_masked_code' => $card->maskedCode(),
            'card_amount' => currency_format((float) $card->initial_balance),
            'card_balance' => currency_format((float) $card->balance),
            'recipient_name' => $card->recipient_name ?: lang('rossinipaolo.giftcards::default.mail.default_recipient'),
            'recipient_email' => $card->recipient_email ?: '',
            'sender_name' => $card->sender_name ?: (string) setting('site_name'),
            'personal_message' => $card->personal_message ?: '',
            'card_headline' => (string) ($design['headline'] ?? 'Gift Card'),
            'card_badge' => (string) ($design['badge_text'] ?? 'GIFT CARD'),
            'bg_primary' => (string) ($design['bg_primary'] ?? '#181412'),
            'bg_secondary' => (string) ($design['bg_secondary'] ?? '#3B2C1A'),
            'accent_color' => (string) ($design['accent_color'] ?? '#EAB308'),
            'text_color' => (string) ($design['text_color'] ?? '#FFFFFF'),
            'view_url' => $card->viewUrl(),
            'print_url' => $card->printUrl(),
            'claim_url' => $card->claimUrl(),
            'image_url' => $card->imageUrl(),
            'expires_at' => $card->expires_at ? $card->expires_at->format('Y-m-d') : lang('rossinipaolo.giftcards::default.text_never'),
            'scheduled_send_at' => $card->scheduled_send_at ? $card->scheduled_send_at->format('Y-m-d H:i') : '',
            'order_number' => $card->order_id ? ('#' . $card->order_id) : '-',
            'site_name' => (string) setting('site_name', 'TastyIgniter'),
            'site_url' => url('/'),
        ];
    }

    private static function withLocale(string $locale, callable $callback): mixed
    {
        $previous = App::getLocale();
        $target = array_key_exists($locale, (array) config('giftcards.supported_locales', [])) ? $locale : $previous;

        try {
            App::setLocale($target);

            return $callback();
        } finally {
            App::setLocale($previous);
        }
    }
}
