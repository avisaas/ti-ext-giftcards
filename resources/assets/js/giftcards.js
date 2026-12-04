(function () {
    'use strict';

    const cfg = window.__RPGC_CFG || {};
    const endpoints = cfg.endpoints || {};

    async function postJson(url, payload) {
        const res = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrf || '',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload || {}),
        });

        let data = {};
        try {
            data = await res.json();
        } catch (e) {
            data = { ok: false, message: cfg.error || 'Error' };
        }
        return { ok: res.ok && data.ok !== false, status: res.status, data };
    }

    function showFeedback(container, msg, isError) {
        if (!container) return;
        const box = container.querySelector('[data-rpgc-feedback]');
        if (!box) return;
        box.textContent = msg || '';
        box.classList.remove('d-none', 'text-danger', 'text-success');
        box.classList.add(isError ? 'text-danger' : 'text-success');
    }

    function refreshLivewireCartAndCheckout() {
        if (window.Livewire) {
            const seen = new Set();
            document.querySelectorAll('#cart-box, [data-control="checkout"]').forEach((el) => {
                const wireEl = el.closest('[wire\\:id]');
                if (!wireEl) return;
                const id = wireEl.getAttribute('wire:id');
                if (id && !seen.has(id)) {
                    seen.add(id);
                    const comp = window.Livewire.find(id);
                    if (comp && typeof comp.$refresh === 'function') {
                        comp.$refresh();
                    }
                }
            });
            if (seen.size === 0 && typeof window.Livewire.dispatch === 'function') {
                window.Livewire.dispatch('hideModal');
            }
        }
    }

    // Global delegation for CartBox & Checkout Gift Card actions
    document.addEventListener('click', async (e) => {
        const actionEl = e.target.closest('[data-rpgc-action]');
        if (actionEl) {
            const action = actionEl.getAttribute('data-rpgc-action');
            const widget = actionEl.closest('[data-rpgc-cartbox], [data-rpgc-checkout]');

            if (action === 'apply-code') {
                e.preventDefault();
                const codeInput = widget?.querySelector('[data-rpgc-input="code"]');
                const pinInput = widget?.querySelector('[data-rpgc-input="pin"]');
                const code = (codeInput?.value || '').trim();
                const pin = pinInput ? pinInput.value.trim() : null;

                actionEl.disabled = true;
                const { ok, data } = await postJson(endpoints.apply, { code, pin });
                actionEl.disabled = false;

                if (!ok) {
                    showFeedback(widget, data.message || 'Invalid code', true);
                    return;
                }
                showFeedback(widget, data.message || '', false);
                if (codeInput) codeInput.value = '';
                if (pinInput) pinInput.value = '';
                refreshLivewireCartAndCheckout();
            } else if (action === 'remove-code') {
                e.preventDefault();
                const code = actionEl.getAttribute('data-code') || '';
                actionEl.disabled = true;
                await postJson(endpoints.remove, { code });
                refreshLivewireCartAndCheckout();
            } else if (action === 'toggle-wallet') {
                e.preventDefault();
                const use = actionEl.getAttribute('data-use') === '1';
                actionEl.disabled = true;
                const { ok, data } = await postJson(endpoints.wallet, { use });
                actionEl.disabled = false;
                if (!ok) {
                    showFeedback(widget, data.message || 'Error', true);
                    return;
                }
                refreshLivewireCartAndCheckout();
            }
        }

        // Balance Checker submit
        const balBtn = e.target.closest('[data-rpgc-balance-btn]');
        if (balBtn) {
            e.preventDefault();
            const root = balBtn.closest('[data-rpgc-balance-checker]');
            const code = (root?.querySelector('[data-rpgc-balance-code]')?.value || '').trim();
            const pin = (root?.querySelector('[data-rpgc-balance-pin]')?.value || '').trim();
            const alertBox = root?.querySelector('[data-rpgc-balance-alert]');
            const resBox = root?.querySelector('[data-rpgc-balance-result]');

            balBtn.disabled = true;
            const { ok, data } = await postJson(endpoints.balance, { code, pin });
            balBtn.disabled = false;

            if (!ok) {
                if (resBox) resBox.classList.add('d-none');
                if (alertBox) {
                    alertBox.className = 'alert alert-danger mb-3';
                    alertBox.textContent = data.message || 'Not found';
                }
                return;
            }

            if (alertBox) alertBox.classList.add('d-none');
            if (resBox && data.card) {
                resBox.classList.remove('d-none');
                resBox.querySelector('[data-rpgc-res-balance]').textContent = data.card.balance_formatted;
                const badge = resBox.querySelector('[data-rpgc-res-status]');
                badge.textContent = data.card.status_label;
                badge.className = 'badge fs-6 bg-' + (data.card.is_redeemable ? 'success' : 'secondary');
                resBox.querySelector('[data-rpgc-res-code]').textContent = data.card.code;
                resBox.querySelector('[data-rpgc-res-initial]').textContent = data.card.initial_formatted;
                resBox.querySelector('[data-rpgc-res-expires]').textContent = data.card.expires_at;
            }
        }

        // Claim to Account submit
        const claimBtn = e.target.closest('[data-rpgc-claim-btn]');
        if (claimBtn) {
            e.preventDefault();
            const root = claimBtn.closest('[data-rpgc-account]');
            const code = (root?.querySelector('[data-rpgc-claim-code]')?.value || '').trim();
            const pin = (root?.querySelector('[data-rpgc-claim-pin]')?.value || '').trim();
            const alertBox = root?.querySelector('[data-rpgc-claim-alert]');

            claimBtn.disabled = true;
            const { ok, data } = await postJson(endpoints.claim, { code, pin });
            claimBtn.disabled = false;

            if (alertBox) {
                alertBox.className = 'alert mt-3 mb-0 py-2 small ' + (ok ? 'alert-success' : 'alert-danger');
                alertBox.textContent = data.message || '';
            }
            if (ok) {
                const wEl = root?.querySelector('[data-rpgc-wallet-balance]');
                if (wEl && data.wallet_balance_formatted) {
                    wEl.textContent = data.wallet_balance_formatted;
                }
                setTimeout(() => window.location.reload(), 900);
            }
        }

        // Copy Code button
        const copyBtn = e.target.closest('[data-rpgc-copy]');
        if (copyBtn) {
            const val = copyBtn.getAttribute('data-rpgc-copy') || '';
            if (navigator.clipboard && val) {
                navigator.clipboard.writeText(val);
                const icon = copyBtn.querySelector('i');
                if (icon) {
                    icon.className = 'fa fa-check text-success';
                    setTimeout(() => { icon.className = 'fa fa-copy'; }, 1500);
                }
            }
        }
    });

    // Press Enter inside CartBox / Checkout Gift Card input
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.matches('[data-rpgc-input="code"], [data-rpgc-input="pin"]')) {
            e.preventDefault();
            const btn = e.target.closest('[data-rpgc-form="apply"]')?.querySelector('[data-rpgc-action="apply-code"]');
            if (btn) btn.click();
        }
    });

    // Studio Customizer Controller
    function initStudio() {
        const studio = document.querySelector('[data-rpgc-studio="1"]');
        if (!studio || studio.dataset.rpgcBound === '1') return;
        studio.dataset.rpgcBound = '1';

        const templates = JSON.parse(studio.dataset.templates || '[]');
        const symbol = studio.dataset.currencySymbol || '$';
        const symbolAfter = studio.dataset.symbolAfter === '1';
        const decimals = parseInt(studio.dataset.decimals || '2', 10);

        const state = {
            template_id: templates[0]?.template_id || null,
            amount: parseFloat(studio.querySelector('[data-rpgc-field="amount"]')?.value || '50'),
            quantity: 1,
            delivery_mode: 'email',
            locale: studio.querySelector('[data-rpgc-field="locale"]')?.value || 'en',
            recipient_name: '',
            recipient_email: '',
            sender_name: '',
            personal_message: '',
            scheduled_send_at: '',
            custom_headline: templates[0]?.headline || 'Gift Card',
            custom_badge: templates[0]?.badge_text || 'GIFT CARD',
            bg_primary: templates[0]?.bg_primary || '#181412',
            bg_secondary: templates[0]?.bg_secondary || '#3B2C1A',
            accent_color: templates[0]?.accent_color || '#EAB308',
            text_color: templates[0]?.text_color || '#FFFFFF',
            pattern: templates[0]?.pattern || 'gold_foil',
            font_style: templates[0]?.font_style || 'serif',
            custom_image_path: null,
            custom_image_url: templates[0]?.cover_image_url || null,
            allow_custom_override: false,
            userEditedHeadline: false,
            userEditedMessage: false,
        };

        function formatMoney(v) {
            const num = isNaN(v) ? 0 : v;
            const s = num.toFixed(decimals);
            return symbolAfter ? `${s} ${symbol}` : `${symbol}${s}`;
        }

        function fontStack(style) {
            if (style === 'serif') return 'Georgia, "Times New Roman", serif';
            if (style === 'mono') return '"JetBrains Mono", "Courier New", monospace';
            if (style === 'display') return '"Trebuchet MS", system-ui, sans-serif';
            return 'Inter, system-ui, sans-serif';
        }

        function renderPreview() {
            const face = studio.querySelector('[data-rpgc-card-face]');
            if (face) {
                face.style.background = `linear-gradient(135deg, ${state.bg_primary}, ${state.bg_secondary})`;
                face.style.color = state.text_color;
                face.style.fontFamily = fontStack(state.font_style);
            }

            const photoLayer = studio.querySelector('[data-rpgc-photo-layer]');
            const scrimLayer = studio.querySelector('[data-rpgc-scrim-layer]');
            if (photoLayer && scrimLayer) {
                if (state.custom_image_url) {
                    photoLayer.style.backgroundImage = `url('${state.custom_image_url}')`;
                    photoLayer.style.display = 'block';
                    scrimLayer.style.display = 'block';
                } else {
                    photoLayer.style.display = 'none';
                    scrimLayer.style.display = 'none';
                }
            }

            studio.querySelectorAll('[data-rpgc-orb]').forEach((orb) => {
                orb.style.background = state.accent_color;
            });

            const badgeEl = studio.querySelector('[data-rpgc-preview-badge]');
            if (badgeEl) {
                badgeEl.style.background = state.accent_color;
                const hex = String(state.accent_color || '').replace('#', '');
                if (hex.length === 6) {
                    const r = parseInt(hex.slice(0, 2), 16);
                    const g = parseInt(hex.slice(2, 4), 16);
                    const b = parseInt(hex.slice(4, 6), 16);
                    badgeEl.style.color = ((r * 299 + g * 587 + b * 114) / 1000) < 140 ? '#FFFFFF' : '#111827';
                }
                badgeEl.textContent = state.custom_badge || 'GIFT CARD';
            }

            const iconWrap = studio.querySelector('[data-rpgc-icon-wrap]');
            if (iconWrap) iconWrap.style.color = state.accent_color;

            const amtEl = studio.querySelector('[data-rpgc-preview-amount]');
            if (amtEl) {
                amtEl.style.color = state.accent_color;
                amtEl.textContent = formatMoney(state.amount);
            }

            const headEl = studio.querySelector('[data-rpgc-preview-headline]');
            if (headEl) headEl.textContent = state.custom_headline || 'Gift Card';

            const msgEl = studio.querySelector('[data-rpgc-preview-message]');
            if (msgEl) {
                const tpl = templates.find((t) => t.template_id === state.template_id);
                const msg = state.personal_message || tpl?.default_message || '';
                msgEl.textContent = msg ? `"${msg}"` : '';
            }

            const toWrap = studio.querySelector('[data-rpgc-preview-to-wrap]');
            const toEl = studio.querySelector('[data-rpgc-preview-to]');
            if (toWrap && toEl) {
                toEl.textContent = state.recipient_name;
                toWrap.classList.toggle('d-none', !state.recipient_name);
            }

            const fromWrap = studio.querySelector('[data-rpgc-preview-from-wrap]');
            const fromEl = studio.querySelector('[data-rpgc-preview-from]');
            if (fromWrap && fromEl) {
                fromEl.textContent = state.sender_name;
                fromWrap.classList.toggle('d-none', !state.sender_name);
            }

            const langTag = studio.querySelector('[data-rpgc-preview-lang]');
            if (langTag) langTag.textContent = (state.locale || 'EN').toUpperCase();
        }

        function localizedField(tpl, key, loc) {
            if (!tpl) return '';
            const short = (loc || 'en').split(/[_-]/)[0].toLowerCase();
            const tr = tpl.translations || {};
            if (tr[loc] && tr[loc][key]) return tr[loc][key];
            if (tr[short] && tr[short][key]) return tr[short][key];
            if (tr.en && tr.en[key]) return tr.en[key];
            return tpl[key] || '';
        }

        function applyTemplate(tpl) {
            if (!tpl) return;
            state.template_id = tpl.template_id;
            state.bg_primary = tpl.bg_primary || '#181412';
            state.bg_secondary = tpl.bg_secondary || '#3B2C1A';
            state.accent_color = tpl.accent_color || '#EAB308';
            state.text_color = tpl.text_color || '#FFFFFF';
            state.pattern = tpl.pattern || 'gold_foil';
            state.font_style = tpl.font_style || 'serif';
            if (!state.custom_image_path) {
                state.custom_image_url = tpl.cover_image_url || null;
            }
            if (!state.userEditedHeadline) {
                state.custom_headline = localizedField(tpl, 'headline', state.locale) || tpl.headline;
                state.custom_badge = localizedField(tpl, 'badge_text', state.locale) || tpl.badge_text;
            }

            const syncInput = (name, val) => {
                const el = studio.querySelector(`[data-rpgc-field="${name}"]`);
                if (el && val !== undefined) el.value = val;
            };
            syncInput('bg_primary', state.bg_primary);
            syncInput('bg_secondary', state.bg_secondary);
            syncInput('accent_color', state.accent_color);
            syncInput('text_color', state.text_color);
            syncInput('pattern', state.pattern);
            syncInput('font_style', state.font_style);
            syncInput('custom_headline', state.custom_headline);
            syncInput('custom_badge', state.custom_badge);

            const msgInput = studio.querySelector('[data-rpgc-field="personal_message"]');
            if (msgInput) {
                msgInput.placeholder = localizedField(tpl, 'default_message', state.locale) || tpl.default_message || '';
            }

            const customizer = studio.querySelector('[data-rpgc-customizer]');
            if (customizer && tpl.allow_custom_design) {
                customizer.classList.remove('d-none');
                state.allow_custom_override = true;
            }

            renderPreview();
        }

        // Flip Front / Back
        studio.querySelectorAll('[data-rpgc-flip]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const side = btn.getAttribute('data-rpgc-flip');
                studio.querySelector('[data-rpgc-stage]')?.setAttribute('data-rpgc-stage', side);
                studio.querySelectorAll('[data-rpgc-flip]').forEach((b) => {
                    const active = b.getAttribute('data-rpgc-flip') === side;
                    b.classList.toggle('btn-dark', active);
                    b.classList.toggle('active', active);
                    b.classList.toggle('btn-outline-dark', !active);
                });
            });
        });

        // Category pills
        studio.querySelectorAll('[data-rpgc-cat-pills] button').forEach((btn) => {
            btn.addEventListener('click', () => {
                const cat = btn.getAttribute('data-category');
                studio.querySelectorAll('[data-rpgc-cat-pills] button').forEach((b) => {
                    const active = b === btn;
                    b.classList.toggle('btn-dark', active);
                    b.classList.toggle('active', active);
                    b.classList.toggle('btn-outline-secondary', !active);
                });
                studio.querySelectorAll('[data-rpgc-tpl-col]').forEach((col) => {
                    const show = cat === 'all' || col.getAttribute('data-category') === cat;
                    col.classList.toggle('d-none', !show);
                });
            });
        });

        // Template tile clicks
        studio.querySelectorAll('[data-rpgc-select-template]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = parseInt(btn.getAttribute('data-rpgc-select-template'), 10);
                studio.querySelectorAll('[data-rpgc-select-template]').forEach((b) => b.classList.remove('is-selected'));
                btn.classList.add('is-selected');
                const tpl = templates.find((t) => t.template_id === id);
                applyTemplate(tpl);
            });
        });

        // Toggle Customizer
        studio.querySelector('[data-rpgc-toggle-custom]')?.addEventListener('click', () => {
            const customizer = studio.querySelector('[data-rpgc-customizer]');
            if (customizer) {
                customizer.classList.toggle('d-none');
                state.allow_custom_override = true;
            }
        });

        // Upload photo
        const uploadInput = studio.querySelector('[data-rpgc-upload-input]');
        const removePhotoBtn = studio.querySelector('[data-rpgc-remove-photo]');
        const uploadStatus = studio.querySelector('[data-rpgc-upload-status]');
        if (uploadInput) {
            uploadInput.addEventListener('change', async () => {
                const file = uploadInput.files?.[0];
                if (!file) return;
                const fd = new FormData();
                fd.append('image', file);
                if (uploadStatus) uploadStatus.textContent = '...';

                const res = await fetch(endpoints.upload, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': cfg.csrf || '', 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd,
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    if (uploadStatus) uploadStatus.textContent = data.message || 'Upload failed';
                    return;
                }
                state.custom_image_path = data.path;
                state.custom_image_url = data.url;
                state.allow_custom_override = true;
                if (uploadStatus) uploadStatus.textContent = '';
                removePhotoBtn?.classList.remove('d-none');
                renderPreview();
            });
        }
        removePhotoBtn?.addEventListener('click', () => {
            state.custom_image_path = null;
            const tpl = templates.find((t) => t.template_id === state.template_id);
            state.custom_image_url = tpl?.cover_image_url || null;
            if (uploadInput) uploadInput.value = '';
            removePhotoBtn.classList.add('d-none');
            renderPreview();
        });

        // Presets
        studio.querySelectorAll('[data-rpgc-amount-preset]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const val = parseFloat(btn.getAttribute('data-rpgc-amount-preset'));
                state.amount = val;
                const amtInput = studio.querySelector('[data-rpgc-field="amount"]');
                if (amtInput) amtInput.value = val;
                studio.querySelectorAll('[data-rpgc-amount-preset]').forEach((b) => {
                    const active = b === btn;
                    b.classList.toggle('btn-primary', active);
                    b.classList.toggle('btn-outline-secondary', !active);
                });
                renderPreview();
            });
        });

        // Qty step
        studio.querySelectorAll('[data-rpgc-qty-step]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const step = parseInt(btn.getAttribute('data-rpgc-qty-step'), 10);
                const qtyInput = studio.querySelector('[data-rpgc-field="quantity"]');
                const next = Math.max(1, Math.min(20, (parseInt(qtyInput?.value || '1', 10) || 1) + step));
                state.quantity = next;
                if (qtyInput) qtyInput.value = next;
            });
        });

        // Schedule select
        const timingSelect = studio.querySelector('[data-rpgc-timing-select]');
        const schedWrap = studio.querySelector('[data-rpgc-schedule-input-wrap]');
        timingSelect?.addEventListener('change', () => {
            const scheduled = timingSelect.value === 'schedule';
            schedWrap?.classList.toggle('d-none', !scheduled);
            if (!scheduled) {
                state.scheduled_send_at = '';
                const inp = schedWrap?.querySelector('input');
                if (inp) inp.value = '';
            }
        });

        // Field bindings
        studio.querySelectorAll('[data-rpgc-field]').forEach((el) => {
            const field = el.getAttribute('data-rpgc-field');
            const handler = () => {
                if (el.type === 'radio' && !el.checked) return;
                const val = el.value;
                state[field] = (field === 'amount' || field === 'quantity') ? (parseFloat(val) || 0) : val;

                if (field === 'custom_headline') state.userEditedHeadline = true;
                if (field === 'bg_primary' || field === 'bg_secondary' || field === 'accent_color' || field === 'text_color' || field === 'pattern' || field === 'font_style' || field === 'custom_badge') {
                    state.allow_custom_override = true;
                }
                if (field === 'delivery_mode') {
                    const needEmail = val === 'email' || val === 'both';
                    studio.querySelector('[data-rpgc-email-group]')?.classList.toggle('d-none', !needEmail);
                    studio.querySelector('[data-rpgc-schedule-group]')?.classList.toggle('d-none', !needEmail);
                }
                if (field === 'locale') {
                    const tpl = templates.find((t) => t.template_id === state.template_id);
                    if (tpl) applyTemplate(tpl);
                }
                if (field === 'amount') {
                    studio.querySelectorAll('[data-rpgc-amount-preset]').forEach((b) => {
                        const match = parseFloat(b.getAttribute('data-rpgc-amount-preset')) === state.amount;
                        b.classList.toggle('btn-primary', match);
                        b.classList.toggle('btn-outline-secondary', !match);
                    });
                }
                renderPreview();
            };
            el.addEventListener('input', handler);
            el.addEventListener('change', handler);
        });

        // Submit Add to Cart / Buy Now
        studio.querySelectorAll('[data-rpgc-submit]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const mode = btn.getAttribute('data-rpgc-submit');
                const alertBox = studio.querySelector('[data-rpgc-studio-alert]');
                btn.disabled = true;

                const { ok, data } = await postJson(endpoints.add_to_cart, state);
                btn.disabled = false;

                if (!ok) {
                    if (alertBox) {
                        alertBox.className = 'alert alert-danger mt-3 mb-0';
                        alertBox.textContent = data.message || 'Validation error';
                    }
                    return;
                }

                // Update header cart badges (JetExpress + VisualBuilder)
                document.querySelectorAll('.vb-nav-s-badge').forEach((badge) => {
                    if (data.cart_count !== undefined) badge.textContent = String(data.cart_count);
                });
                const jeCountEl = document.getElementById('jeHeaderCartCount');
                const jeTotalEl = document.getElementById('jeHeaderCartTotal');
                const jeCartBtn = document.getElementById('jeHeaderCartBtn');
                if (jeCountEl && data.cart_count !== undefined) {
                    jeCountEl.textContent = String(data.cart_count);
                }
                if (jeTotalEl && data.cart_total !== undefined) {
                    jeTotalEl.textContent = String(data.cart_total);
                }
                if (jeCartBtn) {
                    jeCartBtn.classList.remove('is-bouncing');
                    void jeCartBtn.offsetWidth;
                    jeCartBtn.classList.add('is-bouncing');
                }

                if (mode === 'checkout' && data.checkout_url) {
                    window.location.href = data.checkout_url;
                    return;
                }

                if (alertBox) {
                    alertBox.className = 'alert alert-success mt-3 mb-0 d-flex flex-wrap justify-content-between align-items-center gap-2';
                    alertBox.innerHTML = '';
                    const span = document.createElement('span');
                    span.textContent = data.message || 'Added!';
                    const links = document.createElement('span');
                    links.className = 'd-flex gap-2';
                    const aCart = document.createElement('a');
                    aCart.href = data.cart_url || '/cart';
                    aCart.className = 'btn btn-sm btn-outline-success';
                    aCart.textContent = 'Cart';
                    const aCheckout = document.createElement('a');
                    aCheckout.href = data.checkout_url || '/checkout';
                    aCheckout.className = 'btn btn-sm btn-success';
                    aCheckout.textContent = 'Checkout';
                    links.appendChild(aCart);
                    links.appendChild(aCheckout);
                    alertBox.appendChild(span);
                    alertBox.appendChild(links);
                }
            });
        });

        renderPreview();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initStudio);
    } else {
        initStudio();
    }
    document.addEventListener('livewire:navigated', initStudio);
})();
