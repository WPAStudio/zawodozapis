<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, SecurityLog $log): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $user = User::where('email', $credentials['email'])->first();
        // Always run a hash check so response timing does not reveal whether the e-mail exists.
        $valid = Hash::check($credentials['password'], $user?->password ?? '$2y$12$'.str_repeat('a', 53));
        if (! $user || ! $valid) {
            $log->record('login_failed', $user, $credentials['email']);
            throw ValidationException::withMessages(['email' => 'Nieprawidłowy e-mail lub hasło.']);
        }
        if (! $user->is_active) {
            $log->record('login_blocked', $user);
            throw ValidationException::withMessages(['email' => 'Konto jest zablokowane. Skontaktuj się z administratorem.']);
        }
        if ($user->hasTwoFactorEnabled()) {
            $request->session()->regenerate();
            $request->session()->put('login.two_factor', ['id' => $user->id, 'expires' => now()->addMinutes(5)->timestamp, 'attempts' => 0]);

            return redirect()->route('two-factor.challenge');
        }

        return self::completeLogin($request, $user, $log);
    }

    public static function completeLogin(Request $request, User $user, SecurityLog $log, array $metadata = []): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('login.two_factor');
        $user->forceFill(['last_login_at' => now()])->save();
        $log->record('login_succeeded', $user, null, $metadata);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request, SecurityLog $log): RedirectResponse
    {
        $log->record('logout', $request->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
