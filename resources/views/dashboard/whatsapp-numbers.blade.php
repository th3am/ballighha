@extends('layouts.app')

@section('title', 'أرقام الواتساب')
@section('page', 'whatsapp-numbers')

@section('content')
    <div x-data="numbersPage()" class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-ink-900">أرقام الواتساب</h1>
                <p class="mt-1 text-sm text-ink-400">اربط أرقامك بمسح رمز QR أو بكود الربط، ثم استخدمها في النشر والجدولة.</p>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" class="btn btn-outline btn-sm" @click="load()">
                    <x-icon name="refresh" class="h-4 w-4" />
                    تحديث
                </button>
                <button type="button" class="btn btn-primary btn-sm" @click="openCreate()">
                    <x-icon name="plus" class="h-4 w-4" />
                    إضافة رقم واتساب
                </button>
            </div>
        </div>

        {{-- Stats --}}
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="card card-pad">
                <p class="stat-label">إجمالي الأرقام</p>
                <p class="stat-value mt-2" x-text="sessions.length"></p>
            </div>
            <div class="card card-pad">
                <p class="stat-label">متصل</p>
                <p class="stat-value mt-2" x-text="connected.length"></p>
            </div>
            <div class="card card-pad">
                <p class="stat-label">بانتظار الربط</p>
                <p class="stat-value mt-2 text-amber-300" x-text="waiting.length"></p>
            </div>
            <div class="card card-pad">
                <p class="stat-label">غير متصل</p>
                <p class="stat-value mt-2 text-ink-400" x-text="offline"></p>
            </div>
        </section>

        {{-- Sessions --}}
        <section class="card card-pad">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-ink-400">يمكنك إضافة 3 أرقام كحد أقصى لكل حساب.</p>
                <h2 class="text-xl font-bold text-brand-600">أرقامك</h2>
            </div>

            <div x-show="loading" class="flex justify-center py-12">
                <span class="h-8 w-8 animate-spin rounded-full border-2 border-brand-100 border-t-brand-600"></span>
            </div>

            <template x-if="!loading && !sessions.length">
                <div class="empty">
                    <x-icon name="whatsapp" class="h-10 w-10 text-brand-300" />
                    <div>
                        <p class="font-medium text-ink-800">لم تضف أي رقم بعد</p>
                        <p class="mt-1 text-sm">ابدأ بإضافة رقم واتساب بصيغة دولية ثم اربطه.</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" @click="openCreate()">إضافة رقم</button>
                </div>
            </template>

            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3" x-show="!loading && sessions.length">
                <template x-for="session in sessions" :key="session.id">
                    <article class="rounded-card border border-line bg-white p-5 shadow-card">
                        <div class="flex items-start justify-between gap-2">
                            <div class="grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-full bg-brand-50 text-brand-600">
                                <template x-if="session.profile?.profilePicturePreviewUrl || session.profile?.profilePictureUrl">
                                    <img class="h-full w-full object-cover" :src="session.profile.profilePicturePreviewUrl || session.profile.profilePictureUrl" alt="صورة حساب واتساب" x-on:error="session.profile.profilePicturePreviewUrl = null; session.profile.profilePictureUrl = null">
                                </template>
                                <template x-if="!session.profile?.profilePicturePreviewUrl && !session.profile?.profilePictureUrl">
                                    <span><x-icon name="whatsapp" class="h-5 w-5" /></span>
                                </template>
                            </div>

                            <div class="text-end">
                                <p class="text-sm font-semibold text-ink-900" x-show="session.profile?.name" x-text="session.profile?.name"></p>
                                <p class="font-num text-md font-medium text-ink-900" x-text="prettyPhone(session.profile?.phoneNumber || session.whatsapp_number)"></p>
                                <p class="mt-1 flex items-center justify-end gap-2 text-sm"
                                   :class="session.status === 'ready' ? 'text-brand-600' : (session.status === 'failed' || session.status === 'disconnected' ? 'text-danger-600' : 'text-amber-300')">
                                    <span class="h-2.5 w-2.5 rounded-full bg-current"></span>
                                    <span x-text="statusLabel(session.status)"></span>
                                </p>
                            </div>
                        </div>

                        <dl class="mt-4 space-y-1.5 text-xs text-ink-400">
                            <div class="flex justify-between gap-3" x-show="session.profile?.about">
                                <dt>النبذة</dt>
                                <dd class="max-w-[70%] truncate text-ink-800" x-text="session.profile?.about"></dd>
                            </div>
                            <div class="flex justify-between">
                                <dt>رقم الجلسة</dt>
                                <dd class="font-num" x-text="'#' + session.id"></dd>
                            </div>
                            <div class="flex justify-between">
                                <dt>آخر نشاط</dt>
                                <dd x-text="timeAgo(session.last_active_at || session.updated_at)"></dd>
                            </div>
                            <div class="flex justify-between" x-show="session.last_error">
                                <dt>آخر خطأ</dt>
                                <dd class="max-w-[60%] truncate text-danger-600" x-text="session.last_error"></dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex flex-wrap items-center gap-2" x-data="{ menu: false }">
                            <template x-if="session.status === 'ready'">
                                <div class="flex flex-wrap gap-2">
                                    <a class="btn btn-sm btn-outline" :href="`/current-statuses?session=${session.id}`">
                                        <x-icon name="eye" class="h-4 w-4" />
                                        الحالات
                                    </a>
                                    <button type="button" class="btn btn-sm btn-warn" @click="logout(session)">تسجيل الخروج</button>
                                </div>
                            </template>

                            <template x-if="session.status !== 'ready'">
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-soft" @click="openPair(session)">
                                        <x-icon name="key" class="h-4 w-4" />
                                        كود الربط
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline" @click="openQr(session)">
                                        <x-icon name="qr" class="h-4 w-4" />
                                        QR
                                    </button>
                                </div>
                            </template>

                            <div class="relative ms-auto flex items-center gap-1">
                                <button type="button" class="btn btn-sm btn-danger" @click="remove(session)" :disabled="deleting.length > 0" :aria-label="'حذف رقم ' + session.whatsapp_number">
                                    <x-icon name="trash" class="h-4 w-4" />
                                    <span x-text="deleting.includes(session.id) ? 'جارٍ الحذف…' : 'حذف الرقم'"></span>
                                </button>
                                <button type="button" class="btn-icon-plain" @click="menu = !menu" aria-label="خيارات">
                                    <x-icon name="more-h" class="h-5 w-5" />
                                </button>

                                <div
                                    x-cloak
                                    x-show="menu"
                                    x-transition.opacity
                                    @click.outside="menu = false"
                                    class="absolute end-0 top-11 z-20 w-48 rounded-shelf border border-line bg-white p-1.5 shadow-pop"
                                >
                                    <button type="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink-800 hover:bg-brand-50" @click="menu = false; openQr(session)">
                                        <x-icon name="qr" class="h-4 w-4 text-brand-600" />
                                        عرض رمز QR
                                    </button>
                                    <button type="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink-800 hover:bg-brand-50" @click="menu = false; openPair(session)">
                                        <x-icon name="key" class="h-4 w-4 text-brand-600" />
                                        كود الربط
                                    </button>
                                    <button type="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-ink-800 hover:bg-brand-50" @click="menu = false; start(session)" x-show="session.status !== 'ready'">
                                        <x-icon name="play-circle" class="h-4 w-4 text-brand-600" />
                                        تشغيل الجلسة
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        {{-- Create modal --}}
        <div x-cloak x-show="createOpen" class="modal-mask">
            <div class="modal-panel max-w-md" @click.outside="createOpen = false" x-transition>
                <div class="modal-head">
                    <div>
                        <p class="text-sm text-brand-600">ربط جديد</p>
                        <h2 class="text-xl font-bold text-ink-900">إضافة رقم واتساب</h2>
                    </div>
                    <button type="button" class="btn-icon-plain" @click="createOpen = false" aria-label="إغلاق">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="createSession()">
                    <div>
                        <label class="label" for="new-phone">رقم الواتساب</label>
                        <div class="input-group">
                            <x-icon name="phone" class="icon" />
                            <input id="new-phone" type="tel" class="input font-num" placeholder="201011626776" x-model="form.whatsapp_number" required>
                        </div>
                        <p class="hint">بصيغة دولية بدون + أو مسافات. مثال مصر: 201011626776.</p>
                    </div>

                    <p class="field-error" x-show="error" x-cloak x-text="error"></p>

                    <button type="submit" class="btn btn-primary btn-block" :disabled="busy">
                        <span x-show="!busy">إنشاء الجلسة</span>
                        <span x-show="busy" x-cloak>جارٍ الإنشاء…</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
