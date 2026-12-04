<?php

declare(strict_types=1);

return [
    'asset_version' => '1.1.0',

    'supported_locales' => [
        'en' => 'English',
        'it' => 'Italiano',
        'es' => 'Español',
        'fr' => 'Français',
        'de' => 'Deutsch',
    ],

    'default_presets' => [15, 25, 50, 100, 150],

    'reservation_ttl_minutes' => 30,

    'upload_disk' => 'local',

    'upload_max_kb' => 4096,

    'allowed_mime_types' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],

    'system_category_permalink' => '_gift-cards-system',

    'system_menu_marker' => '[SYSTEM_GIFT_CARD_ITEM]',
];
