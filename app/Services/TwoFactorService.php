<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    private const WINDOW = 1; // ±30 s clock drift

    public function __construct(private Google2FA $google2fa = new Google2FA) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function qrCodeSvg(User $user, string $secret): string
    {
        $url = $this->google2fa->getQRCodeUrl(config('app.name', 'Zawodozapis'), $user->email, $secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd)))->writeString($url);

        return trim(substr($svg, strpos($svg, "\n") + 1)); // drop XML declaration for inline use
    }

    /** Verifies a code against a secret that is not yet confirmed (setup step). */
    public function verifySetupCode(string $secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);

        return ctype_digit($code) && strlen($code) === 6 && $this->google2fa->verifyKey($secret, $code, self::WINDOW);
    }

    /** Verifies a login code and prevents the same code being replayed. */
    public function verifyLoginCode(User $user, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! $user->two_factor_secret || ! ctype_digit($code) || strlen($code) !== 6) {
            return false;
        }
        $timestamp = $this->google2fa->verifyKeyNewer($user->two_factor_secret, $code, $user->two_factor_last_timestamp, self::WINDOW);
        if ($timestamp === false) {
            return false;
        }
        $user->forceFill(['two_factor_last_timestamp' => $timestamp === true ? $this->google2fa->getTimestamp() : $timestamp])->save();

        return true;
    }

    /** @return array{0: list<string>, 1: list<string>} [plain codes to show once, hashes to store] */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $plain = [];
        for ($i = 0; $i < $count; $i++) {
            $plain[] = Str::lower(Str::random(5).'-'.Str::random(5));
        }

        return [$plain, array_map(fn ($c) => hash('sha256', $c), $plain)];
    }

    public function useRecoveryCode(User $user, string $code): bool
    {
        $hash = hash('sha256', Str::lower(trim($code)));
        $codes = $user->two_factor_recovery_codes ?? [];
        foreach ($codes as $i => $stored) {
            if (hash_equals($stored, $hash)) {
                unset($codes[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }
}
