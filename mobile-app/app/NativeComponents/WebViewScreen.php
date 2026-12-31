<?php

namespace App\NativeComponents;

use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;

class WebViewScreen extends NativeComponent
{
    public function render(): View
    {
        return view('native.web-view-screen');
    }
}
