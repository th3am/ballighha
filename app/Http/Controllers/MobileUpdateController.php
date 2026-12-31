<?php

namespace App\Http\Controllers;

use App\Services\MobileReleaseService;

class MobileUpdateController extends Controller
{
    public function index(MobileReleaseService $releases)
    {
        return view('mobile-updates', ['release' => $releases->current()]);
    }

    public function download(MobileReleaseService $releases)
    {
        $release = $releases->current();
        abort_unless($release && is_file($releases->apkPath($release)), 404);
        return response()->download($releases->apkPath($release), 'ballighha-'.$release['version'].'.apk', [
            'Content-Type' => 'application/vnd.android.package-archive', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
