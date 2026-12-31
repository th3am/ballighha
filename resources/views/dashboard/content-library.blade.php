@extends('layouts.app')

@section('title', 'مكتبة المحتوى')
@section('page', 'content-library')

@section('content')
    <div x-data="libraryPage()" class="space-y-6 pb-24" @dragenter.window="enterExternalDrag($event)" @dragover.window="overExternalDrag($event)" @dragleave.window="leaveExternalDrag($event)" @drop.window="dropExternalFile($event)">
        <div x-cloak x-show="externalDragActive && !upload.open" class="pointer-events-none fixed inset-0 z-[70] grid place-items-center border-[5px] border-brand-600 bg-white/90 p-6 text-center" aria-hidden="true">
            <div class="space-y-3 text-brand-700"><x-icon name="upload" class="mx-auto h-12 w-12" /><p class="text-xl font-bold">أفلت الملف لرفعه في المكتبة</p><p class="text-sm text-ink-600">صورة أو فيديو أو ملف صوتي واحد</p></div>
        </div>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-sm text-ink-400">
                    <a href="/content-library" class="hover:text-brand-600" @click.prevent="openFolder(null)">المحتوى</a>
                    <template x-if="currentFolder">
                        <span x-text="'‹ ' + currentFolder.name"></span>
                    </template>
                </div>
                <h1 class="mt-1 text-3xl font-bold text-ink-900">مكتبة المحتوى</h1>
                <p class="mt-1 text-sm text-ink-400">نصوص وصور وفيديوهات جاهزة للنشر — نظّمها في فولدرات ثم استخدمها في الجدولة.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span x-cloak x-show="isAdmin" class="badge badge-green">وضع الأدمن مفعل</span>
                <button type="button" class="btn btn-outline btn-sm" @click="loadContents(meta.current)">
                    <x-icon name="refresh" class="h-4 w-4" />
                    تحديث
                </button>
                <button type="button" class="btn btn-soft btn-sm" @click="openCategoryModal()">
                    <x-icon name="folder" class="h-4 w-4" />
                    فولدر جديد
                </button>
                <button type="button" class="btn btn-primary btn-sm" @click="openUpload()" :disabled="currentFolderIsProtected && !isAdmin" :title="currentFolderIsProtected && !isAdmin ? 'الأدمن فقط يمكنه الرفع داخل هذا الفولدر' : ''">
                    <x-icon name="upload" class="h-4 w-4" />
                    رفع محتوى
                </button>
            </div>
        </div>

        <div x-cloak x-show="currentFolderIsProtected" class="flex items-start gap-3 rounded-card border px-4 py-3" :class="isAdmin ? 'border-brand-200 bg-brand-50 text-brand-800' : 'border-amber-200 bg-amber-50 text-amber-900'">
            <x-icon name="shield" class="mt-0.5 h-5 w-5 shrink-0" />
            <div>
                <p class="font-bold" x-text="isAdmin ? 'فولدر أساسي — تحكم الأدمن متاح' : 'فولدر أساسي محمي'"></p>
                <p class="mt-0.5 text-sm" x-text="isAdmin ? 'يمكنك إضافة المحتوى الأساسي وتعديل اسم الفولدر أو حذفه.' : 'يمكنك مشاهدة المحتوى واستخدامه فقط. الرفع والتعديل والنقل والحذف متاحون للأدمن وحده.'"></p>
            </div>
        </div>

        {{-- Filters --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" class="chip" :class="filters.type === '' ? 'chip-active' : ''" @click="filters.type = ''; applyFilters()">الكل</button>
                <button type="button" class="chip" :class="filters.type === 'image' ? 'chip-active' : ''" @click="filters.type = 'image'; applyFilters()">صورة</button>
                <button type="button" class="chip" :class="filters.type === 'text' ? 'chip-active' : ''" @click="filters.type = 'text'; applyFilters()">نص</button>
                <button type="button" class="chip" :class="filters.type === 'video' ? 'chip-active' : ''" @click="filters.type = 'video'; applyFilters()">فيديو</button>
                <button type="button" class="chip" :class="filters.type === 'audio' ? 'chip-active' : ''" @click="filters.type = 'audio'; applyFilters()">صوت</button>
            </div>

            <div class="flex items-center gap-2">
                <select class="select h-11 min-h-0 w-[160px] text-sm" x-model="filters.visibility" @change="applyFilters()">
                    <option value="">كل الظهور</option>
                    <option value="private">خاص بي</option>
                    <option value="public">عام</option>
                </select>
                <button type="button" class="btn btn-outline btn-sm" @click="resetFilters()">إعادة تعيين</button>
            </div>
        </div>

        {{-- Folders --}}
        <section class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-bold text-ink-900" x-text="currentFolder ? 'داخل ' + currentFolder.name : 'الفولدرات'"></h2>
                <div class="flex items-center gap-2" x-show="currentFolder">
                    <button type="button" class="btn btn-outline btn-sm" @click="goUp()">رجوع</button>
                    <button type="button" class="btn btn-primary btn-sm" @click="scheduleFolder()">جدولة الفولدر</button>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="group overflow-hidden rounded-card border bg-[rgba(92,103,113,0.1)] text-end transition" :class="dropTarget === 'root' ? 'border-brand-600 ring-2 ring-brand-200' : 'border-line hover:border-brand-200'" @dragover="dragOver($event, null)" @dragleave="dragLeave($event)" @drop="dropOn($event, null)">
                  <button type="button" class="w-full text-end" @click="openFolder(null)">
                    <div class="flex items-center justify-between gap-2 px-3 py-2.5">
                        <span class="grid h-8 w-8 place-items-center rounded-lg bg-white text-brand-600">
                            <x-icon name="grid" class="h-4 w-4" />
                        </span>
                        <span class="truncate text-sm font-medium text-ink-900">كل المكتبة</span>
                    </div>
                    <div class="mx-3 mb-3 grid h-[110px] place-items-center rounded-[6px] bg-white">
                        <span class="flex flex-col items-center gap-1 text-brand-600">
                            <x-icon name="layers" class="h-8 w-8 opacity-70" />
                            <span class="text-2xs text-ink-400" x-text="dragging ? 'أفلت هنا للنقل للجذر' : 'كل المحتوى'"></span>
                        </span>
                    </div>
                  </button>
                </div>

                <template x-for="node in childFolders" :key="node.id">
                    <div class="group overflow-hidden rounded-card border text-end transition" :class="dropTarget === String(node.id) ? 'border-brand-600 ring-2 ring-brand-200' : (isProtectedFolder(node) ? 'border-amber-200 bg-amber-50 hover:border-amber-300' : 'border-line bg-[rgba(92,103,113,0.1)] hover:border-brand-200')" :draggable="canManageFolder(node)" :title="canManageFolder(node) ? 'اسحب الفولدر لنقله' : (isProtectedFolder(node) ? 'فولدر أساسي محمي بواسطة الأدمن' : '')" @dragstart="startFolderDrag($event, node)" @dragend="endDrag()" @dragover="dragOver($event, node)" @dragleave="dragLeave($event)" @drop="dropOn($event, node)">
                        <div class="flex items-center justify-between gap-2 px-3 py-2.5">
                            <span class="grid h-8 w-8 place-items-center rounded-lg bg-white" :class="isProtectedFolder(node) ? 'text-amber-600' : 'text-brand-600'">
                                <x-icon name="folder" class="h-4 w-4" />
                            </span>
                            <button type="button" class="min-w-0 flex-1 truncate text-end text-sm font-medium text-ink-900" @click="openFolder(node)" x-text="node.name"></button>
                            <span x-show="isProtectedFolder(node)" class="badge bg-amber-100 text-amber-800">أساسي</span>
                            <div class="flex items-center gap-1" x-show="canManageFolder(node)">
                                <button type="button" class="btn-icon-plain grid h-8 w-8 place-items-center" @click="openCategoryModal(node)" aria-label="تعديل الفولدر" title="تعديل الاسم والمكان"><x-icon name="edit" class="h-4 w-4" /></button>
                                <button type="button" class="btn-icon-plain grid h-8 w-8 place-items-center text-danger-600" @click="removeCategory(node)" aria-label="حذف الفولدر" title="حذف الفولدر"><x-icon name="trash" class="h-4 w-4" /></button>
                            </div>
                        </div>
                        <div class="px-3 pb-3">
                          <button type="button" class="grid h-[110px] w-full place-items-center rounded-[6px] bg-white" @click="openFolder(node)">
                            <span class="flex flex-col items-center gap-1" :class="isProtectedFolder(node) ? 'text-amber-600' : 'text-brand-600'">
                                <x-icon name="folder" class="h-8 w-8 opacity-70" />
                                <span class="text-2xs text-ink-400" x-text="(node.contents_count || 0) + ' عنصر'"></span>
                            </span>
                          </button>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- Contents --}}
        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-bold text-ink-900" x-text="currentFolder ? currentFolder.name : 'أحدث المحتوى'"></h2>
                    <span class="badge badge-grey" x-text="meta.total"></span>
                </div>

                <button type="button" class="btn btn-sm btn-outline" @click="toggleAll()" x-show="contents.length">
                    <span x-text="allSelected ? 'إلغاء تحديد الكل' : 'تحديد الكل'"></span>
                </button>
            </div>

            <div x-show="loading" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div class="skeleton h-[257px]"></div>
                <div class="skeleton h-[257px]"></div>
                <div class="skeleton h-[257px]"></div>
            </div>

            <template x-if="!loading && !contents.length">
                <div class="empty">
                    <x-icon name="layers" class="h-10 w-10 text-brand-300" />
                    <div>
                        <p class="font-medium text-ink-800">لا يوجد محتوى هنا بعد</p>
                        <p class="mt-1 text-sm">ارفع نصًا أو صورة أو فيديو ليظهر في المكتبة.</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" x-show="canWriteToFolder(currentFolder)" @click="openUpload()">رفع محتوى</button>
                </div>
            </template>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" x-show="!loading && contents.length">
                <template x-for="item in contents" :key="item.id">
                    <article class="overflow-hidden rounded-card border border-line bg-[rgba(92,103,113,0.1)]" :class="canManageContent(item) ? 'cursor-grab active:cursor-grabbing' : ''" :draggable="canManageContent(item)" :title="canManageContent(item) ? 'اسحب الملف إلى فولدر لنقله' : ''" @dragstart="startContentDrag($event, item)" @dragend="endDrag()">
                        <div class="flex items-center justify-between gap-2 px-3 py-2.5">
                            <div class="flex items-center gap-1.5">
                                <button type="button" class="btn-icon-plain h-8 w-8" @click="toggleSelect(item.id)" :aria-pressed="isSelected(item.id)">
                                    <span class="grid h-5 w-5 place-items-center rounded border" :class="isSelected(item.id) ? 'border-brand-600 bg-brand-600 text-white' : 'border-line-strong bg-white text-transparent'">
                                        <x-icon name="check" class="h-3.5 w-3.5" />
                                    </span>
                                </button>
                                <button type="button" class="btn-icon-plain h-8 w-8 text-danger-600" x-show="canManageContent(item)" @click="removeContent(item)" aria-label="حذف">
                                    <x-icon name="trash" class="h-4 w-4" />
                                </button>
                                <button type="button" class="btn-icon-plain h-8 w-8" x-show="item.type === 'video' && canManageContent(item)" @click="openVideoCaption(item)" aria-label="تعديل كابشن الفيديو" title="تعديل كابشن الفيديو">
                                    <x-icon name="edit" class="h-4 w-4" />
                                </button>
                            </div>

                            <p class="min-w-0 truncate text-sm font-medium text-ink-900" x-text="item.title || item.body || ('محتوى #' + item.id)"></p>
                        </div>

                        <div class="mx-3 mb-3 grid h-[190px] place-items-center overflow-hidden rounded-[5px] bg-white">
                            <template x-if="item.type === 'image' && item.file_url">
                                <img :src="item.file_url" :alt="item.title || 'صورة'" class="h-full w-full object-cover" loading="lazy">
                            </template>

                            <template x-if="item.type === 'video'">
                                <div class="flex flex-col items-center gap-2 text-brand-600">
                                    <x-icon name="play-circle" class="h-10 w-10" />
                                    <span class="text-xs text-ink-400">فيديو</span>
                                </div>
                            </template>

                            <template x-if="item.type === 'text'">
                                <p class="line-clamp-6 px-4 text-center text-sm leading-7 text-ink-700" x-text="item.body"></p>
                            </template>

                            <template x-if="item.type === 'audio' && item.file_url">
                                <div class="w-full px-4 text-center">
                                    <x-icon name="mic" class="mx-auto mb-3 h-9 w-9 text-brand-600" />
                                    <audio controls class="w-full" :src="item.file_url" preload="none"></audio>
                                </div>
                            </template>

                            <template x-if="item.type === 'image' && !item.file_url">
                                <div class="flex flex-col items-center gap-2 text-brand-600">
                                    <x-icon name="image" class="h-10 w-10" />
                                    <span class="text-xs text-ink-400">صورة بدون معاينة</span>
                                </div>
                            </template>
                        </div>

                        <p x-show="item.type === 'video'" class="mx-3 mb-2 min-h-7 line-clamp-2 break-words text-sm text-ink-700" x-text="item.caption || 'بدون كابشن'"></p>

                        <div class="flex items-center justify-between gap-2 px-3 pb-3 text-xs text-ink-400">
                            <span class="truncate" x-text="item.category?.name || 'بدون تصنيف'"></span>
                            <span class="flex items-center gap-2">
                                <span class="badge badge-grey" x-text="'#' + item.id"></span>
                                <span class="badge" :class="item.is_active ? 'badge-green' : 'badge-grey'" x-text="item.is_active ? 'مفعل' : 'متوقف'"></span>
                            </span>
                        </div>
                    </article>
                </template>
            </div>

            {{-- Pagination --}}
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2" x-show="meta.last > 1">
                <div class="flex items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline" @click="goToPage(meta.current - 1)" :disabled="meta.current <= 1">السابق</button>
                    <button type="button" class="btn btn-sm btn-outline" @click="goToPage(meta.current + 1)" :disabled="meta.current >= meta.last">التالي</button>
                </div>

                <div class="flex items-center gap-1.5">
                    <template x-for="page in pages" :key="page">
                        <button type="button" class="grid h-9 w-9 place-items-center rounded-lg border text-sm" :class="page === meta.current ? 'border-brand-600 bg-brand-600 text-white' : 'border-line-strong bg-white text-ink-800'" @click="goToPage(page)" x-text="page"></button>
                    </template>
                </div>
            </div>
        </section>

        {{-- Selection bar --}}
        <div class="fixed inset-x-0 bottom-4 z-30 mx-auto w-[min(560px,calc(100vw-2rem))] lg:inset-x-auto lg:start-[300px]" x-show="selected.length" x-cloak x-transition>
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-line bg-white p-3 shadow-pop">
                <div class="text-sm text-ink-800">
                    <span class="font-bold" x-text="selected.length"></span> عنصر محدد
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" class="btn btn-sm btn-ghost" @click="selected = []">إلغاء</button>
                    <button type="button" class="btn btn-sm btn-outline" @click="openMoveModal()">نقل إلى فولدر</button>
                    <button type="button" class="btn btn-sm btn-primary" @click="scheduleSelected()">استخدام في الجدولة</button>
                </div>
            </div>
        </div>

        <div x-cloak x-show="moveModal.open" class="modal-mask">
            <div class="modal-panel max-w-md" @click.outside="moveModal.open = false" x-transition>
                <div class="modal-head">
                    <h2 class="text-xl font-bold text-ink-900">نقل الملفات</h2>
                    <button type="button" class="btn-icon-plain" @click="moveModal.open = false" aria-label="إغلاق"><x-icon name="x" class="h-5 w-5" /></button>
                </div>
                <form class="space-y-4" @submit.prevent="moveSelected()">
                    <p class="text-sm text-ink-500" x-text="movableSelectedIds.length + ' ملف قابل للنقل'"></p>
                    <div>
                        <label class="label" for="move-category">الفولدر الهدف</label>
                        <select id="move-category" class="select" x-model="moveModal.target_id">
                            <option value="">المجلد الرئيسي</option>
                            <template x-for="category in writableFolders" :key="category.id">
                                <option :value="category.id" x-text="'— '.repeat(category.depth) + category.name"></option>
                            </template>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block" :disabled="moveModal.busy" x-text="moveModal.busy ? 'جارٍ النقل…' : 'نقل الملفات'"></button>
                </form>
            </div>
        </div>

        {{-- Upload modal --}}
        <div x-cloak x-show="upload.open" class="modal-mask">
            <div class="modal-panel max-w-xl" @click.outside="closeUpload()" x-transition>
                <div class="modal-head">
                    <div>
                        <p class="text-sm text-brand-600">محتوى جديد</p>
                        <h2 class="text-xl font-bold text-ink-900">رفع محتوى</h2>
                    </div>
                    <button type="button" class="btn-icon-plain" @click="closeUpload()" aria-label="إغلاق">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="saveContent()">
                    <div class="grid grid-cols-4 gap-1 rounded-field bg-[#F2F2F2] p-1 dark:bg-[#26382e]">
                        <button type="button" class="rounded-lg py-2 text-sm" :class="upload.data.type === 'text' ? 'bg-white font-medium text-brand-700 shadow-sm' : 'text-ink-800'" @click="chooseUploadType('text')">نص</button>
                        <button type="button" class="rounded-lg py-2 text-sm" :class="upload.data.type === 'image' ? 'bg-white font-medium text-brand-700 shadow-sm' : 'text-ink-800'" @click="chooseUploadType('image')">صورة</button>
                        <button type="button" class="rounded-lg py-2 text-sm" :class="upload.data.type === 'video' ? 'bg-white font-medium text-brand-700 shadow-sm' : 'text-ink-800'" @click="chooseUploadType('video')">فيديو</button>
                        <button type="button" class="rounded-lg py-2 text-sm" :class="upload.data.type === 'audio' ? 'bg-white font-medium text-brand-700 shadow-sm' : 'text-ink-800'" @click="chooseUploadType('audio')">صوت</button>
                    </div>

                    <div>
                        <label class="label" for="up-title">العنوان</label>
                        <input id="up-title" class="input" placeholder="مثال: أذكار الصباح" x-model="upload.data.title">
                    </div>

                    <div x-show="upload.data.type === 'text'">
                        <label class="label" for="up-body">نص الحالة</label>
                        <textarea id="up-body" rows="6" class="textarea" placeholder="اكتب نص الحالة…" x-model="upload.data.body"></textarea>
                    </div>

                    <div class="rounded-card border-2 border-dashed p-3 transition" :class="upload.dragOver ? 'border-brand-600 bg-brand-50' : 'border-line bg-white'" @dragenter.prevent="upload.dragOver = true" @dragover.prevent="upload.dragOver = true; $event.dataTransfer.dropEffect = 'copy'" @dragleave="if (!$event.currentTarget.contains($event.relatedTarget)) upload.dragOver = false" @drop.prevent.stop="dropUploadFile($event)">
                        <input id="up-file" x-ref="uploadFile" type="file" class="sr-only" @change="pickFile($event)" accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm,audio/ogg,audio/webm,audio/mp4,audio/mpeg,.m4a,.mov,.mp3,.ogg,.webm">
                        <button type="button" class="flex min-h-24 w-full flex-col items-center justify-center gap-1 text-center" @click="$refs.uploadFile.click()">
                            <x-icon name="upload" class="h-7 w-7 text-brand-600" />
                            <span class="text-sm font-bold text-ink-800" x-text="upload.fileName || 'اسحب الملف هنا أو اضغط لاختياره'"></span>
                            <span class="text-xs text-ink-500">صورة، فيديو أو صوت · ملف واحد في كل مرة</span>
                        </button>
                    </div>

                    <div x-show="upload.data.type !== 'text'" class="space-y-3">

                        <img x-cloak x-show="upload.data.type === 'image' && upload.previewUrl" :src="upload.previewUrl" alt="معاينة الصورة المحددة" class="max-h-48 w-full rounded-card bg-ink-100 object-contain">
                        <video x-cloak x-show="upload.data.type === 'video' && upload.previewUrl" :src="upload.previewUrl" controls preload="metadata" class="max-h-52 w-full rounded-card bg-black"></video>

                        <div x-show="upload.data.type === 'audio'" class="flex flex-wrap items-center gap-3">
                            <button type="button" class="btn btn-outline btn-sm" x-show="!upload.recording" @click="startRecording()"><x-icon name="mic" class="h-4 w-4" /> تسجيل صوت</button>
                            <button type="button" class="btn btn-danger btn-sm" x-show="upload.recording" @click="finishRecording()"><x-icon name="pause" class="h-4 w-4" /> إيقاف التسجيل</button>
                            <span class="text-sm text-danger-600" x-show="upload.recording">جارٍ التسجيل…</span>
                            <audio controls class="w-full" x-show="upload.previewUrl" :src="upload.previewUrl"></audio>
                        </div>
                        <div x-show="upload.data.type === 'audio'">
                            <label class="label" for="up-audio-bg">لون خلفية الحالة الصوتية</label>
                            <input id="up-audio-bg" type="color" class="input h-11 w-24 p-1" x-model="upload.data.backgroundColor">
                        </div>

                        <div x-show="upload.data.type !== 'audio'">
                            <label class="label" for="up-caption" x-text="upload.data.type === 'video' ? 'كابشن الفيديو (اختياري)' : 'كابشن الصورة (اختياري)'"></label>
                            <textarea id="up-caption" rows="3" class="textarea" maxlength="1024" x-model="upload.data.caption" placeholder="اكتب الكابشن الذي سيظهر مع الحالة"></textarea>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label" for="up-category">التصنيف</label>
                            <select id="up-category" class="select" x-model="upload.data.category_id" @change="syncUploadFolderVisibility()">
                                <option value="">بدون تصنيف</option>
                                <template x-for="category in writableFolders" :key="category.id">
                                    <option :value="category.id" x-text="'— '.repeat(category.depth) + category.name"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="label" for="up-visibility">الظهور</label>
                            <select id="up-visibility" class="select" x-model="upload.data.visibility" :disabled="isProtectedFolder(flat.find((category) => String(category.id) === String(upload.data.category_id)))">
                                <option value="private">خاص بي</option>
                                <option value="public" x-show="isAdmin">عام (أدمن)</option>
                            </select>
                            <p class="hint" x-show="isProtectedFolder(flat.find((category) => String(category.id) === String(upload.data.category_id)))">محتوى الفولدر الأساسي يظهر لكل المستخدمين.</p>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-ink-800">
                        <input type="checkbox" class="h-4 w-4 rounded border-line-strong accent-brand-600" x-model="upload.data.is_active">
                        مفعل في المكتبة
                    </label>

                    <button type="submit" class="btn btn-primary btn-block" :disabled="upload.busy || upload.recording">
                        <span x-show="!upload.busy">حفظ المحتوى</span>
                        <span x-show="upload.busy" x-cloak>جارٍ الحفظ…</span>
                    </button>
                </form>
            </div>
        </div>

        <div x-cloak x-show="captionModal.open" class="modal-mask">
            <div class="modal-panel max-w-md" @click.outside="captionModal.open = false" x-transition>
                <div class="modal-head">
                    <h2 class="text-xl font-bold text-ink-900">كابشن الفيديو</h2>
                    <button type="button" class="btn-icon-plain" @click="captionModal.open = false" aria-label="إغلاق"><x-icon name="x" class="h-5 w-5" /></button>
                </div>
                <form class="space-y-4" @submit.prevent="saveVideoCaption()">
                    <label class="label" for="video-caption-edit">الكابشن (اختياري)</label>
                    <textarea id="video-caption-edit" class="textarea" rows="4" maxlength="1024" x-model="captionModal.value" placeholder="اكتب كابشن الفيديو أو اتركه فارغًا"></textarea>
                    <button type="submit" class="btn btn-primary btn-block" :disabled="captionModal.busy" x-text="captionModal.busy ? 'جارٍ الحفظ…' : 'حفظ الكابشن'"></button>
                </form>
            </div>
        </div>

        {{-- Category modal --}}
        <div x-cloak x-show="categoryModal.open" class="modal-mask">
            <div class="modal-panel max-w-md" @click.outside="categoryModal.open = false" x-transition>
                <div class="modal-head">
                    <div>
                        <p class="text-sm text-brand-600">تنظيم المكتبة</p>
                        <h2 class="text-xl font-bold text-ink-900" x-text="categoryModal.editId ? 'تعديل الفولدر' : 'فولدر جديد'"></h2>
                    </div>
                    <button type="button" class="btn-icon-plain" @click="categoryModal.open = false" aria-label="إغلاق">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="saveCategory()">
                    <p class="text-sm text-ink-500" x-show="!categoryModal.editId && currentFolder && !canUseAsParent(currentFolder)">الفولدر الحالي مشترك؛ فولدراتك الشخصية تُنشأ في الجذر أو داخل فولدر شخصي.</p>
                    <div>
                        <label class="label" for="cat-name">الاسم</label>
                        <input id="cat-name" class="input" placeholder="مثال: أذكار المساء" x-model="categoryModal.data.name" required>
                    </div>

                    <div>
                        <label class="label" for="cat-parent">داخل فولدر</label>
                        <select id="cat-parent" class="select" x-model="categoryModal.data.parent_id">
                            <option value="">المجلد الرئيسي</option>
                            <template x-for="category in eligibleParents" :key="category.id">
                                <option :value="category.id" x-text="'— '.repeat(category.depth) + category.name"></option>
                            </template>
                        </select>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-ink-800">
                        <input type="checkbox" class="h-4 w-4 rounded border-line-strong accent-brand-600" x-model="categoryModal.data.is_active">
                        مفعل
                    </label>

                    <button type="submit" class="btn btn-primary btn-block" :disabled="categoryModal.busy">
                        <span x-show="!categoryModal.busy" x-text="categoryModal.editId ? 'حفظ التعديل' : 'إنشاء الفولدر'"></span>
                        <span x-show="categoryModal.busy" x-cloak>جارٍ الإنشاء…</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
