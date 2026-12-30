<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function password(Request $request): JsonResponse
    {
        $v = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::min(8), 'different:current_password'],
        ]);

        $request->user()->update(['password' => $v['password']]);
        // Sign out the account everywhere else.
        Auth::logoutOtherDevices($v['password']);
        ActivityLog::record('নিজের পাসওয়ার্ড পরিবর্তন করেছেন');

        return response()->json(['ok' => true]);
    }
}
