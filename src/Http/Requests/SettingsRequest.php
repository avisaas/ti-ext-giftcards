<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Http\Requests;

use Igniter\System\Classes\FormRequest;
use Override;

class SettingsRequest extends FormRequest
{
    #[Override]
    public function attributes(): array
    {
        return [
            'storefront_slug' => lang('rossinipaolo.giftcards::default.settings.label_storefront_slug'),
            'min_amount' => lang('rossinipaolo.giftcards::default.settings.label_min_amount'),
            'max_amount' => lang('rossinipaolo.giftcards::default.settings.label_max_amount'),
            'preset_amounts' => lang('rossinipaolo.giftcards::default.settings.label_preset_amounts'),
            'code_prefix' => lang('rossinipaolo.giftcards::default.settings.label_code_prefix'),
            'default_expiry_days' => lang('rossinipaolo.giftcards::default.settings.label_default_expiry_days'),
        ];
    }

    public function rules(): array
    {
        return [
            'enable_giftcards' => ['required', 'boolean'],
            'storefront_slug' => ['required', 'string', 'regex:/^[a-z0-9\-\/]+$/i', 'max:64'],
            'min_amount' => ['required', 'numeric', 'min:1'],
            'max_amount' => ['required', 'numeric', 'gte:min_amount'],
            'preset_amounts' => ['required', 'string', 'max:255'],
            'allow_custom_amount' => ['required', 'boolean'],
            'allow_custom_upload' => ['required', 'boolean'],
            'code_prefix' => ['required', 'alpha_num', 'between:2,6'],
            'require_pin' => ['required', 'boolean'],
            'default_expiry_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'show_in_cartbox' => ['required', 'boolean'],
            'show_in_checkout' => ['required', 'boolean'],
            'show_in_account' => ['required', 'boolean'],
            'allow_giftcard_to_buy_giftcard' => ['required', 'boolean'],
            'exclude_coupons_on_giftcards' => ['required', 'boolean'],
            'skip_delivery_for_giftcard_only' => ['required', 'boolean'],
            'disallow_cod_for_purchase' => ['required', 'boolean'],
            'activation_mode' => ['required', 'in:payment_processed,completed_status'],
            'auto_refund_on_cancel' => ['required', 'boolean'],
        ];
    }
}
