@php
    $design = $design ?? (isset($card) && $card instanceof \RossiniPaolo\GiftCards\Models\GiftCard ? $card->resolvedDesign() : []);
    $bg1 = $design['bg_primary'] ?? '#181412';
    $bg2 = $design['bg_secondary'] ?? '#3B2C1A';
    $accent = $design['accent_color'] ?? '#EAB308';
    $textColor = $design['text_color'] ?? '#FFFFFF';
    $pattern = $design['pattern'] ?? 'gold_foil';
    $fontStyle = $design['font_style'] ?? 'serif';
    $headline = $design['headline'] ?? lang('rossinipaolo.giftcards::default.text_gift_card');
    $badge = $design['badge_text'] ?? 'GIFT CARD';
    $coverUrl = $design['cover_image_url'] ?? null;
    $artwork = $design['artwork_svg'] ?? 'gift';

    $amountVal = $amount ?? (isset($card) ? (float) $card->balance : 50.0);
    $showCode = $showCode ?? true;
    $displayCode = isset($card) ? ($showCode ? $card->code : $card->maskedCode()) : ($code ?? 'GC-****-****-****');
    $recipientName = $recipient ?? ($card->recipient_name ?? '');
    $senderName = $sender ?? ($card->sender_name ?? '');
    $messageText = $message ?? ($card->personal_message ?? '');
    $siteName = setting('site_name', 'TastyIgniter');

    $fontCss = match ($fontStyle) {
        'serif' => 'Georgia, "Times New Roman", serif',
        'mono' => '"JetBrains Mono", "Courier New", monospace',
        'display' => '"Trebuchet MS", system-ui, sans-serif',
        default => 'Inter, system-ui, -apple-system, sans-serif',
    };

    $svgIcons = [
        'crown' => '<path d="M3 18h18v2H3v-2zm0-2l2-9 5 4 2-6 2 6 5-4 2 9H3z"/>',
        'cake' => '<path d="M12 2c1.1 0 2 .9 2 2 0 .74-.4 1.38-1 1.72V7h5a2 2 0 0 1 2 2v3H4V9a2 2 0 0 1 2-2h5V5.72A1.99 1.99 0 0 1 10 4c0-1.1.9-2 2-2zm-8 12h16v6H4v-6z"/>',
        'snowflake' => '<path d="M11 2h2v4.17l2.59-2.58 1.41 1.41L13 9v2h2l3.99-4 1.41 1.41L17.83 11H22v2h-4.17l2.57 2.59-1.41 1.41L15 13h-2v2l4 3.99-1.41 1.41L13 17.83V22h-2v-4.17l-2.59 2.57-1.41-1.41L11 15v-2H9l-3.99 4-1.41-1.41L6.17 13H2v-2h4.17L3.6 8.41 5.01 7 9 11h2V9L7 5.01 8.41 3.6 11 6.17V2z"/>',
        'heart' => '<path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>',
        'leaf' => '<path d="M17 8C8 10 5.9 16.17 3.82 21.34l1.89.66l.95-2.3c.48.17.98.3 1.34.3C19 20 22 3 22 3c-1 2-8 2.25-13 3.25S2 11.5 2 13.5s1.75 3.75 1.75 3.75C7 8 17 8 17 8z"/>',
        'utensils' => '<path d="M11 9H9V2H7v7H5V2H3v7c0 2.12 1.66 3.84 3.75 3.97V22h2.5v-9.03C11.34 12.84 13 11.12 13 9V2h-2v7zm5-3v8h2.5v8H21V2c-2.76 0-5 2.24-5 4z"/>',
        'sparkles' => '<path d="M12 2l2.09 6.26L20 10l-5.91 1.74L12 18l-2.09-6.26L4 10l5.91-1.74L12 2zm7 13l1.04 3.13L23 19l-2.96.87L19 23l-1.04-3.13L15 19l2.96-.87L19 15z"/>',
        'award' => '<path d="M12 2a7 7 0 1 0 0 14 7 7 0 0 0 0-14zm-3 13.9V22l3-1.5L15 22v-6.1a8.9 8.9 0 0 1-6 0z"/>',
        'camera' => '<path d="M9 3L7.17 5H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2h-3.17L15 3H9zm3 15c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5z"/>',
        'gift' => '<path d="M20 6h-2.18c.11-.31.18-.65.18-1a2.996 2.996 0 0 0-5.5-1.65l-.5.67-.5-.68C10.96 2.54 10.05 2 9 2 7.34 2 6 3.34 6 5c0 .35.07.69.18 1H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-5-2c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zM9 4c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm11 15H4v-2h16v2zm0-5H4V8h5.08L7 10.83 8.62 12 11 8.76l1-1.36 1 1.36L15.38 12 17 10.83 14.92 8H20v6z"/>',
    ];
    $iconPath = $svgIcons[$artwork] ?? $svgIcons['gift'];
