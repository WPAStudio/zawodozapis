<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SecurityLog;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function create(Request $request): View|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request, TwoFactorService $twoFactor, SecurityLog $log): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Sesja logowania wygasła. Zaloguj się ponownie.']);
        }
        $data = $request->validate(['code' => ['nullable', 'string', 'max:20'], 'recovery_code' => ['nullable', 'string', 'max:40']]);

        if (! empty($data['recovery_code'])) {
            if ($twoFactor->useRecoveryCode($user, $data['recovery_code'])) {
                $log->record('two_factor_recovery_used', $user, null, ['remaining' => count($user->two_factor_recovery_codes ?? [])]);

                return LoginController::completeLogin($request, $user, $log, ['method' => 'recovery_code']);
            }
        } elseif (! empty($data['code']) && $twoFactor->verifyLoginCode($user, $data['code'])) {
            return LoginController::completeLogin($request, $user, $log, ['method' => 'totp']);
        }

        $log->record('two_factor_challenge_failed', $user);
        $pending = $request->session()->get('login.two_factor');
        $pending['attempts'] = ($pending['attempts'] ?? 0) + 1;
        if ($pending['attempts'] >= self::MAX_ATTEMPTS) {
            $request->session()->forget('login.two_factor');

            return redirect()->route('login')->withErrors(['email' => 'Zbyt wiele błędnych kodów. Zaloguj się ponownie.']);
        }
        $request->session()->put('login.two_factor', $pending);
        throw ValidationException::withMessages(['code' => 'Nieprawidłowy kod uwierzytelniający.']);
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get('login.two_factor');
        if (! $pending || ($pending['expires'] ?? 0) < now()->timestamp) {
            return null;
        }
        $user = User::find($pending['id']);

        return $user && $user->is_active && $user->hasTwoFactorEnabled() ? $user : null;
    }
}
