<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request, SecurityLog $log): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $user = User::where('email', $data['email'])->first();
        if ($user && $user->is_active) {
            Password::sendResetLink(['email' => $user->email]);
        }
        $log->record('password_reset_requested', $user, $data['email']);

        // Identical response whether or not the account exists.
        return back()->with('success', 'Jeżeli konto istnieje, wysłaliśmy na podany adres link do ustawienia hasła. Link jest ważny 60 minut.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function update(Request $request, SecurityLog $log): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)],
        ]);
        $status = Password::reset($data, function (User $user, string $password) use ($log) {
            if (! $user->is_active) {
                throw ValidationException::withMessages(['email' => 'Konto jest zablokowane.']);
            }
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $log->record('password_reset', $user);
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Link jest nieprawidłowy lub wygasł. Poproś o nowy.']);
        }

        return redirect()->route('login')->with('success', 'Hasło zostało ustawione. Możesz się zalogować.');
    }
}
