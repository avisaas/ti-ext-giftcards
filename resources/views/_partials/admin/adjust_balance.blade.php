@php
    /** @var \RossiniPaolo\GiftCards\Models\GiftCard $card */
    $card = $formModel;
@endphp
<div class="card border">
    <div class="card-body">
        <h6 class="mb-3">@lang('rossinipaolo.giftcards::default.admin.adjust_balance_title')</h6>
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small">@lang('rossinipaolo.giftcards::default.admin.label_adjust_delta')</label>
                <input type="number" step="0.01" name="adjust_delta" class="form-control" placeholder="e.g. 10.00 or -5.00" />
            </div>
            <div class="col-md-6">
                <label class="form-label small">@lang('rossinipaolo.giftcards::default.admin.label_adjust_note')</label>
                <input type="text" name="adjust_note" class="form-control" placeholder="@lang('rossinipaolo.giftcards::default.admin.placeholder_adjust_note')" />
            </div>
            <div class="col-md-3">
                <button
                    type="button"
                    class="btn btn-primary w-100"
                    data-request="onAdjustBalance"
                    data-progress-indicator="@lang('igniter::admin.text_saving')"
                >
                    <i class="fa fa-sliders me-1"></i> @lang('rossinipaolo.giftcards::default.admin.button_apply_adjustment')
                </button>
            </div>
        </div>
        <div class="small text-muted mt-2">
            @lang('rossinipaolo.giftcards::default.admin.current_available_balance'):
            <strong>{{ currency_format($card->availableBalance()) }}</strong>
            @if($card->reservedAmount() > 0)
                ({{ currency_format($card->reservedAmount()) }} @lang('rossinipaolo.giftcards::default.admin.currently_reserved'))
            @endif
        </div>
    </div>
</div>
