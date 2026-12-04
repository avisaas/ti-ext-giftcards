<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards;

use Igniter\Cart\Classes\CartManager;
use Igniter\Cart\Classes\CheckoutForm;
use Igniter\Cart\Facades\Cart;
use Igniter\Cart\Models\Order;
use Igniter\Flame\Exception\ApplicationException;
use Igniter\Flame\Support\Facades\Igniter;
use Igniter\Main\Template\Page as PageTemplate;
use Igniter\System\Classes\BaseExtension;
use Igniter\User\Facades\AdminAuth;
use Igniter\User\Facades\Auth;
use Igniter\User\Http\Controllers\Customers;
use Igniter\User\Models\Customer;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Override;
use RossiniPaolo\GiftCards\Blocks\GiftCardBalanceBlock;
use RossiniPaolo\GiftCards\Blocks\GiftCardStudioBlock;
use RossiniPaolo\GiftCards\CartConditions\GiftCard as GiftCardCondition;
use RossiniPaolo\GiftCards\Classes\GiftCardCartHelper;
use RossiniPaolo\GiftCards\Classes\GiftCardOrderService;
use RossiniPaolo\GiftCards\Classes\GiftCardRedemptionService;
use RossiniPaolo\GiftCards\Classes\GiftCardSystemMenuService;
use RossiniPaolo\GiftCards\Classes\QrCodeSvg;
use RossiniPaolo\GiftCards\Components\GiftCardAccount;
use RossiniPaolo\GiftCards\Components\GiftCardBalance;
use RossiniPaolo\GiftCards\Components\GiftCardStudio;
use RossiniPaolo\GiftCards\Http\Middleware\InjectGiftCardFrontendMiddleware;
use RossiniPaolo\GiftCards\Listeners\AddsCustomerGiftCardsTabFields;
use RossiniPaolo\GiftCards\Listeners\AddsOrderGiftCardsTabFields;
use RossiniPaolo\GiftCards\Listeners\ExtendDashboardStats;
use RossiniPaolo\GiftCards\Livewire\Features\InjectGiftCardUiHook;
use RossiniPaolo\GiftCards\Models\GiftCard;
use RossiniPaolo\GiftCards\Models\GiftCardCartDraft;
use RossiniPaolo\GiftCards\Models\GiftCardRedemption;
use RossiniPaolo\GiftCards\Models\GiftCardTemplate;
use RossiniPaolo\GiftCards\Models\GiftCardTransaction;
use RossiniPaolo\GiftCards\Models\GiftCardWallet;
use RossiniPaolo\GiftCards\Models\Settings;
use Throwable;

class UpstreamExtension extends BaseExtension
{
    #[Override]
    public function register(): void
    {
        parent::register();

        $this->mergeConfigFrom(__DIR__ . '/../config/giftcards.php', 'giftcards');

        if (!$this->app->runningUnitTests()) {
            Livewire::componentHook(InjectGiftCardUiHook::class);
        }
    }

    #[Override]
    public function boot(): void
    {
        Relation::morphMap([
            'gift_cards' => GiftCard::class,
            'gift_card_templates' => GiftCardTemplate::class,
            'gift_card_wallets' => GiftCardWallet::class,
            'gift_card_transactions' => GiftCardTransaction::class,
            'gift_card_redemptions' => GiftCardRedemption::class,
        ]);

        $this->extendModelsAndAdmin();
        $this->bindCartAndCheckoutEvents();
        $this->registerStorefrontPages();
        $this->registerFrontendAssetAndNavHooks();

        resolve(ExtendDashboardStats::class)->registerCards();
    }

    public function registerCartConditions(): array
    {
        return [
            GiftCardCondition::class => [
                'name' => 'giftcard',
                'label' => 'lang:rossinipaolo.giftcards::default.cart.condition_label',
                'description' => 'lang:rossinipaolo.giftcards::default.cart.condition_help',
            ],
        ];
    }

