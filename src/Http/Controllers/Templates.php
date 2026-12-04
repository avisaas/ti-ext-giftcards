<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Http\Controllers;

use Igniter\Admin\Classes\AdminController;
use Igniter\Admin\Facades\AdminMenu;
use Igniter\Admin\Http\Actions\FormController;
use Igniter\Admin\Http\Actions\ListController;
use RossiniPaolo\GiftCards\Http\Requests\GiftCardTemplateRequest;
use RossiniPaolo\GiftCards\Models\GiftCardTemplate;

/**
 * @mixin ListController
 * @mixin FormController
 */
class Templates extends AdminController
{
    public array $implement = [
        ListController::class,
        FormController::class,
    ];

    public array $listConfig = [
        'list' => [
            'model' => GiftCardTemplate::class,
            'title' => 'lang:rossinipaolo.giftcards::default.admin.text_templates_title',
            'emptyMessage' => 'lang:rossinipaolo.giftcards::default.admin.text_templates_empty',
            'defaultSort' => ['priority', 'ASC'],
            'configFile' => 'giftcardtemplate',
        ],
    ];

    public array $formConfig = [
        'name' => 'lang:rossinipaolo.giftcards::default.admin.text_template_form_name',
        'model' => GiftCardTemplate::class,
        'recordName' => 'name',
        'request' => GiftCardTemplateRequest::class,
        'create' => [
            'title' => 'lang:igniter::admin.form.create_title',
            'redirect' => 'rossinipaolo/giftcards/templates/edit/{template_id}',
            'redirectClose' => 'rossinipaolo/giftcards/templates',
            'redirectNew' => 'rossinipaolo/giftcards/templates/create',
        ],
        'edit' => [
            'title' => 'lang:igniter::admin.form.edit_title',
            'redirect' => 'rossinipaolo/giftcards/templates/edit/{template_id}',
            'redirectClose' => 'rossinipaolo/giftcards/templates',
            'redirectNew' => 'rossinipaolo/giftcards/templates/create',
        ],
        'preview' => [
            'title' => 'lang:igniter::admin.form.preview_title',
            'back' => 'rossinipaolo/giftcards/templates',
        ],
        'delete' => [
            'redirect' => 'rossinipaolo/giftcards/templates',
        ],
        'configFile' => 'giftcardtemplate',
    ];

    protected null|string|array $requiredPermissions = 'RossiniPaolo.GiftCards.Manage';

    public static function getSlug(): string
    {
        return 'rossinipaolo/giftcards/templates';
    }

    public function __construct()
    {
        parent::__construct();

        AdminMenu::setContext('giftcard_templates', 'marketing');
    }

    public function listOverrideColumnValue(mixed $record, mixed $column, ?string $alias = null): ?string
    {
        if ($column->columnName === 'category') {
            return lang('rossinipaolo.giftcards::default.categories.' . $record->category);
        }

        return null;
    }

    public function formBeforeSave(GiftCardTemplate $model): void
    {
        $translations = is_array($model->translations) ? $model->translations : [];
        foreach ($translations as $loc => $fields) {
            if (!is_array($fields)) {
                unset($translations[$loc]);
                continue;
            }
            $cleaned = array_filter($fields, static fn($v): bool => trim((string) $v) !== '');
            if ($cleaned === []) {
                unset($translations[$loc]);
            } else {
                $translations[$loc] = $cleaned;
            }
        }
        $model->translations = $translations;
    }
}
