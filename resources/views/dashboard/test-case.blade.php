@extends('layouts.app')

@section('title', 'تجربة API')
@section('page', 'test-case')

@section('content')
    <div x-data="playgroundPage()" class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-ink-900">تجربة API</h1>
                <p class="mt-1 text-sm text-ink-400">أرسل طلبات مباشرة إلى الـ API بالتوكن المحفوظ في المتصفح.</p>
            </div>

            <a href="/api/documentation" target="_blank" rel="noreferrer" class="btn btn-outline btn-sm">
                <x-icon name="external" class="h-4 w-4" />
                توثيق Swagger
            </a>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="card card-pad">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-xl font-bold text-ink-900">الطلب</h2>
                    <span class="badge badge-amber">للاختبار فقط</span>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <template x-for="preset in presets" :key="preset.label">
                        <button type="button" class="chip" @click="usePreset(preset)" x-text="preset.label"></button>
                    </template>
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="run()">
                    <div class="grid grid-cols-[120px_1fr] gap-3">
                        <div>
                            <label class="label" for="pg-method">Method</label>
                            <select id="pg-method" class="select font-num" x-model="method">
                                <option>GET</option>
                                <option>POST</option>
                                <option>PATCH</option>
                                <option>DELETE</option>
                            </select>
                        </div>
                        <div>
                            <label class="label" for="pg-path">المسار</label>
                            <input id="pg-path" class="input font-num" dir="ltr" x-model="path" required>
                        </div>
                    </div>

                    <div>
                        <label class="label" for="pg-body">جسم الطلب (JSON)</label>
                        <textarea id="pg-body" rows="10" class="textarea font-num text-sm" dir="ltr" placeholder='{"whatsapp_number":"201011626776"}' x-model="body"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" :disabled="busy">
                        <span x-show="!busy">إرسال الطلب</span>
                        <span x-show="busy" x-cloak>جارٍ الإرسال…</span>
                    </button>
                </form>
            </section>

            <section class="card overflow-hidden">
                <div class="card-head">
                    <div>
                        <h2 class="section-title">الرد</h2>
                        <p class="section-sub" x-text="responseMeta || 'لم يتم إرسال أي طلب بعد.'"></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="badge" :class="status && status < 400 ? 'badge-green' : 'badge-red'" x-show="status" x-text="status"></span>
                        <span class="badge badge-grey" x-show="duration !== null" x-text="duration + 'ms'"></span>
                    </div>
                </div>

                <pre class="code max-h-[520px] min-h-[360px] overflow-auto bg-[#0B1A12] p-5 text-xs leading-6 text-[#C8F3DA]" x-text="response ? json(response) : '{}'"></pre>
            </section>
        </div>
    </div>
@endsection
