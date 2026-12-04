@php
    /** @var \Igniter\User\Models\Customer $customer */
    $customer = $formModel;
    $wallet = \RossiniPaolo\GiftCards\Models\GiftCardWallet::query()->where('customer_id', $customer->customer_id)->first();
    $walletBalance = $wallet ? (float) $wallet->balance : 0.0;
    $cards = \RossiniPaolo\GiftCards\Models\GiftCard::query()
        ->where('claimed_by_customer_id', $customer->customer_id)
        ->orWhere('purchaser_customer_id', $customer->customer_id)
        ->orderByDesc('gift_card_id')
        ->limit(30)
        ->get();
@endphp
<div class="card border mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <div class="small text-muted text-uppercase fw-bold">@lang('rossinipaolo.giftcards::default.admin.customer_wallet_balance')</div>
                <div class="fs-3 fw-bold text-success">{{ currency_format($walletBalance) }}</div>
            </div>
            @if($wallet)
                <div class="text-end small text-muted">
                    <div>@lang('rossinipaolo.giftcards::default.account.total_credited'): {{ currency_format((float) $wallet->lifetime_credited) }}</div>
                    <div>@lang('rossinipaolo.giftcards::default.account.total_spent'): {{ currency_format((float) $wallet->lifetime_debited) }}</div>
                </div>
            @endif
        </div>

        <div class="row g-2 align-items-end border-top pt-3">
            <div class="col-md-3">
                <label class="form-label small">@lang('rossinipaolo.giftcards::default.admin.label_adjust_delta')</label>
                <input type="number" step="0.01" name="wallet_adjust_delta" class="form-control" placeholder="e.g. 25.00 or -10.00" />
            </div>
            <div class="col-md-6">
                <label class="form-label small">@lang('rossinipaolo.giftcards::default.admin.label_adjust_note')</label>
                <input type="text" name="wallet_adjust_note" class="form-control" placeholder="@lang('rossinipaolo.giftcards::default.admin.placeholder_adjust_note')" />
            </div>
            <div class="col-md-3">
                <button
                    type="button"
                    class="btn btn-primary w-100"
                    data-request="onAdjustGiftCardWallet"
                    data-progress-indicator="@lang('igniter::admin.text_saving')"
                >
                    <i class="fa fa-wallet me-1"></i> @lang('rossinipaolo.giftcards::default.admin.button_apply_adjustment')
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card border">
    <div class="card-header bg-light fw-bold">@lang('rossinipaolo.giftcards::default.admin.customer_cards_list')</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>@lang('rossinipaolo.giftcards::default.admin.label_code')</th>
                    <th>@lang('rossinipaolo.giftcards::default.admin.label_initial_balance')</th>
                    <th>@lang('rossinipaolo.giftcards::default.admin.label_balance')</th>
                    <th>@lang('igniter::admin.label_status')</th>
                    <th>@lang('rossinipaolo.giftcards::default.admin.label_recipient_name')</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($cards as $c)
                    <tr>
                        <td><code>{{ $c->code }}</code></td>
                        <td>{{ currency_format((float) $c->initial_balance) }}</td>
                        <td><strong>{{ currency_format((float) $c->balance) }}</strong></td>
                        <td><span class="badge bg-secondary">{{ $c->status_label }}</span></td>
                        <td>{{ $c->recipient_name ?: '-' }}</td>
                        <td class="text-end">
                            <a href="{{ admin_url('rossinipaolo/giftcards/giftcards/edit/' . $c->gift_card_id) }}" class="btn btn-sm btn-outline-primary">
                                @lang('igniter::admin.text_edit')
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-3">@lang('rossinipaolo.giftcards::default.admin.text_empty')</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
