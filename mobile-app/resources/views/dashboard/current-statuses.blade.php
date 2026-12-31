@extends('layouts.app')

@section('title', 'الحالات الحالية')
@section('page', 'current-statuses')

@section('content')
    <div x-data="currentStatusesPage()" class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-ink-900">الحالات الحالية</h1>
                <p class="mt-1 text-sm text-ink-400">حالات آخر 24 ساعة التي رصدها الرقم المتصل. يمكنك حذف حالاتك أنت فقط.</p>
            </div>
            <button type="button" class="btn btn-outline btn-sm" @click="loadStatuses()" :disabled="!sessionId || loadingStatuses">
                <x-icon name="refresh" class="h-4 w-4" />
                تحديث
            </button>
        </div>

        <div class="grid gap-4 border-y border-line py-5 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
            <div class="max-w-md">
                <label class="label" for="current-status-session">رقم الواتساب</label>
                <select id="current-status-session" class="select" x-model="sessionId" @change="onSessionChange()" :disabled="loadingSessions">
                    <option value="">اختر رقمًا</option>
                    <template x-for="session in sessions" :key="session.id">
                        <option :value="session.id" x-text="sessionLabel(session)"></option>
                    </template>
                </select>
            </div>
            <div class="inline-flex w-full overflow-hidden rounded-field border border-line-strong sm:w-auto" role="group" aria-label="نطاق الحالات">
                <button type="button" class="min-h-[45px] flex-1 px-5 text-sm transition sm:flex-none"
                    :class="scope === 'mine' ? 'bg-brand-50 font-semibold text-brand-700' : 'text-ink-800 hover:bg-shell'"
                    :aria-pressed="scope === 'mine'" @click="selectScope('mine')">حالاتي</button>
                <button type="button" class="min-h-[45px] flex-1 border-s border-line-strong px-5 text-sm transition sm:flex-none"
                    :class="scope === 'all' ? 'bg-brand-50 font-semibold text-brand-700' : 'text-ink-800 hover:bg-shell'"
                    :aria-pressed="scope === 'all'" @click="selectScope('all')">كل الحالات</button>
            </div>
        </div>

        <div x-show="error" x-cloak role="alert" class="border-s-4 border-danger-500 bg-danger-50 px-4 py-3 text-sm text-danger-600" x-text="error"></div>

        <div x-show="loadingSessions || loadingStatuses" class="flex justify-center py-14" aria-label="جاري تحميل الحالات">
            <span class="h-8 w-8 animate-spin rounded-full border-2 border-brand-100 border-t-brand-600"></span>
        </div>

        <div x-show="!loadingSessions && !sessions.length" x-cloak class="py-14 text-center">
            <p class="font-medium text-ink-800">لا توجد أرقام واتساب مرتبطة بحسابك.</p>
            <a href="/whatsapp-numbers" class="link mt-3 inline-block">إدارة أرقام الواتساب</a>
        </div>

        <div x-show="!loadingSessions && !loadingStatuses && sessionId && !error" x-cloak>
            <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-lg font-bold text-ink-900" x-text="scope === 'mine' ? 'حالات هذا الرقم' : 'الحالات التي رصدها هذا الرقم'"></h2>
                <p class="text-sm text-ink-400" x-text="`${statuses.length} حالة`"></p>
            </div>

            <div x-show="!statuses.length" class="border-y border-line py-14 text-center text-sm text-ink-400">
                لا توجد حالات حالية لهذا الرقم في النطاق المختار.
            </div>

            <div x-show="statuses.length" class="divide-y divide-line border-y border-line">
                <template x-for="status in statuses" :key="status.id">
                    <article class="flex min-w-0 items-start gap-4 py-5">
                        <div class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-shelf bg-brand-50 text-brand-700">
                            <template x-if="thumbnail(status)">
                                <img class="h-full w-full object-cover" :src="thumbnail(status)" alt="معاينة الحالة">
                            </template>
                            <div x-show="!thumbnail(status)" class="grid place-items-center">
                                <span x-show="status.type === 'image'"><x-icon name="image" class="h-7 w-7" /></span>
                                <span x-show="status.type === 'video'"><x-icon name="video" class="h-7 w-7" /></span>
                                <span x-show="status.type === 'audio'"><x-icon name="mic" class="h-7 w-7" /></span>
                                <span x-show="!['image', 'video', 'audio'].includes(status.type)"><x-icon name="text" class="h-7 w-7" /></span>
                            </div>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-ink-900" x-text="typeLabel(status.type)"></span>
                                <span class="badge" :class="status.fromMe ? 'badge-green' : 'badge-grey'"
                                    x-text="status.fromMe ? 'حالتك' : 'جهة اتصال'"></span>
                                <span class="break-all text-xs text-ink-400" x-show="!status.fromMe"
                                    x-text="status.senderName || status.sender || 'جهة اتصال'"></span>
                            </div>
                            <p class="mt-2 break-words text-sm leading-6 text-ink-800" x-show="status.text || status.caption"
                                x-text="status.text || status.caption"></p>
                            <p class="mt-2 text-xs text-ink-400">
                                <span x-text="statusTime(status.timestamp)"></span>
                                <span class="mx-1">·</span>
                                تنتهي <span x-text="statusTime(status.expiresAt)"></span>
                            </p>
                        </div>

                        <button type="button" class="btn btn-outline btn-sm shrink-0" x-show="status.fromMe"
                            :disabled="Boolean(deletingId)" @click="deleteStatus(status)"
                            :aria-label="`حذف الحالة ${status.id}`" title="حذف الحالة">
                            <x-icon name="trash" class="h-4 w-4" />
                            <span class="hidden sm:inline">حذف</span>
                        </button>
                    </article>
                </template>
            </div>
        </div>
    </div>
@endsection
