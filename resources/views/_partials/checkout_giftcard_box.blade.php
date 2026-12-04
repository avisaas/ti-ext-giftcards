@php
    $state = \RossiniPaolo\GiftCards\Classes\GiftCardCartHelper::getCartWidgetState();
@endphp
<div id="rpgc-checkout-widget" data-rpgc-checkout="1" class="px-3 mb-3">
    <div class="border rounded p-3 bg-light bg-opacity-50">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <h5 class="fw-normal mb-0 d-flex align-items-center gap-2">
                <i class="fa fa-gift text-warning"></i>
                @lang('rossinipaolo.giftcards::default.checkout.section_title')
            </h5>
            @if(($state['applied_total'] ?? 0) > 0)
                <span class="badge bg-success fs-6">
                    -{{ $state['applied_total_formatted'] }}
                </span>
            @endif
        </div>

        @if(!empty($state['blocked_by_giftcard_purchase']))
            <p class="small text-muted mb-0">
                <i class="fa fa-info-circle me-1"></i>
                @lang('rossinipaolo.giftcards::default.alerts.cannot_pay_giftcard_with_giftcard')
            </p>
        @else
            @if(!empty($state['is_logged_in']) && ($state['wallet_balance'] ?? 0) > 0)
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 mb-3 bg-white border rounded">
                    <div>
                        <span class="fw-semibold">@lang('rossinipaolo.giftcards::default.cart.wallet_label'):</span>
                        <span class="text-success fw-bold ms-1">{{ $state['wallet_balance_formatted'] }}</span>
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
            @elseif(empty($state['is_logged_in']))
                <div class="small text-muted mb-2">
                    @lang('rossinipaolo.giftcards::default.checkout.login_wallet_hint')
                    <a href="{{ page_url('account.login') }}" class="text-decoration-underline ms-1">@lang('igniter.orange::default.menu_login')</a>
                </div>
            @endif

            <div class="rpgc-code-form" data-rpgc-form="apply">
                <div class="input-group">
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
                            style="max-width:110px;"
                            data-rpgc-input="pin"
                            placeholder="@lang('rossinipaolo.giftcards::default.cart.pin_placeholder')"
                        />
                    @endif
                    <button type="button" class="btn btn-outline-primary" data-rpgc-action="apply-code">
                        @lang('rossinipaolo.giftcards::default.cart.button_apply')
                    </button>
                </div>
                <div class="rpgc-feedback small mt-2 d-none" data-rpgc-feedback></div>
            </div>

            @if(!empty($state['applied_codes']))
                <div class="mt-2 d-flex flex-wrap gap-2">
                    @foreach($state['applied_codes'] as $applied)
                        <span class="badge rounded-pill bg-white text-dark border px-3 py-2 d-inline-flex align-items-center gap-2">
                            <i class="fa fa-gift text-success"></i>
                            <span>{{ $applied['code'] }} (-{{ $applied['applied_formatted'] }})</span>
                            <button
                                type="button"
                                class="btn-close"
                                style="font-size:0.65rem;"
                                data-rpgc-action="remove-code"
                                data-code="{{ $applied['code'] }}"
                                aria-label="Remove"
                            ></button>
                        </span>
                    @endforeach
                </div>
            @endif

            @if(!empty($state['fully_covered']))
                <div class="alert alert-success mt-3 mb-0 py-2">
                    <i class="fa fa-check-circle me-1"></i>
                    @lang('rossinipaolo.giftcards::default.checkout.fully_covered_notice')
                </div>
            @endif
        @endif
    </div>
</div>
