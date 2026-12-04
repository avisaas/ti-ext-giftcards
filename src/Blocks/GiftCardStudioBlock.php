<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Blocks;

use Igniter\Main\Classes\BaseBlock;
use Override;
use RossiniPaolo\GiftCards\Models\GiftCardTemplate;
use RossiniPaolo\GiftCards\Models\Settings;

class GiftCardStudioBlock extends BaseBlock
{
    #[Override]
    public function blockDetails(): array
    {
        return [
            'code' => 'gift-card-studio',
            'name' => 'rossinipaolo.giftcards::default.components.studio_title',
            'description' => 'rossinipaolo.giftcards::default.components.studio_desc',
            'icon' => 'fa fa-gift',
        ];
    }

    #[Override]
    public function resolve(array $settings): array
    {
        return array_merge($settings, [
            'templates' => GiftCardTemplate::query()->where('status', true)->orderBy('priority')->orderBy('template_id')->get(),
            'presets' => Settings::presetAmounts(),
            'minAmount' => Settings::minAmount(),
            'maxAmount' => Settings::maxAmount(),
            'allowCustomAmount' => Settings::allowCustomAmount(),
            'allowCustomUpload' => Settings::allowCustomUpload(),
            'supportedLocales' => (array) config('giftcards.supported_locales', ['en' => 'English', 'it' => 'Italiano']),
            'storefrontSlug' => Settings::storefrontSlug(),
        ]);
    }

    #[Override]
    public function render(string $viewNamespace, array $block): string
    {
        $data = array_merge($this->resolve($block['settings'] ?? []), $block['data'] ?? []);

        return view('rossinipaolo.giftcards::blocks.studio', $data)->render();
    }
}
