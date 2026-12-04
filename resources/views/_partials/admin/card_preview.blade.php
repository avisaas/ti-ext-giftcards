@php
    /** @var \RossiniPaolo\GiftCards\Models\GiftCard $card */
    $card = $formModel;
    $qrSvg = \RossiniPaolo\GiftCards\Classes\QrCodeSvg::render($card->viewUrl(), 120);
@endphp
<div class="row g-3 align-items-center mb-3">
    <div class="col-lg-8">
        @include('rossinipaolo.giftcards::_partials.gift_card_visual', ['card' => $card, 'showCode' => true])
    </div>
    <div class="col-lg-4">
        <div class="card border shadow-sm">
            <div class="card-body text-center">
                <div class="mb-2">{!! $qrSvg !!}</div>
                <div class="small text-muted mb-2">@lang('rossinipaolo.giftcards::default.admin.scan_qr_hint')</div>
                <div class="d-grid gap-2">
                    <a href="{{ $card->viewUrl() }}" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="fa fa-external-link-alt me-1"></i> @lang('rossinipaolo.giftcards::default.admin.open_card_page')
                    </a>
                    <a href="{{ $card->printUrl() }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                        <i class="fa fa-print me-1"></i> @lang('rossinipaolo.giftcards::default.admin.button_print_view')
                    </a>
                    <a href="{{ $card->imageUrl() }}" target="_blank" class="btn btn-sm btn-outline-dark">
                        <i class="fa fa-image me-1"></i> @lang('rossinipaolo.giftcards::default.admin.download_png')
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
