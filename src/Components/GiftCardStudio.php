<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Components;

use Igniter\Main\Traits\ConfigurableComponent;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;
use RossiniPaolo\GiftCards\Models\GiftCardTemplate;
use RossiniPaolo\GiftCards\Models\Settings;

class GiftCardStudio extends Component
{
    use ConfigurableComponent;

    public static function componentMeta(): array
    {
        return [
            'code' => 'rossinipaolo-giftcards::studio',
            'name' => 'rossinipaolo.giftcards::default.components.studio_title',
            'description' => 'rossinipaolo.giftcards::default.components.studio_desc',
        ];
    }

    #[Override]
    public function render(): View
    {
        $templates = GiftCardTemplate::query()
            ->where('status', true)
            ->orderBy('priority')
            ->orderBy('template_id')
            ->get();

        return view('rossinipaolo.giftcards::components.studio', [
            'templates' => $templates,
            'presets' => Settings::presetAmounts(),
            'minAmount' => Settings::minAmount(),
            'maxAmount' => Settings::maxAmount(),
            'allowCustomAmount' => Settings::allowCustomAmount(),
            'allowCustomUpload' => Settings::allowCustomUpload(),
            'supportedLocales' => (array) config('giftcards.supported_locales', ['en' => 'English', 'it' => 'Italiano']),
            'storefrontSlug' => Settings::storefrontSlug(),
        ]);
    }
}
