<?php

use App\Http\Controllers\ApiProxyController;
use Illuminate\Support\Facades\Route;

Route::any('v1/{path}', ApiProxyController::class)->where('path', '.*');
