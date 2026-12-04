<?php

declare(strict_types=1);

return [
    'form' => [
        'toolbar' => [
            'buttons' => [
                'save' => [
                    'label' => 'lang:igniter::admin.button_save',
                    'class' => 'btn btn-primary',
                    'data-request' => 'onSave',
                ],
                'saveClose' => [
                    'label' => 'lang:igniter::admin.button_save_close',
                    'class' => 'btn btn-default',
                    'data-request' => 'onSave',
                    'data-request-data' => 'close:1',
                ],
            ],
        ],
        'fields' => [
            'enable_giftcards' => [
                'label' => 'lang:rossinipaolo.giftcards::default.settings.label_enable_giftcards',
                'type' => 'switch',
                'span' => 'left',
                'default' => true,
            ],
            'storefront_slug' => [
                'label' => 'lang:rossinipaolo.giftcards::default.settings.label_storefront_slug',
                'type' => 'text',
                'span' => 'right',
                'default' => 'gift-cards',
                'comment' => 'lang:rossinipaolo.giftcards::default.settings.help_storefront_slug',
            ],
        ],
        'tabs' => [
            'fields' => [
                'min_amount' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_denominations',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_min_amount',
                    'type' => 'currency',
                    'span' => 'left',
                    'default' => 5,
                ],
                'max_amount' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_denominations',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_max_amount',
                    'type' => 'currency',
                    'span' => 'right',
                    'default' => 1000,
                ],
                'preset_amounts' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_denominations',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_preset_amounts',
                    'type' => 'text',
                    'span' => 'left',
                    'default' => '15, 25, 50, 100, 150',
                    'comment' => 'lang:rossinipaolo.giftcards::default.settings.help_preset_amounts',
                ],
                'code_prefix' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_denominations',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_code_prefix',
                    'type' => 'text',
                    'span' => 'right',
                    'default' => 'GC',
                ],
                'allow_custom_amount' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_denominations',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_allow_custom_amount',
                    'type' => 'switch',
                    'span' => 'left',
                    'default' => true,
                ],
                'allow_custom_upload' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_denominations',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_allow_custom_upload',
                    'type' => 'switch',
                    'span' => 'right',
                    'default' => true,
                ],
                'default_expiry_days' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_denominations',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_default_expiry_days',
                    'type' => 'number',
                    'span' => 'left',
                    'default' => 365,
                    'comment' => 'lang:rossinipaolo.giftcards::default.settings.help_default_expiry_days',
                ],
                'require_pin' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_denominations',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_require_pin',
                    'type' => 'switch',
                    'span' => 'right',
                    'default' => false,
                ],

                // Tab: Cart & Checkout Integration
                'show_in_cartbox' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_integration',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_show_in_cartbox',
                    'type' => 'switch',
                    'span' => 'left',
                    'default' => true,
                ],
                'show_in_checkout' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_integration',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_show_in_checkout',
                    'type' => 'switch',
                    'span' => 'right',
                    'default' => true,
                ],
                'show_in_account' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_integration',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_show_in_account',
                    'type' => 'switch',
                    'span' => 'left',
                    'default' => true,
                ],
                'skip_delivery_for_giftcard_only' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_integration',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_skip_delivery',
                    'type' => 'switch',
                    'span' => 'right',
                    'default' => true,
                ],
                'allow_giftcard_to_buy_giftcard' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_integration',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_allow_gc_buy_gc',
                    'type' => 'switch',
                    'span' => 'left',
                    'default' => false,
                ],
                'exclude_coupons_on_giftcards' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_integration',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_exclude_coupons',
                    'type' => 'switch',
                    'span' => 'right',
                    'default' => true,
                ],
                'disallow_cod_for_purchase' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_integration',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_disallow_cod',
                    'type' => 'switch',
                    'span' => 'left',
                    'default' => false,
                    'comment' => 'lang:rossinipaolo.giftcards::default.settings.help_disallow_cod',
                ],
                'activation_mode' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_integration',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_activation_mode',
                    'type' => 'select',
                    'span' => 'right',
                    'default' => 'payment_processed',
                    'options' => [
                        'payment_processed' => 'lang:rossinipaolo.giftcards::default.settings.activation_payment_processed',
                        'completed_status' => 'lang:rossinipaolo.giftcards::default.settings.activation_completed_status',
                    ],
                ],
                'auto_refund_on_cancel' => [
                    'tab' => 'lang:rossinipaolo.giftcards::default.settings.tab_integration',
                    'label' => 'lang:rossinipaolo.giftcards::default.settings.label_auto_refund_on_cancel',
                    'type' => 'switch',
                    'span' => 'left',
                    'default' => true,
                ],
            ],
        ],
    ],
];
