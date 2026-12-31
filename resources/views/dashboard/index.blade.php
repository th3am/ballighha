@extends('layouts.app')

@section('title', 'لوحة التحكم')
@section('page', 'dashboard')

@section('content')
    <div x-data="dashboardPage()" class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-ink-900">لوحة التحكم</h1>
                <p class="mt-1 text-sm text-ink-400">نظرة سريعة على أرقامك، جداول النشر، وآخر الحالات.</p>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" class="btn btn-outline btn-sm" @click="refresh()">
                    <x-icon name="refresh" class="h-4 w-4" />
                    تحديث
                </button>
                <a href="/send-status" class="btn btn-primary btn-sm">
                    <x-icon name="send" class="h-4 w-4" />
                    إرسال حالة
                </a>
            </div>
        </div>

        {{-- Stats --}}
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-6">
            <template x-for="metric in metrics" :key="metric.key">
                <a :href="metric.href" class="stat-card group relative flex min-h-[120px] items-center justify-start gap-4 pe-[74px] ps-5 text-start transition hover:border-brand-100">
                    <div class="min-w-0">
                        <p class="stat-label" x-text="metric.label"></p>
                        <p class="stat-value mt-1.5" :class="metric.tone === 'amber' ? 'text-amber-300' : ''" x-text="metric.value"></p>
                        <p class="stat-caption mt-1.5 truncate" x-text="metric.caption"></p>
                    </div>

                    <span class="stat-icon absolute end-4 top-4" :class="metric.tone === 'amber' ? 'bg-amber-50 text-amber-300' : ''">
                        <x-icon name="whatsapp" class="h-5 w-5" x-show="metric.icon === 'whatsapp'" />
                        <x-icon name="calendar-clock" class="h-5 w-5" x-show="metric.icon === 'calendar-clock'" />
                        <x-icon name="send" class="h-5 w-5" x-show="metric.icon === 'send'" />
                        <x-icon name="clock" class="h-5 w-5" x-show="metric.icon === 'clock'" />
                    </span>
                </a>
            </template>
        </section>

        {{-- Charts --}}
        <section class="grid gap-6 lg:grid-cols-[1.1fr_1fr]">
            <article class="card card-pad">
                <div class="mb-6 flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-bold text-ink-900">الحالات خلال الشهر</h2>
                        <p class="mt-1 text-sm text-ink-400">آخر 14 يومًا — <span x-text="chart.total"></span> حالة منشورة</p>
                    </div>
                    <span class="badge badge-green badge-dot">مباشر</span>
                </div>

                <div class="relative">
                    <svg :viewBox="`0 0 ${chart.width} ${chart.height + 6}`" class="h-[190px] w-full">
                        <defs>
                            <linearGradient id="areaFill" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#037432" stop-opacity="0.18"/>
                                <stop offset="100%" stop-color="#037432" stop-opacity="0.02"/>
                            </linearGradient>
                        </defs>

                        <line x1="0" x2="100%" y1="25%" y2="25%" stroke="rgba(0,0,0,0.06)" stroke-width="1" />
                        <line x1="0" x2="100%" y1="50%" y2="50%" stroke="rgba(0,0,0,0.06)" stroke-width="1" />
                        <line x1="0" x2="100%" y1="75%" y2="75%" stroke="rgba(0,0,0,0.06)" stroke-width="1" />
                        <line x1="0" x2="100%" y1="100%" y2="100%" stroke="rgba(0,0,0,0.06)" stroke-width="1" />

                        <path :d="chart.area" fill="url(#areaFill)" />
                        <path :d="chart.line" fill="none" stroke="#037432" stroke-width="2" stroke-linecap="round" />
                    </svg>
                </div>

                <div class="mt-3 flex justify-between text-2xs text-ink-400">
                    <span x-text="chart.points[0]?.label"></span>
                    <span x-text="chart.points[Math.floor(chart.points.length / 2)]?.label"></span>
                    <span x-text="chart.points[chart.points.length - 1]?.label"></span>
                </div>
            </article>

            <article class="card card-pad">
                <h2 class="text-xl font-bold text-ink-900">الحالات حسب النوع</h2>
                <p class="mt-1 text-sm text-ink-400">توزيع الحالات المنشورة على النص والصورة والفيديو.</p>

                <div class="mt-6 flex flex-col items-center gap-6 sm:flex-row sm:justify-center">
                    <div class="relative h-[180px] w-[180px] shrink-0 rounded-full" :style="`background: conic-gradient(${typeBreakdown.gradient})`">
                        <div class="absolute inset-[26px] grid place-items-center rounded-full bg-white">
                            <div class="text-center">
                                <p class="stat-value text-3xl" x-text="typeBreakdown.total"></p>
                                <p class="text-2xs text-ink-400">إجمالي</p>
                            </div>
                        </div>
                    </div>

                    <ul class="w-full space-y-3 sm:w-auto">
                        <template x-for="segment in typeBreakdown.segments" :key="segment.type">
                            <li class="flex items-center justify-between gap-6 text-sm">
                                <span class="flex items-center gap-2 text-ink-800">
                                    <span class="h-4 w-4 rounded-[4px]" :style="`background:${segment.color}`"></span>
                                    <span x-text="segment.label"></span>
                                </span>
                                <span class="font-num font-bold" :style="`color:${segment.color}`" x-text="segment.percent + '%'"></span>
                            </li>
                        </template>
                    </ul>
                </div>
            </article>
        </section>

        {{-- Sessions --}}
        <section class="card card-pad">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <a href="/whatsapp-numbers" class="btn btn-soft btn-sm">
                    <x-icon name="plus" class="h-4 w-4" />
                    اضافة رقم واتساب
                </a>
                <h2 class="text-xl font-bold text-brand-600">ارقام الواتساب المتصلة</h2>
            </div>

            <div x-show="loading" class="flex justify-center py-10">
                <span class="h-8 w-8 animate-spin rounded-full border-2 border-brand-100 border-t-brand-600"></span>
            </div>

            <template x-if="!loading && !sessions.length">
                <div class="empty">
                    <x-icon name="whatsapp" class="h-10 w-10 text-brand-300" />
                    <div>
                        <p class="font-medium text-ink-800">لا يوجد أرقام بعد</p>
                        <p class="mt-1 text-sm">أضف رقم واتساب ثم اربطه بمسح رمز QR.</p>
                    </div>
                    <a href="/whatsapp-numbers" class="btn btn-primary btn-sm">إضافة رقم</a>
                </div>
            </template>

            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3" x-show="!loading && sessions.length">
                <template x-for="session in sessions.slice(0, 3)" :key="session.id">
                    <article class="rounded-card border border-line bg-white p-4 shadow-card">
                        <div class="flex justify-end">
                            <a href="/whatsapp-numbers" class="btn-icon-plain" aria-label="إدارة الأرقام">
                                <x-icon name="more" class="h-5 w-5" />
                            </a>
                        </div>

                        <div class="mx-auto mb-3 grid h-12 w-12 place-items-center overflow-hidden rounded-full bg-brand-50 text-brand-600">
                            <template x-if="session.profile?.profilePicturePreviewUrl || session.profile?.profilePictureUrl">
                                <img class="h-full w-full object-cover" :src="session.profile.profilePicturePreviewUrl || session.profile.profilePictureUrl" alt="صورة حساب واتساب" x-on:error="session.profile.profilePicturePreviewUrl = null; session.profile.profilePictureUrl = null">
                            </template>
                            <template x-if="!session.profile?.profilePicturePreviewUrl && !session.profile?.profilePictureUrl">
                                <span><x-icon name="whatsapp" class="h-5 w-5" /></span>
                            </template>
                        </div>
                        <p class="text-center text-sm font-semibold text-ink-900" x-show="session.profile?.name" x-text="session.profile?.name"></p>
                        <p class="text-center font-num text-base font-medium text-ink-900" x-text="prettyPhone(session.profile?.phoneNumber || session.whatsapp_number)"></p>
                        <p class="mt-1 truncate text-center text-xs text-ink-400" x-show="session.profile?.about" x-text="session.profile?.about"></p>

                        <p class="mt-2 flex items-center justify-center gap-2 text-sm"
                           :class="session.status === 'ready' ? 'text-ink-800' : 'text-amber-300'">
                            <span class="h-2.5 w-2.5 rounded-full" :class="session.status === 'ready' ? 'bg-brand-600' : 'bg-amber-300'"></span>
                            <span x-text="statusLabel(session.status)"></span>
                        </p>

                        <p class="mt-3 text-center text-sm text-ink-400" x-text="session.status === 'ready' ? 'متصل الآن' : 'ربط عن طريق'"></p>

                        <div class="mt-4 flex flex-wrap justify-center gap-2">
                            <template x-if="session.status === 'ready'">
                                <div class="flex gap-2">
                                    <a href="/whatsapp-numbers" class="btn btn-sm btn-outline">إدارة</a>
                                </div>
                            </template>

                            <template x-if="session.status !== 'ready'">
                                <div class="flex gap-2">
                                    <button type="button" class="btn btn-sm btn-soft" @click="$store.linker.openPair(session)">كود الربط</button>
                                    <button type="button" class="btn btn-sm btn-outline" @click="$store.linker.openQr(session)">رمز QR</button>
                                </div>
                            </template>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        {{-- Upcoming --}}
        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                <a href="/status-history" class="text-base font-bold text-brand-600">عرض الكل</a>
                <h2 class="text-base font-bold text-brand-600">الحالات القادمة</h2>
            </div>

            <div class="table-wrap px-3 pb-3">
                <table class="table">
                    <thead>
                        <tr>
                            <th>الحالة</th>
                            <th>الرقم</th>
                            <th>التاريخ</th>
                            <th>الوقت</th>
                            <th>الإجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="!upcoming.length">
                            <tr>
                                <td colspan="5" class="py-8 text-center text-ink-400">لا توجد حالات قادمة مجدولة.</td>
                            </tr>
                        </template>

                        <template x-for="post in upcoming" :key="post.id">
                            <tr>
                                <td x-text="post.content?.title || post.type || 'حالة'"></td>
                                <td class="font-num" x-text="prettyPhone(post.whatsapp_session?.whatsapp_number)"></td>
                                <td x-text="formatDate(post.scheduled_for)"></td>
                                <td x-text="formatTime(post.scheduled_for)"></td>
                                <td>
                                    <a href="/status-history" class="btn-icon-plain" aria-label="التفاصيل">
                                        <x-icon name="more" class="h-5 w-5" />
                                    </a>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
