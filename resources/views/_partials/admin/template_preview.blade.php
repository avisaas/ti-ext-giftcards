@php
    /** @var \RossiniPaolo\GiftCards\Models\GiftCardTemplate $tpl */
    $tpl = $formModel;
    $design = $tpl->toFrontendPayload();
@endphp
<div class="mb-3" style="max-width:520px;">
    @include('rossinipaolo.giftcards::_partials.gift_card_visual', [
        'design' => $design,
        'amount' => 50,
        'code' => 'GC-ABCD-1234-EFGH',
        'recipient' => 'Alex Morgan',
        'sender' => 'Paolo',
        'message' => $design['default_message'] ?: '',
        'showCode' => true,
    ])
</div>
