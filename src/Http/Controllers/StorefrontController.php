<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Http\Controllers;

use Igniter\User\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\App;
use RossiniPaolo\GiftCards\Classes\GiftCardImageRenderer;
use RossiniPaolo\GiftCards\Classes\GiftCardRedemptionService;
use RossiniPaolo\GiftCards\Classes\QrCodeSvg;
use RossiniPaolo\GiftCards\Models\GiftCard;
use RossiniPaolo\GiftCards\Models\Settings;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StorefrontController extends Controller
{
    public function printCard(string $token): Response
    {
        $card = GiftCard::query()->where('view_token', $token)->firstOrFail();

        $prev = App::getLocale();
        $cardLocale = $card->locale ?: $prev;
        if (array_key_exists($cardLocale, (array) config('giftcards.supported_locales', []))) {
            App::setLocale($cardLocale);
        }

        try {
            $html = view('rossinipaolo.giftcards::storefront.print_card', [
                'card' => $card,
                'design' => $card->resolvedDesign(),
                'qrSvg' => QrCodeSvg::render($card->viewUrl(), 150),
                'folding' => request()->boolean('folding', false),
            ])->render();

            return response($html);
        } finally {
            App::setLocale($prev);
        }
    }

    public function cardImage(string $token): Response
    {
        $token = preg_replace('/\.png$/i', '', $token) ?: $token;
        $card = GiftCard::query()->where('view_token', $token)->firstOrFail();

        $png = GiftCardImageRenderer::renderPng($card);
        if ($png === null) {
            abort(404);
        }

        $disposition = request()->boolean('download') ? 'attachment' : 'inline';
        $filename = 'gift-card-' . strtolower((string) preg_replace('/[^A-Za-z0-9\-]/', '', $card->code)) . '.png';

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function media(string $filename): BinaryFileResponse
    {
        if (!preg_match('/^[a-zA-Z0-9_\-]+\.(jpg|jpeg|png|webp|gif)$/i', $filename)) {
            abort(404);
        }

        $absPath = storage_path('app/public/giftcards/uploads/' . $filename);
        if (!is_file($absPath)) {
            abort(404);
        }

        return response()->file($absPath, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    public function claimRedirect(string $token, Request $request): RedirectResponse
    {
        $card = GiftCard::query()
            ->where('claim_token', $token)
            ->orWhere('view_token', $token)
            ->firstOrFail();

        $customer = Auth::customer();
        if (!$customer) {
            session()->put('url.intended', url()->current());
            flash()->info(lang('rossinipaolo.giftcards::default.alerts.login_to_claim'));

            return redirect()->to(page_url('account.login'));
        }

        try {
            $res = GiftCardRedemptionService::claimCardToWallet($card->code, $customer);
            flash()->success(sprintf(
                lang('rossinipaolo.giftcards::default.alerts.claimed_success'),
                currency_format((float) $res['credited']),
                currency_format((float) $res['wallet']->balance),
            ));
        } catch (\Throwable $ex) {
            flash()->warning($ex->getMessage());
        }

        return redirect()->to(url('account/gift-cards'));
    }
}
