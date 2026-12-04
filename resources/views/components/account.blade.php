<div data-rpgc-account="1">
    @if(!$customer)
        <div class="card p-5 text-center">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mx-auto mb-3" style="width: 56px; height: 56px; background: var(--je-orange-soft, #FFF4E5); color: var(--je-orange, #FF8000);">
                <i class="fa fa-lock fa-lg"></i>
            </div>
            <p class="fw-semibold mb-3">@lang('rossinipaolo.giftcards::default.alerts.login_required_wallet')</p>
            <div>
                <a href="{{ page_url('account.login') }}" class="btn btn-primary px-4">
                    @lang('igniter.orange::default.menu_login')
                </a>
            </div>
        </div>
    @else
        <!-- WALLET HERO + CLAIM INPUT -->
        <div class="row g-3 mb-4">
            <div class="col-md-5">
                <div class="rpgc-wallet-hero">
                    <div>
                        <div class="small text-uppercase fw-bold opacity-75 mb-1">
                            <i class="fa fa-wallet me-1" style="color: var(--je-orange, #FF8000);"></i>
                            @lang('rossinipaolo.giftcards::default.account.wallet_balance')
                        </div>
                        <div class="display-6 fw-bold" style="color: var(--je-orange, #FF8000);" data-rpgc-wallet-balance>
                            {{ currency_format((float) ($wallet?->balance ?? 0)) }}
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-top border-white border-opacity-10 d-flex justify-content-between small opacity-75">
                        <span>@lang('rossinipaolo.giftcards::default.account.total_credited'): {{ currency_format((float) ($wallet?->lifetime_credited ?? 0)) }}</span>
                        <span>@lang('rossinipaolo.giftcards::default.account.total_spent'): {{ currency_format((float) ($wallet?->lifetime_debited ?? 0)) }}</span>
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <div class="card p-4 h-100">
                    <h5 class="fw-bold mb-1">@lang('rossinipaolo.giftcards::default.account.claim_heading')</h5>
                    <p class="small text-muted mb-3">@lang('rossinipaolo.giftcards::default.account.claim_subheading')</p>

                    <div class="row g-2">
                        <div class="{{ !empty($requirePin) ? 'col-sm-6' : 'col-sm-8' }}">
                            <input
                                type="text"
                                class="form-control text-uppercase"
                                data-rpgc-claim-code
                                placeholder="@lang('rossinipaolo.giftcards::default.cart.code_placeholder')"
                            />
                        </div>
                        @if(!empty($requirePin))
                            <div class="col-sm-3">
                                <input
                                    type="password"
                                    class="form-control"
                                    data-rpgc-claim-pin
                                    placeholder="@lang('rossinipaolo.giftcards::default.cart.pin_placeholder')"
                                />
                            </div>
                        @endif
                        <div class="{{ !empty($requirePin) ? 'col-sm-3' : 'col-sm-4' }}">
                            <button type="button" class="btn btn-primary w-100" data-rpgc-claim-btn>
                                @lang('rossinipaolo.giftcards::default.account.claim_btn')
                            </button>
                        </div>
                    </div>
                    <div class="alert d-none mt-3 mb-0 py-2 small" data-rpgc-claim-alert></div>

                    <div class="mt-3 pt-2 d-flex flex-wrap gap-2">
                        <a href="{{ url($storefrontSlug) }}" class="btn btn-sm btn-outline-primary px-3">
                            <i class="fa fa-gift me-1"></i> @lang('rossinipaolo.giftcards::default.account.buy_btn')
                        </a>
                        <a href="{{ url('local/menus') }}" class="btn btn-sm btn-outline-secondary px-3">
                            <i class="fa fa-utensils me-1"></i> @lang('rossinipaolo.giftcards::default.account.spend_now_btn')
                        </a>
                    </div>
                </div>
            </div>
        </div>

        @if($receivedCards->isNotEmpty())
            <div class="card mb-4">
                <div class="card-header bg-transparent fw-bold d-flex justify-content-between align-items-center p-3 px-4 border-bottom">
                    <span><i class="fa fa-inbox me-2" style="color: var(--je-orange, #FF8000);"></i>@lang('rossinipaolo.giftcards::default.account.received_cards')</span>
                    <span class="badge rounded-pill" style="background: var(--je-orange-soft, #FFF4E5); color: #C25900;">{{ $receivedCards->count() }}</span>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        @foreach($receivedCards as $card)
                            <div class="col-md-6">
                                <div class="border rounded-4 p-3 h-100" style="background: var(--je-cream, #FAF7F2);">
                                    <div class="mb-2">
                                        @include('rossinipaolo.giftcards::_partials.gift_card_visual', ['card' => $card, 'showCode' => true])
                                    </div>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small mt-2">
                                        <span><strong>@lang('rossinipaolo.giftcards::default.admin.label_balance'):</strong> {{ currency_format((float) $card->balance) }}</span>
                                        <span class="badge rounded-pill px-2 py-1" style="background: var(--je-success-soft, #E6F6F0); color: var(--je-success, #008A5E);">{{ $card->status_label }}</span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        <a href="{{ $card->viewUrl() }}" class="btn btn-sm btn-outline-primary">@lang('rossinipaolo.giftcards::default.order_preview.view_btn')</a>
                                        <a href="{{ $card->printUrl() }}" target="_blank" class="btn btn-sm btn-outline-secondary">@lang('rossinipaolo.giftcards::default.order_preview.print_btn')</a>
                                        @if($card->status === 'active' && (float) $card->balance > 0)
                                            <a href="{{ $card->claimUrl() }}" class="btn btn-sm btn-primary">@lang('rossinipaolo.giftcards::default.account.claim_btn')</a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <div class="card mb-4">
            <div class="card-header bg-transparent fw-bold d-flex justify-content-between align-items-center p-3 px-4 border-bottom">
                <span><i class="fa fa-paper-plane me-2" style="color: var(--je-orange, #FF8000);"></i>@lang('rossinipaolo.giftcards::default.account.purchased_cards')</span>
                <span class="badge rounded-pill" style="background: var(--je-sand, #F3EEE6); color: var(--je-ink, #242E30);">{{ $purchasedCards->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">@lang('rossinipaolo.giftcards::default.admin.label_code')</th>
                            <th>@lang('rossinipaolo.giftcards::default.admin.label_recipient_name')</th>
                            <th>@lang('rossinipaolo.giftcards::default.admin.label_initial_balance')</th>
                            <th>@lang('rossinipaolo.giftcards::default.admin.label_balance')</th>
                            <th>@lang('igniter::admin.label_status')</th>
                            <th class="pe-4"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchasedCards as $pCard)
                            <tr>
                                <td class="ps-4"><code>{{ $pCard->code }}</code></td>
                                <td>
                                    {{ $pCard->recipient_name ?: '-' }}
                                    @if($pCard->recipient_email)
                                        <div class="small text-muted">{{ $pCard->recipient_email }}</div>
                                    @endif
                                </td>
                                <td>{{ currency_format((float) $pCard->initial_balance) }}</td>
                                <td><strong>{{ currency_format((float) $pCard->balance) }}</strong></td>
                                <td><span class="badge rounded-pill px-2 py-1" style="background: var(--je-sand, #F3EEE6); color: var(--je-ink, #242E30);">{{ $pCard->status_label }}</span></td>
                                <td class="text-end text-nowrap pe-4">
                                    <a href="{{ $pCard->viewUrl() }}" class="btn btn-sm btn-outline-primary">@lang('rossinipaolo.giftcards::default.order_preview.view_btn')</a>
                                    <a href="{{ $pCard->printUrl() }}" target="_blank" class="btn btn-sm btn-outline-secondary">@lang('rossinipaolo.giftcards::default.order_preview.print_btn')</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">@lang('rossinipaolo.giftcards::default.account.no_purchased')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-transparent fw-bold p-3 px-4 border-bottom">
                <i class="fa fa-clock-rotate-left text-muted me-2"></i>@lang('rossinipaolo.giftcards::default.account.activity_history')
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">@lang('igniter::admin.column_date_added')</th>
                            <th>@lang('igniter::admin.label_type')</th>
                            <th>@lang('rossinipaolo.giftcards::default.admin.column_reference')</th>
                            <th class="text-end">@lang('rossinipaolo.giftcards::default.admin.column_amount')</th>
                            <th class="text-end pe-4">@lang('rossinipaolo.giftcards::default.admin.column_balance_after')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr>
                                <td class="small text-muted ps-4">{{ $tx->created_at?->format('Y-m-d H:i') }}</td>
                                <td><span class="badge rounded-pill px-2 py-1" style="background: var(--je-sand, #F3EEE6); color: var(--je-ink, #242E30);">{{ $tx->type_label }}</span></td>
                                <td class="small">{{ $tx->note ?: $tx->reference }}</td>
                                <td class="text-end fw-semibold {{ (float) $tx->amount >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ (float) $tx->amount > 0 ? '+' : '' }}{{ currency_format((float) $tx->amount) }}
                                </td>
                                <td class="text-end pe-4">{{ currency_format((float) $tx->balance_after) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">@lang('rossinipaolo.giftcards::default.account.no_transactions')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
