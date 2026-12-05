<?php

namespace App\Http\Controllers;

use App\Services\SecurityLog;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request, TwoFactorService $twoFactor): View
    {
        $user = $request->user();
        $setupSecret = $request->session()->get('two_factor.setup_secret');

        return view('profile.show', [
            'user' => $user,
            'setupSecret' => $setupSecret,
            'qrCode' => $setupSecret ? $twoFactor->qrCodeSvg($user, $setupSecret) : null,
            'recoveryCodes' => $request->session()->get('two_factor.recovery_codes'),
        ]);
    }

    public function updatePassword(Request $request, SecurityLog $log): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', PasswordRule::min(12), 'different:current_password'],
        ]);
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $log->record('password_changed', $request->user());

        return back()->with('success', 'Hasło zostało zmienione.');
    }

    public function startTwoFactor(Request $request, TwoFactorService $twoFactor): RedirectResponse
    {
        if ($request->user()->hasTwoFactorEnabled()) {
            return back();
        }
        $request->session()->put('two_factor.setup_secret', $twoFactor->generateSecret());

        return redirect()->route('profile.show');
    }

    public function confirmTwoFactor(Request $request, TwoFactorService $twoFactor, SecurityLog $log): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);
        $secret = $request->session()->get('two_factor.setup_secret');
        if (! $secret || ! $twoFactor->verifySetupCode($secret, $data['code'])) {
            throw ValidationException::withMessages(['code' => 'Kod jest nieprawidłowy. Sprawdź czas w telefonie i spróbuj ponownie.']);
        }
        [$plain, $hashes] = $twoFactor->generateRecoveryCodes();
        $request->user()->forceFill([
            'two_factor_secret' => $secret, 'two_factor_recovery_codes' => $hashes,
            'two_factor_confirmed_at' => now(), 'two_factor_last_timestamp' => null,
        ])->save();
        $request->session()->forget('two_factor.setup_secret');
        $request->session()->flash('two_factor.recovery_codes', $plain);
        $log->record('two_factor_enabled', $request->user());

        return redirect()->route('profile.show')->with('success', 'Uwierzytelnianie dwuskładnikowe jest włączone. Zapisz kody odzyskiwania.');
    }

    public function regenerateRecoveryCodes(Request $request, TwoFactorService $twoFactor, SecurityLog $log): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        abort_unless($request->user()->hasTwoFactorEnabled(), 404);
        [$plain, $hashes] = $twoFactor->generateRecoveryCodes();
        $request->user()->forceFill(['two_factor_recovery_codes' => $hashes])->save();
        $request->session()->flash('two_factor.recovery_codes', $plain);
        $log->record('two_factor_recovery_regenerated', $request->user());

        return redirect()->route('profile.show')->with('success', 'Wygenerowano nowe kody odzyskiwania. Poprzednie są nieważne.');
    }

    public function disableTwoFactor(Request $request, SecurityLog $log): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        if (config('zawodozapis.require_two_factor')) {
            throw ValidationException::withMessages(['password' => 'W tej instalacji 2FA jest obowiązkowe i nie można go wyłączyć.']);
        }
        $request->user()->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_timestamp' => null])->save();
        $log->record('two_factor_disabled', $request->user());

        return back()->with('success', 'Wyłączono uwierzytelnianie dwuskładnikowe.');
    }
}
