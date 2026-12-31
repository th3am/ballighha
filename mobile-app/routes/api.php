<?php

use App\Http\Controllers\ApiProxyController;
use Illuminate\Support\Facades\Route;

Route::post('native-push/{action}', \App\Http\Controllers\NativePushController::class)->middleware('throttle:90,1');

Route::any('v1/{path}', ApiProxyController::class)->where('path', '.*');
