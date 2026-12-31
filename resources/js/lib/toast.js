export function toastStore() {
    let counter = 0;

    return {
        items: [],
        push(message, type = 'success') {
            const id = ++counter;
            this.items.push({ id, message, type });
            window.setTimeout(() => this.remove(id), 4800);
        },
        success(message) {
            this.push(message, 'success');
        },
        error(message) {
            this.push(message, 'error');
        },
        remove(id) {
            this.items = this.items.filter((item) => item.id !== id);
        },
    };
}

export function notify(message, type = 'success') {
    const store = window.Alpine?.store('toast');

    if (store) {
        store.push(message, type);
        return;
    }

    window.console.log(`[${type}] ${message}`);
}
