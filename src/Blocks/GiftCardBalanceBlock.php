<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Blocks;

use Igniter\Main\Classes\BaseBlock;
use Override;
use RossiniPaolo\GiftCards\Models\Settings;

class GiftCardBalanceBlock extends BaseBlock
{
    #[Override]
    public function blockDetails(): array
    {
        return [
            'code' => 'gift-card-balance',
            'name' => 'rossinipaolo.giftcards::default.components.balance_title',
            'description' => 'rossinipaolo.giftcards::default.components.balance_desc',
            'icon' => 'fa fa-wallet',
        ];
    }

    #[Override]
    public function resolve(array $settings): array
    {
        return array_merge($settings, [
            'requirePin' => Settings::requirePin(),
            'storefrontSlug' => Settings::storefrontSlug(),
        ]);
    }

    #[Override]
    public function render(string $viewNamespace, array $block): string
    {
        $data = array_merge($this->resolve($block['settings'] ?? []), $block['data'] ?? []);

        return view('rossinipaolo.giftcards::blocks.balance', $data)->render();
    }
}
