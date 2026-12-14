/* global jQuery, KafashEE */
jQuery(function ($) {
    'use strict';

    const box = $('#kafash_ee_box');
    if (!box.length || box.data('kafeeInitialized')) return;
    box.data('kafeeInitialized', true);

    const cfg = KafashEE;
    const strings = cfg.strings;
    const related = box.find('#ae-related-list');
    const faq = box.find('#ae-faq-items');
    const code = box.find('#ae-product-shortcode');

    const tabs = box.find('[data-kafee-tab]');
    const navigation = box.find('[data-kafee-tabs]');
    const panels = box.find('[data-kafee-panel]');
    navigation.attr('role', 'tablist').prop('hidden', false);
    tabs.each(function () {
        const name = this.dataset.kafeeTab;
        $(this).attr({ role: 'tab', 'aria-controls': 'kafee-panel-' + name });
        panels.filter('[data-kafee-panel="' + name + '"]').attr({
            role: 'tabpanel', 'aria-labelledby': this.id, tabindex: '0'
        });
    });

    function selectTab(tab) {
        tabs.attr({ 'aria-selected': 'false', tabindex: '-1' });
        $(tab).attr({ 'aria-selected': 'true', tabindex: '0' });
        panels.prop('hidden', true).filter('[data-kafee-panel="' + tab.dataset.kafeeTab + '"]').prop('hidden', false);
    }
    tabs.on('click', function () { selectTab(this); });
    tabs.on('keydown', function (event) {
        const index = tabs.index(this);
        const rtl = window.getComputedStyle(navigation[0]).direction === 'rtl';
        const delta = event.key === 'ArrowRight' ? (rtl ? -1 : 1) : (rtl ? 1 : -1);
        let target;
        if (event.key === 'Home') target = tabs[0];
        else if (event.key === 'End') target = tabs[tabs.length - 1];
        else if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
            target = tabs[(index + delta + tabs.length) % tabs.length];
        } else return;
        event.preventDefault();
        selectTab(target);
        target.focus();
    });
    if (tabs.length) selectTab(tabs[0]);

    function switchControl(input) {
        const label = input.closest('label');
        label.addClass('kafee-switch');
        input.attr('role', 'switch');
    }
    const primary = field('enabled');
    switchControl(primary);
    panels.not('[data-kafee-panel="overview"]').each(function () {
        const panel = $(this);
        const module = this.dataset.kafeePanel;
        const main = field(module + '_enabled');
        const base = $('<div class="kafee-editor-grid"></div>');
        const appearance = $('<div class="kafee-editor-grid"></div>');
        const fields = panel.children('p').filter(function () {
            return $(this).find('input[name], select[name]').length > 0;
        });
        fields.each(function () {
            const row = $(this);
            const name = row.find('[name]').first().attr('name');
            if (main.length && row.has(main).length) return;
            const visual = /_(style|accent|bg[12]?|border|radius|shadow|preset|color|mode|grad_dir|btn_bg|btn_text|btn_style|quote_text)$/.test(name);
            row.addClass('kafee-editor-field');
            if (/_title$/.test(name)) row.addClass('kafee-wide');
            (visual ? appearance : base).append(row);
        });
        const groups = $('<div class="kafee-editor-groups"></div>');
        if (base.children().length) groups.append($('<h4></h4>').text(strings.displaySettings), base);
        if (appearance.children().length) groups.append($('<h4></h4>').text(strings.appearance), appearance);
        if (main.length) {
            switchControl(main);
            const disclosure = $('<details class="kafee-module-options"></details>').prop('open', main.is(':checked'));
            disclosure.append($('<summary></summary>').text(strings.editModule), groups);
            main.closest('p').after(disclosure);
            main.on('change', function () { disclosure.prop('open', this.checked); });
        } else {
            panel.children('header').after(groups);
        }
        if (module === 'related') {
            panel.find('#ae-related-search').before($('<h4></h4>').text(strings.selectArticles));
        }
    });

    // The block editor owns its drawer state. Use its toggle and leave the native UI intact.
    const wpApi = window.wp;
    const sidebarSlot = wpApi?.editor?.PluginPostStatusInfo || wpApi?.editPost?.PluginPostStatusInfo;
    if (sidebarSlot && wpApi.plugins && wpApi.element) {
        const el = wpApi.element.createElement;
        wpApi.plugins.registerPlugin('kafee-editor-shortcut', {
            render: function () {
                return el(sidebarSlot, null, el('button', {
                    type: 'button', className: 'button', 'data-kafee-open-panel': '1',
                    onClick: function () {
                        const pane = box.closest('.edit-post-meta-boxes-main__liner');
                        const toggle = pane.parent().find('.edit-post-meta-boxes-main__presenter button[aria-expanded]').first();
                        if (pane.prop('hidden') && toggle.attr('aria-expanded') === 'false') toggle[0].click();
                        window.requestAnimationFrame(function () {
                            box[0].scrollIntoView({block: 'nearest'});
                            const selected = tabs.filter('[aria-selected="true"]')[0];
                            if (selected) selected.focus({preventScroll: true});
                        });
                    }
                }, strings.openPanel));
            }
        });
    }

    function field(name) {
        return box.find('[name="kafee_' + name + '"]');
    }
    function updateOverview() {
        box.find('[data-kafee-module-status]').each(function () {
            const module = this.dataset.kafeeModuleStatus;
            if (module) {
                this.textContent = field('enabled').is(':checked') && field(module + '_enabled').is(':checked')
                    ? strings.enabled : strings.disabled;
            }
        });
    }
    function updatePreviews() {
        updateRelatedPreview();
        updateProductPreview();
        const levels = String(field('toc_levels').val() || '').split(',');
        box.find('[data-kafee-level]').each(function () {
            this.hidden = !levels.includes(this.dataset.kafeeLevel);
        });
        box.find('.kafee-preview-table').toggleClass('is-zebra', field('tables_style').val() === 'zebra');
        box.find('.kafee-preview-heading').css('color', field('h2_color').val());
        box.find('.kafee-preview-quote').css({
            backgroundColor: field('quote_bg1').val(),
            borderInlineStartColor: field('quote_accent').val(),
            color: field('quote_text').val()
        });
    }
    box.on('change input', '.kafee-editor input, .kafee-editor select', function () {
        updateOverview();
        updatePreviews();
    });
    updateOverview();
    updatePreviews();

    const defaults = cfg.defaults || {};
    const apply = box.find('[data-kafee-defaults]');
    apply.prop('hidden', !Object.keys(defaults).length).on('click', function () {
        if (!window.confirm(strings.applyDefaults)) return;
        Object.keys(defaults).forEach(function (key) {
            const field = box.find('[name="kafee_' + key + '"]');
            if (field.is(':checkbox')) field.prop('checked', defaults[key] === '1').trigger('change');
            else if (field.hasClass('ae-color') && window.KafeeColorControls) {
                field.each(function () { window.KafeeColorControls.set(this, defaults[key]); });
            } else field.val(defaults[key]).trigger('change');

        });
        box.find('[data-kafee-editor-status]').text(strings.defaultsApplied);
    });

    function updateCounts() {
        box.find('[data-kafee-overview-count]').text(strings.faqCount + ': ' + faq.children().length
            + ' · ' + strings.relatedCount + ': ' + related.children('.ae-related-item').length);
    }

    function updateRelatedPreview() {
        const selected = related.children('.ae-related-item');
        if (!selected.length && !related.children('.ae-related-empty').length) {
            related.append($('<li class="ae-related-empty"></li>').text(strings.relatedEmpty));
        }
        const preview = box.find('[data-kafee-related-preview]').empty().prop('hidden', !selected.length);
        if (!selected.length) return;
        const list = $('<ul></ul>').toggleClass('is-cards', field('related_style').val() === 'cards');
        selected.each(function () {
            list.append($('<li></li>').text($(this).find('.ae-related-label').text()));
        });
        preview.append($('<strong></strong>').text(strings.relatedCount + ': ' + selected.length), list);
    }

    function updateProductPreview() {
        const preview = box.find('#kafee-product-preview');
        if (preview.prop('hidden')) return;
        const style = field('p_style').val();
        const outline = field('p_btn_style').val() === 'outline';
        preview.attr('data-layout', style).css({
            backgroundColor: field('p_bg').val(),
            borderColor: field('p_border').val(),
            borderInlineStartColor: field('p_accent').val(),
            borderRadius: (parseInt(field('p_radius').val(), 10) || 16) + 'px'
        });
        preview.find('.kafee-preview-button').css({
            backgroundColor: outline ? 'transparent' : field('p_btn_bg').val(),
            borderColor: field('p_btn_bg').val(),
            color: outline ? field('p_btn_bg').val() : field('p_btn_text').val()
        });
        preview.find('.kafee-preview-price').prop('hidden', !field('p_show_price').is(':checked'));
    }

    function updateFAQ() {
        updateCounts();
        const rows = faq.children();
        box.find('[data-kafee-faq-count]').text(strings.faqCount + ': ' + rows.length);
        box.find('#ae-faq-add').prop('disabled', rows.length >= 30);
        rows.each(function (index) {
            const row = $(this);
            const title = row.find('input').val();
            row.find('.kafee-faq-summary').text(String(index + 1) + '. ' + (title || strings.faqItem));
        });
    }

    function prepareFAQ(row) {
        const summary = $('<summary></summary>').append(
            $('<span class="kafee-faq-drag" aria-hidden="true">≡</span>'),
            $('<span class="kafee-faq-summary"></span>')
        );
        const details = $('<details open></details>').prepend(summary);
        details.append(row.contents());
        row.append(details);
        row.find('input').on('input', updateFAQ);
        addOrdering(row);
    }

    if (window.KafeeColorControls) window.KafeeColorControls.init(box[0], '.ae-color');
    related.sortable({ handle: '.ae-related-handle', axis: 'y', update: updateRelatedPreview });

    function addOrdering(row) {
        const first = $('<button type="button" class="button-link">↑</button>').attr('aria-label', strings.up);
        const second = $('<button type="button" class="button-link">↓</button>').attr('aria-label', strings.down);
        first.on('click', function () {
            const previous = row.prev();
            if (previous.length) row.insertBefore(previous);
            updateFAQ();
            updateRelatedPreview();
            this.focus();
        });
        second.on('click', function () {
            const next = row.next();
            if (next.length) row.insertAfter(next);
            updateFAQ();
            updateRelatedPreview();
            this.focus();
        });
        row.append(first, second);
    }

    related.children('.ae-related-item').each(function () { addOrdering($(this)); });
    faq.children().each(function () { prepareFAQ($(this)); });
    faq.sortable({ handle: '.kafee-faq-drag', axis: 'y', update: updateFAQ });
    updateFAQ();

    box.find('#ae-faq-add').on('click', function () {
        if (faq.children().length >= 30) return;
        const row = $(box.find('#ae-faq-template')[0].content.cloneNode(true)).children().first();
        prepareFAQ(row);
        faq.append(row);
        updateFAQ();
        row.find('input').trigger('focus');
    });

    box.on('click', '.ae-faq-remove, .ae-related-remove', function () {
        const row = $(this).closest('.ae-faq-row, .ae-related-item');
        const nextControl = row.next().find('input:visible, .ae-related-remove').first();
        row.remove();
        updateFAQ();
        updateRelatedPreview();
        if (nextControl.length) nextControl.trigger('focus');
        else box.find($(this).hasClass('ae-faq-remove') ? '#ae-faq-add' : '#ae-related-search').trigger('focus');
    });

    function relatedSelection(item) {
        const status = box.find('#ae-related-status');
        const id = Number(item.id);
        if (!Number.isSafeInteger(id) || id < 1 || id === Number(cfg.postId)) {
            status.text(strings.invalid);
            return;
        }
        const entries = related.find('input[type="hidden"]');
        if (entries.length >= 20 || entries.filter(function () { return Number(this.value) === id; }).length) {
            status.text(strings.duplicate);
            return;
        }
        const row = $('<li class="ae-related-item"></li>');
        row.append(
            $('<span class="ae-related-handle" aria-hidden="true">≡</span>'),
            $('<span class="ae-related-label"></span>').text(item.label || ('#' + id)),
            $('<button type="button" class="button-link ae-related-remove"></button>').text(strings.remove),
            $('<input type="hidden" name="kafee_related_ids[]">').val(id)
        );
        addOrdering(row);
        related.find('.ae-related-empty').remove();
        related.append(row);
        updateCounts();
        updateRelatedPreview();
        status.text(strings.added);
    }

    function productSelection(id, sku, item) {
        const value = id ? '[kafee_product id="' + id + '"]' : '[kafee_product sku="' + sku + '"]';
        box.find('#ae-product-picked-id').val(id || '');
        code.val(value);
        box.find('#ae-product-status').text(strings.generated);
        const preview = box.find('#kafee-product-preview').empty().prop('hidden', !item);
        if (!item) return;
        if (item.image) preview.append($('<img alt="" width="56" height="56">').attr('src', item.image));
        preview.append($('<div></div>').append(
            $('<strong></strong>').text(item.name),
            $('<p></p>').text([item.sku, item.kind, item.stock].filter(Boolean).join(' · ')),
            $('<p class="kafee-preview-price"></p>').text(item.price || ''),
            $('<span class="kafee-preview-button"></span>').text(strings.viewProduct)
        ));
        updateProductPreview();
    }

    function picker(input, status, endpoint, action, nonce, select) {
        let request;
        let generation = 0;
        input.on('input', function () {
            generation++;
            if (request) request.abort();
            status.text('');
        });
        input.autocomplete({
            minLength: 1,
            delay: 300,
            source: function (query, respond) {
                if (request) request.abort();
                const current = ++generation;
                const term = query.term.trim();
                if (!term || term.length > 160) { respond([]); return; }
                status.text(strings.loading);
                const finish = function (rows, message) {
                    const active = current === generation;
                    respond(active ? rows.filter(item => action !== 'kafee_post_search' || Number(item.id) !== Number(cfg.postId)) : []);
                    if (active) status.text(message);
                };
                request = $.ajax({
                    url: endpoint,
                    data: { term: term },
                    headers: { 'X-WP-Nonce': cfg.restNonce },
                    dataType: 'json'
                }).done(function (rows) {
                    if (Array.isArray(rows)) finish(rows, rows.length ? '' : strings.empty);
                    else finish([], strings.error);
                }).fail(function (_, reason) {
                    if (reason === 'abort' || current !== generation) { respond([]); return; }
                    request = $.getJSON(cfg.ajaxUrl, { action: action, nonce: nonce, term: term })
                        .done(function (result) {
                            if (result.success && Array.isArray(result.data)) {
                                finish(result.data, result.data.length ? '' : strings.empty);
                            } else finish([], strings.error);
                        }).fail(function () { finish([], strings.error); });
                });
            },
            select: function (_, ui) {
                select(ui.item);
                input.val('');
                return false;
            }
        });
    }

    picker(box.find('#ae-related-search'), box.find('#ae-related-status'), cfg.restPost,
        'kafee_post_search', cfg.noncePost, relatedSelection);
    picker(box.find('#ae-product-search'), box.find('#ae-product-status'), cfg.restProduct,
        'kafee_product_search', cfg.nonceProduct, function (item) { productSelection(Number(item.id), null, item); });

    box.find('#ae-related-add-btn').on('click', function () {
        const input = box.find('#ae-related-add-id');
        const value = String(input.val()).trim();
        let id = /^\d+$/.test(value) ? value : '';
        if (!id) {
            try {
                const url = new URL(value, window.location.origin);
                if (url.origin === window.location.origin) id = url.searchParams.get('p') || url.searchParams.get('page_id');
            } catch (_) {
                id = '';
            }
        }
        if (!/^\d+$/.test(id || '')) {
            box.find('#ae-related-status').text(strings.invalid);
            return;
        }
        relatedSelection({ id: id });
        input.val('');
    });

    box.find('#ae-product-use-id').on('click', function () {
        const value = String(box.find('#ae-product-id-manual').val()).trim();
        if (/^\d+$/.test(value) && Number.isSafeInteger(Number(value)) && Number(value) > 0) {
            productSelection(Number(value));
        } else if (value && !/[\[\]"'<>\\\r\n]/.test(value)) {
            productSelection(0, value);
        } else {
            box.find('#ae-product-status').text(strings.invalid);
        }
    });
    box.find('#ae-product-clear').on('click', function () {
        box.find('#ae-product-search, #ae-product-picked-id, #ae-product-id-manual').val('');
        code.val('');
        box.find('#kafee-product-preview').empty().prop('hidden', true);
        box.find('#ae-product-status').text('');
    });
    box.find('#ae-product-copy').on('click', function () {
        if (!code.val()) return;
        const status = box.find('#ae-product-status');
        const selectForCopy = function () {
            code[0].select();
            status.text(strings.manualCopy);
        };
        if (!window.navigator.clipboard) { selectForCopy(); return; }
        window.navigator.clipboard.writeText(code.val()).then(function () {
            status.text(strings.copied);
        }, selectForCopy);
    });
});
