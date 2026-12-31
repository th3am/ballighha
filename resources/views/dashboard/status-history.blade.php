@extends('layouts.app')

@section('title', 'سجل النشر')
@section('page', 'status-history')

@section('content')
    <div x-data="historyPage()" class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-ink-900">سجل النشر</h1>
                <p class="mt-1 text-sm text-ink-400">راجع كل محاولات النشر اليدوية والمجدولة ونتائجها.</p>
            </div>

            <button type="button" class="btn btn-outline btn-sm" @click="load(meta?.current || 1)">
                <x-icon name="refresh" class="h-4 w-4" />
                تحديث
            </button>
        </div>

        {{-- Search + filter --}}
        <section class="card p-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="button" class="btn btn-primary btn-sm" @click="showFilters = !showFilters">
                    <x-icon name="filter" class="h-4 w-4" />
                    تصفية
                </button>

                <div class="relative w-full max-w-[320px]">
                    <x-icon name="search" class="pointer-events-none absolute inset-y-0 end-3 my-auto h-5 w-5 text-ink-300" />
                    <input type="search" class="input pe-10" placeholder="ابحث عن رقم أو نوع…" x-model="search">
                </div>
            </div>

            <div class="mt-4 grid gap-3 border-t border-line pt-4 sm:grid-cols-2 lg:grid-cols-5" x-show="showFilters" x-cloak x-transition>
                <div>
                    <label class="label text-sm" for="h-status">الحالة</label>
                    <select id="h-status" class="select" x-model="filters.status">
                        <option value="">الكل</option>
                        <option value="pending">بانتظار التنفيذ</option>
                        <option value="processing">قيد التنفيذ</option>
                        <option value="published">تم النشر</option>
                        <option value="failed">فشل</option>
                        <option value="skipped">تم التخطي</option>
                    </select>
                </div>

                <div>
                    <label class="label text-sm" for="h-session">الجلسة</label>
                    <select id="h-session" class="select" x-model="filters.whatsapp_session_id">
                        <option value="">كل الجلسات</option>
                        <template x-for="session in sessions" :key="session.id">
                            <option :value="session.id" x-text="sessionLabel(session)"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="label text-sm" for="h-schedule">الجدول</label>
                    <select id="h-schedule" class="select" x-model="filters.schedule_id">
                        <option value="">كل الجداول</option>
                        <template x-for="schedule in schedules" :key="schedule.id">
                            <option :value="schedule.id" x-text="schedule.name"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="label text-sm" for="h-from">من تاريخ</label>
                    <input id="h-from" type="date" class="input" x-model="filters.from">
                </div>

                <div>
                    <label class="label text-sm" for="h-to">إلى تاريخ</label>
                    <input id="h-to" type="date" class="input" x-model="filters.to">
                </div>

                <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-5">
                    <button type="button" class="btn btn-primary btn-sm" @click="applyFilters()">تطبيق</button>
                    <button type="button" class="btn btn-outline btn-sm" @click="resetFilters()">إعادة تعيين</button>
                </div>
            </div>
        </section>

        {{-- Table --}}
        <section class="card overflow-hidden">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>الإجراء</th>
                            <th>الحالة</th>
                            <th>النوع</th>
                            <th>الرقم</th>
                            <th>التاريخ</th>
                            <th>الوقت</th>
                        </tr>
                    </thead>

                    <tbody>
                        <template x-if="loading">
                            <tr>
                                <td colspan="6" class="py-12 text-center">
                                    <span class="mx-auto block h-8 w-8 animate-spin rounded-full border-2 border-brand-100 border-t-brand-600"></span>
                                </td>
                            </tr>
                        </template>

                        <template x-if="!loading && !filteredPosts.length">
                            <tr>
                                <td colspan="6" class="py-12 text-center text-ink-400">لا توجد نتائج مطابقة.</td>
                            </tr>
                        </template>

                        <template x-for="post in filteredPosts" :key="post.id">
                            <tr>
                                <td>
                                    <button type="button" class="btn-icon-plain" @click="openDetail(post)" aria-label="تفاصيل">
                                        <x-icon name="eye" class="h-5 w-5" />
                                    </button>
                                </td>
                                <td>
                                    <span class="badge" :class="`badge-${statusTone(post.status)}`" x-text="statusLabel(post.status)"></span>
                                </td>
                                <td x-text="typeLabel(post.type)"></td>
                                <td class="font-num" x-text="prettyPhone(post.whatsapp_session?.whatsapp_number)"></td>
                                <td x-text="formatDate(post.published_at || post.scheduled_for)"></td>
                                <td x-text="formatTime(post.published_at || post.scheduled_for)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-4" x-show="meta && meta.last > 1">
                <div class="flex items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline" @click="load(meta.current - 1)" :disabled="meta.current <= 1">السابق</button>
                    <button type="button" class="btn btn-sm btn-outline" @click="load(meta.current + 1)" :disabled="meta.current >= meta.last">التالي</button>
                </div>

                <div class="flex items-center gap-1.5">
                    <template x-for="page in pages" :key="page">
                        <button
                            type="button"
                            class="grid h-9 w-9 place-items-center rounded-lg border text-sm"
                            :class="page === meta.current ? 'border-brand-600 bg-brand-600 text-white' : 'border-line-strong bg-white text-ink-800'"
                            @click="load(page)"
                            x-text="page"
                        ></button>
                    </template>
                </div>

                <p class="text-sm text-ink-400">إجمالي <span class="font-num" x-text="meta.total"></span> عملية</p>
            </div>
        </section>

        {{-- Detail modal --}}
        <div x-cloak x-show="detailOpen" class="modal-mask">
            <div class="modal-panel max-w-xl" @click.outside="detailOpen = false" x-transition>
                <div class="modal-head">
                    <div>
                        <p class="text-sm text-brand-600" x-text="detail ? 'عملية #' + detail.id : ''"></p>
                        <h2 class="text-xl font-bold text-ink-900">تفاصيل النشر</h2>
                    </div>
                    <button type="button" class="btn-icon-plain" @click="detailOpen = false" aria-label="إغلاق">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div class="rounded-shelf bg-shell p-3">
                        <dt class="text-xs text-ink-400">الحالة</dt>
                        <dd class="mt-1 font-medium" x-text="detail ? statusLabel(detail.status) : '—'"></dd>
                    </div>
                    <div class="rounded-shelf bg-shell p-3">
                        <dt class="text-xs text-ink-400">النوع</dt>
                        <dd class="mt-1 font-medium" x-text="detail ? typeLabel(detail.type) : '—'"></dd>
                    </div>
                    <div class="rounded-shelf bg-shell p-3">
                        <dt class="text-xs text-ink-400">الجلسة</dt>
                        <dd class="mt-1 font-num font-medium" x-text="detail ? prettyPhone(detail.whatsapp_session?.whatsapp_number) : '—'"></dd>
                    </div>
                    <div class="rounded-shelf bg-shell p-3">
                        <dt class="text-xs text-ink-400">الجدول</dt>
                        <dd class="mt-1 font-medium" x-text="detail?.schedule?.name || '—'"></dd>
                    </div>
                    <div class="rounded-shelf bg-shell p-3">
                        <dt class="text-xs text-ink-400">وقت النشر</dt>
                        <dd class="mt-1 font-medium" x-text="detail ? formatDateTime(detail.published_at || detail.scheduled_for) : '—'"></dd>
                    </div>
                    <div class="rounded-shelf bg-shell p-3">
                        <dt class="text-xs text-ink-400">معرف الحالة</dt>
                        <dd class="mt-1 truncate font-num font-medium" x-text="detail?.gateway_status_id || '—'"></dd>
                    </div>
                </dl>

                <p class="mt-4 rounded-shelf bg-danger-50 p-3 text-sm text-danger-600" x-show="detail?.error" x-text="detail?.error"></p>

                <div class="mt-4" x-show="detail?.response_payload">
                    <p class="label">رد الـ API</p>
                    <pre class="code max-h-[220px] overflow-auto rounded-shelf bg-[#0B1A12] p-4 text-xs leading-6 text-[#C8F3DA]" x-text="detail ? json(detail.response_payload) : ''"></pre>
                </div>
            </div>
        </div>
    </div>
@endsection
