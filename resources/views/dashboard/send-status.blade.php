@extends('layouts.app')

@section('title', 'حالة تجريبية')
@section('page', 'send-status')

@section('content')
    <div x-data="sendPage()" class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-ink-900">حالة تجريبية</h1>
                <p class="mt-1 text-sm text-ink-400">انشر نصًا أو ملفًا من جهازك أو سجل صوتًا مباشرة للتأكد من أن الربط يعمل.</p>
            </div>

            <button type="button" class="btn btn-outline btn-sm" @click="loadStories()">
                <x-icon name="eye" class="h-4 w-4" />
                عرض الحالات المنشورة
            </button>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,420px)_minmax(0,1fr)]">
            {{-- Composer --}}
            <section class="card card-pad">
                <div>
                    <label class="label" for="send-session">اختر رقم الواتساب</label>
                    <div class="relative">
                        <select id="send-session" class="select" x-model="sessionId" @change="onSessionChange()">
                            <option value="">اختر رقمًا…</option>
                            <template x-for="session in sessions" :key="session.id">
                                <option :value="session.id" x-text="sessionLabel(session)"></option>
                            </template>
                        </select>
                    </div>
                    <p class="hint" x-show="!readySessions.length">لا يوجد رقم متصل. اربط رقمًا أولاً من صفحة أرقام الواتساب.</p>
                </div>

                <div class="mt-6">
                    <p class="label">محتوى الحالة</p>

                    <div class="tab-strip">
                        <button type="button" :class="tab === 'text' ? 'is-active' : ''" @click="setTab('text')">نص</button>
                        <button type="button" :class="tab === 'image' ? 'is-active' : ''" @click="setTab('image')">صورة</button>
                        <button type="button" :class="tab === 'video' ? 'is-active' : ''" @click="setTab('video')">فيديو</button>
                        <button type="button" :class="tab === 'audio' ? 'is-active' : ''" @click="setTab('audio')">صوت</button>
                    </div>

                    <div class="rounded-be-field rounded-bs-field border border-line-strong bg-white p-3">
                        {{-- Text --}}
                        <div x-show="tab === 'text'">
                            <textarea class="min-h-[210px] w-full resize-none border-0 bg-transparent p-0 text-base leading-8 text-ink-800 placeholder:text-ink-400 focus:outline-none focus:ring-0" rows="8" maxlength="700" placeholder="اكتب نص الحالة هنا..." x-model="text"></textarea>

                            <div class="mt-2 flex items-center justify-between">
                                <div class="flex items-center gap-3 text-ink-400">
                                    <button type="button" class="btn-icon-plain" title="خلفية الحالة">
                                        <x-icon name="image" class="h-5 w-5" />
                                    </button>
                                    <button type="button" class="btn-icon-plain" title="نسخ النص" @click="navigator.clipboard.writeText(text)">
                                        <x-icon name="copy" class="h-5 w-5" />
                                    </button>
                                </div>
                                <span class="text-xs text-ink-300" x-text="text.length + ' / 700'"></span>
                            </div>

                            <div class="mt-3 grid grid-cols-2 gap-3 border-t border-line pt-3">
                                <div>
                                    <label class="label text-sm" for="send-bg">لون الخلفية</label>
                                    <input id="send-bg" type="color" class="input h-11 p-1" x-model="background">
                                </div>
                                <div>
                                    <label class="label text-sm" for="send-font">الخط</label>
                                    <select id="send-font" class="select" x-model="font">
                                        <option value="0">Sans</option>
                                        <option value="1">Serif</option>
                                        <option value="2">Norican</option>
                                        <option value="3">Bryndan Write</option>
                                        <option value="4">Bebas Neue</option>
                                        <option value="5">Oswald</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- Image --}}
                        <div x-show="tab === 'image'" class="space-y-3">
                            <div>
                                <label class="label text-sm" for="img-file">ارفع صورة من جهازك</label>
                                <input id="img-file" type="file" class="input py-2.5" accept="image/jpeg,image/png,image/webp" @change="pickFile('image', $event)">
                            </div>
                            <div>
                                <label class="label text-sm" for="img-caption">الوصف (اختياري)</label>
                                <textarea id="img-caption" rows="4" class="textarea" placeholder="نص مرافق للصورة" x-model="imageCaption"></textarea>
                            </div>
                            <p class="hint">JPG أو PNG أو WebP، حتى 10 ميجابايت.</p>
                        </div>

                        {{-- Video --}}
                        <div x-show="tab === 'video'" class="space-y-3">
                            <div>
                                <label class="label text-sm" for="vid-file">ارفع فيديو من جهازك</label>
                                <input id="vid-file" type="file" class="input py-2.5" accept="video/mp4,video/quicktime,video/webm" @change="pickFile('video', $event)">
                            </div>
                            <div>
                                <label class="label text-sm" for="vid-caption">الوصف (اختياري)</label>
                                <textarea id="vid-caption" rows="4" class="textarea" placeholder="نص مرافق للفيديو" x-model="videoCaption"></textarea>
                            </div>
                            <p class="hint">MP4 أو MOV أو WebM، حتى 100 ميجابايت.</p>
                        </div>

                        <div x-show="tab === 'audio'" class="space-y-3">
                            <div>
                                <label class="label text-sm" for="voice-file">ارفع ملفًا صوتيًا أو سجل الآن</label>
                                <input id="voice-file" type="file" class="input py-2.5" accept="audio/ogg,audio/webm,audio/mp4,audio/mpeg,.m4a" @change="pickFile('audio', $event)">
                            </div>
                            <div class="flex flex-wrap items-center gap-3">
                                <button type="button" class="btn btn-outline btn-sm" x-show="!recording" @click="startRecording()"><x-icon name="mic" class="h-4 w-4" /> تسجيل صوت</button>
                                <button type="button" class="btn btn-danger btn-sm" x-show="recording" @click="finishRecording()"><x-icon name="pause" class="h-4 w-4" /> إيقاف التسجيل</button>
                                <span class="text-sm text-danger-600" x-show="recording">جارٍ التسجيل…</span>
                            </div>
                            <audio controls class="w-full" x-show="voicePreviewUrl" :src="voicePreviewUrl"></audio>
                            <div>
                                <label class="label text-sm" for="voice-bg">لون خلفية الحالة الصوتية</label>
                                <input id="voice-bg" type="color" class="input h-11 w-24 p-1" x-model="voiceBackground">
                            </div>
                            <p class="hint">مدة التسجيل حتى 90 ثانية. سيتم تحويله تلقائيًا لصيغة مناسبة للنشر.</p>
                        </div>
                    </div>
                </div>

                <p class="mt-3 text-xs text-ink-500" x-show="tab !== 'text'">هذا الملف للنشر التجريبي فقط ولن يُضاف إلى مكتبة المحتوى.</p>

                <button type="button" class="btn btn-primary btn-block mt-5" @click="send()" :disabled="busy || recording || !sessionId">
                    <span x-show="!busy">نشر الحالة التجريبية</span>
                    <span x-show="busy" x-cloak>جارٍ الإرسال…</span>
                </button>
            </section>

            <div class="space-y-6">
                {{-- Response --}}
                <section class="card overflow-hidden">
                    <div class="card-head">
                        <div>
                            <h2 class="section-title">آخر رد من الـ API</h2>
                            <p class="section-sub" x-text="resultMeta || 'لم يتم إرسال أي طلب بعد.'"></p>
                        </div>
                        <span class="badge badge-grey" x-text="result ? 'تم' : 'بانتظار'"></span>
                    </div>

                    <pre class="code max-h-[280px] overflow-auto bg-[#0B1A12] p-5 text-xs leading-6 text-[#C8F3DA]" x-text="json(result || { message: 'لم يتم إرسال أي طلب بعد.' })"></pre>
                </section>

                {{-- Published statuses --}}
                <section class="card overflow-hidden">
                    <div class="card-head">
                        <div>
                            <h2 class="section-title">الحالات المنشورة</h2>
                            <p class="section-sub">الحالات الحالية على الرقم المحدد خلال آخر 24 ساعة، بما فيها المنشورة من الهاتف.</p>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" @click="loadStories()">
                            <x-icon name="refresh" class="h-4 w-4" />
                            تحميل
                        </button>
                    </div>

                    <div class="p-5">
                        <div x-show="storiesLoading" class="flex justify-center py-6">
                            <span class="h-6 w-6 animate-spin rounded-full border-2 border-brand-100 border-t-brand-600"></span>
                        </div>

                        <template x-if="!storiesLoading && !stories.length">
                            <p class="text-center text-sm text-ink-400" x-text="storiesLoaded ? 'لا توجد حالات حالية لهذا الرقم.' : 'اختر رقمًا متصلًا لعرض حالاته.'"></p>
                        </template>

                        <ul class="space-y-3" x-show="!storiesLoading && stories.length">
                            <template x-for="(story, index) in stories" :key="story.id || index">
                                <li class="flex items-start gap-3 rounded-shelf border border-line p-3">
                                    <template x-if="storyThumbnail(story)">
                                        <img class="h-16 w-16 shrink-0 rounded object-cover" :src="storyThumbnail(story)" alt="معاينة الحالة">
                                    </template>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-semibold text-ink-800" x-text="storyType(story.type)"></span>
                                            <span class="badge badge-grey" x-text="storySource(story.source)"></span>
                                        </div>
                                        <p class="mt-1 break-words text-sm text-ink-800" x-show="story.text || story.caption" x-text="story.text || story.caption"></p>
                                        <p class="mt-1 text-xs text-ink-400">
                                            <span x-text="storyTime(story.timestamp)"></span>
                                            <span class="mx-1">·</span>
                                            تنتهي <span x-text="storyTime(story.expiresAt)"></span>
                                        </p>
                                    </div>
                                    <button type="button" class="btn btn-outline btn-sm shrink-0" x-show="story.fromMe"
                                        :disabled="deleteId === story.id" @click="deleteStatus(story.id)"
                                        title="حذف الحالة" aria-label="حذف الحالة">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
