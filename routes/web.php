<?php

declare(strict_types=1);

use Igniter\Cart\Http\Middleware\CartMiddleware;
use Igniter\Flame\Support\Facades\Igniter;
use Igniter\Local\Http\Middleware\CheckLocation;
use Illuminate\Support\Facades\Route;
use RossiniPaolo\GiftCards\Http\Controllers\Api\GiftCardCartController;
use RossiniPaolo\GiftCards\Http\Controllers\AssetController;
use RossiniPaolo\GiftCards\Http\Controllers\StorefrontController;
use RossiniPaolo\GiftCards\Models\Settings;

$slug = Settings::storefrontSlug();

Route::middleware(config('igniter-routes.middleware', ['web', 'igniter']))
    ->domain(config('igniter-routes.domain'))
    ->prefix(Igniter::uri())
    ->group(function ($router) use ($slug): void {
        $router->get('rossinipaolo/giftcards/assets/{file}', [AssetController::class, 'show'])
            ->where('file', '[A-Za-z0-9._-]+')
            ->name('rossinipaolo.giftcards.assets');

        // Storefront media, print, downloadable PNG, and 1-click claim
        $router->get($slug . '/print/{token}', [StorefrontController::class, 'printCard'])
            ->name('rossinipaolo.giftcards.print');
        $router->get($slug . '/card-image/{token}', [StorefrontController::class, 'cardImage'])
            ->name('rossinipaolo.giftcards.image');
        $router->get($slug . '/media/{filename}', [StorefrontController::class, 'media'])
            ->name('rossinipaolo.giftcards.media');
        $router->get($slug . '/claim/{token}', [StorefrontController::class, 'claimRedirect'])
            ->name('rossinipaolo.giftcards.claim');

        // Interactive Cart / Studio / Balance AJAX Endpoints (need Location & Cart session!)
        $router->prefix('rossinipaolo/giftcards')
            ->middleware([CheckLocation::class, CartMiddleware::class])
            ->group(function ($api): void {
                $api->get('cart/state', [GiftCardCartController::class, 'state'])->name('rossinipaolo.giftcards.cart.state');
                $api->post('cart/apply', [GiftCardCartController::class, 'apply'])->name('rossinipaolo.giftcards.cart.apply');
                $api->post('cart/remove', [GiftCardCartController::class, 'remove'])->name('rossinipaolo.giftcards.cart.remove');
                $api->post('cart/wallet', [GiftCardCartController::class, 'toggleWallet'])->name('rossinipaolo.giftcards.cart.wallet');
                $api->post('cart/check-balance', [GiftCardCartController::class, 'checkBalance'])->name('rossinipaolo.giftcards.cart.balance');
                $api->post('studio/add-to-cart', [GiftCardCartController::class, 'addToCart'])->name('rossinipaolo.giftcards.studio.add');
                $api->post('studio/upload', [GiftCardCartController::class, 'uploadImage'])->name('rossinipaolo.giftcards.studio.upload');
                $api->post('account/claim', [GiftCardCartController::class, 'claimToAccount'])->name('rossinipaolo.giftcards.account.claim');
            });
    });
