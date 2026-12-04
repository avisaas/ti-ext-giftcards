<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Http\Middleware;

use Closure;
use Igniter\Flame\Support\Facades\Igniter;
use Igniter\User\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use RossiniPaolo\GiftCards\Models\GiftCardWallet;
use RossiniPaolo\GiftCards\Models\Settings;
use Symfony\Component\HttpFoundation\Response;

/**
 * Injects Gift Cards CSS/JS, Account wallet link/banner, and primary navbar entry
 * at the HTTP middleware stage so `main.controller.beforeResponse` listeners in
 * other extensions (such as VisualBuilder) are never short-circuited.
 */
class InjectGiftCardFrontendMiddleware
{
    public function handle(Request $request, Closure $next): mixed
    {
        $response = $next($request);

        if (!$response instanceof Response || Igniter::runningInAdmin()) {
            return $response;
        }

        if ($request->ajax() || $request->expectsJson() || $request->routeIs('rossinipaolo.giftcards.print')) {
            return $response;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($contentType !== '' && !str_contains($contentType, 'text/html')) {
            return $response;
        }

        $output = $response->getContent();
        if (!is_string($output) || $output === '' || !str_contains($output, '</head>')) {
            return $response;
        }

        if (!Igniter::hasDatabase() || !Schema::hasTable('gift_cards') || !Settings::isEnabled()) {
            return $response;
        }

        $url = trim($request->path(), '/');
        $slug = Settings::storefrontSlug();
        $giftCardsUrl = url($slug);
        $accountGiftCardsUrl = url('account/gift-cards');
        $v = (string) config('giftcards.asset_version', '1.0.0');

        $cssUrl = url('rossinipaolo/giftcards/assets/giftcards.css?v=' . $v);
        $jsUrl = url('rossinipaolo/giftcards/assets/giftcards.js?v=' . $v);

        if (!str_contains($output, 'rossinipaolo/giftcards/assets/giftcards.css')) {
            $headSnippet = '<link rel="stylesheet" href="' . e($cssUrl) . '">' . "\n";
            $output = $this->injectBeforeTag($output, '</head>', $headSnippet);
        }

        if (!str_contains($output, 'window.__RPGC_CFG')) {
            $i18n = [
                'apply' => lang('rossinipaolo.giftcards::default.cart.button_apply'),
                'checking' => lang('rossinipaolo.giftcards::default.cart.checking'),
                'error' => lang('rossinipaolo.giftcards::default.alerts.generic_error'),
                'csrf' => csrf_token(),
                'endpoints' => [
                    'apply' => url('rossinipaolo/giftcards/cart/apply'),
                    'remove' => url('rossinipaolo/giftcards/cart/remove'),
                    'wallet' => url('rossinipaolo/giftcards/cart/wallet'),
                    'balance' => url('rossinipaolo/giftcards/cart/check-balance'),
                    'add_to_cart' => url('rossinipaolo/giftcards/studio/add-to-cart'),
                    'upload' => url('rossinipaolo/giftcards/studio/upload'),
                    'claim' => url('rossinipaolo/giftcards/account/claim'),
                ],
            ];

            $bodySnippet = '<script>window.__RPGC_CFG=' . json_encode($i18n, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ';</script>' . "\n"
                . '<script src="' . e($jsUrl) . '" defer></script>' . "\n";
            $output = $this->injectBeforeTag($output, '</body>', $bodySnippet);
        }

        // Add Gift Cards link into Account sidebar nav automatically
        if (Settings::showInAccount() && str_contains($output, '/account/reservations') && !str_contains($output, 'account/gift-cards')) {
            $isActive = $url === 'account/gift-cards';
            $accountLink = '<a href="' . e($accountGiftCardsUrl) . '" class="nav-item nav-link fw-medium ' . ($isActive ? 'active' : 'text-reset') . '">'
                . '<span class="fa fa-gift text-muted me-3"></span>' . e(lang('rossinipaolo.giftcards::default.account.menu_label')) . '</a>';
            $output = preg_replace(
                '/(<a[^>]+href="[^"]*\/account\/reservations[^"]*"[^>]*>.*?<\/a>)/s',
                '$1' . "\n" . $accountLink,
                $output,
                1,
            ) ?: $output;
        }

        // Show Gift Card Wallet Balance summary card on /account dashboard automatically
        if (Settings::showInAccount() && $url === 'account' && ($customer = Auth::customer()) && !str_contains($output, 'data-rpgc-account-banner')) {
            $wallet = GiftCardWallet::query()->where('customer_id', $customer->getKey())->first();
            $balance = $wallet ? (float) $wallet->balance : 0.0;
            $banner = '<div class="card mb-3 border-warning border-opacity-50" data-rpgc-account-banner="1"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">'
                . '<div><div class="small text-muted text-uppercase fw-bold">' . e(lang('rossinipaolo.giftcards::default.account.wallet_balance')) . '</div>'
                . '<div class="fs-4 fw-bold text-dark">' . e(currency_format($balance)) . '</div></div>'
                . '<div class="d-flex gap-2">'
                . '<a href="' . e($accountGiftCardsUrl) . '" class="btn btn-outline-primary btn-sm"><i class="fa fa-gift me-1"></i> ' . e(lang('rossinipaolo.giftcards::default.account.manage_btn')) . '</a>'
                . '<a href="' . e($giftCardsUrl) . '" class="btn btn-primary btn-sm"><i class="fa fa-plus me-1"></i> ' . e(lang('rossinipaolo.giftcards::default.account.buy_btn')) . '</a>'
                . '</div></div></div>';
            $output = preg_replace('/(<div class="card-group mb-3">)/', $banner . "\n$1", $output, 1) ?: $output;
        }

        // Inject Gift Cards link in primary header nav (supports Orange nav & VisualBuilder headers)
        if (!str_contains($output, 'data-rpgc-nav="1"')) {
            $label = e(lang('rossinipaolo.giftcards::default.nav_label'));
            $isGcActive = $url === $slug || str_starts_with($url, $slug . '/');

            if (str_contains($output, 'class="nav navbar-nav"')) {
                $li = '<li class="nav-item"><a id="navbar-giftcards" data-rpgc-nav="1" class="nav-link fw-medium' . ($isGcActive ? ' active fw-bold text-primary' : '') . '" href="' . e($giftCardsUrl) . '">' . $label . '</a></li>';
                $output = preg_replace('/(<ul class="nav navbar-nav">)/', "$1\n" . $li, $output, 1) ?: $output;
            } elseif (str_contains($output, 'class="ti-nav-center"')) {
                $a = '<a href="' . e($giftCardsUrl) . '" data-rpgc-nav="1" class="ti-nav-link' . ($isGcActive ? ' is-active' : '') . '">' . $label . '</a>';
                $output = preg_replace('/(<div class="ti-nav-center"[^>]*>.*?)(<\/div>)/s', '$1    ' . $a . "\n  $2", $output, 1) ?: $output;
            } elseif (str_contains($output, 'class="vb-nav-s-center"')) {
                $a = '<a href="' . e($giftCardsUrl) . '" data-rpgc-nav="1" class="vb-nav-s-link' . ($isGcActive ? ' is-active' : '') . '">' . $label . '</a>';
                $output = preg_replace('/(<div class="vb-nav-s-center"[^>]*>.*?)(<\/div>)/s', '$1' . $a . '$2', $output, 1) ?: $output;
            } elseif (str_contains($output, 'vb-nav-links')) {
                $a = '<a data-rpgc-nav="1" class="vb-nav-link' . ($isGcActive ? ' is-active' : '') . '" href="' . e($giftCardsUrl) . '">' . $label . '</a>';
                $output = preg_replace('/(<nav class="vb-nav-links"[^>]*>)/', "$1\n" . $a, $output, 1) ?: $output;
            }
        }

        $response->setContent($output);

        return $response;
    }

    private function injectBeforeTag(string $html, string $tag, string $snippet): string
    {
        $pos = strripos($html, $tag);
        if ($pos === false) {
            return $html;
        }

        return substr($html, 0, $pos) . $snippet . substr($html, $pos);
    }
}
