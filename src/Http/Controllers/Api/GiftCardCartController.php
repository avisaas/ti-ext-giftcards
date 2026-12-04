<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Http\Controllers\Api;

use Igniter\Cart\Facades\Cart;
use Igniter\Flame\Exception\ApplicationException;
use Igniter\User\Facades\Auth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\RateLimiter;
use RossiniPaolo\GiftCards\Classes\GiftCardCartHelper;
use RossiniPaolo\GiftCards\Classes\GiftCardRedemptionService;
use RossiniPaolo\GiftCards\Models\GiftCard;
use RossiniPaolo\GiftCards\Models\Settings;
use Throwable;

class GiftCardCartController extends Controller
{
    public function state(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'state' => GiftCardCartHelper::getCartWidgetState(),
        ]);
    }

    public function apply(Request $request): JsonResponse
    {
        $code = trim((string) $request->input('code', ''));
        $pin = $request->input('pin');

        if ($code === '') {
            return response()->json([
                'ok' => false,
                'message' => lang('rossinipaolo.giftcards::default.alerts.enter_code'),
            ], 422);
        }

        try {
            $result = GiftCardCartHelper::applyCodeToCart($code, is_string($pin) ? $pin : null);

            return response()->json([
                'ok' => true,
                'message' => $result['message'],
                'state' => $result['summary'],
            ]);
        } catch (ApplicationException $ex) {
            return response()->json([
                'ok' => false,
                'message' => $ex->getMessage(),
            ], 422);
        }
    }

    public function remove(Request $request): JsonResponse
    {
        $code = trim((string) $request->input('code', ''));

        $result = GiftCardCartHelper::removeCodeFromCart($code);

        return response()->json([
            'ok' => true,
            'message' => $result['message'],
            'state' => $result['summary'],
        ]);
    }

    public function toggleWallet(Request $request): JsonResponse
    {
        $use = filter_var($request->input('use', true), FILTER_VALIDATE_BOOLEAN);

        try {
            $result = GiftCardCartHelper::toggleWalletOnCart($use);

            return response()->json([
                'ok' => true,
                'message' => $result['message'],
                'state' => $result['summary'],
            ]);
        } catch (ApplicationException $ex) {
            return response()->json([
                'ok' => false,
                'message' => $ex->getMessage(),
            ], 422);
        }
    }

    public function checkBalance(Request $request): JsonResponse
    {
        $rateKey = 'rpgc-balance:' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 20)) {
            return response()->json([
                'ok' => false,
                'message' => lang('rossinipaolo.giftcards::default.alerts.rate_limited'),
            ], 429);
        }
        RateLimiter::hit($rateKey, 60);

        $code = trim((string) $request->input('code', ''));
        $pin = $request->input('pin');

        $card = GiftCard::findByCode($code);
        if (!$card) {
            return response()->json([
                'ok' => false,
                'message' => lang('rossinipaolo.giftcards::default.alerts.code_not_found'),
            ], 404);
        }

        if (Settings::requirePin() && !$card->verifyPin(is_string($pin) ? $pin : null)) {
            return response()->json([
                'ok' => false,
                'message' => lang('rossinipaolo.giftcards::default.alerts.invalid_pin'),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'card' => [
                'code' => $card->maskedCode(),
                'status' => $card->status,
                'status_label' => $card->status_label,
                'initial_balance' => (float) $card->initial_balance,
                'initial_formatted' => currency_format((float) $card->initial_balance),
                'balance' => $card->availableBalance(),
                'balance_formatted' => currency_format($card->availableBalance()),
                'expires_at' => $card->expires_at ? $card->expires_at->format('Y-m-d') : lang('rossinipaolo.giftcards::default.text_never'),
                'is_redeemable' => $card->isRedeemable(),
            ],
        ]);
    }

    public function addToCart(Request $request): JsonResponse
    {
        try {
            $result = GiftCardCartHelper::addConfiguredGiftCardToCart($request->all());

            return response()->json([
                'ok' => true,
                'message' => lang('rossinipaolo.giftcards::default.studio.added_to_cart'),
                'cart_count' => Cart::count(),
                'cart_total' => currency_format((float) Cart::total()),
                'checkout_url' => page_url('checkout.checkout'),
                'cart_url' => page_url('cart'),
                'row_id' => $result['cartItem']->rowId,
            ]);
        } catch (ApplicationException $ex) {
            return response()->json([
                'ok' => false,
                'message' => $ex->getMessage(),
            ], 422);
        } catch (Throwable $ex) {
            return response()->json([
                'ok' => false,
                'message' => $ex->getMessage(),
            ], 500);
        }
    }

    public function uploadImage(Request $request): JsonResponse
    {
        if (!Settings::allowCustomUpload()) {
            return response()->json([
                'ok' => false,
                'message' => lang('rossinipaolo.giftcards::default.alerts.uploads_disabled'),
            ], 403);
        }

        if (!$request->hasFile('image')) {
            return response()->json([
                'ok' => false,
                'message' => lang('rossinipaolo.giftcards::default.alerts.invalid_image'),
            ], 422);
        }

        $file = $request->file('image');
        $maxKb = (int) config('giftcards.upload_max_kb', 4096);
        $allowed = (array) config('giftcards.allowed_mime_types', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

        if (!$file->isValid() || ($file->getSize() / 1024) > $maxKb) {
            return response()->json([
                'ok' => false,
                'message' => lang('rossinipaolo.giftcards::default.alerts.invalid_image'),
            ], 422);
        }

        $mime = (string) $file->getMimeType();
        $imgInfo = @getimagesize($file->getRealPath());
        if (!in_array($mime, $allowed, true) || $imgInfo === false) {
            return response()->json([
                'ok' => false,
                'message' => lang('rossinipaolo.giftcards::default.alerts.invalid_image'),
            ], 422);
        }

        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'png',
        };

        $filename = 'gc_' . bin2hex(random_bytes(12)) . '.' . $ext;
        $relDir = 'giftcards/uploads';
        $absDir = storage_path('app/public/' . $relDir);
        if (!is_dir($absDir)) {
            @mkdir($absDir, 0775, true);
        }

        $file->move($absDir, $filename);
        $relPath = $relDir . '/' . $filename;

        return response()->json([
            'ok' => true,
            'path' => $relPath,
            'url' => url(Settings::storefrontSlug() . '/media/' . $filename),
        ]);
    }

    public function claimToAccount(Request $request): JsonResponse
    {
        $customer = Auth::customer();
        if (!$customer) {
            return response()->json([
                'ok' => false,
                'message' => lang('rossinipaolo.giftcards::default.alerts.login_required_wallet'),
                'login_url' => page_url('account.login'),
            ], 401);
        }

        $code = trim((string) $request->input('code', ''));
        $pin = $request->input('pin');

        try {
            $result = GiftCardRedemptionService::claimCardToWallet($code, $customer, is_string($pin) ? $pin : null);

            return response()->json([
                'ok' => true,
                'message' => sprintf(
                    lang('rossinipaolo.giftcards::default.alerts.claimed_success'),
                    currency_format((float) $result['credited']),
                    currency_format((float) $result['wallet']->balance),
                ),
                'wallet_balance' => (float) $result['wallet']->balance,
                'wallet_balance_formatted' => currency_format((float) $result['wallet']->balance),
            ]);
        } catch (ApplicationException $ex) {
            return response()->json([
                'ok' => false,
                'message' => $ex->getMessage(),
            ], 422);
        }
    }
}
