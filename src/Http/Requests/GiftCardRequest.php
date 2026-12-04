<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Http\Requests;

use Igniter\System\Classes\FormRequest;
use Illuminate\Validation\Rule;
use Override;
use RossiniPaolo\GiftCards\Models\GiftCard;

class GiftCardRequest extends FormRequest
{
    #[Override]
    public function attributes(): array
    {
        return [
            'code' => lang('rossinipaolo.giftcards::default.admin.label_code'),
            'initial_balance' => lang('rossinipaolo.giftcards::default.admin.label_initial_balance'),
            'balance' => lang('rossinipaolo.giftcards::default.admin.label_balance'),
            'template_id' => lang('rossinipaolo.giftcards::default.admin.label_template'),
            'location_id' => lang('rossinipaolo.giftcards::default.admin.label_location'),
            'status' => lang('igniter::admin.label_status'),
            'delivery_mode' => lang('rossinipaolo.giftcards::default.admin.label_delivery_mode'),
            'locale' => lang('rossinipaolo.giftcards::default.admin.label_locale'),
            'recipient_name' => lang('rossinipaolo.giftcards::default.admin.label_recipient_name'),
            'recipient_email' => lang('rossinipaolo.giftcards::default.admin.label_recipient_email'),
            'sender_name' => lang('rossinipaolo.giftcards::default.admin.label_sender_name'),
            'personal_message' => lang('rossinipaolo.giftcards::default.admin.label_personal_message'),
            'scheduled_send_at' => lang('rossinipaolo.giftcards::default.admin.label_scheduled_send_at'),
            'expires_at' => lang('rossinipaolo.giftcards::default.admin.label_expires_at'),
        ];
    }

    public function rules(): array
    {
        $recordId = $this->getRecordId();

        return [
            'code' => [
                'nullable',
                'string',
                'max:40',
                Rule::unique(GiftCard::class, 'code')->ignore($recordId, 'gift_card_id'),
            ],
            'initial_balance' => ['required', 'numeric', 'min:0.01'],
            'balance' => ['nullable', 'numeric', 'min:0'],
            'template_id' => ['nullable', 'integer'],
            'location_id' => ['nullable', 'integer'],
            'status' => ['required', 'string', Rule::in(array_keys(GiftCard::statusOptions()))],
            'delivery_mode' => ['required', 'string', Rule::in(array_keys(GiftCard::deliveryModeOptions()))],
            'locale' => ['required', 'string', 'max:16'],
            'recipient_name' => ['nullable', 'string', 'max:120'],
            'recipient_email' => ['nullable', 'email:filter', 'max:160'],
            'sender_name' => ['nullable', 'string', 'max:120'],
            'sender_email' => ['nullable', 'email:filter', 'max:160'],
            'personal_message' => ['nullable', 'string', 'max:1000'],
            'scheduled_send_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'pin_input' => ['nullable', 'string', 'min:4', 'max:12'],
            'send_email_now' => ['nullable', 'boolean'],
        ];
    }
}
