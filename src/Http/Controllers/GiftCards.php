<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Http\Controllers;

use Igniter\Admin\Classes\AdminController;
use Igniter\Admin\Facades\AdminMenu;
use Igniter\Admin\Facades\Template;
use Igniter\Admin\Http\Actions\FormController;
use Igniter\Admin\Http\Actions\ListController;
use Igniter\System\Models\Currency;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Http\RedirectResponse;
use RossiniPaolo\GiftCards\Classes\GiftCardCodeGenerator;
use RossiniPaolo\GiftCards\Classes\GiftCardMailService;
use RossiniPaolo\GiftCards\Classes\GiftCardRedemptionService;
use RossiniPaolo\GiftCards\Http\Requests\GiftCardRequest;
use RossiniPaolo\GiftCards\Models\GiftCard;
use RossiniPaolo\GiftCards\Models\GiftCardTransaction;
use RossiniPaolo\GiftCards\Models\Settings;

/**
 * @mixin ListController
 * @mixin FormController
 */
class GiftCards extends AdminController
{
    public array $implement = [
        ListController::class,
        FormController::class,
    ];

    public array $listConfig = [
        'list' => [
            'model' => GiftCard::class,
            'title' => 'lang:rossinipaolo.giftcards::default.admin.text_title',
            'emptyMessage' => 'lang:rossinipaolo.giftcards::default.admin.text_empty',
            'defaultSort' => ['gift_card_id', 'DESC'],
            'configFile' => 'giftcard',
        ],
    ];

    public array $formConfig = [
        'name' => 'lang:rossinipaolo.giftcards::default.admin.text_form_name',
        'model' => GiftCard::class,
        'recordName' => 'code',
        'request' => GiftCardRequest::class,
        'create' => [
            'title' => 'lang:igniter::admin.form.create_title',
            'redirect' => 'rossinipaolo/giftcards/giftcards/edit/{gift_card_id}',
            'redirectClose' => 'rossinipaolo/giftcards/giftcards',
            'redirectNew' => 'rossinipaolo/giftcards/giftcards/create',
        ],
        'edit' => [
            'title' => 'lang:igniter::admin.form.edit_title',
            'redirect' => 'rossinipaolo/giftcards/giftcards/edit/{gift_card_id}',
            'redirectClose' => 'rossinipaolo/giftcards/giftcards',
            'redirectNew' => 'rossinipaolo/giftcards/giftcards/create',
        ],
        'preview' => [
            'title' => 'lang:igniter::admin.form.preview_title',
            'back' => 'rossinipaolo/giftcards/giftcards',
        ],
        'delete' => [
            'redirect' => 'rossinipaolo/giftcards/giftcards',
        ],
        'configFile' => 'giftcard',
    ];

    protected null|string|array $requiredPermissions = 'RossiniPaolo.GiftCards.Manage';

    private bool $shouldSendOnCreate = false;

    public static function getSlug(): string
    {
        return 'rossinipaolo/giftcards/giftcards';
    }

    public function __construct()
    {
        parent::__construct();

        AdminMenu::setContext('giftcards', 'marketing');
    }

    public function listOverrideColumnValue(mixed $record, mixed $column, ?string $alias = null): ?string
    {
        if ($column->columnName === 'status') {
            $badge = match ($record->status) {
                GiftCard::STATUS_ACTIVE => 'success',
                GiftCard::STATUS_SCHEDULED => 'info',
                GiftCard::STATUS_CLAIMED_TO_WALLET => 'primary',
                GiftCard::STATUS_DEPLETED => 'secondary',
                GiftCard::STATUS_VOIDED, GiftCard::STATUS_EXPIRED => 'danger',
                default => 'warning',
            };

            return sprintf(
                '<span class="badge bg-%s">%s</span>',
                $badge,
                e(lang('rossinipaolo.giftcards::default.statuses.' . $record->status)),
            );
        }

        if ($column->columnName === 'order_id') {
            return $record->order_id ? '#' . $record->order_id : '-';
        }

        return null;
    }

    public function formExtendModel(mixed $model): void
    {
        if ($model instanceof GiftCard && $model->exists) {
            Template::setButton(lang('rossinipaolo.giftcards::default.admin.button_print_view'), [
                'class' => 'btn btn-outline-secondary',
                'href' => $model->printUrl(),
                'target' => '_blank',
            ]);
        }
    }

