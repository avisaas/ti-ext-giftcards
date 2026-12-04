<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Classes;

use Igniter\Cart\Cart;
use Igniter\Cart\CartItem;
use Igniter\Cart\Classes\CartManager;
use Igniter\Cart\Facades\Cart as CartFacade;
use Igniter\Cart\Models\Menu;
use Igniter\Flame\Exception\ApplicationException;
use Igniter\Local\Facades\Location;
use Igniter\Local\Models\Location as LocationModel;
use Igniter\User\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use RossiniPaolo\GiftCards\CartConditions\GiftCard as GiftCardCondition;
use RossiniPaolo\GiftCards\Models\GiftCard;
use RossiniPaolo\GiftCards\Models\GiftCardCartDraft;
use RossiniPaolo\GiftCards\Models\GiftCardTemplate;
use RossiniPaolo\GiftCards\Models\GiftCardWallet;
use RossiniPaolo\GiftCards\Models\Settings;

class GiftCardCartHelper
{
    public static function ensureLocationAndCartInstance(): void
    {
        if (!Location::current()) {
            $default = LocationModel::getDefault();
            if ($default) {
                Location::setCurrent($default);
            }
        }

        if ($locationId = Location::getId()) {
            CartFacade::instance('location-' . $locationId);
        }
    }

    public static function cartContainsGiftCardPurchase(): bool
    {
        $menuId = Settings::systemMenuId() ?: GiftCardSystemMenuService::getMenuId();
        if (!$menuId) {
            return false;
        }

        foreach (CartFacade::content() as $item) {
            if ((int) $item->id === (int) $menuId) {
                return true;
            }
        }

        return false;
    }

    public static function cartHasOnlyGiftCards(): bool
    {
        $content = CartFacade::content();
        if ($content->isEmpty()) {
            return false;
        }

        $menuId = Settings::systemMenuId() ?: GiftCardSystemMenuService::getMenuId();
        if (!$menuId) {
            return false;
        }

        foreach ($content as $item) {
            if ((int) $item->id !== (int) $menuId) {
                return false;
            }
        }

        return true;
    }

    public static function findDraftForCartItem(CartItem $item): ?GiftCardCartDraft
    {
        if ($token = GiftCardCartDraft::extractTokenFromComment($item->comment)) {
            if ($draft = GiftCardCartDraft::query()->where('token', $token)->first()) {
                return $draft;
            }
        }

        return GiftCardCartDraft::query()
            ->where('cart_row_id', $item->rowId)
            ->orderByDesc('draft_id')
            ->first();
    }

    public static function protectCartItemOnUpdated(Cart $cart, CartItem $cartItem): void
    {
        if (!GiftCardSystemMenuService::isSystemMenuId($cartItem->id)) {
            return;
        }

        $draft = self::findDraftForCartItem($cartItem);
        if (!$draft) {
            return;
        }

        $needsRepair = abs((float) $cartItem->price - (float) $draft->unit_amount) > 0.0001;
        if ($needsRepair) {
            $cartItem->price = (float) $draft->unit_amount;
            $cartItem->name = self::buildCartItemTitle($draft);
            $cartItem->comment = self::buildCartItemComment($draft);

            $content = $cart->content();
            $content->put($cartItem->rowId, $cartItem);
            Session::put(sprintf('cart.%s.%s', $cart->currentInstance(), 'content'), $content);
        }

        if ((int) $cartItem->qty > 0 && (int) $draft->quantity !== (int) $cartItem->qty) {
            $draft->quantity = (int) $cartItem->qty;
            $draft->save();
        }
    }

    public static function addConfiguredGiftCardToCart(array $input): array
    {
        if (!Settings::isEnabled()) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.disabled'));
        }

        self::ensureLocationAndCartInstance();

