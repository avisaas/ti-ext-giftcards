<div class="py-5" data-rpgc-balance-checker="1">
    <div class="je-container container">
        <div class="rpgc-balance-card">
            <div class="text-center mb-4">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 60px; height: 60px; background: var(--je-orange-soft, #FFF4E5); color: var(--je-orange, #FF8000);">
                    <i class="fa fa-wallet fa-xl"></i>
                </span>
                <h1 class="h3 fw-bold mb-1">@lang('rossinipaolo.giftcards::default.balance.heading')</h1>
                <p class="small text-muted mb-0">@lang('rossinipaolo.giftcards::default.balance.subheading')</p>
            </div>

            <div class="row g-2 align-items-stretch mb-3">
                <div class="{{ !empty($requirePin) ? 'col-sm-6' : 'col-sm-8' }}">
                    <input
                        type="text"
                        class="form-control form-control-lg text-uppercase h-100"
                        data-rpgc-balance-code
                        placeholder="@lang('rossinipaolo.giftcards::default.cart.code_placeholder')"
                    />
                </div>
                @if(!empty($requirePin))
                    <div class="col-sm-3">
                        <input
                            type="password"
                            class="form-control form-control-lg h-100"
                            data-rpgc-balance-pin
                            placeholder="@lang('rossinipaolo.giftcards::default.cart.pin_placeholder')"
                        />
                    </div>
                @endif
                <div class="{{ !empty($requirePin) ? 'col-sm-3' : 'col-sm-4' }}">
                    <button type="button" class="btn btn-primary btn-lg w-100 h-100" data-rpgc-balance-btn>
                        @lang('rossinipaolo.giftcards::default.balance.check_btn')
                    </button>
                </div>
            </div>

            <div class="alert d-none mb-3" data-rpgc-balance-alert></div>

            <div class="rounded-4 p-4 border d-none" style="background: var(--je-cream, #FAF7F2); border-color: var(--je-border, #E8E2D9) !important;" data-rpgc-balance-result>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <div class="small text-muted fw-semibold">@lang('rossinipaolo.giftcards::default.balance.available_balance')</div>
                        <div class="display-6 fw-bold text-success" data-rpgc-res-balance></div>
                    </div>
                    <span class="badge rounded-pill px-3 py-2 fs-6" data-rpgc-res-status></span>
                </div>
                <div class="row g-2 small text-muted border-top pt-3">
                    <div class="col-sm-4">
                        <strong>@lang('rossinipaolo.giftcards::default.admin.label_code'):</strong>
                        <div class="fw-bold text-dark" data-rpgc-res-code></div>
                    </div>
                    <div class="col-sm-4">
                        <strong>@lang('rossinipaolo.giftcards::default.admin.label_initial_balance'):</strong>
                        <div class="fw-bold text-dark" data-rpgc-res-initial></div>
                    </div>
                    <div class="col-sm-4">
                        <strong>@lang('rossinipaolo.giftcards::default.admin.label_expires_at'):</strong>
                        <div class="fw-bold text-dark" data-rpgc-res-expires></div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
                <a href="{{ url($storefrontSlug) }}" class="btn btn-outline-secondary btn-sm px-3">
                    <i class="fa fa-gift me-1"></i> @lang('rossinipaolo.giftcards::default.balance.buy_new_btn')
                </a>
                <a href="{{ url('account/gift-cards') }}" class="btn btn-outline-primary btn-sm px-3">
                    <i class="fa fa-user me-1"></i> @lang('rossinipaolo.giftcards::default.balance.redeem_account_btn')
                </a>
            </div>
        </div>
    </div>
</div>
