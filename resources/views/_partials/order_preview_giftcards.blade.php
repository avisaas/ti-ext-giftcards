<div class="card shadow-sm mt-3 border-warning border-opacity-50" data-rpgc-order-preview="1">
    <div class="card-header bg-warning bg-opacity-10 d-flex align-items-center justify-content-between">
        <span class="fw-bold">
            <i class="fa fa-gift text-warning me-2"></i>
            @lang('rossinipaolo.giftcards::default.order_preview.title')
        </span>
        <span class="badge bg-dark">{{ $issuedCards->count() }}</span>
    </div>
    <div class="card-body">
        <div class="row g-3">
            @foreach($issuedCards as $card)
                <div class="col-md-6">
                    <div class="border rounded-3 p-3 h-100 bg-light bg-opacity-50">
                        <div class="mb-3">
                            @include('rossinipaolo.giftcards::_partials.gift_card_visual', ['card' => $card, 'showCode' => true])
                        </div>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small mb-2">
                            <span>
                                <strong>@lang('rossinipaolo.giftcards::default.admin.label_code'):</strong>
                                <code class="fs-6">{{ $card->code }}</code>
                            </span>
                            <span class="badge bg-{{ $card->status === 'active' ? 'success' : 'info' }}">{{ $card->status_label }}</span>
                        </div>
                        @if($card->recipient_email)
                            <div class="small text-muted mb-2">
                                <i class="fa fa-envelope me-1"></i>
                                {{ $card->recipient_email }}
                                @if($card->scheduled_send_at && $card->status === 'scheduled')
                                    ({{ $card->scheduled_send_at->format('Y-m-d H:i') }})
                                @endif
                            </div>
                        @endif
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <a href="{{ $card->viewUrl() }}" class="btn btn-sm btn-primary" target="_blank">
                                <i class="fa fa-eye me-1"></i> @lang('rossinipaolo.giftcards::default.order_preview.view_btn')
                            </a>
                            <a href="{{ $card->printUrl() }}" class="btn btn-sm btn-outline-secondary" target="_blank">
                                <i class="fa fa-print me-1"></i> @lang('rossinipaolo.giftcards::default.order_preview.print_btn')
                            </a>
                            <a href="{{ $card->imageUrl() }}?download=1" class="btn btn-sm btn-outline-dark">
                                <i class="fa fa-download me-1"></i> @lang('rossinipaolo.giftcards::default.order_preview.download_png')
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