    public function formBeforeCreate(GiftCard $model): void
    {
        $codeInput = trim((string) $model->code);
        $model->code = $codeInput !== '' ? strtoupper($codeInput) : GiftCardCodeGenerator::generateCardCode();
        $model->code_normalized = GiftCard::normalizeCode($model->code);
        $model->view_token = $model->view_token ?: GiftCardCodeGenerator::generateViewToken();
        $model->claim_token = $model->claim_token ?: GiftCardCodeGenerator::generateClaimToken();
        $model->currency_code = $model->currency_code ?: (Currency::getDefault()?->currency_code ?: 'USD');
        $model->balance = (float) $model->initial_balance;

        if (!$model->expires_at && ($days = Settings::expiryDays()) > 0) {
            $model->expires_at = now()->addDays($days);
        }

        $pin = trim((string) post('GiftCard.pin_input', ''));
        if ($pin !== '') {
            $model->setPin($pin);
        }

        $this->shouldSendOnCreate = (bool) post('GiftCard.send_email_now', false);
    }

    public function formAfterCreate(GiftCard $model): void
    {
        GiftCardTransaction::create([
            'gift_card_id' => $model->gift_card_id,
            'admin_user_id' => AdminAuth::getId(),
            'type' => GiftCardTransaction::TYPE_ISSUE,
            'amount' => (float) $model->initial_balance,
            'balance_after' => (float) $model->balance,
            'reference' => 'ADMIN',
            'note' => 'Issued manually from Admin panel',
            'created_at' => now(),
        ]);

        if ($this->shouldSendOnCreate && !empty($model->recipient_email) && $model->status === GiftCard::STATUS_ACTIVE) {
            GiftCardMailService::sendRecipientGiftCard($model);
        }
    }

    public function formBeforeUpdate(GiftCard $model): void
    {
        if ($model->code) {
            $model->code = strtoupper(trim($model->code));
            $model->code_normalized = GiftCard::normalizeCode($model->code);
        }

        $pin = trim((string) post('GiftCard.pin_input', ''));
        if ($pin !== '') {
            $model->setPin($pin);
        }
    }

    public function edit_onResendEmail(string $context, int|string|null $recordId = null): RedirectResponse
    {
        /** @var GiftCard $model */
        $model = $this->formFindModelObject($recordId);

        if (empty($model->recipient_email)) {
            flash()->warning(lang('rossinipaolo.giftcards::default.alerts.recipient_email_required'));

            return $this->redirectBack();
        }

        $sent = GiftCardMailService::sendRecipientGiftCard($model);
        if ($sent) {
            flash()->success(lang('rossinipaolo.giftcards::default.admin.alert_email_sent'));
        } else {
            flash()->warning(lang('rossinipaolo.giftcards::default.admin.alert_email_failed'));
        }

        return $this->redirectBack();
    }

    public function edit_onVoidCard(string $context, int|string|null $recordId = null): RedirectResponse
    {
        /** @var GiftCard $model */
        $model = $this->formFindModelObject($recordId);
        $prev = (float) $model->balance;

        $model->balance = 0;
        $model->status = GiftCard::STATUS_VOIDED;
        $model->save();

        GiftCardTransaction::create([
            'gift_card_id' => $model->gift_card_id,
            'admin_user_id' => AdminAuth::getId(),
            'type' => GiftCardTransaction::TYPE_VOID,
            'amount' => -$prev,
            'balance_after' => 0,
            'reference' => 'ADMIN',
            'note' => 'Voided by administrator',
            'created_at' => now(),
        ]);

        flash()->success(lang('rossinipaolo.giftcards::default.admin.alert_card_voided'));

        return $this->redirectBack();
    }

    public function edit_onAdjustBalance(string $context, int|string|null $recordId = null): RedirectResponse
    {
        /** @var GiftCard $model */
        $model = $this->formFindModelObject($recordId);
        $delta = (float) post('adjust_delta', 0);
        $note = trim((string) post('adjust_note', 'Admin balance adjustment'));

        if (abs($delta) < 0.01) {
            flash()->warning(lang('rossinipaolo.giftcards::default.admin.alert_invalid_adjustment'));

            return $this->redirectBack();
        }

        try {
            GiftCardRedemptionService::adjustCardBalance($model, $delta, AdminAuth::getId(), $note);
            flash()->success(lang('rossinipaolo.giftcards::default.admin.alert_balance_adjusted'));
        } catch (\Throwable $ex) {
            flash()->error($ex->getMessage());
        }

        return $this->redirectBack();
    }
}