    #[Override]
    public function registerComponents(): array
    {
        return [
            GiftCardStudio::class => [
                'code' => 'rossinipaolo-giftcards::studio',
                'name' => 'rossinipaolo.giftcards::default.components.studio_title',
                'description' => 'rossinipaolo.giftcards::default.components.studio_desc',
            ],
            GiftCardBalance::class => [
                'code' => 'rossinipaolo-giftcards::balance',
                'name' => 'rossinipaolo.giftcards::default.components.balance_title',
                'description' => 'rossinipaolo.giftcards::default.components.balance_desc',
            ],
            GiftCardAccount::class => [
                'code' => 'rossinipaolo-giftcards::account',
                'name' => 'rossinipaolo.giftcards::default.components.account_title',
                'description' => 'rossinipaolo.giftcards::default.components.account_desc',
            ],
        ];
    }

    #[Override]
    public function registerBlocks(): array
    {
        return [
            '*' => [
                GiftCardStudioBlock::class,
                GiftCardBalanceBlock::class,
            ],
        ];
    }

    #[Override]
    public function registerNavigation(): array
    {
        return [
            'marketing' => [
                'child' => [
                    'giftcards' => [
                        'priority' => 25,
                        'class' => 'giftcards',
                        'href' => admin_url('rossinipaolo/giftcards/giftcards'),
                        'title' => lang('rossinipaolo.giftcards::default.admin.side_menu'),
                        'permission' => 'RossiniPaolo.GiftCards.*',
                    ],
                    'giftcard_templates' => [
                        'priority' => 26,
                        'class' => 'giftcard-templates',
                        'href' => admin_url('rossinipaolo/giftcards/templates'),
                        'title' => lang('rossinipaolo.giftcards::default.admin.side_menu_templates'),
                        'permission' => 'RossiniPaolo.GiftCards.*',
                    ],
                ],
            ],
        ];
    }

    #[Override]
    public function registerPermissions(): array
    {
        return [
            'RossiniPaolo.GiftCards.Manage' => [
                'label' => 'rossinipaolo.giftcards::default.admin.permission_manage',
                'group' => 'igniter.cart::default.text_permission_order_group',
            ],
            'RossiniPaolo.GiftCards.Settings' => [
                'label' => 'rossinipaolo.giftcards::default.admin.permission_settings',
                'group' => 'igniter.cart::default.text_permission_order_group',
            ],
        ];
    }

    #[Override]
    public function registerSettings(): array
    {
        return [
            'settings' => [
                'priority' => 30,
                'label' => 'lang:rossinipaolo.giftcards::default.settings.menu_label',
                'description' => 'lang:rossinipaolo.giftcards::default.settings.menu_desc',
                'icon' => 'fa fa-gift',
                'model' => Settings::class,
                'request' => Http\Requests\SettingsRequest::class,
                'permissions' => ['RossiniPaolo.GiftCards.Settings'],
            ],
        ];
    }

    #[Override]
    public function registerMailTemplates(): array
    {
        return [
            'rossinipaolo.giftcards::mail.recipient' => [
                'label' => 'lang:rossinipaolo.giftcards::default.mail.template_recipient',
                'variables' => ['rossinipaolo.giftcards::default.mail.variables_group'],
            ],
            'rossinipaolo.giftcards::mail.buyer' => [
                'label' => 'lang:rossinipaolo.giftcards::default.mail.template_buyer',
                'variables' => ['rossinipaolo.giftcards::default.mail.variables_group'],
            ],
        ];
    }

