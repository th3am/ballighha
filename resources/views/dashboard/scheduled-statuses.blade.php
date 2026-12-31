@extends('layouts.app')

@section('title', 'جدولة الحالات')
@section('page', 'scheduled-statuses')

@section('content')
    <div x-data="schedulesPage()" class="mx-auto max-w-[1180px] space-y-9 pb-16">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-ink-900">جدولة الحالات</h1>
                <p class="mt-1 text-sm text-ink-500">اختَر محتوى من المكتبة، وحدد موعده، وسيُنشر تلقائيًا.</p>
            </div>
            <a href="/content-library" class="btn btn-outline btn-sm">
                <x-icon name="folder" class="h-4 w-4" />
                فتح المكتبة
            </a>
        </header>

        <form id="schedule-form" class="space-y-8 scroll-mt-6" @submit.prevent="save()">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                <div>
                    <h2 class="text-xl font-bold text-ink-900" x-text="form.editId ? 'تعديل الجدول' : 'جدول جديد'"></h2>
                    <p class="mt-1 text-sm text-ink-400">كل موعد ينشر حالة واحدة من المحتوى الذي تختاره.</p>
                </div>
                <button type="button" class="btn btn-outline btn-sm" x-show="form.editId" @click="resetForm()">إلغاء التعديل</button>
            </div>

            <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(300px,0.8fr)]">
                <section class="card card-pad min-w-0 space-y-5">
                    <h3 class="border-b border-line pb-3 text-base font-bold text-ink-900">المحتوى ورقم الواتساب</h3>
                    <div>
                        <label class="label" for="schedule-name">اسم الجدول</label>
                        <input id="schedule-name" type="text" class="input" x-model="form.name" minlength="3" maxlength="120" placeholder="مثال: أذكار الصباح" required>
                        <p class="hint">اسم يميز هذا الموعد عن جداولك الأخرى.</p>
                    </div>
                    <div>
                        <label class="label" for="schedule-session">رقم الواتساب</label>
                        <select id="schedule-session" class="select" x-model="form.session_id" required>
                            <option value="">اختر رقمًا</option>
                            <template x-for="session in sessions" :key="session.id">
                                <option :value="session.id" x-text="sessionLabel(session)"></option>
                            </template>
                        </select>
                        <p class="hint" x-show="!sessions.length">اربط رقمًا أولاً من صفحة أرقام الواتساب.</p>
                    </div>

                    <div>
                        <label class="label" for="schedule-folder">الفولدر الذي سيُنشر منه</label>
                        <select id="schedule-folder" class="select" x-model="form.category_id" @change="chooseFolder()" required>
                            <option value="">اختر فولدرًا</option>
                            <template x-for="folder in folders" :key="folder.id">
                                <option :value="folder.id" x-text="'— '.repeat(folder.depth) + folder.name"></option>
                            </template>
                        </select>
                        <p class="hint" x-show="!folders.length">لا توجد فولدرات بعد. أنشئ فولدرًا وأضف له محتوى في المكتبة.</p>
                    </div>

                    <div x-show="form.category_id" class="border-t border-line pt-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-base font-bold text-ink-900">ماذا ننشر؟</h3>
                            <span class="text-sm text-ink-500" x-text="foldersLoading ? 'جارٍ التحميل…' : contentTotal + ' حالة متاحة'"></span>
                        </div>
                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            <label class="flex cursor-pointer items-start gap-3 rounded-md border p-3" :class="form.scope === 'all' ? 'border-brand-600 bg-brand-50' : 'border-line'">
                                <input type="radio" name="scope" value="all" x-model="form.scope" class="mt-1 accent-brand-600">
                                <span><strong class="block text-sm text-ink-900">كل محتوى الفولدر</strong><small class="block text-ink-500">يشمل ما تضيفه إليه لاحقًا وفولدراته الداخلية</small></span>
                            </label>
                            <label class="flex cursor-pointer items-start gap-3 rounded-md border p-3" :class="form.scope === 'selected' ? 'border-brand-600 bg-brand-50' : 'border-line'">
                                <input type="radio" name="scope" value="selected" x-model="form.scope" class="mt-1 accent-brand-600">
                                <span><strong class="block text-sm text-ink-900">حالات محددة فقط</strong><small class="block text-ink-500">اختر العناصر التي تريد نشرها</small></span>
                            </label>
                        </div>
                        <p class="mt-3 text-sm text-ink-500" x-show="!foldersLoading && !contentTotal">
                            الفولدر فارغ. <a href="/content-library" class="font-medium text-brand-700 underline">أضف محتوى من المكتبة</a>.
                        </p>
                        <div class="mt-3 max-h-80 divide-y divide-line overflow-y-auto border-y border-line" x-show="form.scope === 'selected' && contents.length">
                            <template x-for="item in contents" :key="item.id">
                                <div class="flex items-center gap-3 py-2.5">
                                    <label class="flex min-w-0 flex-1 cursor-pointer items-center gap-3 text-sm">
                                        <input type="checkbox" class="h-4 w-4 shrink-0 accent-brand-600" :checked="form.content_ids.includes(item.id)" @change="toggleContent(item.id)">
                                        <span class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-md bg-shell text-brand-700">
                                            <template x-if="item.type === 'image' && item.file_url">
                                                <img :src="item.file_url" :alt="item.title || 'صورة الحالة'" class="h-full w-full object-cover" loading="lazy">
                                            </template>
                                            <template x-if="item.type === 'video' && item.file_url">
                                                <video :src="item.file_url" class="h-full w-full object-cover" preload="metadata" muted playsinline></video>
                                            </template>
                                            <template x-if="item.type === 'text'">
                                                <span class="line-clamp-3 px-1 text-center text-[9px] leading-3" x-text="item.body || item.title"></span>
                                            </template>
                                            <template x-if="item.type === 'audio'"><x-icon name="mic" class="h-6 w-6" /></template>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate font-medium text-ink-800" x-text="item.title || item.body || ('حالة #' + item.id)"></span>
                                            <span class="mt-1 block text-xs text-ink-400" x-text="typeLabel(item.type)"></span>
                                        </span>
                                    </label>
                                    <button type="button" class="btn-icon-plain grid h-9 w-9 shrink-0 place-items-center" @click="openItemPreview(item)" :aria-label="'تكبير معاينة ' + (item.title || typeLabel(item.type))" title="فتح معاينة كاملة">
                                        <x-icon name="eye" class="h-5 w-5" />
                                    </button>
                                </div>
                            </template>
                        </div>
                        <p class="mt-2 text-xs text-ink-400" x-show="form.scope === 'selected' && contentTotal > contents.length">تظهر أول 100 حالة. اختر «كل محتوى الفولدر» لنشر العناصر الأخرى أيضًا.</p>
                    </div>
                </section>

                <section class="card card-pad min-w-0 space-y-5">
                    <h3 class="border-b border-line pb-3 text-base font-bold text-ink-900">موعد النشر</h3>
                    <div>
                        <p class="label">أيام النشر</p>
                        <div class="tab-strip">
                            <button type="button" :class="form.repeat === 'daily' ? 'is-active' : ''" @click="setRepeat('daily')">كل يوم</button>
                            <button type="button" :class="form.repeat === 'workdays' ? 'is-active' : ''" @click="setRepeat('workdays')">أيام العمل</button>
                            <button type="button" :class="form.repeat === 'custom' ? 'is-active' : ''" @click="setRepeat('custom')">أيام محددة</button>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2" x-show="form.repeat === 'custom'">
                            <template x-for="day in daysList" :key="day">
                                <button type="button" class="chip" :class="form.days.includes(day) ? 'chip-active' : ''" @click="toggleDay(day)" x-text="dayLabels[day]"></button>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="label" for="schedule-time">الوقت حسب منطقتك الزمنية</label>
                        <input id="schedule-time" type="time" class="input max-w-56" dir="ltr" x-model="form.time" required>
                        <p class="hint">المنطقة الحالية: <span dir="ltr" x-text="scheduleTimezone"></span> · <a href="/settings" class="text-brand-700 underline">تغييرها من الإعدادات</a></p>
                        <p class="hint">ينشر حالة واحدة في هذا الوقت بكل يوم اخترته.</p>
                        <p class="hint" x-show="form.editId">لو عدلت الموعد بعد مرور الوقت الجديد اليوم، النشر القادم هيكون في أول يوم مختار لاحقًا.</p>
                    </div>

                    <div>
                        <label class="label" for="schedule-order">اختيار الحالة</label>
                        <select id="schedule-order" class="select max-w-xs" x-model="form.order">
                            <option value="random">عشوائي من المحتوى المختار</option>
                            <option value="sequence">بالترتيب، ثم من البداية</option>
                        </select>
                    </div>

                    <div class="border-t border-line pt-5">
                        <p class="text-sm font-bold text-ink-900">ملخص الجدول</p>
                        <p class="mt-2 text-sm leading-7 text-ink-700">
                            سيتم نشر <strong>حالة واحدة</strong>
                            <span x-text="form.scope === 'selected' ? 'من ' + form.content_ids.length + ' حالات محددة' : 'من فولدر ' + (chosenFolder?.name || '…')"></span>
                            <span x-text="form.repeat === 'daily' ? 'كل يوم' : (form.repeat === 'workdays' ? 'من الأحد للخميس' : 'في الأيام المحددة')"></span>
                            الساعة <span dir="ltr" x-text="form.time"></span>.
                        </p>
                        <p class="mt-1 text-xs text-ink-500">يجب أن يكون رقم الواتساب متصلًا وقت النشر؛ إذا لم يكن متصلًا تُسجّل محاولة متخطاة.</p>
                    </div>
                </section>
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-line pt-5">
                <button type="submit" class="btn btn-primary" :disabled="form.busy || !sessions.length || !folders.length">
                    <x-icon name="calendar-clock" class="h-4 w-4" />
                    <span x-text="form.busy ? 'جارٍ الحفظ…' : (form.editId ? 'حفظ التعديل' : 'تفعيل الجدول')"></span>
                </button>
                <span class="text-xs text-ink-400">يمكن إيقاف الجدول أو تعديله لاحقًا.</span>
            </div>
        </form>

        <section class="space-y-4 border-t border-line pt-7">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-ink-900">جداولك</h2>
                    <p class="mt-1 text-sm text-ink-400" x-text="activeSchedules.length + ' مفعل من ' + schedules.length"></p>
                </div>
                <button type="button" class="btn btn-outline btn-sm" @click="loadSchedules()">
                    <x-icon name="refresh" class="h-4 w-4" />
                    تحديث
                </button>
            </div>
            <div x-show="loading" class="py-6 text-sm text-ink-400">جارٍ تحميل الجداول…</div>
            <div x-show="!loading && !schedules.length" class="border-y border-line py-8 text-sm text-ink-500">لا توجد جداول بعد. اختر فولدرًا ووقتًا من الأعلى لتبدأ.</div>
            <div class="divide-y divide-line border-y border-line" x-show="!loading && schedules.length">
                <template x-for="schedule in schedules" :key="schedule.id">
                    <article class="flex flex-wrap items-center justify-between gap-4 py-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-bold text-ink-900" x-text="schedule.name"></h3>
                                <span class="badge" :class="schedule.is_active ? 'badge-green' : 'badge-grey'" x-text="schedule.is_active ? 'مفعل' : 'متوقف'"></span>
                            </div>
                            <p class="mt-1 text-sm text-ink-600" x-text="scheduleSummary(schedule)"></p>
                            <p class="mt-1 text-xs text-ink-400" x-text="sessionLabel(schedule.whatsapp_session || {})"></p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="btn btn-outline btn-sm" @click="openPreview(schedule)">القادم</button>
                            <button type="button" class="btn btn-outline btn-sm" x-show="simpleEditable(schedule)" @click="edit(schedule)">تعديل</button>
                            <button type="button" class="btn btn-outline btn-sm" @click="toggleSchedule(schedule)" x-text="schedule.is_active ? 'إيقاف' : 'تفعيل'"></button>
                            <button type="button" class="btn btn-danger btn-sm" @click="removeSchedule(schedule)" aria-label="حذف الجدول" title="حذف الجدول"><x-icon name="trash" class="h-4 w-4" /></button>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        <div x-cloak x-show="itemPreview.open" class="modal-mask">
            <div class="modal-panel max-w-2xl" @click.outside="itemPreview.open = false" x-transition>
                <div class="modal-head">
                    <div>
                        <p class="text-sm text-brand-600" x-text="typeLabel(itemPreview.item?.type)"></p>
                        <h2 class="text-lg font-bold text-ink-900" x-text="itemPreview.item?.title || 'معاينة الحالة'"></h2>
                    </div>
                    <button type="button" class="btn-icon-plain" @click="itemPreview.open = false" aria-label="إغلاق"><x-icon name="x" class="h-5 w-5" /></button>
                </div>
                <template x-if="itemPreview.open && itemPreview.item">
                    <div class="max-h-[75vh] overflow-y-auto">
                        <template x-if="itemPreview.item.type === 'image' && itemPreview.item.file_url">
                            <img :src="itemPreview.item.file_url" :alt="itemPreview.item.title || 'صورة الحالة'" class="mx-auto max-h-[60vh] w-auto max-w-full object-contain">
                        </template>
                        <template x-if="itemPreview.item.type === 'video' && itemPreview.item.file_url">
                            <video :src="itemPreview.item.file_url" class="mx-auto max-h-[60vh] w-full bg-black object-contain" controls preload="metadata" playsinline></video>
                        </template>
                        <template x-if="itemPreview.item.type === 'audio' && itemPreview.item.file_url">
                            <audio :src="itemPreview.item.file_url" class="w-full" controls preload="metadata"></audio>
                        </template>
                        <template x-if="itemPreview.item.type === 'text'">
                            <div class="whitespace-pre-wrap break-words rounded-md p-5 text-base leading-8" :style="{ backgroundColor: itemPreview.item.metadata?.backgroundColor || '#f4f7f5' }" x-text="itemPreview.item.body"></div>
                        </template>
                        <p class="mt-3 whitespace-pre-wrap text-sm leading-7 text-ink-700" x-show="itemPreview.item.caption" x-text="itemPreview.item.caption"></p>
                    </div>
                </template>
            </div>
        </div>

        <div x-cloak x-show="preview.open" class="modal-mask">
            <div class="modal-panel max-w-lg" @click.outside="preview.open = false" x-transition>
                <div class="modal-head">
                    <h2 class="text-xl font-bold text-ink-900">النشر القادم خلال 7 أيام</h2>
                    <button type="button" class="btn-icon-plain" @click="preview.open = false" aria-label="إغلاق"><x-icon name="x" class="h-5 w-5" /></button>
                </div>
                <p x-show="preview.loading" class="py-5 text-sm text-ink-400">جارٍ تحميل المواعيد…</p>
                <p x-show="!preview.loading && !preview.items.length" class="py-5 text-sm text-ink-500">لا توجد مواعيد قادمة خلال 7 أيام.</p>
                <ul x-show="!preview.loading && preview.items.length" class="divide-y divide-line">
                    <template x-for="item in preview.items" :key="item.rule_id + item.scheduled_for">
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <span class="text-ink-800" x-text="formatDateTime(item.scheduled_for)"></span>
                            <span class="text-ink-500" x-text="item.selected_content?.title ? 'مثال: ' + item.selected_content.title : (item.note ? 'لا يوجد محتوى متاح' : 'حالة من الفولدر')"></span>
                        </li>
                    </template>
                </ul>
            </div>
        </div>
    </div>
@endsection
