import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import {AjaxResponse} from '@typo3/core/ajax/ajax-response.js';
import DocumentService from '@typo3/core/document-service.js';

class AltTextSuggestions {
    constructor(element) {
        this.element = element;
        this.button = element.querySelector('[data-alt-text-generate]');
        this.loading = element.querySelector('[data-alt-text-loading]');
        this.icon = element.querySelector('[data-alt-text-icon]');
        this.spinner = element.querySelector('[data-alt-text-spinner]');
        this.ready = element.querySelector('[data-alt-text-ready]');
        this.selected = element.querySelector('[data-alt-text-selected]');
        this.error = element.querySelector('[data-alt-text-error]');
        this.suggestions = element.querySelector('[data-alt-text-suggestions]');
        this.field = element.closest('form').querySelector(
            '[data-formengine-input-name^="data[sys_file_metadata]"][data-formengine-input-name$="[alternative]"]'
        );
        if (!this.field || this.field.disabled || this.field.readOnly) {
            element.hidden = true;
            return;
        }
        this.button.addEventListener('click', () => this.generate());
        this.suggestionButtons = [];
        this.field.addEventListener('input', () => this.markSelected());
        // Show the suggestions directly below the alt text field instead of at the end of the form.
        const fieldItem = this.field.closest('.formengine-field-item, .form-group');
        if (fieldItem && fieldItem.parentNode) {
            fieldItem.after(element);
        }
    }

    markSelected() {
        for (const {button, suggestion} of this.suggestionButtons) {
            const active = this.field.value === suggestion;
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
            button.classList.toggle('btn-primary', active);
            button.classList.toggle('btn-default', !active);
        }
    }

    async generate() {
        if (this.button.disabled) {
            return;
        }
        this.button.disabled = true;
        this.element.setAttribute('aria-busy', 'true');
        this.loading.hidden = false;
        this.icon.hidden = true;
        this.spinner.hidden = false;
        this.ready.hidden = true;
        this.selected.hidden = true;
        this.error.hidden = true;
        this.suggestions.replaceChildren();
        this.suggestionButtons = [];

        try {
            const response = await new AjaxRequest(TYPO3.settings.ajaxUrls.tx_csseo_alt_text)
                .post({uid: this.element.dataset.fileUid}, {signal: AbortSignal.timeout(60000)});
            const data = await response.resolve();
            if (!Array.isArray(data.suggestions) || data.suggestions.length !== 5
                || data.suggestions.some(value => typeof value !== 'string' || value.length === 0
                    || Array.from(value).length > 125)) {
                throw new Error(this.element.dataset.error);
            }
            for (const suggestion of data.suggestions) {
                const item = document.createElement('li');
                item.className = 'mt-2';
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-default text-start text-wrap w-100';
                button.setAttribute('aria-pressed', 'false');
                button.title = this.element.dataset.useLabel;
                const text = document.createElement('span');
                text.textContent = suggestion;
                const count = document.createElement('small');
                count.className = 'ms-2 text-body-secondary';
                count.textContent = '(' + Array.from(suggestion).length + '/125)';
                button.append(text, count);
                button.addEventListener('click', () => {
                    this.field.value = suggestion;
                    this.field.dispatchEvent(new Event('input', {bubbles: true}));
                    this.field.dispatchEvent(new Event('change', {bubbles: true}));
                    this.ready.hidden = true;
                    this.selected.hidden = false;
                    this.field.focus();
                });
                item.append(button);
                this.suggestions.append(item);
                this.suggestionButtons.push({button, suggestion});
            }
            this.markSelected();
            this.ready.hidden = false;
            this.suggestions.scrollIntoView({block: 'nearest', behavior: 'smooth'});
        } catch (error) {
            this.error.textContent = this.element.dataset.error;
            this.error.hidden = false;
            if (error instanceof AjaxResponse && error.raw().headers.get('Content-Type')?.startsWith('application/json')) {
                try {
                    const data = await error.resolve();
                    if (typeof data.error === 'string' && data.error !== '') {
                        this.error.textContent = data.error;
                    }
                } catch {
                    this.error.textContent = this.element.dataset.error;
                }
            }
        } finally {
            this.button.disabled = false;
            this.loading.hidden = true;
            this.icon.hidden = false;
            this.spinner.hidden = true;
            this.element.setAttribute('aria-busy', 'false');
        }
    }
}

DocumentService.ready().then(() => {
    document.querySelectorAll('[data-csseo-alt-text]').forEach(element => new AltTextSuggestions(element));
});