    #[Override]
    public function registerMailVariables(): array
    {
        return [
            'rossinipaolo.giftcards::default.mail.variables_group' => [
                '{{ $card_code }}' => 'rossinipaolo.giftcards::default.admin.label_code',
                '{{ $card_amount }}' => 'rossinipaolo.giftcards::default.admin.label_initial_balance',
                '{{ $card_balance }}' => 'rossinipaolo.giftcards::default.admin.label_balance',
                '{{ $recipient_name }}' => 'rossinipaolo.giftcards::default.admin.label_recipient_name',
                '{{ $sender_name }}' => 'rossinipaolo.giftcards::default.admin.label_sender_name',
                '{{ $personal_message }}' => 'rossinipaolo.giftcards::default.admin.label_personal_message',
                '{{ $view_url }}' => 'rossinipaolo.giftcards::default.mail.var_view_url',
                '{{ $print_url }}' => 'rossinipaolo.giftcards::default.mail.var_print_url',
                '{{ $claim_url }}' => 'rossinipaolo.giftcards::default.mail.var_claim_url',
                '{{ $expires_at }}' => 'rossinipaolo.giftcards::default.admin.label_expires_at',
                '{{ $order_number }}' => 'rossinipaolo.giftcards::default.admin.label_order_id',
            ],
        ];
    }

    #[Override]
    public function registerSchedule(Schedule $schedule): void
    {
        $schedule->call(function (): void {
            if (!Igniter::hasDatabase() || !Schema::hasTable('gift_cards')) {
                return;
            }
            GiftCardOrderService::dispatchDueScheduledCards();
            GiftCardOrderService::expireOverdueCards();
        })->name('rossinipaolo-giftcards-dispatch-and-expire')
            ->withoutOverlapping(5)
            ->everyFiveMinutes();
    }

    private function extendModelsAndAdmin(): void
    {
        Order::extend(function ($model): void {
            $model->relation['hasMany']['gift_cards_issued'] = [GiftCard::class, 'foreignKey' => 'order_id', 'otherKey' => 'order_id'];
            $model->relation['hasMany']['gift_card_redemptions'] = [GiftCardRedemption::class, 'foreignKey' => 'order_id', 'otherKey' => 'order_id'];
            $model->mergeGuarded(['giftcard_apply']);
        });

        Customer::extend(function ($model): void {
            $model->relation['hasOne']['gift_card_wallet'] = [GiftCardWallet::class, 'foreignKey' => 'customer_id', 'otherKey' => 'customer_id'];
            $model->relation['hasMany']['gift_cards_claimed'] = [GiftCard::class, 'foreignKey' => 'claimed_by_customer_id', 'otherKey' => 'customer_id'];
        });

        Customers::extendFormFields(new AddsCustomerGiftCardsTabFields);

        Customers::extend(function (Customers $controller): void {
            $controller->addDynamicMethod('edit_onAdjustGiftCardWallet', function (string $context, int|string|null $recordId = null) use ($controller) {
                /** @var Customer $customer */
                $customer = $controller->formFindModelObject($recordId);
                $delta = (float) post('wallet_adjust_delta', 0);
                $note = trim((string) post('wallet_adjust_note', 'Admin wallet adjustment'));

                if (abs($delta) < 0.01) {
                    flash()->warning(lang('rossinipaolo.giftcards::default.admin.alert_invalid_adjustment'));

                    return $controller->redirectBack();
                }

                try {
                    GiftCardRedemptionService::adjustWalletBalance($customer, $delta, AdminAuth::getId(), $note);
                    flash()->success(lang('rossinipaolo.giftcards::default.admin.alert_balance_adjusted'));
                } catch (Throwable $ex) {
                    flash()->error($ex->getMessage());
                }

                return $controller->redirectBack();
            });
        });

        Event::listen('admin.form.extendFields', function ($widget): void {
            if ($widget->model instanceof Order) {
                (new AddsOrderGiftCardsTabFields)($widget);
            }
        });
    }

