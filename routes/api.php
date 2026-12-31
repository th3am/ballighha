<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AdhkarSourceController;
use App\Http\Controllers\Api\HadithSourceController;
use App\Http\Controllers\Api\QuranSourceController;
use App\Http\Controllers\Api\ReligiousSourceController;
use App\Http\Controllers\Api\StatusCategoryController;
use App\Http\Controllers\Api\StatusContentController;
use App\Http\Controllers\Api\StatusPostController;
use App\Http\Controllers\Api\StatusScheduleController;
use App\Http\Controllers\Api\StatusScheduleRuleController;
use App\Http\Controllers\Api\WhatsappSessionController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::prefix('v1')->name('v1.')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::put('mobile-push/device', [\App\Http\Controllers\Api\MobilePushController::class, 'register'])->middleware('throttle:30,1');
        Route::delete('mobile-push/device/{installation}', [\App\Http\Controllers\Api\MobilePushController::class, 'disable']);
        Route::get('admin/mobile-notifications', [\App\Http\Controllers\Api\MobilePushController::class, 'index']);
        Route::post('admin/mobile-notifications', [\App\Http\Controllers\Api\MobilePushController::class, 'store'])->middleware('throttle:5,1');
        Route::post('admin/mobile-notifications/{campaign}/cancel', [\App\Http\Controllers\Api\MobilePushController::class, 'cancel']);
    });
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login', [AuthController::class, 'login'])->name('login');

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('me', [AuthController::class, 'me'])->name('me');
            Route::patch('timezone', [AuthController::class, 'updateTimezone'])->name('timezone.update');
            Route::patch('password', [AuthController::class, 'updatePassword'])->name('password.update');
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        });
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('hadith-source/search', [HadithSourceController::class, 'search'])->name('hadith-source.search');
        Route::get('hadith-source/{id}', [HadithSourceController::class, 'show'])->name('hadith-source.show');
        Route::get('quran-source/surahs', [QuranSourceController::class, 'surahs'])->name('quran-source.surahs');
        Route::get('quran-source/ayah/{surah}/{ayah}', [QuranSourceController::class, 'ayah'])->name('quran-source.ayah');
        Route::get('quran-source/range/{surah}/{start}/{end}', [QuranSourceController::class, 'range'])->name('quran-source.range');
        Route::get('religious-sources', [ReligiousSourceController::class, 'index'])->name('religious-sources.index');
        Route::get('religious-sources/lookup', [ReligiousSourceController::class, 'lookup'])->name('religious-sources.lookup');
        Route::post('religious-sources', [ReligiousSourceController::class, 'store'])->name('religious-sources.store');
        Route::get('religious-sources/{religiousSource}', [ReligiousSourceController::class, 'show'])->name('religious-sources.show');
        Route::get('adhkar-source/categories', [AdhkarSourceController::class, 'categories'])->name('adhkar-source.categories');
        Route::get('adhkar-source/items', [AdhkarSourceController::class, 'items'])->name('adhkar-source.items');
        Route::get('/user', function (Request $request) {
            return $request->user();
        });

        Route::prefix('whatsapp-sessions')->name('whatsapp-sessions.')->group(function () {
            Route::get('/', [WhatsappSessionController::class, 'index'])->name('index');
            Route::post('/', [WhatsappSessionController::class, 'store'])->name('store');
            Route::get('{whatsappSession}', [WhatsappSessionController::class, 'show'])->name('show');
            Route::get('{whatsappSession}/info', [WhatsappSessionController::class, 'info'])->name('info');
            Route::get('{whatsappSession}/statuses', [WhatsappSessionController::class, 'statuses'])->name('statuses');
            Route::get('{whatsappSession}/statuses/all', [WhatsappSessionController::class, 'allStatuses'])->name('statuses.all');
            Route::delete('{whatsappSession}/statuses/{status}', [WhatsappSessionController::class, 'deleteStatus'])->name('statuses.destroy');
            Route::delete('{whatsappSession}', [WhatsappSessionController::class, 'destroy'])->name('destroy');

            Route::post('{whatsappSession}/start', [WhatsappSessionController::class, 'start'])->name('start');
            Route::post('{whatsappSession}/stop', [WhatsappSessionController::class, 'stop'])->name('stop');
            Route::get('{whatsappSession}/qr', [WhatsappSessionController::class, 'qrCode'])->name('qr');
            Route::post('{whatsappSession}/pairing-code', [WhatsappSessionController::class, 'pairingCode'])->name('pairing-code');
            Route::post('{whatsappSession}/kill', [WhatsappSessionController::class, 'kill'])->name('kill');
            Route::post('{whatsappSession}/logout', [WhatsappSessionController::class, 'logout'])->name('logout');

            Route::post('{whatsappSession}/status/send-text', [WhatsappSessionController::class, 'sendTextStatus'])
                ->name('status.send-text');
            Route::post('{whatsappSession}/status/send-image', [WhatsappSessionController::class, 'sendImageStatus'])
                ->name('status.send-image');
            Route::post('{whatsappSession}/status/send-video', [WhatsappSessionController::class, 'sendVideoStatus'])
                ->name('status.send-video');
            Route::post('{whatsappSession}/status/send-voice', [WhatsappSessionController::class, 'sendVoiceStatus'])
                ->name('status.send-voice');
            Route::post('{whatsappSession}/status/send-test-media', [WhatsappSessionController::class, 'sendTestMediaStatus'])
                ->name('status.send-test-media');
            Route::get('{whatsappSession}/status/stories', [WhatsappSessionController::class, 'stories'])
                ->name('status.stories');
            Route::delete('{whatsappSession}/status/{status}', [WhatsappSessionController::class, 'deleteStatus'])
                ->name('status.destroy');
        });

        Route::get('status-categories/tree', [StatusCategoryController::class, 'tree'])
            ->name('status-categories.tree');
        Route::get('status-categories/{statusCategory}/contents', [StatusCategoryController::class, 'contents'])
            ->name('status-categories.contents');

        Route::apiResource('status-categories', StatusCategoryController::class)
            ->parameters(['status-categories' => 'statusCategory'])
            ->only(['index', 'store', 'update', 'destroy']);

        Route::post('status-contents/religious-pair', [StatusContentController::class, 'storeReligiousPair'])
            ->name('status-contents.religious-pair');
        Route::apiResource('status-contents', StatusContentController::class)
            ->parameters(['status-contents' => 'statusContent'])
            ->only(['index', 'store', 'show', 'update', 'destroy']);

        Route::prefix('status-schedules')->name('status-schedules.')->group(function () {
            Route::get('/', [StatusScheduleController::class, 'index'])->name('index');
            Route::post('simple', [StatusScheduleController::class, 'storeSimple'])->name('simple.store');
            Route::post('/', [StatusScheduleController::class, 'store'])->name('store');
            Route::get('{statusSchedule}', [StatusScheduleController::class, 'show'])->name('show');
            Route::patch('{statusSchedule}', [StatusScheduleController::class, 'update'])->name('update');
            Route::patch('{statusSchedule}/simple', [StatusScheduleController::class, 'updateSimple'])->name('simple.update');
            Route::delete('{statusSchedule}', [StatusScheduleController::class, 'destroy'])->name('destroy');
            Route::post('{statusSchedule}/pause', [StatusScheduleController::class, 'pause'])->name('pause');
            Route::post('{statusSchedule}/resume', [StatusScheduleController::class, 'resume'])->name('resume');
            Route::get('{statusSchedule}/preview', [StatusScheduleController::class, 'preview'])->name('preview');

            Route::post('{statusSchedule}/rules', [StatusScheduleRuleController::class, 'store'])->name('rules.store');
            Route::patch('{statusSchedule}/rules/{rule}', [StatusScheduleRuleController::class, 'update'])->name('rules.update');
            Route::delete('{statusSchedule}/rules/{rule}', [StatusScheduleRuleController::class, 'destroy'])->name('rules.destroy');
        });

        Route::get('status-posts', [StatusPostController::class, 'index'])->name('status-posts.index');
        Route::get('status-posts/published', [StatusPostController::class, 'published'])->name('status-posts.published');
    });
});
