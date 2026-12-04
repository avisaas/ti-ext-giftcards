<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Http\Requests;

use Igniter\System\Classes\FormRequest;
use Illuminate\Validation\Rule;
use Override;
use RossiniPaolo\GiftCards\Models\GiftCardTemplate;

class GiftCardTemplateRequest extends FormRequest
{
    #[Override]
    public function attributes(): array
    {
        return [
            'name' => lang('igniter::admin.label_name'),
            'code' => lang('rossinipaolo.giftcards::default.admin.label_template_code'),
            'category' => lang('rossinipaolo.giftcards::default.admin.label_category'),
            'bg_primary' => lang('rossinipaolo.giftcards::default.admin.label_bg_primary'),
            'bg_secondary' => lang('rossinipaolo.giftcards::default.admin.label_bg_secondary'),
            'accent_color' => lang('rossinipaolo.giftcards::default.admin.label_accent_color'),
            'text_color' => lang('rossinipaolo.giftcards::default.admin.label_text_color'),
        ];
    }

    public function rules(): array
    {
        $recordId = $this->getRecordId();

        return [
            'name' => ['required', 'string', 'between:2,160'],
            'code' => [
                'required',
                'string',
                'alpha_dash',
                'max:64',
                Rule::unique(GiftCardTemplate::class, 'code')->ignore($recordId, 'template_id'),
            ],
            'category' => ['required', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_headline' => ['nullable', 'string', 'max:160'],
            'default_message' => ['nullable', 'string', 'max:1000'],
            'badge_text' => ['nullable', 'string', 'max:64'],
            'design_type' => ['required', 'string', 'in:preset,custom_upload,svg_art'],
            'background_type' => ['required', 'string', 'in:gradient,image,pattern'],
            'bg_primary' => ['required', 'string', 'max:64'],
            'bg_secondary' => ['required', 'string', 'max:64'],
            'accent_color' => ['required', 'string', 'max:64'],
            'text_color' => ['required', 'string', 'max:64'],
            'pattern' => ['nullable', 'string', 'max:48'],
            'font_style' => ['required', 'string', 'in:serif,sans,display,mono'],
            'artwork_svg' => ['nullable', 'string', 'max:64'],
            'cover_image' => ['nullable', 'string', 'max:255'],
            'translations' => ['nullable', 'array'],
            'allow_custom_design' => ['boolean'],
            'is_featured' => ['boolean'],
            'priority' => ['nullable', 'integer'],
            'status' => ['boolean'],
        ];
    }
}
