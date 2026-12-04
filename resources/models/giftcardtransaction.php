<?php

declare(strict_types=1);

$config['list']['filter'] = [
    'search' => [
        'prompt' => 'lang:rossinipaolo.giftcards::default.admin.text_filter_transactions',
        'mode' => 'all',
    ],
    'scopes' => [
        'type' => [
            'label' => 'lang:igniter::admin.label_type',
            'type' => 'select',
            'conditions' => 'type = :filtered',
            'options' => [
                'issue' => 'lang:rossinipaolo.giftcards::default.transaction_types.issue',
                'claim_to_wallet' => 'lang:rossinipaolo.giftcards::default.transaction_types.claim_to_wallet',
                'redeem' => 'lang:rossinipaolo.giftcards::default.transaction_types.redeem',
                'refund' => 'lang:rossinipaolo.giftcards::default.transaction_types.refund',
                'adjust' => 'lang:rossinipaolo.giftcards::default.transaction_types.adjust',
                'void' => 'lang:rossinipaolo.giftcards::default.transaction_types.void',
            ],
        ],
        'created_at' => [
            'label' => 'lang:igniter::admin.text_filter_date',
            'type' => 'daterange',
            'conditions' => 'created_at >= CAST(:filtered_start AS DATE) AND created_at <= DATE_ADD(CAST(:filtered_end AS DATE), INTERVAL 1 DAY)',
        ],
    ],
];

$config['list']['toolbar'] = [
    'buttons' => [
        'back' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.button_back_giftcards',
            'class' => 'btn btn-default',
            'href' => 'rossinipaolo/giftcards/giftcards',
        ],
    ],
];

$config['list']['columns'] = [
    'transaction_id' => [
        'label' => 'lang:igniter::admin.column_id',
        'type' => 'number',
    ],
    'card_code' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_code',
        'type' => 'text',
    ],
    'customer_name' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.column_customer',
        'type' => 'text',
    ],
    'type_label' => [
        'label' => 'lang:igniter::admin.label_type',
        'type' => 'text',
    ],
    'amount' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.column_amount',
        'type' => 'currency',
    ],
    'balance_after' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.column_balance_after',
        'type' => 'currency',
    ],
    'order_id' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_order_id',
        'type' => 'text',
        'searchable' => true,
    ],
    'reference' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.column_reference',
        'type' => 'text',
        'searchable' => true,
    ],
    'note' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.column_note',
        'type' => 'text',
        'searchable' => true,
    ],
    'created_at' => [
        'label' => 'lang:igniter::admin.column_date_added',
        'type' => 'datetime',
    ],
];

return $config;
