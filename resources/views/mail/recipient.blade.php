subject = "{{ $sender_name }} @lang('rossinipaolo.giftcards::default.mail.recipient_subject') | {{ $site_name }}"
==
@lang('rossinipaolo.giftcards::default.mail.greeting') {{ $recipient_name }},

{{ $sender_name }} @lang('rossinipaolo.giftcards::default.mail.recipient_intro', ['site' => $site_name])

@lang('rossinipaolo.giftcards::default.admin.label_initial_balance'): {{ $card_amount }}
@lang('rossinipaolo.giftcards::default.admin.label_code'): {{ $card_code }}
@lang('rossinipaolo.giftcards::default.admin.label_expires_at'): {{ $expires_at }}

@if($personal_message)
"{{ $personal_message }}"
@endif

@lang('rossinipaolo.giftcards::default.mail.view_print_link'): {{ $view_url }}
@lang('rossinipaolo.giftcards::default.mail.claim_link'): {{ $claim_url }}
==
<div style="font-family:Inter,Arial,sans-serif;max-width:600px;margin:0 auto;">
    <p style="font-size:16px;color:#111827;">@lang('rossinipaolo.giftcards::default.mail.greeting') <strong>{{ $recipient_name }}</strong>,</p>
    <p style="font-size:15px;color:#374151;"><strong>{{ $sender_name }}</strong> @lang('rossinipaolo.giftcards::default.mail.recipient_intro', ['site' => $site_name])</p>

    <div style="margin:24px 0;border-radius:16px;padding:24px;background:linear-gradient(135deg, {{ $bg_primary }}, {{ $bg_secondary }});color:{{ $text_color }};">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <span style="display:inline-block;padding:4px 10px;border-radius:999px;background:{{ $accent_color }};color:#111827;font-size:11px;font-weight:800;letter-spacing:0.08em;">{{ $card_badge }}</span>
            <span style="float:right;font-size:26px;font-weight:800;color:{{ $accent_color }};">{{ $card_amount }}</span>
        </div>
        <h2 style="margin:12px 0 8px;font-size:22px;color:{{ $text_color }};">{{ $card_headline }}</h2>
        @if($personal_message)
            <p style="margin:0 0 16px;font-size:14px;line-height:1.5;opacity:0.9;">"{{ $personal_message }}"</p>
        @endif
        <div style="margin-top:16px;padding:12px 16px;border-radius:10px;background:rgba(0,0,0,0.45);font-family:monospace;font-size:18px;font-weight:700;letter-spacing:0.08em;text-align:center;color:#ffffff;">
            {{ $card_code }}
        </div>
        <div style="margin-top:10px;font-size:12px;opacity:0.8;">
            @lang('rossinipaolo.giftcards::default.admin.label_expires_at'): {{ $expires_at }}
        </div>
    </div>

    <p style="text-align:center;margin:24px 0;">
        @partial('button', ['url' => $claim_url, 'type' => 'primary'])
            @lang('rossinipaolo.giftcards::default.mail.btn_claim_wallet')
        @endpartial
    </p>

<p style="text-align:center;font-size:13px;color:#6b7280;">
<a href="{{ $view_url }}" style="color:#2563eb;">@lang('rossinipaolo.giftcards::default.mail.btn_view_card')</a>
&nbsp;·&nbsp;
<a href="{{ $print_url }}" style="color:#2563eb;">@lang('rossinipaolo.giftcards::default.mail.btn_print_card')</a>
</p>
</div>
