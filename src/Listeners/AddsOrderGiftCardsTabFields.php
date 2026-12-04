<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Listeners;

use Igniter\Admin\Widgets\Form;
use Igniter\Cart\Models\Order;

class AddsOrderGiftCardsTabFields
{
    public function __invoke(Form $form): void
    {
        if (!$form->model instanceof Order || !$form->model->exists) {
            return;
        }

        $form->addTabFields([
            '_order_giftcards' => [
                'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_order_giftcards',
                'type' => 'partial',
                'path' => 'rossinipaolo.giftcards::_partials.admin.order_giftcards',
                'context' => ['edit', 'preview'],
            ],
        ]);
    }
}
