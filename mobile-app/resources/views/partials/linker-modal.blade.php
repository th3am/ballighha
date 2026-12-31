<div x-cloak x-show="$store.linker.open" class="modal-mask" @keydown.escape.window="$store.linker.close()">
    <div class="modal-panel w-full max-w-[550px] p-4 sm:p-6" @click.outside="$store.linker.close()" x-transition>
        <div class="mb-4 flex items-center justify-between">
            <p class="text-sm text-ink-400" x-text="$store.linker.session ? 'ربط رقم ' + $store.linker.session.whatsapp_number : ''"></p>
            <button type="button" class="btn-icon-plain" @click="$store.linker.close()" aria-label="إغلاق">
                <x-icon name="x" class="h-5 w-5" />
            </button>
        </div>

        <div class="mb-5 grid grid-cols-2 gap-1 overflow-hidden rounded-field bg-[#F2F2F2] p-1 dark:bg-[#26382e]">
            <button
                type="button"
                class="rounded-lg py-2.5 text-base transition"
                :class="$store.linker.mode === 'pair' ? 'bg-white font-medium text-brand-700 shadow-sm' : 'text-ink-800'"
                @click="$store.linker.setMode('pair')"
            >
                رقم الهاتف
            </button>
            <button
                type="button"
                class="rounded-lg py-2.5 text-base transition"
                :class="$store.linker.mode === 'qr' ? 'bg-white font-medium text-brand-700 shadow-sm' : 'text-ink-800'"
                @click="$store.linker.setMode('qr')"
            >
                رمز QR
            </button>
        </div>

        {{-- Pairing code mode --}}
        <div x-show="$store.linker.mode === 'pair'" class="space-y-5">
            <p class="text-lg font-bold text-ink-900">كود الربط</p>

            <div class="flex min-h-[76px] items-center justify-center rounded-card bg-brand-600 px-4 py-4">
                <p class="font-num text-2xl tracking-[0.2em] text-white sm:text-3xl" x-text="$store.linker.pairCode || '— — — —'"></p>
            </div>

            <template x-if="$store.linker.pairCode">
                <button type="button" class="btn btn-soft btn-sm" @click="$store.linker.copy($store.linker.pairCode)">
                    <x-icon name="copy" class="h-4 w-4" />
                    نسخ الكود
                </button>
            </template>

            <div class="rounded-card bg-black/[0.03] p-4">
                <div class="space-y-3 text-sm leading-7 text-ink-800">
                    <p>1- افتح واتساب على هاتفك</p>
                    <div class="h-px bg-black/10"></div>
                    <p>2- اضغط <b>قائمة</b> ثم <b>الأجهزة المرتبطة</b></p>
                    <div class="h-px bg-black/10"></div>
                    <p>3- اضغط <b>ربط جهاز</b> باستخدام رقم الهاتف</p>
                    <div class="h-px bg-black/10"></div>
                    <p>4- أدخل كود الربط على هاتفك</p>
                </div>
            </div>

            <div class="space-y-2">
                <label class="label" for="pair-phone">رقم الهاتف بصيغة دولية</label>
                <input id="pair-phone" type="tel" class="input font-num" x-model="$store.linker.phone" placeholder="201011626776">
                <p class="hint">اتركه كما هو لاستخدام رقم الجلسة المسجل.</p>
            </div>

            <p class="field-error" x-show="$store.linker.error" x-text="$store.linker.error"></p>

            <button type="button" class="btn btn-outline btn-block" @click="$store.linker.requestPair()" :disabled="$store.linker.loading">
                <span x-show="!$store.linker.loading">تغيير الرقم / طلب كود جديد</span>
                <span x-show="$store.linker.loading">جاري إنشاء الكود…</span>
            </button>
        </div>

        {{-- QR mode --}}
        <div x-show="$store.linker.mode === 'qr'" class="space-y-5">
            <div class="relative grid min-h-[300px] place-items-center rounded-card bg-shell p-3">
                <template x-if="$store.linker.qrSrc">
                    <img :src="$store.linker.qrSrc" alt="QR code" class="h-[300px] w-[300px] rounded-shelf object-contain">
                </template>

                <template x-if="!$store.linker.qrSrc && $store.linker.qrSvg">
                    <div class="h-[300px] w-[300px] [&>svg]:h-full [&>svg]:w-full" x-html="$store.linker.qrSvg"></div>
                </template>

                {{-- Still waiting for the code (polling every 3s) --}}
                <template x-if="!$store.linker.qrSrc && !$store.linker.qrSvg && !$store.linker.linked && $store.linker.loading">
                    <div class="flex flex-col items-center gap-3 px-4 text-center">
                        <span class="h-10 w-10 animate-spin rounded-full border-2 border-brand-200 border-t-brand-600"></span>
                        <p class="text-sm text-ink-600" x-text="$store.linker.statusText || 'جاري تجهيز رمز QR…'"></p>
                        <p class="text-2xs text-ink-400" x-text="$store.linker.pollLabel"></p>
                        <p class="text-2xs text-ink-300">طلب جديد كل 3 ثوانٍ</p>
                    </div>
                </template>

                {{-- Linked successfully --}}
                <template x-if="$store.linker.linked">
                    <div class="flex flex-col items-center gap-3 px-4 text-center">
                        <span class="grid h-14 w-14 place-items-center rounded-full bg-brand-50 text-brand-600">
                            <x-icon name="check-circle" class="h-8 w-8" />
                        </span>
                        <p class="text-base font-bold text-ink-900">تم ربط الرقم بنجاح</p>
                        <p class="text-sm text-ink-500">أصبح الرقم جاهزًا للنشر والجدولة. يمكنك إغلاق هذه النافذة.</p>
                    </div>
                </template>

                {{-- Stopped with an error / attempts exhausted --}}
                <template x-if="!$store.linker.qrSrc && !$store.linker.qrSvg && !$store.linker.linked && !$store.linker.loading">
                    <div class="flex flex-col items-center gap-3 px-4 text-center">
                        <x-icon name="qr" class="h-12 w-12 text-brand-300" />
                        <p class="text-sm text-ink-500" x-text="$store.linker.error || 'رمز QR غير متاح حاليًا.'"></p>
                    </div>
                </template>

                {{-- Live badge while a code is displayed --}}
                <span
                    x-show="$store.linker.qrSrc || $store.linker.qrSvg"
                    class="absolute end-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-white/90 px-2.5 py-1 text-2xs font-medium text-brand-700 shadow-sm"
                >
                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-brand-500"></span>
                    يتحدّث تلقائيًا
                </span>
            </div>

            <div class="rounded-card bg-black/[0.03] p-4" x-show="!$store.linker.linked">
                <div class="space-y-3 text-sm leading-7 text-ink-800">
                    <p>1- افتح واتساب على هاتفك</p>
                    <div class="h-px bg-black/10"></div>
                    <p>2- اضغط <b>قائمة</b> ثم <b>الأجهزة المرتبطة</b></p>
                    <div class="h-px bg-black/10"></div>
                    <p>3- اضغط <b>ربط جهاز</b> وامسح رمز QR</p>
                </div>
            </div>

            <button type="button" class="btn btn-outline btn-block" @click="$store.linker.startPolling()" x-show="!$store.linker.linked">
                <x-icon name="refresh" class="h-5 w-5" />
                إعادة المحاولة الآن
            </button>

            <button type="button" class="btn btn-primary btn-block" @click="$store.linker.close()" x-show="$store.linker.linked" x-cloak>
                إغلاق
            </button>
        </div>
    </div>
</div>
