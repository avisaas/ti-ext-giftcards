@php
    $currency = \Igniter\System\Models\Currency::getDefault();
    $currencySymbol = $currency?->currency_symbol ?: '$';
    $symbolAfter = (bool) ($currency?->symbol_position ?? false);
    $decimals = (int) ($currency?->decimal_position ?? 2);
    $currentLocale = app()->getLocale();
    $defaultAmount = $presets[1] ?? ($presets[0] ?? 50);

    $templatesJson = $templates->map(function ($t) {
        $translations = is_array($t->translations) ? $t->translations : [];
        return [
            'template_id' => $t->template_id,
            'code' => $t->code,
            'category' => $t->category,
            'name' => $t->localized('name'),
            'headline' => $t->localized('default_headline'),
            'default_message' => $t->localized('default_message'),
            'badge_text' => $t->localized('badge_text'),
            'bg_primary' => $t->bg_primary,
            'bg_secondary' => $t->bg_secondary,
            'accent_color' => $t->accent_color,
            'text_color' => $t->text_color,
            'pattern' => $t->pattern ?: 'gold_foil',
            'font_style' => $t->font_style ?: 'serif',
            'artwork_svg' => $t->artwork_svg ?: 'gift',
            'cover_image_url' => $t->coverImageUrl(),
            'allow_custom_design' => (bool) $t->allow_custom_design,
            'translations' => $translations,
        ];
    })->values()->all();

    $firstTpl = $templatesJson[0] ?? [
        'template_id' => null,
        'code' => 'golden-atelier',
        'category' => 'classic',
        'name' => 'Golden Atelier',
        'headline' => 'Gift Card',
        'default_message' => '',
        'badge_text' => 'GIFT CARD',
        'bg_primary' => '#181412',
        'bg_secondary' => '#3B2C1A',
        'accent_color' => '#EAB308',
        'text_color' => '#FFFFFF',
        'pattern' => 'gold_foil',
        'font_style' => 'serif',
        'artwork_svg' => 'gift',
        'cover_image_url' => null,
        'allow_custom_design' => false,
        'translations' => [],
    ];
    $categories = array_values(array_unique(array_column($templatesJson, 'category')));
@endphp

<div
    class="rpgc-studio container py-4 py-lg-5"
    data-rpgc-studio="1"
    data-templates='@json($templatesJson)'
    data-currency-symbol="{{ $currencySymbol }}"
    data-symbol-after="{{ $symbolAfter ? '1' : '0' }}"
    data-decimals="{{ $decimals }}"
    data-min-amount="{{ $minAmount }}"
    data-max-amount="{{ $maxAmount }}"
