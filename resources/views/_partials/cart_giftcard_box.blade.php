@php
    $state = $state ?? \RossiniPaolo\GiftCards\Classes\GiftCardCartHelper::getCartWidgetState();
@endphp
<div id="rpgc-cart-widget" data-rpgc-cartbox="1" class="rpgc-box py-3 border-bottom">
    <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="fw-semibold small text-uppercase text-muted d-inline-flex align-items-center gap-1">
            <i class="fa fa-gift text-warning"></i>
            @lang('rossinipaolo.giftcards::default.cart.widget_title')
        </span>
        <a href="{{ $state['storefront_url'] }}" class="small text-decoration-none">
            @lang('rossinipaolo.giftcards::default.cart.buy_link')
        </a>
    </div>

    @if(!empty($state['blocked_by_giftcard_purchase']))
        <div class="alert alert-light border small py-2 px-3 mb-0 text-muted">
            <i class="fa fa-info-circle me-1"></i>
            @lang('rossinipaolo.giftcards::default.alerts.cannot_pay_giftcard_with_giftcard')
        </div>
    @else
        @if(!empty($state['is_logged_in']) && ($state['wallet_balance'] ?? 0) > 0)
            <div class="rpgc-wallet-pill d-flex align-items-center justify-content-between gap-2 p-2 rounded border bg-light mb-2">
                <div class="small">
                    <div class="fw-semibold">@lang('rossinipaolo.giftcards::default.cart.wallet_label')</div>
                    <div class="text-success fw-bold">{{ $state['wallet_balance_formatted'] }}</div>
                </div>
                <button
                    type="button"
                    data-rpgc-action="toggle-wallet"
                    data-use="{{ !empty($state['use_wallet']) ? '0' : '1' }}"
                    class="btn btn-sm {{ !empty($state['use_wallet']) ? 'btn-success' : 'btn-outline-primary' }}"
                >
                    @if(!empty($state['use_wallet']))
                        <i class="fa fa-check me-1"></i> @lang('rossinipaolo.giftcards::default.cart.wallet_using')
                    @else
                        @lang('rossinipaolo.giftcards::default.cart.wallet_apply_btn')
                    @endif
                </button>
            </div>
        @endif

        <div class="rpgc-code-form" data-rpgc-form="apply">
            <div class="input-group input-group-sm">
                <input
                    type="text"
                    class="form-control text-uppercase"
                    data-rpgc-input="code"
                    placeholder="@lang('rossinipaolo.giftcards::default.cart.code_placeholder')"
                    autocomplete="off"
                />
                @if(!empty($state['require_pin']))
                    <input
                        type="password"
                        class="form-control"
                        style="max-width:80px;"
                        data-rpgc-input="pin"
                        placeholder="@lang('rossinipaolo.giftcards::default.cart.pin_placeholder')"
                    />
                @endif
                <button type="button" class="btn btn-secondary" data-rpgc-action="apply-code">
                    @lang('rossinipaolo.giftcards::default.cart.button_apply')
                </button>
            </div>
            <div class="rpgc-feedback small mt-1 d-none" data-rpgc-feedback></div>
        </div>

        @if(!empty($state['applied_codes']))
            <div class="mt-2 d-flex flex-column gap-1">
                @foreach($state['applied_codes'] as $applied)
                    <div class="d-flex align-items-center justify-content-between small bg-success bg-opacity-10 border border-success border-opacity-25 rounded px-2 py-1">
                        <span>
                            <i class="fa fa-check-circle text-success me-1"></i>
                            <strong>{{ $applied['code'] }}</strong>
                            <span class="text-muted">(-{{ $applied['applied_formatted'] }})</span>
                        </span>
                        <button
                            type="button"
                            class="btn btn-link btn-sm text-danger p-0 ms-2"
                            data-rpgc-action="remove-code"
                            data-code="{{ $applied['code'] }}"
                            title="@lang('rossinipaolo.giftcards::default.cart.remove')"
                        >
                            <i class="fa fa-times"></i>
                        </button>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
