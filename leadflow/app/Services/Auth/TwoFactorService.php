<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Support\Audit;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * TOTP two-factor authentication (Google Authenticator, Authy, 1Password...).
 *
 * How TOTP works: server and phone share a secret. Both compute a 6-digit code
 * from "secret + current 30-second time window", so the codes match without
 * any network connection between the phone and us.
 */
class TwoFactorService
{
    private const RECOVERY_CODE_COUNT = 8;

    public function __construct(private readonly Google2FA $google2fa)
    {
    }

    /** Step 1 of setup: store a fresh secret. 2FA is NOT active until confirmed. */
    public function beginSetup(User $user): void
    {
        $user->two_factor_secret = $this->google2fa->generateSecretKey();
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->save();
    }

    /** QR code as inline SVG. Generated locally, so the secret never leaves our server. */
    public function qrCodeSvg(User $user): string
    {
        $url = $this->google2fa->getQRCodeUrl(config('app.name'), $user->email, $user->two_factor_secret);

        $writer = new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd()));

        // Drop the XML prolog line so the SVG can be embedded straight into HTML.
        return (string) preg_replace('/^<\?xml.*?\?>\s*/s', '', $writer->writeString($url));
    }

    /**
     * Step 2 of setup: the user types a code from their app to prove it works.
     *
     * @return list<string>|null plain-text recovery codes (shown once), or null if the code was wrong
     */
    public function confirmSetup(User $user, string $code): ?array
    {
        if ($user->two_factor_secret === null || $user->hasTwoFactorEnabled()) {
            return null;
        }

        // Replay protection is skipped here so the user can log in right after setup.
        if (! $this->verifyCode($user, $code, preventReplay: false)) {
            return null;
        }

        $codes = $this->generateRecoveryCodes();

        $user->two_factor_recovery_codes = array_map($this->hashRecoveryCode(...), $codes);
        $user->two_factor_confirmed_at = now();
        $user->save();

        Audit::log('two_factor.enabled', ['user_id' => $user->id]);

        return $codes;
    }

    public function disable(User $user): void
    {
        Audit::log('two_factor.disabled', ['user_id' => $user->id]);

        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->save();
    }

    /**
     * Check a 6-digit code. window=1 tolerates one 30s step of clock drift.
     * With $preventReplay, a code that was already accepted can't be used again.
     */
    public function verifyCode(User $user, string $code, bool $preventReplay = true): bool
    {
        $code = (string) preg_replace('/\s+/', '', $code);

        if ($user->two_factor_secret === null || ! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        if (! $this->google2fa->verifyKey($user->two_factor_secret, $code, 1)) {
            return false;
        }

        if (! $preventReplay) {
            return true;
        }

        // Cache::add only succeeds the first time, so a stolen code can't be re-used.
        return Cache::add('2fa:used:'.$user->id.':'.$code, true, now()->addSeconds(90));
    }

    /** Try a recovery code. A correct one is deleted so it works only once. */
    public function consumeRecoveryCode(User $user, string $input): bool
    {
        $hash = $this->hashRecoveryCode($input);
        $codes = $user->two_factor_recovery_codes ?? [];

        foreach ($codes as $index => $storedHash) {
            if (hash_equals($storedHash, $hash)) {
                unset($codes[$index]);
                $user->two_factor_recovery_codes = array_values($codes);
                $user->save();

                return true;
            }
        }

        return false;
    }

    public function recoveryCodesRemaining(User $user): int
    {
        return count($user->two_factor_recovery_codes ?? []);
    }

    /**
     * @return list<string>
     */
    private function generateRecoveryCodes(): array
    {
        return array_map(
            fn () => Str::lower(Str::random(5)).'-'.Str::lower(Str::random(5)),
            range(1, self::RECOVERY_CODE_COUNT),
        );
    }

    /** Recovery codes are stored hashed (like passwords), so a DB leak doesn't expose them. */
    private function hashRecoveryCode(string $code): string
    {
        return hash('sha256', Str::lower((string) preg_replace('/[\s-]+/', '', $code)));
    }
}