>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 pb-3 border-bottom">
        <div>
            <span class="badge bg-warning text-dark text-uppercase fw-bold mb-2">
                <i class="fa fa-gift me-1"></i> @lang('rossinipaolo.giftcards::default.text_gift_cards')
            </span>
            <h1 class="h2 fw-bold mb-1">@lang('rossinipaolo.giftcards::default.studio.heading')</h1>
            <p class="text-muted mb-0">@lang('rossinipaolo.giftcards::default.studio.subheading')</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ url($storefrontSlug . '/balance') }}" class="btn btn-outline-secondary">
                <i class="fa fa-search-dollar me-1"></i> @lang('rossinipaolo.giftcards::default.balance.nav_btn')
            </a>
            <a href="{{ url('account/gift-cards') }}" class="btn btn-outline-primary">
                <i class="fa fa-wallet me-1"></i> @lang('rossinipaolo.giftcards::default.account.menu_label')
            </a>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <!-- LEFT COLUMN: LIVE INTERACTIVE PREVIEW -->
        <div class="col-lg-5">
            <div class="rpgc-sticky-preview">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-semibold text-uppercase text-muted">@lang('rossinipaolo.giftcards::default.studio.live_preview')</span>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-dark active" data-rpgc-flip="front">
                            @lang('rossinipaolo.giftcards::default.studio.side_front')
                        </button>
                        <button type="button" class="btn btn-outline-dark" data-rpgc-flip="back">
                            @lang('rossinipaolo.giftcards::default.studio.side_back')
                        </button>
                    </div>
                </div>

                <div class="rpgc-card-stage" data-rpgc-stage="front">
                    <!-- FRONT -->
                    <div
                        class="rpgc-preview-face rpgc-preview-front"
                        data-rpgc-card-face
                        style="background:linear-gradient(135deg, {{ e($firstTpl['bg_primary']) }}, {{ e($firstTpl['bg_secondary']) }});color:{{ e($firstTpl['text_color']) }};"
                    >
                        <div class="rpgc-card-photo" data-rpgc-photo-layer @if(!empty($firstTpl['cover_image_url'])) style="background-image:url('{{ e($firstTpl['cover_image_url']) }}');display:block;" @endif></div>
                        <div class="rpgc-card-scrim" data-rpgc-scrim-layer @if(!empty($firstTpl['cover_image_url'])) style="display:block;" @endif></div>
                        <div class="rpgc-orb rpgc-orb-1" data-rpgc-orb style="background:{{ e($firstTpl['accent_color']) }};"></div>
                        <div class="rpgc-orb rpgc-orb-2" data-rpgc-orb style="background:{{ e($firstTpl['accent_color']) }};"></div>

                        <div class="rpgc-card-inner">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="rpgc-brand-row">
                                        <span class="rpgc-icon-pill" data-rpgc-icon-wrap style="color:{{ e($firstTpl['accent_color']) }};">
                                            <i class="fa fa-gift"></i>
                                        </span>
                                        <span class="rpgc-brand-name">{{ setting('site_name', 'TastyIgniter') }}</span>
                                    </div>
                                    <span class="rpgc-badge" data-rpgc-preview-badge style="background:{{ e($firstTpl['accent_color']) }};">{{ $firstTpl['badge_text'] }}</span>
                                </div>
                                <div class="text-end">
                                    <div class="rpgc-val-label">@lang('rossinipaolo.giftcards::default.studio.value_label')</div>
                                    <div class="rpgc-val-amount" data-rpgc-preview-amount style="color:{{ e($firstTpl['accent_color']) }};">{{ currency_format((float) $defaultAmount) }}</div>
                                </div>
                            </div>

                            <div class="my-3">
                                <div class="rpgc-headline" data-rpgc-preview-headline>{{ $firstTpl['headline'] }}</div>
                                <p class="rpgc-message mb-0" data-rpgc-preview-message>"{{ $firstTpl['default_message'] }}"</p>
                            </div>

                            <div class="rpgc-card-footer">
                                <div class="rpgc-meta-names">
                                    <div data-rpgc-preview-to-wrap class="d-none">
                                        <strong>@lang('rossinipaolo.giftcards::default.studio.to_short'):</strong>
                                        <span data-rpgc-preview-to></span>
                                    </div>
                                    <div data-rpgc-preview-from-wrap class="d-none">
                                        <strong>@lang('rossinipaolo.giftcards::default.studio.from_short'):</strong>
                                        <span data-rpgc-preview-from></span>
                                    </div>
                                </div>
                                <div class="rpgc-code-pill">GC-XXXX-XXXX-XXXX</div>
                            </div>
                        </div>
                    </div>

                    <!-- BACK -->
                    <div class="rpgc-preview-face rpgc-preview-back">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <div class="fw-bold fs-5">{{ setting('site_name', 'TastyIgniter') }}</div>
                                <div class="small text-muted">@lang('rossinipaolo.giftcards::default.studio.official_egift')</div>
                            </div>
                            <span class="badge bg-warning text-dark" data-rpgc-preview-lang>{{ strtoupper($currentLocale) }}</span>
                        </div>
                        <div class="p-3 rounded bg-light border mb-3 small text-muted">
                            <p class="mb-2"><i class="fa fa-check-circle text-success me-1"></i> @lang('rossinipaolo.giftcards::default.studio.back_tip_1')</p>
                            <p class="mb-2"><i class="fa fa-wallet text-primary me-1"></i> @lang('rossinipaolo.giftcards::default.studio.back_tip_2')</p>
                            <p class="mb-0"><i class="fa fa-print text-dark me-1"></i> @lang('rossinipaolo.giftcards::default.studio.back_tip_3')</p>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top small text-muted">
                            <span>{{ url($storefrontSlug) }}</span>
                            <span><i class="fa fa-qrcode fa-lg"></i></span>
                        </div>
                    </div>
                </div>

                <div class="row g-2 mt-3 text-center small text-muted">
                    <div class="col-4">
                        <div class="border rounded p-2 bg-white h-100">
                            <i class="fa fa-envelope-open-text text-primary d-block mb-1"></i>
                            @lang('rossinipaolo.giftcards::default.studio.perk_email')
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded p-2 bg-white h-100">
                            <i class="fa fa-print text-success d-block mb-1"></i>
                            @lang('rossinipaolo.giftcards::default.studio.perk_print')
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded p-2 bg-white h-100">
                            <i class="fa fa-wallet text-warning d-block mb-1"></i>
                            @lang('rossinipaolo.giftcards::default.studio.perk_wallet')
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: BUILDER STEPS -->
        <div class="col-lg-7">
            <div class="card border shadow-sm mb-4">
                <div class="card-body p-4">
                    <!-- STEP 1: TEMPLATES & CUSTOM DESIGN -->
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h5 class="fw-bold mb-0">
                            <span class="badge bg-dark rounded-circle me-2">1</span>
                            @lang('rossinipaolo.giftcards::default.studio.step_design')
                        </h5>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-rpgc-toggle-custom>
                            <i class="fa fa-paint-brush me-1"></i>
                            @lang('rossinipaolo.giftcards::default.studio.customize_design_btn')
                        </button>
                    </div>

                    <!-- Category Filter Pills -->
                    <div class="d-flex flex-wrap gap-1 mb-3" data-rpgc-cat-pills>
                        <button type="button" class="btn btn-sm btn-dark active" data-category="all">
                            @lang('rossinipaolo.giftcards::default.categories.all')
                        </button>
                        @foreach($categories as $cat)
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-category="{{ e($cat) }}">
                                @lang('rossinipaolo.giftcards::default.categories.' . $cat)
                            </button>
                        @endforeach
                    </div>

                    <!-- Template Grid -->
                    <div class="row g-2 mb-3" data-rpgc-template-grid>
                        @foreach($templatesJson as $idx => $tpl)
                            <div class="col-6 col-sm-4" data-rpgc-tpl-col data-category="{{ e($tpl['category']) }}">
                                <button
                                    type="button"
                                    class="rpgc-tpl-tile w-100 text-start {{ $idx === 0 ? 'is-selected' : '' }}"
                                    data-rpgc-select-template="{{ $tpl['template_id'] }}"
                                >
                                    <div
                                        class="rpgc-tpl-thumb"
                                        style="background:linear-gradient(135deg, {{ e($tpl['bg_primary']) }}, {{ e($tpl['bg_secondary']) }});color:{{ e($tpl['text_color']) }};"
                                    >
                                        @if(!empty($tpl['cover_image_url']))
                                            <span class="rpgc-tpl-thumb-img" style="background-image:url('{{ e($tpl['cover_image_url']) }}');"></span>
                                        @endif
                                        <span class="rpgc-tpl-badge" style="background:{{ e($tpl['accent_color']) }};">
                                            {{ $tpl['allow_custom_design'] ? 'CUSTOM' : strtoupper($tpl['category']) }}
                                        </span>
                                    </div>
                                    <div class="rpgc-tpl-name text-truncate">{{ $tpl['name'] }}</div>
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <!-- Customizer Panel (Amazon-style photo + colors + typography + headline) -->
                    <div class="rpgc-customizer border rounded-3 p-3 bg-light {{ !empty($firstTpl['allow_custom_design']) ? '' : 'd-none' }}" data-rpgc-customizer>
                        <div class="row g-3">
                            @if($allowCustomUpload)
                                <div class="col-12">
                                    <label class="form-label fw-semibold small">
                                        <i class="fa fa-image me-1"></i> @lang('rossinipaolo.giftcards::default.studio.upload_photo_label')
                                    </label>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control form-control-sm" style="max-width:300px;" data-rpgc-upload-input />
                                        <button type="button" class="btn btn-sm btn-outline-danger d-none" data-rpgc-remove-photo>
                                            <i class="fa fa-trash me-1"></i> @lang('rossinipaolo.giftcards::default.studio.remove_photo')
                                        </button>
                                        <span class="small text-muted" data-rpgc-upload-status></span>
                                    </div>
                                </div>
                            @endif

                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold">@lang('rossinipaolo.giftcards::default.studio.custom_headline')</label>
                                <input type="text" class="form-control form-control-sm" maxlength="100" data-rpgc-field="custom_headline" value="{{ $firstTpl['headline'] }}" />
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold">@lang('rossinipaolo.giftcards::default.studio.custom_badge')</label>
                                <input type="text" class="form-control form-control-sm" maxlength="40" data-rpgc-field="custom_badge" value="{{ $firstTpl['badge_text'] }}" />
                            </div>

                            <div class="col-sm-3 col-6">
                                <label class="form-label small">@lang('rossinipaolo.giftcards::default.admin.label_bg_primary')</label>
                                <input type="color" class="form-control form-control-color w-100" data-rpgc-field="bg_primary" value="{{ $firstTpl['bg_primary'] }}" />
                            </div>
                            <div class="col-sm-3 col-6">
                                <label class="form-label small">@lang('rossinipaolo.giftcards::default.admin.label_bg_secondary')</label>
                                <input type="color" class="form-control form-control-color w-100" data-rpgc-field="bg_secondary" value="{{ $firstTpl['bg_secondary'] }}" />
                            </div>
                            <div class="col-sm-3 col-6">
                                <label class="form-label small">@lang('rossinipaolo.giftcards::default.admin.label_accent_color')</label>
                                <input type="color" class="form-control form-control-color w-100" data-rpgc-field="accent_color" value="{{ $firstTpl['accent_color'] }}" />
                            </div>
                            <div class="col-sm-3 col-6">
                                <label class="form-label small">@lang('rossinipaolo.giftcards::default.admin.label_text_color')</label>
                                <input type="color" class="form-control form-control-color w-100" data-rpgc-field="text_color" value="{{ $firstTpl['text_color'] }}" />
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label small">@lang('rossinipaolo.giftcards::default.admin.label_pattern')</label>
                                <select class="form-select form-select-sm" data-rpgc-field="pattern">
                                    @foreach(\RossiniPaolo\GiftCards\Models\GiftCardTemplate::patternOptions() as $pKey => $pLbl)
                                        <option value="{{ $pKey }}" @selected($firstTpl['pattern'] === $pKey)>{{ $pLbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small">@lang('rossinipaolo.giftcards::default.admin.label_font_style')</label>
                                <select class="form-select form-select-sm" data-rpgc-field="font_style">
                                    @foreach(\RossiniPaolo\GiftCards\Models\GiftCardTemplate::fontStyleOptions() as $fKey => $fLbl)
                                        <option value="{{ $fKey }}" @selected($firstTpl['font_style'] === $fKey)>{{ $fLbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4" />

                    <!-- STEP 2: AMOUNT & QUANTITY -->
                    <h5 class="fw-bold mb-3">
                        <span class="badge bg-dark rounded-circle me-2">2</span>
                        @lang('rossinipaolo.giftcards::default.studio.step_amount')
                    </h5>

                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach($presets as $preset)
                            <button
                                type="button"
                                class="btn {{ (float) $preset === (float) $defaultAmount ? 'btn-primary' : 'btn-outline-secondary' }} fw-semibold"
                                data-rpgc-amount-preset="{{ $preset }}"
                            >
                                {{ currency_format((float) $preset) }}
                            </button>
                        @endforeach
                    </div>

                    <div class="row g-3 align-items-end">
                        @if($allowCustomAmount)
                            <div class="col-sm-7">
                                <label class="form-label small fw-semibold">
                                    @lang('rossinipaolo.giftcards::default.studio.custom_amount_label')
                                    <span class="text-muted">({{ currency_format($minAmount) }} - {{ currency_format($maxAmount) }})</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">{{ $currencySymbol }}</span>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="{{ $minAmount }}"
                                        max="{{ $maxAmount }}"
                                        class="form-control"
                                        data-rpgc-field="amount"
                                        value="{{ $defaultAmount }}"
                                    />
                                </div>
                            </div>
                        @else
                            <input type="hidden" data-rpgc-field="amount" value="{{ $defaultAmount }}" />
                        @endif

                        <div class="col-sm-5">
                            <label class="form-label small fw-semibold">@lang('rossinipaolo.giftcards::default.studio.quantity_label')</label>
                            <div class="input-group">
                                <button type="button" class="btn btn-outline-secondary" data-rpgc-qty-step="-1">-</button>
                                <input type="number" min="1" max="20" class="form-control text-center" data-rpgc-field="quantity" value="1" />
                                <button type="button" class="btn btn-outline-secondary" data-rpgc-qty-step="1">+</button>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4" />

                    <!-- STEP 3: DELIVERY, LANGUAGE & MESSAGE -->
                    <h5 class="fw-bold mb-3">
                        <span class="badge bg-dark rounded-circle me-2">3</span>
                        @lang('rossinipaolo.giftcards::default.studio.step_delivery')
                    </h5>

                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <label class="rpgc-mode-card w-100">
                                <input type="radio" name="rpgc_delivery_mode" value="email" checked data-rpgc-field="delivery_mode" />
                                <span class="rpgc-mode-body">
                                    <i class="fa fa-envelope mb-1"></i>
                                    <span>@lang('rossinipaolo.giftcards::default.delivery.email')</span>
                                </span>
                            </label>
                        </div>
                        <div class="col-4">
                            <label class="rpgc-mode-card w-100">
                                <input type="radio" name="rpgc_delivery_mode" value="print" data-rpgc-field="delivery_mode" />
                                <span class="rpgc-mode-body">
                                    <i class="fa fa-print mb-1"></i>
                                    <span>@lang('rossinipaolo.giftcards::default.delivery.print')</span>
                                </span>
                            </label>
                        </div>
                        <div class="col-4">
                            <label class="rpgc-mode-card w-100">
                                <input type="radio" name="rpgc_delivery_mode" value="both" data-rpgc-field="delivery_mode" />
                                <span class="rpgc-mode-body">
                                    <i class="fa fa-paper-plane mb-1"></i>
                                    <span>@lang('rossinipaolo.giftcards::default.delivery.both')</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold">@lang('rossinipaolo.giftcards::default.admin.label_recipient_name')</label>
                            <input type="text" class="form-control" maxlength="120" data-rpgc-field="recipient_name" placeholder="@lang('rossinipaolo.giftcards::default.studio.placeholder_recipient_name')" />
                        </div>
                        <div class="col-sm-6" data-rpgc-email-group>
                            <label class="form-label small fw-semibold">
                                @lang('rossinipaolo.giftcards::default.admin.label_recipient_email') <span class="text-danger">*</span>
                            </label>
                            <input type="email" class="form-control" maxlength="160" data-rpgc-field="recipient_email" placeholder="name@example.com" />
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold">@lang('rossinipaolo.giftcards::default.admin.label_sender_name')</label>
                            <input type="text" class="form-control" maxlength="120" data-rpgc-field="sender_name" placeholder="@lang('rossinipaolo.giftcards::default.studio.placeholder_sender_name')" />
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold">@lang('rossinipaolo.giftcards::default.studio.card_language_label')</label>
                            <select class="form-select" data-rpgc-field="locale">
                                @foreach($supportedLocales as $locCode => $locName)
                                    <option value="{{ $locCode }}" @selected($currentLocale === $locCode)>{{ $locName }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">@lang('rossinipaolo.giftcards::default.admin.label_personal_message')</label>
                            <textarea rows="3" maxlength="500" class="form-control" data-rpgc-field="personal_message" placeholder="{{ $firstTpl['default_message'] }}"></textarea>
                        </div>

                        <div class="col-12" data-rpgc-schedule-group>
                            <label class="form-label small fw-semibold">@lang('rossinipaolo.giftcards::default.studio.delivery_timing_label')</label>
                            <div class="row g-2 align-items-center">
                                <div class="col-sm-6">
                                    <select class="form-select form-select-sm" data-rpgc-timing-select>
                                        <option value="now">@lang('rossinipaolo.giftcards::default.studio.send_now')</option>
                                        <option value="schedule">@lang('rossinipaolo.giftcards::default.studio.schedule_later')</option>
                                    </select>
                                </div>
                                <div class="col-sm-6 d-none" data-rpgc-schedule-input-wrap>
                                    <input type="datetime-local" class="form-control form-control-sm" data-rpgc-field="scheduled_send_at" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="alert d-none mt-3 mb-0" data-rpgc-studio-alert></div>

                    <div class="row g-2 mt-4">
                        <div class="col-sm-6">
                            <button type="button" class="btn btn-outline-primary btn-lg w-100" data-rpgc-submit="cart">
                                <i class="fa fa-shopping-bag me-2"></i>
                                @lang('rossinipaolo.giftcards::default.studio.add_to_cart_btn')
                            </button>
                        </div>
                        <div class="col-sm-6">
                            <button type="button" class="btn btn-primary btn-lg w-100" data-rpgc-submit="checkout">
                                <i class="fa fa-bolt me-2"></i>
                                @lang('rossinipaolo.giftcards::default.studio.buy_now_btn')
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
