<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', ['users' => User::orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => 'staff', 'is_active' => true])]);
    }

    public function store(Request $request, SecurityLog $log): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ]);
        // The account receives a random password; the person sets their own via the e-mailed link.
        $user = User::create($data + ['password' => Str::random(64), 'is_active' => true]);
        Password::sendResetLink(['email' => $user->email]);
        $log->record('user_created', $user, null, ['role' => $user->role]);

        return redirect()->route('admin.users.index')->with('success', "Utworzono konto. Na adres {$user->email} wysłano link do ustawienia hasła.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user, SecurityLog $log): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        DB::transaction(function () use ($request, $user, $data, $log) {
            User::where('role', 'admin')->lockForUpdate()->get(['id']);
            $losesAdmin = $user->isAdmin() && ($data['role'] !== 'admin' || ! $data['is_active']);
            if ($user->is($request->user()) && $losesAdmin) {
                throw ValidationException::withMessages(['role' => 'Nie możesz odebrać sobie uprawnień administratora ani zablokować własnego konta.']);
            }
            if ($losesAdmin && User::where('role', 'admin')->where('is_active', true)->whereKeyNot($user->id)->doesntExist()) {
                throw ValidationException::withMessages(['role' => 'Musi pozostać co najmniej jeden aktywny administrator.']);
            }
            $before = $user->only(['name', 'email', 'role', 'is_active']);
            $user->update($data);
            $changes = array_keys(array_diff_assoc(array_map('strval', $user->only(array_keys($before))), array_map('strval', $before)));
            if ($changes) {
                $log->record('user_updated', $user, null, ['fields' => $changes, 'role' => $user->role, 'is_active' => $user->is_active]);
            }
        });

        return redirect()->route('admin.users.index')->with('success', 'Zapisano konto.');
    }

    public function sendReset(User $user, SecurityLog $log): RedirectResponse
    {
        abort_unless($user->is_active, 422);
        Password::sendResetLink(['email' => $user->email]);
        $log->record('password_reset_requested', $user, null, ['by_admin' => true]);

        return back()->with('success', 'Wysłano link do ustawienia hasła.');
    }
}