@endphp
<div
    class="gc-visual-card gc-pattern-{{ e($pattern) }}"
    style="position:relative;overflow:hidden;border-radius:18px;padding:24px;min-height:240px;display:flex;flex-direction:column;justify-content:space-between;background:linear-gradient(135deg, {{ e($bg1) }}, {{ e($bg2) }});color:{{ e($textColor) }};font-family:{{ $fontCss }};box-shadow:0 20px 42px rgba(15,23,42,.24);border:1px solid rgba(255,255,255,.16);"
>
    @if(!empty($coverUrl))
        <div style="position:absolute;inset:0;background-image:url('{{ e($coverUrl) }}');background-size:cover;background-position:center;z-index:0;"></div>
        <div style="position:absolute;inset:0;background:linear-gradient(135deg, rgba(15,23,42,.78) 0%, rgba(15,23,42,.42) 55%, rgba(15,23,42,.78) 100%);z-index:1;"></div>
    @endif

    <div style="position:absolute;top:-45px;right:-45px;width:180px;height:180px;border-radius:999px;background:{{ e($accent) }};opacity:.16;z-index:1;pointer-events:none;"></div>
    <div style="position:absolute;bottom:-60px;left:-30px;width:150px;height:150px;border-radius:999px;background:{{ e($accent) }};opacity:.12;z-index:1;pointer-events:none;"></div>

    <div style="position:relative;z-index:2;display:flex;justify-content:space-between;align-items:flex-start;gap:12px;">
        <div>
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                <span style="display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:8px;background:rgba(255,255,255,.16);color:{{ e($accent) }};">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor">{!! $iconPath !!}</svg>
                </span>
                <span style="font-size:13px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;opacity:.9;">{{ $siteName }}</span>
            </div>
            @if($badge !== '')
                <span style="display:inline-block;padding:3px 10px;border-radius:999px;font-size:10px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;background:{{ e($accent) }};color:#111827;">{{ $badge }}</span>
            @endif
        </div>

        <div style="text-align:right;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:.08em;opacity:.75;">@lang('rossinipaolo.giftcards::default.studio.value_label')</div>
            <div style="font-size:28px;font-weight:800;line-height:1.1;color:{{ e($accent) }};">{{ currency_format($amountVal) }}</div>
        </div>
    </div>

    <div style="position:relative;z-index:2;margin:18px 0 14px;">
        <div style="font-size:22px;font-weight:800;line-height:1.2;margin-bottom:6px;">{{ $headline }}</div>
        @if($messageText !== '')
            <p style="margin:0;font-size:13px;line-height:1.45;opacity:.88;max-width:460px;">"{{ $messageText }}"</p>
        @endif
    </div>

    <div style="position:relative;z-index:2;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:10px;padding-top:12px;border-top:1px solid rgba(255,255,255,.18);">
        <div style="font-size:12px;line-height:1.4;opacity:.9;">
            @if($recipientName !== '')
                <div><strong>@lang('rossinipaolo.giftcards::default.studio.to_short'):</strong> {{ $recipientName }}</div>
            @endif
            @if($senderName !== '')
                <div><strong>@lang('rossinipaolo.giftcards::default.studio.from_short'):</strong> {{ $senderName }}</div>
            @endif
        </div>
        <div style="font-family:'Courier New',monospace;font-size:13px;font-weight:700;letter-spacing:.08em;padding:6px 12px;border-radius:8px;background:rgba(15,23,42,.55);color:#FFFFFF;border:1px solid rgba(255,255,255,.2);">
            {{ $displayCode }}
        </div>
    </div>
</div>
