<?php

declare(strict_types=1);

use Igniter\Local\Models\Location;
use RossiniPaolo\GiftCards\Models\GiftCard;
use RossiniPaolo\GiftCards\Models\GiftCardTemplate;

$config['list']['filter'] = [
    'search' => [
        'prompt' => 'lang:rossinipaolo.giftcards::default.admin.text_filter_search',
        'mode' => 'all',
    ],
    'scopes' => [
        'status' => [
            'label' => 'lang:igniter::admin.text_filter_status',
            'type' => 'select',
            'conditions' => 'status = :filtered',
            'options' => [GiftCard::class, 'statusOptions'],
        ],
        'template' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_template',
            'type' => 'select',
            'conditions' => 'template_id = :filtered',
            'options' => [GiftCardTemplate::class, 'getDropdownOptions'],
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
        'create' => [
            'label' => 'lang:igniter::admin.button_new',
            'class' => 'btn btn-primary',
            'href' => 'rossinipaolo/giftcards/giftcards/create',
        ],
        'templates' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.button_templates',
            'class' => 'btn btn-default',
            'href' => 'rossinipaolo/giftcards/templates',
        ],
        'transactions' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.button_transactions',
            'class' => 'btn btn-default',
            'href' => 'rossinipaolo/giftcards/transactions',
        ],
    ],
];

$config['list']['bulkActions'] = [
    'delete' => [
        'label' => 'lang:igniter::admin.button_delete',
        'class' => 'btn btn-light text-danger',
        'data-request-confirm' => 'lang:igniter::admin.alert_warning_confirm',
    ],
];

$config['list']['columns'] = [
    'edit' => [
        'type' => 'button',
        'iconCssClass' => 'fa fa-pencil',
        'attributes' => [
            'class' => 'btn btn-edit',
            'href' => 'rossinipaolo/giftcards/giftcards/edit/{gift_card_id}',
        ],
    ],
    'code' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_code',
        'type' => 'text',
        'searchable' => true,
    ],
    'initial_balance' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_initial_balance',
        'type' => 'currency',
    ],
    'balance' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_balance',
        'type' => 'currency',
    ],
    'status' => [
        'label' => 'lang:igniter::admin.label_status',
        'type' => 'text',
    ],
    'recipient_name' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_recipient_name',
        'type' => 'text',
        'searchable' => true,
    ],
    'recipient_email' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_recipient_email',
        'type' => 'text',
        'searchable' => true,
    ],
    'order_id' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_order_id',
        'type' => 'text',
        'searchable' => true,
    ],
    'expires_at' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_expires_at',
        'type' => 'date',
    ],
    'created_at' => [
        'label' => 'lang:igniter::admin.column_date_added',
        'type' => 'datesince',
    ],
];

$config['form']['toolbar'] = [
    'buttons' => [
        'save' => [
            'label' => 'lang:igniter::admin.button_save',
            'context' => ['create', 'edit'],
            'partial' => 'form/toolbar_save_button',
            'class' => 'btn btn-primary',
            'data-request' => 'onSave',
            'data-progress-indicator' => 'igniter::admin.text_saving',
        ],
        'resend' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.button_resend_email',
            'context' => ['edit'],
            'class' => 'btn btn-outline-primary',
            'data-request' => 'onResendEmail',
            'data-progress-indicator' => 'igniter::admin.text_loading',
        ],
        'void_card' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.button_void_card',
            'context' => ['edit'],
            'class' => 'btn btn-outline-warning',
            'data-request' => 'onVoidCard',
            'data-request-confirm' => 'lang:rossinipaolo.giftcards::default.admin.confirm_void_card',
        ],
        'delete' => [
            'label' => 'lang:igniter::admin.button_icon_delete',
            'class' => 'btn btn-danger',
            'data-request' => 'onDelete',
            'data-request-data' => "_method:'DELETE'",
            'data-request-confirm' => 'lang:igniter::admin.alert_warning_confirm',
            'data-progress-indicator' => 'igniter::admin.text_deleting',
            'context' => ['edit'],
        ],
    ],
];