    private function bindCartAndCheckoutEvents(): void
    {
        // Keep customized Gift Card price/title/comment intact if CartItemModal or Cart::update runs
        Event::listen('cart.updated', function ($cart, $cartItem): void {
            try {
                GiftCardCartHelper::protectCartItemOnUpdated($cart, $cartItem);
            } catch (Throwable) {
                // Keep cart updates resilient
            }
        });

        // Clear Gift Card condition if user removes non-gift items or giftcard purchase rules prohibit
        Event::listen('cart.added', function (): void {
            if (!Settings::allowGiftCardToBuyGiftCard() && GiftCardCartHelper::cartContainsGiftCardPurchase()) {
                $condition = Cart::getCondition('giftcard');
                if ($condition instanceof GiftCardCondition && ($condition->appliedCodes() !== [] || $condition->getMetaData('use_wallet'))) {
                    $condition->clearMetaData();
                }
            }
        });

        // Optionally block promotional coupons when cart contains only Gift Card purchases
        Event::listen('igniter.cart.beforeApplyCoupon', function (): void {
            if (Settings::excludeCouponsOnGiftCards() && GiftCardCartHelper::cartHasOnlyGiftCards()) {
                throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.coupons_disabled_for_giftcards'));
            }
        });

        // Inject native CheckoutForm Gift Card & Wallet redemption field right before payment gateways
        Event::listen('checkout.form.extendFieldsBefore', function (CheckoutForm $form): void {
            if (!Settings::isEnabled() || !Settings::showInCheckout()) {
                return;
            }

            $fields = $form->fields ?? [];
            $giftField = [
                'tab' => 'payments',
                'type' => 'partial',
                'path' => 'rossinipaolo.giftcards::_partials.checkout_giftcard_box',
                'cssClass' => 'col-sm-12',
            ];

            $newFields = [];
            $inserted = false;
            foreach ($fields as $key => $cfg) {
                if ($key === 'payment') {
                    $newFields['giftcard_apply'] = $giftField;
                    $inserted = true;
                }
                $newFields[$key] = $cfg;
            }
            if (!$inserted) {
                $newFields['giftcard_apply'] = $giftField;
            }

            $form->fields = $newFields;
        });

        // Also strip virtual giftcard_apply on beforeSaveOrder
        Event::listen('igniter.checkout.beforeSaveOrder', function (Order $order): void {
            $order->offsetUnset('giftcard_apply');
        });

        // Attach Gift Card CartDrafts to OrderMenus after saving order
        Event::listen('igniter.checkout.afterSaveOrder', function (Order $order): void {
            try {
                GiftCardOrderService::attachDraftsToOrder($order);
            } catch (Throwable) {
            }
        });

        // Reserve Gift Card / Wallet funds atomically right before payment gateway runs
        Event::listen('igniter.checkout.beforePayment', function (Order $order, array $data): void {
            if (!Settings::isEnabled()) {
                return;
            }

            if (Settings::disallowCodForPurchase() && $order->payment === 'cod') {
                $menuId = Settings::systemMenuId();
                if ($menuId && $order->menus()->where('menu_id', $menuId)->exists()) {
                    throw new ApplicationException(lang('rossinipaolo.giftcards::default.alerts.cod_not_allowed_for_giftcards'));
                }
            }

            $cartManager = resolve(CartManager::class);
            $condition = $cartManager->getCart()->getCondition('giftcard');
            GiftCardRedemptionService::reserveForOrder(
                $order,
                $condition instanceof GiftCardCondition ? $condition : null,
            );
        });

        // Adjust PayPal Express breakdown discount if Gift Card condition is applied
        Event::listen('payregister.paypalexpress.extendFields', function ($payment, array &$fields, $order, $data): void {
            if ($gc = $order->getOrderTotals()->firstWhere('code', 'giftcard')) {
                $existing = (float) ($fields['purchase_units'][0]['amount']['breakdown']['discount']['value'] ?? 0);
                $fields['purchase_units'][0]['amount']['breakdown']['discount'] = [
                    'currency_code' => $fields['purchase_units'][0]['amount']['currency_code'],
                    'value' => number_format($existing + abs((float) $gc->value), 2, '.', ''),
                ];
            }
        });

        // Finalize redemptions & issue purchased Gift Cards when payment succeeds
        Event::listen('admin.order.paymentProcessed', function (Order $order): void {
            GiftCardRedemptionService::finalizeForOrder($order);

            if (Settings::activationMode() === 'payment_processed') {
                GiftCardOrderService::issuePurchasedCardsForOrder($order);
            } else {
                // Create pending_payment records so admin & buyer can see them awaiting confirmation
                GiftCardOrderService::attachDraftsToOrder($order);
            }
        });

        // Handle Order Status changes: issue on completed status (if configured) & auto-refund on cancel
        Event::listen('igniter.cart.orderStatusAdded', function (Order $order, $statusHistory): void {
            $statusId = (int) ($statusHistory->status_id ?? $order->status_id);
            $canceledId = (int) setting('canceled_order_status');
            $completedIds = array_map('intval', (array) setting('completed_order_status', []));

            if ($canceledId > 0 && $statusId === $canceledId) {
                GiftCardOrderService::handleOrderCanceled($order);
                return;
            }

            if (Settings::activationMode() === 'completed_status' && in_array($statusId, $completedIds, true)) {
                GiftCardRedemptionService::finalizeForOrder($order);
                GiftCardOrderService::issuePurchasedCardsForOrder($order);
            }
        });

        // Release/refund if order is deleted
        Order::deleting(function (Order $order): void {
            try {
                GiftCardRedemptionService::refundOrderRedemptions($order, 'Order #' . $order->order_id . ' deleted');
            } catch (Throwable) {
            }
        });
    }

