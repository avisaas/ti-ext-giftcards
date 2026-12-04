<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ setting('site_name', 'TastyIgniter') }} - @lang('rossinipaolo.giftcards::default.text_gift_card')</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 28px;
            font-family: Inter, system-ui, -apple-system, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }
        .toolbar {
            max-width: 820px;
            margin: 0 auto 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: space-between;
            align-items: center;
            background: #fff;
            padding: 12px 18px;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(15,23,42,.08);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #0f172a;
        }
        .btn-primary {
            background: #0f172a;
            color: #fff;
            border-color: #0f172a;
        }
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #fff;
            border-radius: 16px;
            padding: 36px;
            box-shadow: 0 10px 30px rgba(15,23,42,.1);
        }
        .fold-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            border: 1px dashed #cbd5e1;
            padding: 24px;
        }
        .fold-panel {
            min-height: 290px;
            padding: 20px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .fold-upside {
            transform: rotate(180deg);
        }
        .instructions {
            margin-top: 24px;
            padding: 20px;
            border-radius: 12px;
            border: 1px dashed #cbd5e1;
            display: flex;
            gap: 24px;
            align-items: center;
            justify-content: space-between;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { box-shadow: none; padding: 12px; max-width: 100%; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <strong>{{ setting('site_name', 'TastyIgniter') }} - {{ $card->code }}</strong>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ $card->printUrl() }}{{ $folding ? '' : '?folding=1' }}" class="btn">
                {{ $folding ? lang('rossinipaolo.giftcards::default.print.standard_btn') : lang('rossinipaolo.giftcards::default.print.folding_btn') }}
            </a>
            <a href="{{ $card->imageUrl() }}?download=1" class="btn">
                @lang('rossinipaolo.giftcards::default.order_preview.download_png')
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                @lang('rossinipaolo.giftcards::default.mail.btn_print_card')
            </button>
        </div>
    </div>

    <div class="sheet">
        @if($folding)
            <div style="text-align:center;font-size:12px;color:#64748b;margin-bottom:14px;">
                @lang('rossinipaolo.giftcards::default.print.fold_instruction')
            </div>
            <div class="fold-grid">
                <div class="fold-panel fold-upside">
                    <div style="text-align:center;margin:auto;">
                        <div style="font-size:13px;color:#64748b;margin-bottom:8px;">{{ setting('site_name', 'TastyIgniter') }}</div>
                        <div style="display:inline-block;padding:8px;border:1px solid #e2e8f0;border-radius:10px;">{!! $qrSvg !!}</div>
                        <div style="font-size:11px;color:#64748b;margin-top:8px;">{{ $card->viewUrl() }}</div>
                    </div>
                </div>
                <div class="fold-panel fold-upside">
                    @include('rossinipaolo.giftcards::_partials.gift_card_visual', ['card' => $card, 'showCode' => true])
                </div>
                <div class="fold-panel">
                    <div>
                        <h3 style="margin:0 0 8px;">@lang('rossinipaolo.giftcards::default.print.how_to_redeem')</h3>
                        <p style="font-size:13px;color:#475569;line-height:1.5;">@lang('rossinipaolo.giftcards::default.studio.back_tip_1')</p>
                        <p style="font-size:13px;color:#475569;line-height:1.5;">@lang('rossinipaolo.giftcards::default.studio.back_tip_2')</p>
                    </div>
                    <div style="padding:12px;border-radius:8px;background:#f8fafc;font-family:monospace;font-size:16px;font-weight:700;text-align:center;">
                        {{ $card->code }}
                    </div>
                </div>
                <div class="fold-panel">
                    <div>
                        @if($card->recipient_name)
                            <div style="font-size:14px;margin-bottom:8px;"><strong>@lang('rossinipaolo.giftcards::default.studio.to_short'):</strong> {{ $card->recipient_name }}</div>
                        @endif
                        @if($card->personal_message)
                            <p style="font-size:16px;line-height:1.6;font-style:italic;color:#1e293b;">"{{ $card->personal_message }}"</p>
                        @endif
                    </div>
                    @if($card->sender_name)
                        <div style="font-size:14px;text-align:right;"><strong>@lang('rossinipaolo.giftcards::default.studio.from_short'):</strong> {{ $card->sender_name }}</div>
                    @endif
                </div>
            </div>
        @else
            @include('rossinipaolo.giftcards::_partials.gift_card_visual', ['card' => $card, 'showCode' => true])

            <div class="instructions">
                <div style="flex:1;">
                    <h3 style="margin:0 0 8px;">@lang('rossinipaolo.giftcards::default.print.how_to_redeem')</h3>
                    <p style="margin:0 0 8px;font-size:14px;color:#475569;">@lang('rossinipaolo.giftcards::default.studio.back_tip_1')</p>
                    <p style="margin:0 0 12px;font-size:14px;color:#475569;">@lang('rossinipaolo.giftcards::default.studio.back_tip_2')</p>
                    <div style="font-size:13px;color:#64748b;">
                        <strong>@lang('rossinipaolo.giftcards::default.admin.label_code'):</strong>
                        <span style="font-family:monospace;font-size:16px;font-weight:700;color:#0f172a;">{{ $card->code }}</span>
                        &nbsp;·&nbsp;
                        <strong>@lang('rossinipaolo.giftcards::default.balance.available_balance'):</strong> {{ currency_format((float) $card->balance) }}
                        &nbsp;·&nbsp;
                        <strong>@lang('rossinipaolo.giftcards::default.admin.label_expires_at'):</strong> {{ $card->expires_at ? $card->expires_at->format('Y-m-d') : lang('rossinipaolo.giftcards::default.text_never') }}
                    </div>
                </div>
                <div style="text-align:center;">
                    <div style="padding:8px;border:1px solid #e2e8f0;border-radius:10px;display:inline-block;">{!! $qrSvg !!}</div>
                    <div style="font-size:11px;color:#64748b;margin-top:4px;">@lang('rossinipaolo.giftcards::default.admin.scan_qr_hint')</div>
                </div>
            </div>
        @endif
    </div>
</body>
</html>
