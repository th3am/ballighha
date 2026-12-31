@extends('layouts.app')

@section('title', 'استوديو المحتوى الديني')
@section('page', 'hadith-studio')

@section('content')
<div x-data="hadithStudioPage()" class="space-y-6 pb-16">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-line pb-5">
        <div>
            <h1 class="text-2xl font-bold text-ink-900">استوديو المحتوى الديني</h1>
            <p class="mt-1 text-sm text-ink-500">راجع النص الأصلي واحفظه مرة واحدة، ثم صممه في أي وقت داخل الفولدر الذي تختاره.</p>
        </div>
        <a href="/content-library" class="btn btn-outline btn-sm"><x-icon name="layers" class="h-4 w-4" /> مكتبة المحتوى</a>
    </div>

    <div class="flex flex-wrap gap-2 border-b border-line">
        <button type="button" class="border-b-2 px-4 py-3 text-sm font-bold" :class="mode === 'hadith' ? 'border-brand-600 text-brand-700' : 'border-transparent text-ink-500'" @click="setMode('hadith')">أحاديث من المصدر</button>
        <button type="button" class="border-b-2 px-4 py-3 text-sm font-bold" :class="mode === 'quran' ? 'border-brand-600 text-brand-700' : 'border-transparent text-ink-500'" @click="setMode('quran')">آيات قرآنية</button>
        <button type="button" class="border-b-2 px-4 py-3 text-sm font-bold" :class="mode === 'saved' ? 'border-brand-600 text-brand-700' : 'border-transparent text-ink-500'" @click="setMode('saved')">النصوص المحفوظة</button>
        <button type="button" class="border-b-2 px-4 py-3 text-sm font-bold" :class="mode === 'dhikr' ? 'border-brand-600 text-brand-700' : 'border-transparent text-ink-500'" @click="setMode('dhikr')">ذِكر راجعته يدويًا</button>
    </div>

    <div class="grid items-start gap-7 xl:grid-cols-[minmax(0,1fr)_minmax(320px,420px)]">
        <div class="space-y-6 min-w-0">
            <section x-show="mode === 'hadith'" class="space-y-5">
                <div>
                    <h2 class="text-lg font-bold">ابحث عن حديث</h2>
                    <p class="mt-1 text-sm text-ink-500">المحتوى من HadeethEnc.com. افتح الحديث لمراجعة نصه كاملًا ودرجته قبل الحفظ.</p>
                </div>
                <form class="flex flex-wrap gap-2" @submit.prevent="search()">
                    <label class="sr-only" for="hadith-phrase">عبارة البحث</label>
                    <input id="hadith-phrase" class="input min-w-[200px] flex-1" type="search" x-model="phrase" placeholder="ابحث بعبارة من الحديث" maxlength="120">
                    <button type="submit" class="btn btn-primary" :disabled="searching"><x-icon name="search" class="h-4 w-4" /><span x-text="searching ? 'جارٍ البحث...' : 'بحث'"></span></button>
                </form>

                <div x-cloak x-show="results.length" class="max-h-[430px] overflow-y-auto divide-y divide-line border-y border-line">
                    <template x-for="item in results" :key="item.id">
                        <button type="button" class="flex w-full items-start justify-between gap-4 px-2 py-4 text-right hover:bg-brand-50" :class="selected?.id === item.id ? 'bg-brand-50' : ''" @click="select(item.id)">
                            <span class="min-w-0 font-medium text-ink-800" x-text="item.title"></span>
                            <span class="shrink-0 text-xs text-ink-500" x-text="'#' + item.id"></span>
                        </button>
                    </template>
                </div>
                <p x-cloak x-show="!searching && phrase && !results.length" class="text-sm text-ink-500">اكتب عبارة وابحث لعرض الأحاديث.</p>

                <div x-cloak x-show="selected" class="rounded-card border border-line bg-white p-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-base font-bold">النص الأصلي</h3>
                        <span class="badge" :class="isSahih ? 'badge-green' : 'bg-amber-50 text-amber-700'" x-text="selected?.grade || 'الدرجة غير متاحة'"></span>
                    </div>
                    <p class="whitespace-pre-line leading-8 text-ink-800" x-text="selected?.text"></p>
                    <div class="mt-5 space-y-1 border-t border-line pt-4 text-sm text-ink-500">
                        <p><span class="font-bold text-ink-800">التخريج:</span> <span x-text="selected?.attribution"></span></p>
                        <p><span class="font-bold text-ink-800">المرجع كاملًا:</span> <span class="whitespace-pre-line" x-text="selected?.reference || 'غير متاح'"></span></p>
                        <a :href="selected?.source_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-brand-700 underline">عرضه في المصدر <x-icon name="external" class="h-4 w-4" /></a>
                    </div>
                    <p x-cloak x-show="selected && !isSahih" class="mt-4 rounded-card bg-amber-50 p-3 text-sm text-amber-700">لا يمكن حفظه تحت عنوان «حديث صحيح» لأن درجته ليست «صحيح».</p>
                    <div x-show="isSahih && !existing?.source" class="mt-4 space-y-3 border-t border-line pt-4">
                        <label class="flex items-start gap-2 text-sm text-ink-700"><input type="checkbox" class="mt-1 accent-green-700" x-model="reviewed"> راجعت النص والدرجة والتخريج في المصدر الأصلي.</label>
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!reviewed || approving" @click="approve()"><span x-text="approving ? 'جارٍ الحفظ...' : 'اعتماد وحفظ النص الأصلي'"></span></button>
                    </div>
                </div>
            </section>

            <section x-show="mode === 'quran'" x-cloak class="space-y-5">
                <div>
                    <h2 class="text-lg font-bold">اختر نطاق الآيات</h2>
                    <p class="mt-1 text-sm text-ink-500">اختر سورة وبداية ونهاية الآيات المتتابعة. راجع النص بالرسم العثماني قبل اعتماده؛ لن نختصر أي آية.</p>
                </div>
                <form class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_105px_105px_auto]" @submit.prevent="loadAyah()">
                    <div><label for="quran-surah" class="mb-1 block text-sm font-medium">السورة</label><select id="quran-surah" class="select w-full" x-model="quranSurah" @change="resetAyahSelection()"><option value="">اختر سورة</option><template x-for="surah in quranSurahs" :key="surah.number"><option :value="surah.number" x-text="surah.number + ' · ' + surah.name"></option></template></select></div>
                    <div><label for="quran-ayah" class="mb-1 block text-sm font-medium">من آية</label><input id="quran-ayah" type="number" min="1" :max="quranSurahs.find(item => item.number === Number(quranSurah))?.number_of_ayahs || 286" class="input w-full" x-model="quranAyah" @input="quranEndAyah = quranAyah; resetAyahSelection()"></div>
                    <div><label for="quran-end-ayah" class="mb-1 block text-sm font-medium">إلى آية</label><input id="quran-end-ayah" type="number" :min="quranAyah || 1" :max="quranSurahs.find(item => item.number === Number(quranSurah))?.number_of_ayahs || 286" class="input w-full" x-model="quranEndAyah" @input="resetAyahSelection()"></div>
                    <button type="submit" class="btn btn-outline self-end" :disabled="loading">عرض الآيات</button>
                </form>
                <p class="text-xs text-ink-500">يمكن اختيار حتى 20 آية متتابعة. لو النطاق أطول من مساحة صورة واحدة، احفظه كنص أو قسّمه لصور أقصر.</p>
                <div x-cloak x-show="ayahInfo" class="rounded-card border border-line bg-white p-5">
                    <div class="mb-3 flex flex-wrap justify-between gap-3"><h3 class="font-bold" x-text="ayahInfo?.title"></h3><span class="text-sm text-ink-500">الرسم العثماني</span></div>
                    <div class="space-y-2 text-xl leading-loose text-ink-900"><template x-for="verse in ayahInfo?.verses || []" :key="verse.number"><p><span x-text="verse.text"></span> <span class="text-brand-700" x-text="'﴿' + verse.number + '﴾'"></span></p></template></div>
                    <div class="mt-5 border-t border-line pt-4 text-sm text-ink-500"><p><span class="font-bold text-ink-800">المرجع:</span> <span x-text="ayahInfo?.reference"></span></p><a :href="ayahInfo?.source_url" target="_blank" rel="noopener noreferrer" class="text-brand-700 underline">عرض النص في المصدر</a></div>
                    <div x-show="!existing?.source" class="mt-4 space-y-3"><label class="flex items-start gap-2 text-sm text-ink-700"><input type="checkbox" class="mt-1 accent-green-700" x-model="reviewed"> راجعت نص الآية ورقم السورة والآية من المصدر.</label><button type="button" class="btn btn-primary btn-sm" :disabled="!reviewed || approving" @click="approve()"><span x-text="approving ? 'جارٍ الحفظ...' : 'اعتماد وحفظ الآية الأصلية'"></span></button></div>
                </div>
            </section>

            <section x-cloak x-show="(mode === 'hadith' || mode === 'quran') && (lookupLoading || existing)" class="rounded-card border border-amber-200 bg-amber-50 p-4" aria-live="polite">
                <p x-show="lookupLoading" class="text-sm text-ink-600">جارٍ فحص المكتبة بحثًا عن نفس المحتوى...</p>
                <template x-if="existing">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="font-bold text-amber-900" x-text="existing.source.renderings_count ? 'تنبيه: المحتوى ده أُضيف من قبل' : 'النص الأصلي محفوظ من قبل'"></h3>
                                <p class="mt-1 text-sm text-ink-700" x-text="existing.source.renderings_count ? `موجود ${existing.source.renderings_count} حالة محفوظة من نفس ${mode === 'quran' ? 'نطاق الآيات' : 'الحديث'}. راجع المعاينات قبل إضافة نسخة جديدة.` : 'النص مُراجع ومحفوظ، لكن لم تُحفظ منه حالات بعد.'"></p>
                            </div>
                            <button x-show="!source" type="button" class="btn btn-outline btn-sm" @click="useExisting()">استخدم النص المحفوظ</button>
                        </div>
                        <div x-show="existing.renderings.length" class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            <template x-for="item in existing.renderings" :key="item.id">
                                <button type="button" class="min-w-0 overflow-hidden rounded-card border border-line bg-white text-right hover:border-brand-600" @click="existingPreview = item" :aria-label="'معاينة ' + (item.type === 'text' ? 'النص' : 'الصورة')">
                                    <img x-show="item.type === 'image' && item.preview_url" :src="item.preview_url" alt="" class="h-24 w-full bg-ink-100 object-contain">
                                    <span x-show="item.type === 'text'" class="block h-24 overflow-hidden whitespace-pre-line px-3 py-2 text-xs leading-6 text-ink-800" x-text="item.body"></span>
                                    <span class="block truncate px-3 py-2 text-xs text-ink-600" x-text="(item.type === 'text' ? 'نص' : 'صورة') + ' · ' + (item.category_name || 'بدون فولدر')"></span>
                                </button>
                            </template>
                        </div>
                        <p x-show="existing.source.renderings_count > existing.renderings.length" class="text-xs text-ink-600">المعروض آخر 8 حالات محفوظة فقط.</p>
                    </div>
                </template>
            </section>

            <section x-show="mode === 'saved'" x-cloak class="space-y-4">
                <div><h2 class="text-lg font-bold">النصوص المُراجعة</h2><p class="mt-1 text-sm text-ink-500">الأصل والمصدر محفوظان مستقلين عن الحالات. اختر نصًا لتصميم صورة جديدة أو حفظه كحالة نصية.</p></div>
                <div class="max-h-[460px] divide-y divide-line overflow-y-auto border-y border-line">
                    <template x-for="item in saved" :key="item.id"><button type="button" class="w-full px-3 py-4 text-right hover:bg-brand-50" :class="source?.id === item.id ? 'bg-brand-50' : ''" @click="selectSaved(item)"><span class="flex flex-wrap items-center justify-between gap-2"><strong class="text-ink-800" x-text="item.title"></strong><span class="text-xs text-ink-500" x-text="item.kind === 'quran' ? 'آيات قرآنية' : 'حديث صحيح'"></span></span><span class="mt-1 block text-xs text-ink-500" x-text="item.provider + ' · حالات محفوظة: ' + item.renderings_count"></span></button></template>
                    <p x-show="!saved.length" class="py-5 text-sm text-ink-500">لا توجد نصوص محفوظة بعد.</p>
                </div>
                <div class="flex items-center justify-between text-sm"><button type="button" class="btn btn-outline btn-sm" :disabled="savedPage <= 1" @click="loadSaved(savedPage - 1)">السابق</button><span x-text="savedPage + ' / ' + savedLastPage"></span><button type="button" class="btn btn-outline btn-sm" :disabled="savedPage >= savedLastPage" @click="loadSaved(savedPage + 1)">التالي</button></div>
                <div x-cloak x-show="source" class="rounded-card border border-line bg-white p-5"><h3 class="font-bold" x-text="source?.title"></h3><p class="mt-3 whitespace-pre-line leading-8" x-text="source?.text"></p><p class="mt-3 text-sm text-ink-500" x-text="source?.reference"></p><a :href="source?.source_url" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-sm text-brand-700 underline">عرض المصدر</a></div>
            </section>

            <section x-show="mode === 'dhikr'" x-cloak class="space-y-4">
                <div>
                    <h2 class="text-lg font-bold">ذِكر مُراجع</h2>
                    <p class="mt-1 text-sm text-ink-500">اختر من مجموعة الأذكار المفتوحة أو أدخل نصًا يدويًا. راجع المرجع الشرعي بنفسك قبل الحفظ.</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="dhikr-category">تصفح أذكار من المصدر الخارجي</label>
                    <select id="dhikr-category" class="select w-full" x-model="adhkarCategory" @change="loadAdhkar()">
                        <option value="">اختر بابًا</option>
                        <template x-for="category in adhkarCategories" :key="category.name">
                            <option :value="category.name" x-text="category.name + ' (' + category.count + ')'"></option>
                        </template>
                    </select>
                    <p class="mt-1 text-xs text-ink-500">البيانات من open-azkar؛ وجود الذكر فيها لا يعني التحقق من درجته أو مرجعه.</p>
                </div>
                <div x-cloak x-show="adhkarItems.length" class="max-h-[260px] divide-y divide-line overflow-y-auto border-y border-line">
                    <template x-for="item in adhkarItems" :key="item.id">
                        <button type="button" class="w-full px-2 py-3 text-right hover:bg-brand-50" @click="selectDhikr(item)">
                            <span class="block text-xs text-ink-500" x-text="item.id + ' · التكرار ' + item.counter"></span>
                            <span class="mt-1 block text-sm text-ink-800" x-text="item.text.length > 190 ? item.text.slice(0, 190) + '…' : item.text"></span>
                        </button>
                    </template>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="dhikr-title">اسم الذكر</label>
                    <input id="dhikr-title" class="input w-full" x-model="adhkar.title" maxlength="120" @input="previewUrl = ''" placeholder="مثل: أذكار الصباح">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="dhikr-text">نص الذكر كاملًا</label>
                    <textarea id="dhikr-text" class="textarea min-h-[180px] w-full" x-model="adhkar.text" maxlength="4000" @input="previewUrl = ''; adhkar.sourceId = ''; adhkar.sourceUrl = ''; adhkar.reviewed = false" placeholder="أدخل النص دون اختصار"></textarea>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="dhikr-source">المصدر الذي راجعته</label>
                    <input id="dhikr-source" class="input w-full" x-model="adhkar.source" maxlength="120" @input="previewUrl = ''" placeholder="اسم الكتاب ورقم الحديث أو الآية">
                </div>
                <label class="flex items-start gap-2 text-sm text-ink-700"><input type="checkbox" class="mt-1 accent-green-700" x-model="adhkar.reviewed"> راجعت النص وصحة نسبته إلى المصدر المذكور.</label>
            </section>

            <section class="border-t border-line pt-5">
                <h2 class="text-base font-bold">الحفظ في المكتبة</h2>
                <p class="mt-1 text-sm text-ink-500">اختر أي فولدر متاح، أساسي أو فرعي. الفولدر الخاص يبقي الحالة خاصة، والأساسي يشاركها مع المستخدمين.</p>
                <div x-cloak x-show="mode !== 'dhikr'" class="mt-5">
                    <span class="mb-2 block text-sm font-medium">شكل الحفظ</span>
                    <div class="grid w-full grid-cols-3 overflow-hidden rounded-card border border-line sm:inline-flex sm:w-auto" role="group" aria-label="شكل حفظ الحالة">
                        <button type="button" class="px-2 py-2 text-sm font-bold sm:min-w-[100px] sm:px-4" :class="saveFormat === 'image' ? 'bg-brand-50 text-brand-700' : 'bg-white text-ink-600'" @click="chooseFormat('image')"><x-icon name="image" class="ml-2 inline h-4 w-4" />صورة</button>
                        <button type="button" class="border-r border-line px-2 py-2 text-sm font-bold sm:min-w-[100px] sm:px-4" :class="saveFormat === 'text' ? 'bg-brand-50 text-brand-700' : 'bg-white text-ink-600'" @click="chooseFormat('text')">نص</button>
                        <button type="button" class="border-r border-line px-2 py-2 text-sm font-bold sm:min-w-[120px] sm:px-4" :class="saveFormat === 'both' ? 'bg-brand-50 text-brand-700' : 'bg-white text-ink-600'" @click="chooseFormat('both')">صورة + نص</button>
                    </div>
                </div>
                <div x-cloak x-show="mode !== 'dhikr' && captionSource" class="mt-5 space-y-2">
                    <label for="religious-caption-mode" class="block text-sm font-medium">كابشن الحالة (اختياري)</label>
                    <select id="religious-caption-mode" class="select w-full" x-model="captionMode">
                        <option value="none">بدون كابشن</option>
                        <option value="source_title">عنوان المصدر</option>
                        <option value="reference">المصدر والمرجع</option>
                        <option value="custom">نص أكتبه بنفسي</option>
                    </select>
                    <input x-cloak x-show="captionMode === 'custom'" type="text" class="input w-full" x-model="customCaption" maxlength="1024" placeholder="اكتب الكابشن أو اتركه فارغًا" aria-label="كابشن مخصص">
                    <p class="break-words text-sm text-ink-700"><span class="text-ink-500">معاينة الكابشن: </span><span x-text="captionText || 'بدون كابشن'"></span></p>
                    <p x-show="wantsText" class="text-xs text-ink-500">الحالة النصية تنشر النص والمرجع في المتن؛ الكابشن هنا يُحفظ في المكتبة فقط.</p>
                </div>
                <div x-cloak x-show="mode !== 'dhikr' && source && wantsImage" class="mt-5">
                    <span class="mb-2 block text-sm font-medium">اختر تصميمًا</span>
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <template x-for="item in templates" :key="item.key">
                            <button type="button" class="overflow-hidden rounded-card border bg-white p-2 text-right transition hover:border-brand-600" :class="templateKey === item.key ? 'border-brand-600 ring-1 ring-brand-600' : 'border-line'" @click="chooseTemplate(item.key)">
                                <span class="flex h-24 items-center justify-center overflow-hidden bg-[#F3F6F2] dark:bg-[#22332a]">
                                    <img x-show="templatePreviews[item.key]" :src="templatePreviews[item.key]" :alt="'معاينة ' + item.label" class="h-full w-full object-contain">
                                    <span x-show="!templatePreviews[item.key]" class="px-2 text-center text-xs text-ink-500" x-text="templateErrors[item.key] ? 'النص أطول من القالب' : 'جارٍ تجهيز المعاينة'"></span>
                                </span>
                                <span class="mt-2 block text-xs font-bold text-ink-800" x-text="item.label"></span>
                            </button>
                        </template>
                    </div>
                </div>
                <label class="mt-4 mb-1 block text-sm font-medium" for="hadith-category">الفولدر</label>
                <select id="hadith-category" class="select w-full" x-model="categoryId">
                    <option value="">بدون فولدر</option>
                    <template x-for="category in categories" :key="category.id">
                        <option :value="category.id" x-text="'— '.repeat(category.depth) + category.name"></option>
                    </template>
                </select>
                <div class="mt-5 flex flex-wrap gap-2">
                    <button x-show="wantsImage" type="button" class="btn btn-outline" :disabled="!ready || loading || previewLoading" @click="preview()"><x-icon name="eye" class="h-4 w-4" /> تحديث المعاينة</button>
                    <button type="button" class="btn btn-primary" :disabled="!ready || saving || loading || (wantsImage && !previewUrl) || (wantsText && textTooLong)" @click="save()"><x-icon name="save" class="h-4 w-4" /><span x-text="saving ? 'جارٍ الحفظ...' : (outputType === 'both' ? 'حفظ الصورة والنص معًا' : (outputType === 'text' ? 'حفظ النص في المكتبة' : 'حفظ الصورة في المكتبة'))"></span></button>
                </div>
            </section>
        </div>

        <aside class="xl:sticky xl:top-4">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="text-base font-bold">معاينة الحالة</h2>
                <span x-show="wantsImage" class="text-xs text-ink-500" dir="ltr" x-text="mode === 'dhikr' ? '1080 × 1920 PNG' : (activeTemplate ? activeTemplate.width + ' × ' + activeTemplate.height + ' PNG' : '')"></span>
            </div>
            <div x-show="wantsImage" class="mx-auto flex min-h-[280px] w-full max-w-[420px] items-center justify-center overflow-hidden rounded-card border border-line bg-[#F4F7F4] p-2 shadow-sm dark:bg-[#22332a]" :style="'aspect-ratio:' + (mode === 'dhikr' ? '9/16' : (activeTemplate ? activeTemplate.width + '/' + activeTemplate.height : '16/9'))">
                <img x-cloak x-show="previewUrl" :src="previewUrl" alt="معاينة الصورة قبل حفظها" class="h-full w-full object-contain">
                <div x-show="!previewUrl" class="flex h-full flex-col items-center justify-center px-7 text-center text-ink-500">
                    <x-icon name="image" class="h-10 w-10 text-brand-600" />
                    <p class="mt-3 text-sm" x-text="previewLoading ? 'جارٍ تجهيز القوالب...' : (previewError || 'اعتمد النص الأصلي لعرض الصورة قبل الحفظ.')"></p>
                </div>
            </div>
            <div x-cloak x-show="wantsText" class="mt-3 max-h-[480px] overflow-y-auto rounded-card border border-line bg-white p-5">
                <div class="mb-3 flex items-center justify-between gap-3 border-b border-line pb-3"><span class="text-sm font-bold" x-text="source?.title || 'معاينة النص'"></span><span class="text-xs text-ink-500">حالة نصية</span></div>
                <p class="whitespace-pre-line text-base leading-8 text-ink-900" x-text="textPreview || 'اعتمد النص الأصلي أولًا.'"></p>
            </div>
            <p x-cloak x-show="wantsText && textTooLong" class="mt-2 text-sm text-red-700">النص أطول من حد الحالة النصية. اختر نطاقًا أقصر.</p>
            <div x-cloak x-show="mode !== 'dhikr' && captionSource" class="mt-4 border-t border-line pt-3">
                <span class="text-sm font-bold text-ink-800">معاينة الكابشن</span>
                <p class="mt-1 break-words whitespace-pre-line text-sm text-ink-600" x-text="captionText || 'بدون كابشن'"></p>
            </div>
            <button x-cloak x-show="wantsImage && previewUrl" type="button" class="btn btn-outline btn-sm mx-auto mt-3 flex" @click="previewOpen = true"><x-icon name="eye" class="h-4 w-4" /> تكبير</button>
        </aside>
    </div>

    <div x-cloak x-show="previewOpen" @keydown.escape.window="previewOpen = false" class="fixed inset-0 z-[80] grid place-items-center bg-black/80 p-4" role="dialog" aria-modal="true" aria-label="معاينة الصورة مكبرة" @click.self="previewOpen = false">
        <button type="button" class="absolute left-4 top-4 grid h-10 w-10 place-items-center rounded-full bg-white text-black dark:text-ink-900" @click="previewOpen = false" aria-label="إغلاق"><x-icon name="x" class="h-5 w-5" /></button>
        <img :src="previewUrl" alt="الصورة المكبرة" class="max-h-[90vh] max-w-full object-contain">
    </div>
    <div x-cloak x-show="existingPreview" @keydown.escape.window="existingPreview = null" class="fixed inset-0 z-[90] grid place-items-center bg-black/80 p-4" role="dialog" aria-modal="true" aria-label="معاينة الحالة المحفوظة" @click.self="existingPreview = null">
        <button type="button" class="absolute left-4 top-4 grid h-10 w-10 place-items-center rounded-full bg-white text-black dark:text-ink-900" @click="existingPreview = null" aria-label="إغلاق"><x-icon name="x" class="h-5 w-5" /></button>
        <img x-show="existingPreview?.type === 'image'" :src="existingPreview?.preview_url" alt="الحالة المحفوظة مكبرة" class="max-h-[90vh] max-w-full object-contain">
        <div x-show="existingPreview?.type === 'text'" class="max-h-[85vh] w-full max-w-xl overflow-auto rounded-card bg-white p-6 text-right"><p class="whitespace-pre-line text-lg leading-9 text-ink-900" x-text="existingPreview?.body"></p><p class="mt-4 border-t border-line pt-3 text-sm text-ink-500" x-text="existingPreview?.caption"></p></div>
    </div>
</div>
@endsection
