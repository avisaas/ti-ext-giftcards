<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Components;

use Igniter\Main\Traits\ConfigurableComponent;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;
use RossiniPaolo\GiftCards\Models\Settings;

class GiftCardBalance extends Component
{
    use ConfigurableComponent;

    public static function componentMeta(): array
    {
        return [
            'code' => 'rossinipaolo-giftcards::balance',
            'name' => 'rossinipaolo.giftcards::default.components.balance_title',
            'description' => 'rossinipaolo.giftcards::default.components.balance_desc',
        ];
    }

    #[Override]
    public function render(): View
    {
        return view('rossinipaolo.giftcards::components.balance', [
            'requirePin' => Settings::requirePin(),
            'storefrontSlug' => Settings::storefrontSlug(),
        ]);
    }
}
