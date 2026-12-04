@php
    /** @var \Igniter\Cart\Models\Order $order */
    $order = $formModel;
    $issued = \RossiniPaolo\GiftCards\Models\GiftCard::query()->where('order_id', $order->order_id)->get();
    $redemptions = \RossiniPaolo\GiftCards\Models\GiftCardRedemption::query()
        ->with('gift_card')
        ->where('order_id', $order->order_id)
        ->get();
@endphp
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card border h-100">
            <div class="card-header bg-light fw-bold">@lang('rossinipaolo.giftcards::default.admin.order_issued_cards')</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>@lang('rossinipaolo.giftcards::default.admin.label_code')</th>
                            <th>@lang('rossinipaolo.giftcards::default.admin.label_balance')</th>
                            <th>@lang('igniter::admin.label_status')</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($issued as $card)
                            <tr>
                                <td><code>{{ $card->code }}</code></td>
                                <td>{{ currency_format((float) $card->balance) }} / {{ currency_format((float) $card->initial_balance) }}</td>
                                <td><span class="badge bg-info">{{ $card->status_label }}</span></td>
                                <td class="text-end">
                                    <a href="{{ admin_url('rossinipaolo/giftcards/giftcards/edit/' . $card->gift_card_id) }}" class="btn btn-sm btn-outline-primary">
                                        @lang('igniter::admin.text_edit')
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">@lang('rossinipaolo.giftcards::default.admin.no_issued_cards')</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border h-100">
            <div class="card-header bg-light fw-bold">@lang('rossinipaolo.giftcards::default.admin.order_redeemed_cards')</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>@lang('rossinipaolo.giftcards::default.admin.label_code')</th>
                            <th>@lang('rossinipaolo.giftcards::default.admin.column_amount')</th>
                            <th>@lang('igniter::admin.label_status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($redemptions as $red)
                            <tr>
                                <td>{{ $red->source_type === 'wallet' ? 'Customer Wallet' : ($red->gift_card?->code ?? '-') }}</td>
                                <td>{{ currency_format((float) $red->amount) }}</td>
                                <td><span class="badge bg-secondary">{{ $red->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">@lang('rossinipaolo.giftcards::default.admin.no_redeemed_cards')</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
