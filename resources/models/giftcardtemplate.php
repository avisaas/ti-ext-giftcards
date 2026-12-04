<?php

declare(strict_types=1);

use RossiniPaolo\GiftCards\Models\GiftCardTemplate;

$config['list']['filter'] = [
    'search' => [
        'prompt' => 'lang:rossinipaolo.giftcards::default.admin.text_filter_templates',
        'mode' => 'all',
    ],
    'scopes' => [
        'category' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_category',
            'type' => 'select',
            'conditions' => 'category = :filtered',
            'options' => [GiftCardTemplate::class, 'categoryOptions'],
        ],
        'status' => [
            'label' => 'lang:igniter::admin.text_filter_status',
            'type' => 'switch',
            'conditions' => 'status = :filtered',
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
        'create' => [
            'label' => 'lang:igniter::admin.button_new',
            'class' => 'btn btn-primary',
            'href' => 'rossinipaolo/giftcards/templates/create',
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
            'href' => 'rossinipaolo/giftcards/templates/edit/{template_id}',
        ],
    ],
    'name' => [
        'label' => 'lang:igniter::admin.label_name',
        'type' => 'text',
        'searchable' => true,
    ],
    'code' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_template_code',
        'type' => 'text',
        'searchable' => true,
    ],
    'category' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_category',
        'type' => 'text',
    ],
    'allow_custom_design' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_allow_custom_design',
        'type' => 'switch',
    ],
    'is_featured' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_featured',
        'type' => 'switch',
    ],
    'priority' => [
        'label' => 'lang:rossinipaolo.giftcards::default.admin.label_priority',
        'type' => 'number',
    ],
    'status' => [
        'label' => 'lang:igniter::admin.label_status',
        'type' => 'switch',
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
        'name' => [
            'label' => 'lang:igniter::admin.label_name',
            'type' => 'text',
            'span' => 'left',
        ],
        'code' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_template_code',
            'type' => 'text',
            'span' => 'right',
        ],
        'category' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_category',
            'type' => 'select',
            'span' => 'left',
            'default' => 'classic',
            'options' => [GiftCardTemplate::class, 'categoryOptions'],
        ],
        'priority' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_priority',
            'type' => 'number',
            'span' => 'right',
            'default' => 10,
        ],
        'default_headline' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_default_headline',
            'type' => 'text',
            'span' => 'left',
        ],
        'badge_text' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_badge_text',
            'type' => 'text',
            'span' => 'right',
            'default' => 'GIFT CARD',
        ],
        'description' => [
            'label' => 'lang:igniter::admin.label_description',
            'type' => 'textarea',
        ],
        'default_message' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_default_message',
            'type' => 'textarea',
        ],
        'allow_custom_design' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_allow_custom_design',
            'type' => 'switch',
            'span' => 'left',
            'default' => false,
        ],
        'is_featured' => [
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_featured',
            'type' => 'switch',
            'span' => 'right',
            'default' => false,
        ],
        'status' => [
            'label' => 'lang:igniter::admin.label_status',
            'type' => 'switch',
            'default' => true,
        ],

        // Tab: Visual Design
        '_template_preview' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_design',
            'type' => 'partial',
            'path' => 'rossinipaolo.giftcards::_partials.admin.template_preview',
            'context' => ['edit', 'preview'],
        ],
        'design_type' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_design',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_design_type',
            'type' => 'select',
            'span' => 'left',
            'default' => 'preset',
            'options' => [
                'preset' => 'Preset Artwork',
                'custom_upload' => 'Custom Studio',
                'svg_art' => 'Vector Emblem',
            ],
        ],
        'background_type' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_design',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_background_type',
            'type' => 'select',
            'span' => 'right',
            'default' => 'gradient',
            'options' => [
                'gradient' => 'Gradient',
                'image' => 'Cover Image',
                'pattern' => 'Pattern',
            ],
        ],
        'bg_primary' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_design',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_bg_primary',
            'type' => 'colorpicker',
            'span' => 'left',
            'default' => '#181412',
        ],
        'bg_secondary' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_design',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_bg_secondary',
            'type' => 'colorpicker',
            'span' => 'right',
            'default' => '#3B2C1A',
        ],
        'accent_color' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_design',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_accent_color',
            'type' => 'colorpicker',
            'span' => 'left',
            'default' => '#EAB308',
        ],
        'text_color' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_design',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_text_color',
            'type' => 'colorpicker',
            'span' => 'right',
            'default' => '#FFFFFF',
        ],
        'pattern' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_design',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_pattern',
            'type' => 'select',
            'span' => 'left',
            'default' => 'gold_foil',
            'options' => [GiftCardTemplate::class, 'patternOptions'],
        ],
        'font_style' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_design',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_font_style',
            'type' => 'select',
            'span' => 'right',
            'default' => 'serif',
            'options' => [GiftCardTemplate::class, 'fontStyleOptions'],
        ],
        'artwork_svg' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_design',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_artwork',
            'type' => 'select',
            'span' => 'left',
            'default' => 'gift',
            'options' => [GiftCardTemplate::class, 'artworkOptions'],
        ],
        'cover_image' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_design',
            'label' => 'lang:rossinipaolo.giftcards::default.admin.label_cover_image',
            'type' => 'mediafinder',
            'span' => 'right',
            'useAttachment' => false,
        ],

        // Tab: Multilingual Translations
        'translations[en][name]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'English: Title',
            'type' => 'text',
            'span' => 'left',
        ],
        'translations[en][headline]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'English: Headline',
            'type' => 'text',
            'span' => 'right',
        ],
        'translations[en][badge_text]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'English: Badge',
            'type' => 'text',
            'span' => 'left',
        ],
        'translations[en][default_message]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'English: Default Message',
            'type' => 'text',
            'span' => 'right',
        ],

        'translations[it][name]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'Italiano: Titolo',
            'type' => 'text',
            'span' => 'left',
        ],
        'translations[it][headline]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'Italiano: Titolo Carta',
            'type' => 'text',
            'span' => 'right',
        ],
        'translations[it][badge_text]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'Italiano: Badge',
            'type' => 'text',
            'span' => 'left',
        ],
        'translations[it][default_message]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'Italiano: Messaggio Predefinito',
            'type' => 'text',
            'span' => 'right',
        ],

        'translations[es][name]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'Espanol: Titulo',
            'type' => 'text',
            'span' => 'left',
        ],
        'translations[es][headline]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'Espanol: Titular Tarjeta',
            'type' => 'text',
            'span' => 'right',
        ],
        'translations[fr][name]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'Francais: Titre',
            'type' => 'text',
            'span' => 'left',
        ],
        'translations[fr][headline]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'Francais: En-tete Carte',
            'type' => 'text',
            'span' => 'right',
        ],
        'translations[de][name]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'Deutsch: Titel',
            'type' => 'text',
            'span' => 'left',
        ],
        'translations[de][headline]' => [
            'tab' => 'lang:rossinipaolo.giftcards::default.admin.tab_translations',
            'label' => 'Deutsch: Karten-Titel',
            'type' => 'text',
            'span' => 'right',
        ],
    ],
];

return $config;
