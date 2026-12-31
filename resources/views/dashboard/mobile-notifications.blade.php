@extends('layouts.app')
@section('title', 'إشعارات التطبيق')
@section('page', 'mobile-notifications')
@section('content')
<div x-data="mobileNotificationsPage()" class="space-y-7" x-show="$store.auth.isAdmin" x-cloak>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">إشعارات التطبيق</h1>
        <button class="btn btn-outline btn-sm" @click="load(page)" :disabled="loading"><x-icon name="refresh" class="h-4 w-4" /> تحديث السجل</button>
    </div>
    <p class="text-sm text-ink-500">الأجهزة التي فعّلت الإشعارات: <strong class="text-brand-600" x-text="devices"></strong></p>
    <p x-show="!configured && !loading" class="text-sm text-danger-600" role="alert">خدمة Firebase غير معدّة على السيرفر. الإرسال غير متاح حاليًا.</p>
    <div class="grid items-start gap-8 lg:grid-cols-2">
        <section>
            <h2 class="mb-4 text-lg font-bold">إشعار جديد</h2>
            <form @submit.prevent="send()" class="space-y-4">
                <div><label for="push-title" class="label">العنوان</label><input id="push-title" class="input" x-model="title" maxlength="120" required></div>
                <div><label for="push-body" class="label">نص الإشعار</label><textarea id="push-body" class="input min-h-[130px]" x-model="body" maxlength="1000" required></textarea></div>
                <button class="btn btn-primary" type="submit" :disabled="busy || !configured || !devices || !title.trim() || !body.trim()"><x-icon name="bell" class="h-4 w-4" /><span x-text="busy ? 'جارٍ الحفظ…' : 'إرسال للجميع'"></span></button>
            </form>
        </section>
        <section aria-label="معاينة الإشعار">
            <h2 class="mb-4 text-lg font-bold">المعاينة</h2>
            <div class="flex gap-3 rounded-lg border border-line bg-shell p-5">
                <img src="/images/ballighha-app-icon.png" alt="" class="h-10 w-10 shrink-0 rounded-lg">
                <div class="min-w-0 flex-1 break-words"><p class="mb-1 text-xs text-ink-500">بلّغها · الآن</p><p class="font-bold" x-text="title || 'عنوان الإشعار'"></p><p class="mt-1 whitespace-pre-wrap text-sm" x-text="body || 'نص الإشعار'"></p></div>
            </div>
        </section>
    </div>
    <section class="border-t border-line pt-6">
        <h2 class="mb-4 text-lg font-bold">سجل الإرسال</h2>
        <p x-show="loading" class="text-ink-500" role="status">جارٍ التحميل…</p>
        <p x-show="!loading && !campaigns.length" class="text-ink-500">لم تُرسل إشعارات بعد.</p>
        <div class="overflow-x-auto" x-show="campaigns.length">
            <table class="w-full text-right text-sm"><thead><tr class="border-b border-line text-ink-500"><th class="py-3">الإشعار</th><th>الحالة</th><th>قُبل لدى Firebase</th><th>فشل</th><th>متبقي</th><th></th></tr></thead>
            <tbody><template x-for="item in campaigns" :key="item.id"><tr class="border-b border-line"><td class="max-w-[320px] py-4 pe-4"><p class="font-bold break-words" x-text="item.title"></p><p class="mt-1 break-words text-ink-500" x-text="item.body"></p><time class="mt-1 block text-xs text-ink-400" x-text="new Date(item.created_at).toLocaleString('ar')"></time></td><td class="whitespace-nowrap pe-4" x-text="label(item.status)"></td><td x-text="item.counts.sent || 0"></td><td x-text="item.counts.failed || 0"></td><td x-text="Number(item.counts.pending || 0) + Number(item.counts.sending || 0)"></td><td><button type="button" class="btn btn-outline btn-sm" x-show="['queued','sending'].includes(item.status)" @click="cancel(item)">إيقاف</button></td></tr></template></tbody></table>
        </div>
        <div class="mt-4 flex items-center gap-3" x-show="lastPage > 1"><button class="btn btn-outline btn-sm" :disabled="page <= 1 || loading" @click="load(page - 1)">السابق</button><span x-text="page + ' / ' + lastPage"></span><button class="btn btn-outline btn-sm" :disabled="page >= lastPage || loading" @click="load(page + 1)">التالي</button></div>
    </section>
</div>
@endsection
