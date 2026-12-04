<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card border shadow-sm">
                <div class="card-body p-4 p-lg-5">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                        <div>
                            <span class="badge bg-warning text-dark text-uppercase mb-1">@lang('rossinipaolo.giftcards::default.text_gift_card')</span>
                            <h1 class="h3 fw-bold mb-0">{{ $design['headline'] ?? lang('rossinipaolo.giftcards::default.text_gift_card') }}</h1>
                        </div>
                        <span class="badge bg-{{ $card->status === 'active' ? 'success' : 'secondary' }} fs-6">{{ $card->status_label }}</span>
                    </div>

                    <div class="row g-4 align-items-center">
                        <div class="col-md-8">
                            @include('rossinipaolo.giftcards::_partials.gift_card_visual', ['card' => $card, 'showCode' => true])
                        </div>
                        <div class="col-md-4 text-center">
                            <div class="border rounded-3 p-3 bg-light">
                                <div class="mb-2 d-inline-block bg-white p-2 rounded border">{!! $qrSvg !!}</div>
                                <div class="small text-muted">@lang('rossinipaolo.giftcards::default.admin.scan_qr_hint')</div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mt-3 p-3 bg-light rounded-3 border">
                        <div class="col-sm-4">
                            <div class="small text-muted">@lang('rossinipaolo.giftcards::default.admin.label_code')</div>
                            <div class="d-flex align-items-center gap-2">
                                <code class="fs-5 fw-bold" id="rpgc-card-code-text">{{ $card->code }}</code>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-rpgc-copy="{{ $card->code }}">
                                    <i class="fa fa-copy"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-muted">@lang('rossinipaolo.giftcards::default.balance.available_balance')</div>
                            <div class="fs-4 fw-bold text-success">{{ currency_format((float) $card->balance) }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-muted">@lang('rossinipaolo.giftcards::default.admin.label_expires_at')</div>
                            <div class="fw-semibold">
                                {{ $card->expires_at ? $card->expires_at->format('Y-m-d') : lang('rossinipaolo.giftcards::default.text_never') }}
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4">
                        @if($card->status === 'active' && (float) $card->balance > 0)
                            <a href="{{ $card->claimUrl() }}" class="btn btn-primary btn-lg">
                                <i class="fa fa-wallet me-2"></i> @lang('rossinipaolo.giftcards::default.mail.btn_claim_wallet')
                            </a>
                        @endif
                        <a href="{{ $card->printUrl() }}" target="_blank" class="btn btn-outline-dark btn-lg">
                            <i class="fa fa-print me-2"></i> @lang('rossinipaolo.giftcards::default.mail.btn_print_card')
                        </a>
                        <a href="{{ $card->printUrl() }}?folding=1" target="_blank" class="btn btn-outline-secondary btn-lg">
                            <i class="fa fa-book-open me-2"></i> @lang('rossinipaolo.giftcards::default.print.folding_btn')
                        </a>
                        <a href="{{ $card->imageUrl() }}?download=1" class="btn btn-outline-primary btn-lg">
                            <i class="fa fa-download me-2"></i> @lang('rossinipaolo.giftcards::default.order_preview.download_png')
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