$config['form']['tabs'] = [
    'defaultTab' => 'lang:rossinipaolo.giftcards::default.admin.tab_general',
    'fields' => [
        'code' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_code',
            'type' => 'text',
            'span' => 'left',
            'comment' => 'lang:rossinipaolo.giftcards::default.admin.help_code',
        ],
        'status' => [
            'label' => 'lang:igniter::admin.label_status',
            'type' => 'select',
            'span' => 'right',
            'default' => GiftCard::STATUS_ACTIVE,
            'options' => [GiftCard::class, 'statusOptions'],
        ],
        'initial_balance' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_initial_balance',
            'type' => 'currency',
            'span' => 'left',
            'default' => 50,
        ],
        'balance' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_balance',
            'type' => 'currency',
            'span' => 'right',
            'context' => ['edit', 'preview'],
            'attributes' => [
                'readonly' => true,
            ],
            'comment' => 'lang:rossinipaolo.giftcards::default.admin.help_balance_readonly',
        ],
        'template_id' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_template',
            'type' => 'select',
            'span' => 'left',
            'options' => [GiftCardTemplate::class, 'getDropdownOptions'],
            'placeholder' => 'lang:igniter::admin.text_please_select',
        ],
        'location_id' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_location',
            'type' => 'select',
            'span' => 'right',
            'options' => [Location::class, 'getDropdownOptions'],
            'placeholder' => 'lang:rossinipaolo.giftcards::default.admin.all_locations',
        ],
        'delivery_mode' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_delivery_mode',
            'type' => 'select',
            'span' => 'left',
            'default' => GiftCard::DELIVERY_EMAIL,
            'options' => [GiftCard::class, 'deliveryModeOptions'],
        ],
        'locale' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_locale',
            'type' => 'select',
            'span' => 'right',
            'default' => 'en',
            'options' => static fn(): array => (array) config('giftcards.supported_locales', ['en' => 'English', 'it' => 'Italiano']),
        ],
        'scheduled_send_at' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_scheduled_send_at',
            'type' => 'datepicker',
            'mode' => 'datetime',
            'span' => 'left',
        ],
        'expires_at' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_expires_at',
            'type' => 'datepicker',
            'mode' => 'date',
            'span' => 'right',
        ],
        'pin_input' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_pin',
            'type' => 'text',
            'span' => 'left',
            'comment' => 'lang:rossinipaolo.giftcards::default.admin.help_pin',
        ],
        'send_email_now' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_send_email_now',
            'type' => 'switch',
            'span' => 'right',
            'default' => true,
            'context' => ['create'],
        ],

        // Tab: Recipient & Message
        'recipient_name' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_recipient',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_recipient_name',
            'type' => 'text',
            'span' => 'left',
        ],
        'recipient_email' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_recipient',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_recipient_email',
            'type' => 'text',
            'span' => 'right',
        ],
        'sender_name' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_recipient',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_sender_name',
            'type' => 'text',
            'span' => 'left',
        ],
        'sender_email' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_recipient',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_sender_email',
            'type' => 'text',
            'span' => 'right',
        ],
        'personal_message' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_recipient',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_personal_message',
            'type' => 'textarea',
        ],
        'notes' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_recipient',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_notes',
            'type' => 'textarea',
        ],

        // Tab: Preview & Balance Adjustment
        '_card_preview' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_preview_balance',
            'type' => 'partial',
            'path' => 'rossinipaolo.giftcards::_partials.admin.card_preview',
            'context' => ['edit', 'preview'],
        ],
        '_adjust_balance' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_preview_balance',
            'type' => 'partial',
            'path' => 'rossinipaolo.giftcards::_partials.admin.adjust_balance',
            'context' => ['edit'],
        ],

        // Tab: Transactions History
        'transactions' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_transactions',
            'type' => 'datatable',
            'useAjax' => true,
            'defaultSort' => ['transaction_id', 'desc'],
            'context' => ['edit', 'preview'],
            'columns' => [
                'created_at' => [
                    'title' => 'lang:igniter::admin.column_date_added',
                ],
                'type_label' => [
                    'title' => 'lang:igniter::admin.label_type',
                ],
                'amount' => [
                    'title' => 'lang:rossinipaolo.giftcards::default.admin.column_amount',
                ],
                'balance_after' => [
                    'title' => 'lang:rossinipaolo.giftcards::default.admin.column_balance_after',
                ],
                'reference' => [
                    'title' => 'lang:rossinipaolo.giftcards::default.admin.column_reference',
                ],
                'note' => [
                    'title' => 'lang:rossinipaolo.giftcards::default.admin.column_note',
                ],
            ],
        ],
    ],
];

return $config;
