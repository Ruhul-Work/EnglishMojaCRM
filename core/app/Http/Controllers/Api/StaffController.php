<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Partner;
use App\Models\Role;
use App\Models\User;
use App\Support\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $v = $this->validated($request, null);
        $user = User::create([
            'name' => trim($v['name']),
            'username' => $v['username'] ?? null,
            'phone' => $v['phone'],
            'email' => $v['email'] ?? null,
            'role_id' => $v['roleId'],
            'password' => $v['password'],
            'is_active' => true,
        ]);
        ActivityLog::record('নতুন স্টাফ — '.$user->name.' ('.$user->role->name.')');

        return response()->json(['staff' => Present::staff($user->load('role'))], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $v = $this->validated($request, $user);
        $self = $user->is($request->user());

        if ($self && (int) $v['roleId'] !== $user->role_id) {
            $this->fail('roleId', 'নিজের রোল নিজে পরিবর্তন করা যায় না।');
        }
        if ($user->isAdmin() && (int) $v['roleId'] !== $user->role_id) {
            $this->guardLastAdmin($user, 'roleId');
        }

        $user->fill([
            'name' => trim($v['name']),
            'username' => $v['username'] ?? null,
            'phone' => $v['phone'],
            'email' => $v['email'] ?? null,
            'role_id' => $v['roleId'],
        ]);
        if (! empty($v['password'])) {
            $user->password = $v['password'];
        }
        $roleChanged = $user->isDirty('role_id');
        $user->save();

        ActivityLog::record('স্টাফ তথ্য সম্পাদনা — '.$user->name.($roleChanged ? ', রোল: '.$user->fresh('role')->role->name : '').(! empty($v['password']) ? ', পাসওয়ার্ড রিসেট' : ''));

        return response()->json(['staff' => Present::staff($user->fresh('role'))]);
    }

    public function toggle(Request $request, User $user): JsonResponse
    {
        if ($user->is($request->user())) {
            $this->fail('active', 'নিজেকে নিষ্ক্রিয় করা যায় না।');
        }
        if ($user->is_active && $user->isAdmin()) {
            $this->guardLastAdmin($user, 'active');
        }
        $user->update(['is_active' => ! $user->is_active]);
        ActivityLog::record($user->name.' '.($user->is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়').' করা হলো');

        return response()->json(['staff' => Present::staff($user->load('role'))]);
    }

    private function guardLastAdmin(User $user, string $field): void
    {
        $admins = User::query()->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->where('slug', Role::ADMIN))->count();
        if ($admins <= 1) {
            $this->fail($field, 'অন্তত একজন সক্রিয় অ্যাডমিন থাকতে হবে।');
        }
    }

    private function validated(Request $request, ?User $user): array
    {
        $request->merge([
            'phone' => Partner::normalizePhone($request->input('phone')),
            'email' => $request->filled('email') ? mb_strtolower(trim((string) $request->input('email'))) : null,
            'username' => $request->filled('username') ? mb_strtolower(trim((string) $request->input('username'))) : null,
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            // must contain a letter so it can never be mistaken for a phone number at login
            'username' => ['nullable', 'regex:/^(?=.*[a-z])[a-z0-9._]{3,30}$/', Rule::unique('users', 'username')->ignore($user?->id)],
            'phone' => ['required', 'regex:/^01\d{9}$/', Rule::unique('users', 'phone')->ignore($user?->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'roleId' => ['required', 'integer', 'exists:roles,id'],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(8)],
        ], [
            'phone.regex' => '১১ সংখ্যার সঠিক মোবাইল নম্বর দিন (01XXXXXXXXX)।',
            'username.regex' => 'ইউজারনেমে ৩–৩০টি ইংরেজি ছোট হাতের অক্ষর, সংখ্যা, ডট (.) বা আন্ডারস্কোর (_) দিন; অন্তত একটি অক্ষর লাগবে।',
            'username.unique' => 'এই ইউজারনেম আগেই নেওয়া হয়েছে।',
        ]);
    }
}
