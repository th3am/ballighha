<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NativePushController extends Controller
{
    public function __invoke(Request $request, string $action)
    {
        abort_unless(in_array($action, ['status', 'request', 'enabled'], true), 404);
        if (!function_exists('nativephp_call')) return response()->json(['available' => false]);
        $method = ['status' => 'Status', 'request' => 'Request', 'enabled' => 'SetEnabled'][$action];
        $parameters = $action === 'enabled' ? $request->validate(['enabled' => ['required', 'boolean']]) : [];
        $result = nativephp_call('BallighhaPush.'.$method, json_encode((object) $parameters));
        return response()->json(json_decode($result ?? '{}', true) ?: ['available' => false]);
    }
}
