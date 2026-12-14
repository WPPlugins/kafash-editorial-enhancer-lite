/* Local color controls: the original text input remains the only submitted value. */
(function () {
    'use strict';
    const widgets = new WeakMap();
    function hex(value) {
        const raw = String(value || '').trim().replace(/^#/, '');
        if (/^[0-9a-f]{3}$/i.test(raw)) return '#' + raw.split('').map(c => c + c).join('').toLowerCase();
        return /^[0-9a-f]{6}$/i.test(raw) ? '#' + raw.toLowerCase() : '';
    }
    function notify(input) {
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
    function init(root, selector) {
        root.querySelectorAll(selector).forEach(input => {
            if (widgets.has(input)) return;
            const scope = input.closest('[data-kafee-ui]') || root;
            const row = document.createElement('span');
            row.className = 'kafee-color-control';
            const picker = document.createElement('input');
            picker.type = 'color';
            picker.className = 'kafee-color-swatch';
            const label = input.labels && input.labels[0];
            picker.setAttribute('aria-label', label ? label.textContent.trim() : 'Color');
            const clear = document.createElement('button');
            clear.type = 'button';
            clear.className = 'kafee-color-clear';
            clear.textContent = scope.dataset.kafeeClear || 'Clear';
            if (label) clear.setAttribute('aria-label', clear.textContent + ' — ' + label.textContent.trim());
            input.before(row);
            row.append(picker, input, clear);
            input.classList.add('kafee-color-hex');
            input.dir = 'ltr';
            input.spellcheck = false;
            input.autocomplete = 'off';
            input.maxLength = 7;
            input.pattern = '#?[0-9a-fA-F]{3}([0-9a-fA-F]{3})?';
            input.title = '#5053AD';
            input.addEventListener('invalid', () => {
                // Reveal a collapsed field before the browser reports a validation error.
                let ancestor = input.parentElement;
                while (ancestor) {
                    if (ancestor.tagName === 'DETAILS') ancestor.open = true;
                    if (ancestor.matches('[data-kafee-panel][hidden]')) {
                        const tab = scope.querySelector('[aria-controls="' + ancestor.id + '"]');
                        if (tab) tab.click();
                    }
                    ancestor = ancestor.parentElement;
                }
            });
            if (!input.placeholder) input.placeholder = scope.dataset.kafeeDefault || 'HEX';
            const fallback = hex(input.dataset.defaultColor) || '#ffffff';
            function sync() {
                const val = hex(input.value);
                picker.value = val || fallback;
                row.classList.toggle('is-empty', input.value.trim() === '');
                if (input.value.trim() && !val) input.setAttribute('aria-invalid', 'true');
                else input.removeAttribute('aria-invalid');
                clear.disabled = input.value === '';
            }
            picker.addEventListener('input', () => { input.value = picker.value; input.dispatchEvent(new Event('input', { bubbles: true })); });
            picker.addEventListener('change', () => { input.value = picker.value; input.dispatchEvent(new Event('change', { bubbles: true })); });
            input.addEventListener('input', sync);
            input.addEventListener('change', sync);
            input.addEventListener('blur', () => {
                const val = hex(input.value);
                // Preserve an existing shorthand value unless the user actually edited it.
                if (val && input.value.trim()[0] !== '#') { input.value = '#' + input.value.trim(); notify(input); }
                sync();
            });
            clear.addEventListener('click', () => { input.value = ''; notify(input); input.focus(); });
            widgets.set(input, sync);
            sync();
        });
    }
    function set(input, value) { input.value = value; notify(input); const sync = widgets.get(input); if (sync) sync(); }
    window.KafeeColorControls = { init, set };
}());
