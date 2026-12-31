export function confirmStore() {
    return {
        open: false,
        title: 'تأكيد الإجراء',
        message: '',
        confirmLabel: 'تأكيد',
        tone: 'danger',
        resolver: null,

        ask(options = {}) {
            this.title = options.title || 'تأكيد الإجراء';
            this.message = options.message || 'هل أنت متأكد من تنفيذ هذا الإجراء؟';
            this.confirmLabel = options.confirmLabel || 'تأكيد';
            this.tone = options.tone || 'danger';
            this.open = true;

            return new Promise((resolve) => {
                this.resolver = resolve;
            });
        },

        accept() {
            this.open = false;
            this.resolver?.(true);
            this.resolver = null;
        },

        cancel() {
            this.open = false;
            this.resolver?.(false);
            this.resolver = null;
        },
    };
}

export function emptyForm(fields) {
    return Object.fromEntries(Object.keys(fields).map((key) => [key, fields[key]]));
}

export function debounce(fn, wait = 300) {
    let timer;

    return (...args) => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => fn(...args), wait);
    };
}
