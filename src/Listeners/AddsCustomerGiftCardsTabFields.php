<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Listeners;

use Igniter\Admin\Widgets\Form;
use Igniter\User\Models\Customer;

class AddsCustomerGiftCardsTabFields
{
    public function __invoke(Form $form): void
    {
        if (!$form->model instanceof Customer || !$form->model->exists) {
            return;
        }

        $form->addTabFields([
            '_giftcards_wallet' => [
                'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_customer_giftcards',
                'type' => 'partial',
                'path' => 'rossinipaolo.giftcards::_partials.admin.customer_giftcards',
                'context' => ['edit', 'preview'],
            ],
        ]);
    }
}
