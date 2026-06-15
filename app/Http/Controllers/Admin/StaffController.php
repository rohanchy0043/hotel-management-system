<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        return view('admin.staff.index', [
            'users' => User::with('role')->latest()->paginate(25),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
        ]);
        $role = Role::findOrFail($data['role_id']);

        if ($role->slug === 'guest') {
            throw ValidationException::withMessages(['role_id' => 'Choose a staff role.']);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'password' => Str::random(64),
        ]);
        $user->role()->associate($role);
        $user->save();

        event(new Registered($user));
        $resetStatus = Password::sendResetLink(['email' => $user->email]);
        if ($resetStatus !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['email' => 'The staff account was created, but the password setup email could not be sent.']);
        }

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'staff.account_created',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => ['role' => $role->slug],
        ]);

        return back()->with('status', 'Staff account created. Password setup and email verification links were sent.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $role = Role::findOrFail($request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
        ])['role_id']);

        if ($role->slug !== 'guest' && ! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['role_id' => 'Verify this account’s email before granting staff access.']);
        }
        if ($user->is($request->user()) && $role->slug !== 'admin'
            && User::whereHas('role', fn ($query) => $query->where('slug', 'admin'))->count() < 2) {
            throw ValidationException::withMessages(['role_id' => 'At least one administrator account must remain active.']);
        }

        $previousRole = $user->role?->slug;
        $user->role()->associate($role);
        $user->save();
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'staff.role_changed',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => ['from' => $previousRole, 'to' => $role->slug],
        ]);

        return back()->with('status', 'Account role updated.');
    }
}
