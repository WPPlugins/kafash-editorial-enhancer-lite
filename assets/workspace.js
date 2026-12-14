document.addEventListener('click', async function (event) {
    const button = event.target.closest('[data-kafee-copy]');
    if (!button) return;
    const field = button.closest('[data-kafee-copy-area]').querySelector('[data-kafee-copy-value]');
    const status = button.closest('[data-kafee-ui]').querySelector('[data-kafee-copy-status]');
    try {
        await navigator.clipboard.writeText(field.value);
        status.textContent = status.dataset.copied;
    } catch (error) {
        field.focus();
        field.select();
        status.textContent = status.dataset.manual;
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const defaults = document.querySelectorAll('.kafee-defaults');
    if (!defaults.length) return;
    const requested = Array.from(defaults).find(item => '#' + item.id === location.hash);
    if (requested) requested.open = true;
    const root = document.querySelector('.kafee-workspace');
    if (root && window.KafeeColorControls) window.KafeeColorControls.init(root, '.kafee-default-color');
});

document.addEventListener('DOMContentLoaded', function () {
    const settings = document.querySelector('[data-kafee-typography]');
    if (!settings) return;
    settings.style.setProperty('--kafee-preview-context', getComputedStyle(document.getElementById('wpbody') || document.body).fontFamily);
    function loadLocalFont() {
        if (document.getElementById('kafee-vazirmatn-css')) return;
        const link = document.createElement('link');
        link.id = 'kafee-vazirmatn-css';
        link.rel = 'stylesheet';
        link.href = settings.dataset.fontCss;
        document.head.append(link);
    }
    settings.querySelectorAll('[data-kafee-type-context]').forEach(panel => {
        const mode = panel.querySelector('[data-kafee-type-mode]');
        const family = panel.querySelector('[data-kafee-type-family]');
        const preview = panel.querySelector('[data-kafee-type-preview]');
        const custom = panel.querySelector('[data-kafee-type-custom]');
        function update() {
            custom.hidden = mode.value !== 'custom';
            const selected = mode.value === 'auto' ? settings.dataset.autoFont : mode.value;
            let stack = 'var(--kafee-preview-context)';
            if (selected === 'vazirmatn') {
                loadLocalFont();
                stack = '"Kafee Vazirmatn", system-ui, sans-serif';
            } else if (selected === 'custom' && /^[\p{L}\p{N}][\p{L}\p{N} _-]{0,63}$/u.test(family.value.trim())) {
                stack = '"' + family.value.trim() + '", system-ui, sans-serif';
            }
            preview.style.setProperty('--kafee-preview-family', stack);
        }
        mode.addEventListener('change', update);
        family.addEventListener('input', update);
        update();
    });
});
