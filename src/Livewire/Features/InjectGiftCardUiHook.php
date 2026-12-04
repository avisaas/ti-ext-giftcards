<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Livewire\Features;

use Igniter\Cart\Facades\Cart;
use Livewire\ComponentHook;
use RossiniPaolo\GiftCards\Classes\GiftCardCartHelper;
use RossiniPaolo\GiftCards\Models\GiftCard;
use RossiniPaolo\GiftCards\Models\Settings;

/**
 * Automatically injects Gift Card code & Wallet Balance UI into native TastyIgniter
 * CartBox and OrderPreview Livewire components without touching vendor theme files.
 */
final class InjectGiftCardUiHook extends ComponentHook
{
    public function render($view, $data): callable
    {
        $componentName = method_exists($this->component, 'getName') ? (string) $this->component->getName() : '';

        return function (string $html, callable $replaceHtml) use ($componentName): string {
            if (!Settings::isEnabled()) {
                return $html;
            }

            if ($componentName === 'igniter-orange::cart-box' && Settings::showInCartBox()) {
                $html = $this->injectIntoCartBox($html);
                $replaceHtml($html);
            } elseif ($componentName === 'igniter-orange::order-preview') {
                $html = $this->injectIntoOrderPreview($html);
                $replaceHtml($html);
            }

            return $html;
        };
    }

    private function injectIntoCartBox(string $html): string
    {
        if (Cart::content()->isEmpty() || str_contains($html, 'data-rpgc-cartbox="1"')) {
            return $html;
        }

        $state = GiftCardCartHelper::getCartWidgetState();
        $snippet = view('rossinipaolo.giftcards::_partials.cart_giftcard_box', [
            'state' => $state,
        ])->render();

        if (str_contains($html, '<div id="cart-totals"')) {
            return str_replace('<div id="cart-totals"', $snippet . "\n" . '<div id="cart-totals"', $html);
        }

        if (str_contains($html, '<div id="cart-buttons"')) {
            return str_replace('<div id="cart-buttons"', $snippet . "\n" . '<div id="cart-buttons"', $html);
        }

        return $html;
    }

    private function injectIntoOrderPreview(string $html): string
    {
        if (str_contains($html, 'data-rpgc-order-preview="1"')) {
            return $html;
        }

        $order = null;
        if (property_exists($this->component, 'orderId') && $this->component->orderId) {
            $order = \Igniter\Cart\Models\Order::find($this->component->orderId);
        } elseif (method_exists($this->component, 'getOrder')) {
            try {
                $order = $this->component->getOrder();
            } catch (\Throwable) {
                $order = null;
            }
        } elseif (isset(request()->route()?->parameters()['hash'])) {
            $order = \Igniter\Cart\Models\Order::where('hash', request()->route('hash'))->first();
        }

        if (!$order) {
            return $html;
        }

        $issuedCards = GiftCard::query()->where('order_id', $order->order_id)->get();
        if ($issuedCards->isEmpty()) {
            return $html;
        }

        $snippet = view('rossinipaolo.giftcards::_partials.order_preview_giftcards', [
            'order' => $order,
            'issuedCards' => $issuedCards,
        ])->render();

        $lastDiv = strripos($html, '</div>');
        if ($lastDiv !== false) {
            return substr($html, 0, $lastDiv) . $snippet . substr($html, $lastDiv);
        }

        return $html . $snippet;
    }
}
