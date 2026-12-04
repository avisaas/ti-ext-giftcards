subject = "@lang('rossinipaolo.giftcards::default.mail.buyer_subject') | {{ $site_name }}"
==
@lang('rossinipaolo.giftcards::default.mail.buyer_intro', ['order' => $order_number])

@lang('rossinipaolo.giftcards::default.admin.label_initial_balance'): {{ $card_amount }}
@lang('rossinipaolo.giftcards::default.admin.label_code'): {{ $card_code }}
@lang('rossinipaolo.giftcards::default.admin.label_recipient_name'): {{ $recipient_name }} ({{ $recipient_email }})

@lang('rossinipaolo.giftcards::default.mail.view_print_link'): {{ $view_url }}
@lang('rossinipaolo.giftcards::default.mail.btn_print_card'): {{ $print_url }}
==
<div style="font-family:Inter,Arial,sans-serif;max-width:600px;margin:0 auto;">
    <h2 style="color:#111827;">@lang('rossinipaolo.giftcards::default.mail.buyer_heading')</h2>
    <p style="font-size:15px;color:#374151;">@lang('rossinipaolo.giftcards::default.mail.buyer_intro', ['order' => $order_number])</p>

    <div style="margin:20px 0;padding:18px;border:1px solid #e5e7eb;border-radius:12px;background:#f9fafb;">
        <p style="margin:4px 0;"><strong>@lang('rossinipaolo.giftcards::default.admin.label_code'):</strong> <code>{{ $card_code }}</code></p>
        <p style="margin:4px 0;"><strong>@lang('rossinipaolo.giftcards::default.admin.label_initial_balance'):</strong> {{ $card_amount }}</p>
        <p style="margin:4px 0;"><strong>@lang('rossinipaolo.giftcards::default.admin.label_recipient_name'):</strong> {{ $recipient_name }} @if($recipient_email) ({{ $recipient_email }}) @endif</p>
        @if($scheduled_send_at)
            <p style="margin:4px 0;"><strong>@lang('rossinipaolo.giftcards::default.admin.label_scheduled_send_at'):</strong> {{ $scheduled_send_at }}</p>
        @endif
    </div>

    <p style="text-align:center;margin:20px 0;">
        @partial('button', ['url' => $print_url, 'type' => 'primary'])
            @lang('rossinipaolo.giftcards::default.mail.btn_print_card')
        @endpartial
    </p>
<p style="text-align:center;font-size:13px;">
<a href="{{ $view_url }}" style="color:#2563eb;">@lang('rossinipaolo.giftcards::default.mail.btn_view_card')</a>
</p>
</div>