        $systemMenu = GiftCardSystemMenuService::getOrCreateMenu();
        if (!$systemMenu instanceof Menu) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.system_menu_unavailable'));
        }

        $min = Settings::minAmount();
        $max = Settings::maxAmount();
        $amount = round((float) ($input['amount'] ?? 0), 2);
        if ($amount < $min || $amount > $max) {
            throw new ApplicationException(sprintf(
                lang('rossinipaolo.giftcards::default.alerts.invalid_amount'),
                currency_format($min),
                currency_format($max),
            ));
        }

        if (!Settings::allowCustomAmount() && !in_array($amount, Settings::presetAmounts(), true)) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.invalid_preset_amount'));
        }

        $quantity = max(1, min(20, (int) ($input['quantity'] ?? 1)));
        $deliveryMode = in_array($input['delivery_mode'] ?? 'email', [GiftCard::DELIVERY_EMAIL, GiftCard::DELIVERY_PRINT, GiftCard::DELIVERY_BOTH], true)
            ? (string) $input['delivery_mode']
            : GiftCard::DELIVERY_EMAIL;

        $recipientName = trim((string) ($input['recipient_name'] ?? ''));
        $recipientEmail = trim((string) ($input['recipient_email'] ?? ''));
        $senderName = trim((string) ($input['sender_name'] ?? ''));
        $message = trim((string) ($input['personal_message'] ?? ''));
        $locale = trim((string) ($input['locale'] ?? App::getLocale() ?: 'en'));
        if (!array_key_exists($locale, (array) config('giftcards.supported_locales', []))) {
            $locale = 'en';
        }

        if (in_array($deliveryMode, [GiftCard::DELIVERY_EMAIL, GiftCard::DELIVERY_BOTH], true)) {
            if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.recipient_email_required'));
            }
        }

        $scheduledAt = null;
        if (!empty($input['scheduled_send_at'])) {
            try {
                $parsed = Carbon::parse((string) $input['scheduled_send_at']);
                if ($parsed->isFuture()) {
                    $scheduledAt = $parsed;
                }
            } catch (\Throwable) {
                throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.invalid_schedule_date'));
            }
        }

        $template = null;
        if (!empty($input['template_id'])) {
            $template = GiftCardTemplate::query()->where('status', true)->find((int) $input['template_id']);
        }
        $template ??= GiftCardTemplate::query()->where('status', true)->orderBy('priority')->first();

        $customImagePath = isset($input['custom_image_path']) && is_string($input['custom_image_path']) && $input['custom_image_path'] !== ''
            ? ltrim($input['custom_image_path'], '/')
            : null;

        $designPayload = self::sanitizeDesignPayload($input, $template, $customImagePath, $locale);

        $wasEmpty = CartFacade::content()->isEmpty();
        $location = Location::current();
        if ($wasEmpty && Settings::skipDeliveryForGiftCardOnly() && $location && $location->hasCollection()) {
            Location::updateOrderType(LocationModel::COLLECTION);
        }

        $customer = Auth::customer();
        $token = GiftCardCodeGenerator::generateDraftToken();

        $draft = GiftCardCartDraft::create([
            'token' => $token,
            'cart_instance' => CartFacade::currentInstance(),
            'session_id' => Session::getId(),
            'customer_id' => $customer?->getKey(),
            'template_id' => $template?->template_id,
            'unit_amount' => $amount,
            'quantity' => $quantity,
            'delivery_mode' => $deliveryMode,
            'locale' => $locale,
            'recipient_name' => $recipientName !== '' ? mb_substr($recipientName, 0, 120) : null,
            'recipient_email' => $recipientEmail !== '' ? mb_substr($recipientEmail, 0, 160) : null,
            'sender_name' => $senderName !== '' ? mb_substr($senderName, 0, 120) : null,
            'personal_message' => $message !== '' ? mb_substr($message, 0, 600) : null,
            'scheduled_send_at' => $scheduledAt,
            'custom_image_path' => $customImagePath,
            'design_payload' => $designPayload,
            'status' => GiftCardCartDraft::STATUS_IN_CART,
        ]);

        $itemTitle = self::buildCartItemTitle($draft);
        $comment = self::buildCartItemComment($draft);

        $cartItem = CartFacade::add([
            'id' => $systemMenu->getKey(),
            'name' => $itemTitle,
            'price' => $amount,
            'qty' => $quantity,
            'options' => [],
            'comment' => $comment,
        ]);

        CartFacade::associate($cartItem->rowId, Menu::class);

        $draft->cart_row_id = $cartItem->rowId;
        $draft->save();

        // Enforce policy if gift cards cannot be used to purchase gift cards
        if (!Settings::allowGiftCardToBuyGiftCard()) {
            $condition = CartFacade::getCondition('giftcard');
            if ($condition instanceof GiftCardCondition && ($condition->appliedCodes() !== [] || $condition->getMetaData('use_wallet'))) {
                $condition->clearMetaData();
            }
        }

        return [
            'draft' => $draft,
            'cartItem' => $cartItem,
        ];
    }

    public static function applyCodeToCart(string $code, ?string $pin = null): array
    {
        if (!Settings::isEnabled()) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.disabled'));
        }

        self::ensureLocationAndCartInstance();

        if (!Settings::allowGiftCardToBuyGiftCard() && self::cartContainsGiftCardPurchase()) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.cannot_pay_giftcard_with_giftcard'));
        }

        $card = GiftCard::findByCode($code);
        if (!$card) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.code_not_found'));
        }

        if ($card->status === GiftCard::STATUS_CLAIMED_TO_WALLET) {
            if ($card->claimed_by_customer_id && Auth::customer()?->getKey() === $card->claimed_by_customer_id) {
                return self::toggleWalletOnCart(true);
            }
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.code_already_claimed'));
        }

        $locationId = Location::getId();
        if (!$card->isRedeemable($locationId ? (int) $locationId : null)) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.code_not_redeemable'));
        }

        if (Settings::requirePin() && !$card->verifyPin($pin)) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.invalid_pin'));
        }

        if ($card->availableBalance() <= 0) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.code_zero_balance'));
        }

        $cartManager = resolve(CartManager::class);
        $condition = $cartManager->getCart()->getCondition('giftcard');
        if (!$condition instanceof GiftCardCondition) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.condition_disabled'));
        }

        $codes = $condition->appliedCodes();
        if (!in_array($card->code, $codes, true)) {
            $codes[] = $card->code;
        }

        $meta = $condition->getMetaData();
        $meta['codes'] = $codes;
        $cartManager->applyCondition('giftcard', $meta);

        // Trigger totals calculation
        $total = CartFacade::total();

        return [
            'message' => sprintf(lang('rossinipaolo.giftcards::default.alerts.code_applied'), $card->code, currency_format($card->availableBalance())),
            'summary' => self::getCartWidgetState(),
            'cart_total' => $total,
        ];
    }

    public static function removeCodeFromCart(string $code): array
    {
        self::ensureLocationAndCartInstance();

        $cartManager = resolve(CartManager::class);
        $condition = $cartManager->getCart()->getCondition('giftcard');
        if ($condition instanceof GiftCardCondition) {
            $norm = GiftCard::normalizeCode($code);
            $remaining = array_values(array_filter(
                $condition->appliedCodes(),
                static fn(string $c): bool => GiftCard::normalizeCode($c) !== $norm,
            ));

            $meta = $condition->getMetaData();
            $meta['codes'] = $remaining;

            if ($remaining === [] && empty($meta['use_wallet'])) {
                $cartManager->removeCondition('giftcard');
            } else {
                $cartManager->applyCondition('giftcard', $meta);
            }
        }

        CartFacade::total();

        return [
            'message' => lang('rossinipaolo.giftcards::default.alerts.code_removed'),
            'summary' => self::getCartWidgetState(),
        ];
    }

    public static function toggleWalletOnCart(bool $useWallet): array
    {
        if (!Settings::isEnabled()) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.disabled'));
        }

        self::ensureLocationAndCartInstance();

        $customer = Auth::customer();
        if (!$customer) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.login_required_wallet'));
        }

        if ($useWallet && !Settings::allowGiftCardToBuyGiftCard() && self::cartContainsGiftCardPurchase()) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.cannot_pay_giftcard_with_giftcard'));
        }

        $wallet = GiftCardWallet::forCustomer((int) $customer->getKey());
        if ($useWallet && $wallet->availableBalance() <= 0) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.wallet_empty'));
        }

        $cartManager = resolve(CartManager::class);
        $condition = $cartManager->getCart()->getCondition('giftcard');
        if (!$condition instanceof GiftCardCondition) {
            throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.condition_disabled'));
        }

        $meta = $condition->getMetaData();
        $meta['use_wallet'] = $useWallet;

        if (!$useWallet && empty($meta['codes'])) {
            $cartManager->removeCondition('giftcard');
        } else {
            $cartManager->applyCondition('giftcard', $meta);
        }

        CartFacade::total();

        return [
            'message' => $useWallet
                ? lang('rossinipaolo.giftcards::default.alerts.wallet_applied')
                : lang('rossinipaolo.giftcards::default.alerts.wallet_removed'),
            'summary' => self::getCartWidgetState(),
        ];
    }

    public static function getCartWidgetState(): array
    {
        self::ensureLocationAndCartInstance();

        // Force load conditions and calculate current totals
        $cartManager = resolve(CartManager::class);
        $cart = $cartManager->getCart();
        $cartTotal = (float) $cart->total();

        $condition = $cart->getCondition('giftcard');
        $appliedCodes = [];
        $useWallet = false;
        $appliedAmount = 0.0;
        $breakdown = [];

        if ($condition instanceof GiftCardCondition) {
            $appliedCodes = $condition->appliedCodes();
            $useWallet = (bool) $condition->getMetaData('use_wallet', false);
            if ($condition->isApplied()) {
                $appliedAmount = abs((float) $condition->getValue());
                $breakdown = $condition->getBreakdown();
            }
        }

        $customer = Auth::customer();
        $walletBalance = 0.0;
        if ($customer) {
            $wallet = GiftCardWallet::query()->where('customer_id', $customer->getKey())->first();
            $walletBalance = $wallet ? $wallet->availableBalance() : 0.0;
        }

        $appliedCardsDetails = [];
        foreach ($appliedCodes as $c) {
            $card = GiftCard::findByCode($c);
            if ($card) {
                $usedHere = 0.0;
                foreach ($breakdown as $b) {
                    if (($b['gift_card_id'] ?? null) === $card->gift_card_id) {
                        $usedHere = (float) ($b['amount'] ?? 0);
                    }
                }
                $appliedCardsDetails[] = [
                    'code' => $card->code,
                    'masked_code' => $card->maskedCode(),
                    'available_balance' => $card->availableBalance(),
                    'available_formatted' => currency_format($card->availableBalance()),
                    'applied_amount' => $usedHere,
                    'applied_formatted' => currency_format($usedHere),
                ];
            }
        }

        return [
            'enabled' => Settings::isEnabled(),
            'require_pin' => Settings::requirePin(),
            'blocked_by_giftcard_purchase' => !Settings::allowGiftCardToBuyGiftCard() && self::cartContainsGiftCardPurchase(),
            'is_logged_in' => (bool) $customer,
            'wallet_balance' => $walletBalance,
            'wallet_balance_formatted' => currency_format($walletBalance),
            'use_wallet' => $useWallet,
            'applied_codes' => $appliedCardsDetails,
            'applied_total' => $appliedAmount,
            'applied_total_formatted' => currency_format($appliedAmount),
            'cart_total' => $cartTotal,
            'cart_total_formatted' => currency_format($cartTotal),
            'fully_covered' => $cartTotal <= 0 && $appliedAmount > 0,
            'storefront_url' => url(Settings::storefrontSlug()),
            'account_url' => url('account/gift-cards'),
        ];
    }

    private static function buildCartItemTitle(GiftCardCartDraft $draft): string
    {
        $title = (string) ($draft->design_payload['template_name'] ?? 'Gift Card');

        return sprintf('%s · %s', lang('rossinipaolo.giftcards::default.text_gift_card'), $title);
    }

    private static function buildCartItemComment(GiftCardCartDraft $draft): string
    {
        $parts = [];
        if ($draft->recipient_name) {
            $parts[] = lang('rossinipaolo.giftcards::default.studio.to_short') . ': ' . $draft->recipient_name;
        }
        if ($draft->recipient_email) {
            $parts[] = $draft->recipient_email;
        }
        if ($draft->scheduled_send_at) {
            $parts[] = lang('rossinipaolo.giftcards::default.studio.send_on') . ': ' . $draft->scheduled_send_at->format('Y-m-d');
        }
        $parts[] = '#' . $draft->token;

        return implode(' · ', $parts);
    }

    private static function sanitizeDesignPayload(
        array $input,
        ?GiftCardTemplate $template,
        ?string $customImagePath,
        string $locale,
    ): array {
        $base = $template ? $template->toFrontendPayload($locale) : [];

        $sanitizeColor = static function (mixed $val, string $fallback): string {
            $str = trim((string) $val);

            return preg_match('/^#[0-9a-fA-F]{3,8}$/', $str) ? $str : $fallback;
        };

        $allowCustom = !$template || $template->allow_custom_design || !empty($input['allow_custom_override']);

        $headline = trim((string) ($input['custom_headline'] ?? ($input['headline'] ?? '')));
        $badge = trim((string) ($input['custom_badge'] ?? ($input['badge_text'] ?? '')));
        $pattern = (string) ($input['pattern'] ?? ($base['pattern'] ?? 'gold_foil'));
        if (!array_key_exists($pattern, GiftCardTemplate::patternOptions())) {
            $pattern = (string) ($base['pattern'] ?? 'gold_foil');
        }
        $fontStyle = (string) ($input['font_style'] ?? ($base['font_style'] ?? 'serif'));
        if (!array_key_exists($fontStyle, GiftCardTemplate::fontStyleOptions())) {
            $fontStyle = (string) ($base['font_style'] ?? 'serif');
        }

        $bgPrimary = $allowCustom
            ? $sanitizeColor($input['bg_primary'] ?? '', (string) ($base['bg_primary'] ?? '#181412'))
            : (string) ($base['bg_primary'] ?? '#181412');
        $bgSecondary = $allowCustom
            ? $sanitizeColor($input['bg_secondary'] ?? '', (string) ($base['bg_secondary'] ?? '#3B2C1A'))
            : (string) ($base['bg_secondary'] ?? '#3B2C1A');
        $accentColor = $allowCustom
            ? $sanitizeColor($input['accent_color'] ?? '', (string) ($base['accent_color'] ?? '#EAB308'))
            : (string) ($base['accent_color'] ?? '#EAB308');
        $textColor = $allowCustom
            ? $sanitizeColor($input['text_color'] ?? '', (string) ($base['text_color'] ?? '#FFFFFF'))
            : (string) ($base['text_color'] ?? '#FFFFFF');

        return [
            'template_id' => $template?->template_id,
            'template_code' => $template?->code ?? 'custom-studio',
            'template_name' => $template ? $template->localized('name', $locale) : 'Custom Gift Card',
            'headline' => $headline !== '' ? mb_substr($headline, 0, 100) : ($base['headline'] ?? 'Gift Card'),
            'badge_text' => $badge !== '' ? mb_substr($badge, 0, 40) : ($base['badge_text'] ?? 'GIFT CARD'),
            'bg_primary' => $bgPrimary,
            'bg_secondary' => $bgSecondary,
            'accent_color' => $accentColor,
            'text_color' => $textColor,
            'pattern' => $pattern,
            'font_style' => $fontStyle,
            'artwork_svg' => (string) ($base['artwork_svg'] ?? 'gift'),
            'cover_image_url' => $customImagePath
                ? url(Settings::storefrontSlug() . '/media/' . basename($customImagePath))
                : ($base['cover_image_url'] ?? null),
            'custom_image_path' => $customImagePath,
        ];
    }
}
