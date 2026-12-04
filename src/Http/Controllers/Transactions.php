<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Http\Controllers;

use Igniter\Admin\Classes\AdminController;
use Igniter\Admin\Facades\AdminMenu;
use Igniter\Admin\Http\Actions\ListController;
use RossiniPaolo\GiftCards\Models\GiftCardTransaction;

/**
 * @mixin ListController
 */
class Transactions extends AdminController
{
    public array $implement = [
        ListController::class,
    ];

    public array $listConfig = [
        'list' => [
            'model' => GiftCardTransaction::class,
            'title' => 'lang:rossinipaolo.giftcards::default.admin.text_transactions_title',
            'emptyMessage' => 'lang:rossinipaolo.giftcards::default.admin.text_transactions_empty',
            'defaultSort' => ['transaction_id', 'DESC'],
            'showCheckboxes' => false,
            'configFile' => 'giftcardtransaction',
            'back' => 'rossinipaolo/giftcards/giftcards',
        ],
    ];

    protected null|string|array $requiredPermissions = 'RossiniPaolo.GiftCards.Manage';

    public static function getSlug(): string
    {
        return 'rossinipaolo/giftcards/transactions';
    }

    public function __construct()
    {
        parent::__construct();

        AdminMenu::setContext('giftcards', 'marketing');
    }

    public function listOverrideColumnValue(mixed $record, mixed $column, ?string $alias = null): ?string
    {
        if ($column->columnName === 'order_id') {
            return $record->order_id ? '#' . $record->order_id : '-';
        }

        if ($column->columnName === 'amount') {
            $cls = (float) $record->amount >= 0 ? 'text-success fw-bold' : 'text-danger fw-bold';
            $sign = (float) $record->amount > 0 ? '+' : '';

            return sprintf('<span class="%s">%s%s</span>', $cls, $sign, e(currency_format((float) $record->amount)));
        }

        return null;
    }
}