    private function registerStorefrontPages(): void
    {
        Event::listen('igniter.main.registerRoutes', function (Router $router): void {
            $slug = Settings::storefrontSlug();
            $router->pagic($slug)->name('rossinipaolo.giftcards.studio');
            $router->pagic($slug . '/balance')->name('rossinipaolo.giftcards.balance');
            $router->pagic($slug . '/view/{token}')->where('token', '[A-Za-z0-9]+')->name('rossinipaolo.giftcards.view');
            $router->pagic('account/gift-cards')->name('rossinipaolo.giftcards.account');
        });

        Event::listen('router.beforeRoute', function ($url) {
            if (Igniter::runningInAdmin()) {
                return null;
            }

            $clean = trim((string) $url, '/');
            $slug = Settings::storefrontSlug();
            $routeMatch = null;
            $token = null;
            $security = 'all';
            $title = lang('rossinipaolo.giftcards::default.text_gift_cards');

            if ($clean === $slug) {
                $routeMatch = 'studio';
                $title = lang('rossinipaolo.giftcards::default.studio.page_title');
            } elseif ($clean === $slug . '/balance') {
                $routeMatch = 'balance';
                $title = lang('rossinipaolo.giftcards::default.balance.page_title');
            } elseif (preg_match('#^' . preg_quote($slug, '#') . '/view/([A-Za-z0-9]+)$#', $clean, $m)) {
                $routeMatch = 'view';
                $token = $m[1];
                $title = lang('rossinipaolo.giftcards::default.text_gift_card');
            } elseif ($clean === 'account/gift-cards') {
                $routeMatch = 'account';
                $security = 'customer';
                $title = lang('rossinipaolo.giftcards::default.account.page_title');
            }

            if ($routeMatch === null) {
                return null;
            }

            try {
                $theme = resolve(\Igniter\Main\Classes\ThemeManager::class)->getActiveTheme();
                if (!$theme) {
                    return null;
                }

                $page = PageTemplate::on($theme->getName())->newFromFinder([
                    'fileName' => 'rpgc-' . $routeMatch,
                    'mTime' => time(),
                    'content' => '',
                    'markup' => '',
                    'code' => null,
                ]);
                $page->permalink = '/' . $clean;
                $settings = $page->settings;
                $settings['id'] = 'rpgc-' . $routeMatch;
                $settings['title'] = $title;
                $settings['layout'] = 'default';
                $settings['security'] = $security;
                $settings['securityRedirectPage'] = 'account.login';
                $page->settings = $settings;
                $page['rpgcPage'] = $routeMatch;
                $page['rpgcToken'] = $token;

                return $page;
            } catch (Throwable) {
                return null;
            }
        });

        Event::listen('main.page.beforeRenderPage', function ($controller, $page) {
            if (Igniter::runningInAdmin() || !isset($page['rpgcPage'])) {
                return null;
            }

            $type = (string) $page['rpgcPage'];
            $slug = Settings::storefrontSlug();

            if ($type === 'studio') {
                $templates = GiftCardTemplate::query()->where('status', true)->orderBy('priority')->orderBy('template_id')->get();

                return view('rossinipaolo.giftcards::storefront.studio', [
                    'templates' => $templates,
                    'presets' => Settings::presetAmounts(),
                    'minAmount' => Settings::minAmount(),
                    'maxAmount' => Settings::maxAmount(),
                    'allowCustomAmount' => Settings::allowCustomAmount(),
                    'allowCustomUpload' => Settings::allowCustomUpload(),
                    'supportedLocales' => (array) config('giftcards.supported_locales', ['en' => 'English', 'it' => 'Italiano']),
                    'storefrontSlug' => $slug,
                ])->render();
            }

            if ($type === 'balance') {
                return view('rossinipaolo.giftcards::storefront.balance', [
                    'requirePin' => Settings::requirePin(),
                    'storefrontSlug' => $slug,
                ])->render();
            }

            if ($type === 'view') {
                $card = GiftCard::query()->where('view_token', (string) ($page['rpgcToken'] ?? ''))->first();
                if (!$card) {
                    abort(404);
                }

                return view('rossinipaolo.giftcards::storefront.view_card', [
                    'card' => $card,
                    'design' => $card->resolvedDesign(),
                    'qrSvg' => QrCodeSvg::render($card->viewUrl(), 132),
                    'storefrontSlug' => $slug,
                ])->render();
            }

            if ($type === 'account') {
                $customer = Auth::customer();
                $wallet = $customer ? GiftCardWallet::forCustomer((int) $customer->getKey()) : null;

                $purchasedCards = $customer
                    ? GiftCard::query()->where('purchaser_customer_id', $customer->getKey())->orderByDesc('gift_card_id')->get()
                    : collect();

                $receivedCards = $customer
                    ? GiftCard::query()
                        ->where(function ($q) use ($customer): void {
                            $q->where('claimed_by_customer_id', $customer->getKey())
                                ->orWhere('recipient_email', $customer->email);
                        })
                        ->orderByDesc('gift_card_id')
                        ->get()
                    : collect();

                $transactions = $customer
                    ? GiftCardTransaction::query()->with('gift_card')->where('customer_id', $customer->getKey())->orderByDesc('transaction_id')->limit(30)->get()
                    : collect();

                return view('rossinipaolo.giftcards::storefront.account', [
                    'customer' => $customer,
                    'wallet' => $wallet,
                    'purchasedCards' => $purchasedCards,
                    'receivedCards' => $receivedCards,
                    'transactions' => $transactions,
                    'requirePin' => Settings::requirePin(),
                    'storefrontSlug' => $slug,
                ])->render();
            }

            return null;
        });
    }

    private function registerFrontendAssetAndNavHooks(): void
    {
        Event::listen('main.controller.beforeRemap', function (): void {
            if (!Igniter::runningInAdmin() && Igniter::hasDatabase()) {
                try {
                    GiftCardSystemMenuService::getOrCreateMenu();
                } catch (Throwable) {
                }
            }
        });

        // Push frontend injection as an HTTP middleware on the 'igniter' group instead of
        // main.controller.beforeResponse (which halts on the first non-null return and would
        // prevent VisualBuilder or other extensions from injecting their CSS/JS).
        Route::pushMiddlewareToGroup('igniter', InjectGiftCardFrontendMiddleware::class);
    }
}
