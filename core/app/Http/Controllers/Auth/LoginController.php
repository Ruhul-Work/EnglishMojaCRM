<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Staff sign-in with username, mobile number or email. There is no public registration:
 * accounts are created by an admin from the "স্টাফ ও রোল" screen.
 */
class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:200'],
        ], [], ['login' => 'ইউজারনেম, মোবাইল নম্বর বা ইমেইল', 'password' => 'পাসওয়ার্ড']);

        $user = $this->findUser(trim($data['login']));

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['login' => 'ইউজারনেম/মোবাইল/ইমেইল অথবা পাসওয়ার্ড সঠিক নয়।']);
        }
        if (! $user->is_active) {
            throw ValidationException::withMessages(['login' => 'এই অ্যাকাউন্টটি নিষ্ক্রিয়। অ্যাডমিনের সাথে যোগাযোগ করুন।']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLog::record('লগইন করেছেন');

        return redirect()->intended(route('home'));
    }

    /** "name@x.com" → email, "01711…" → phone, anything else → username. */
    private function findUser(string $login): ?User
    {
        if (str_contains($login, '@')) {
            return User::query()->where('email', mb_strtolower($login))->first();
        }
        $phone = Partner::normalizePhone($login);
        if (preg_match('/^01\d{9}$/', (string) $phone)) {
            return User::query()->where('phone', $phone)->first();
        }

        return User::query()->where('username', mb_strtolower($login))->first();
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($request->user()) {
            ActivityLog::record('লগআউট করেছেন');
        }
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
