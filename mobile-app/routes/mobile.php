<?php

use App\NativeComponents\WebViewScreen;
use Illuminate\Support\Facades\Route;

Route::native('/home', WebViewScreen::class);
