<div x-cloak x-show="$store.confirm.open" class="modal-mask z-[90]" @keydown.escape.window="$store.confirm.cancel()">
    <div class="modal-panel max-w-md" @click.outside="$store.confirm.cancel()" x-transition>
        <div class="flex items-start gap-3">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full"
                  :class="$store.confirm.tone === 'danger' ? 'bg-danger-50 text-danger-600' : 'bg-brand-50 text-brand-600'">
                <x-icon name="alert" class="h-5 w-5" />
            </span>
            <div class="min-w-0">
                <h3 class="text-lg font-bold text-ink-900" x-text="$store.confirm.title"></h3>
                <p class="mt-1.5 text-sm leading-6 text-ink-500" x-text="$store.confirm.message"></p>
            </div>
        </div>

        <div class="mt-6 flex gap-3">
            <button type="button" class="btn btn-outline flex-1" @click="$store.confirm.cancel()">إلغاء</button>
            <button
                type="button"
                class="btn flex-1"
                :class="$store.confirm.tone === 'danger' ? 'btn-danger-solid' : 'btn-primary'"
                @click="$store.confirm.accept()"
                x-text="$store.confirm.confirmLabel"
            ></button>
        </div>
    </div>
</div>
