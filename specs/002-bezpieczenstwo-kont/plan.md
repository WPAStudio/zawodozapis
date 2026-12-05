# Implementation Plan: Bezpieczeństwo kont personelu

## Summary
Rozszerzenie `users` (rola, aktywność, 2FA), tabela `security_events`, `SecurityLog` serwis, `TwoFactorService` (google2fa + bacon QR SVG), kontrolery: PasswordReset, TwoFactorChallenge, Profile (hasło + 2FA), Admin\UserController, Admin\SecurityEventController. Gates w `AppServiceProvider`, middleware `EnsureTwoFactorConfigured`, `EnsureUserIsActive`.

## Constitution Check
V ✔ (biblioteki kryptograficzne, limity, log, brak publicznej rejestracji) · VII ✔ (`AccountSecurityTest`).

## Project Structure
- `database/migrations/2026_12_04_000002_add_security_to_users.php`
- `app/Models/SecurityEvent.php`, `app/Services/{SecurityLog,TwoFactorService}.php`
- `app/Http/Controllers/Auth/{PasswordResetController,TwoFactorChallengeController}.php`, `app/Http/Controllers/ProfileController.php`
- `app/Http/Controllers/Admin/{UserController,SecurityEventController}.php`
- `app/Http/Middleware/{EnsureTwoFactorConfigured,EnsureUserIsActive}.php`
- widoki `auth/*`, `profile/*`, `admin/users/*`, `admin/security-events/*`
