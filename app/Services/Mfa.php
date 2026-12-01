<?php

namespace App\Services;

use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * SMS one-time codes after password login, and "trust this browser" for N days.
 * The pending code lives in the session (hashed); trusted browsers get a random
 * token cookie whose hash is stored in trusted_devices.
 */
class Mfa
{
    public function __construct(private ClickSend $sms) {}

    public function enabled(): bool
    {
        return (bool) config('mfa.enabled');
    }

    public function isVerified(Request $request): bool
    {
        if (! $this->enabled() || $request->session()->get('mfa_verified_user') === $request->user()?->id) {
            return true;
        }

        $device = $this->trustedDevice($request);
        if ($device && $device->user_id === $request->user()?->id) {
            $device->forceFill(['last_used_at' => now()])->save();
            $request->session()->put('mfa_verified_user', $device->user_id);

            return true;
        }

        return false;
    }

    public function trustedDevice(Request $request): ?TrustedDevice
    {
        $token = $request->cookie(config('mfa.cookie'));
        if (! $token) {
            return null;
        }

        return TrustedDevice::where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->first();
    }

    /** Generate and text a fresh code; returns the masked destination number. */
    public function sendCode(Request $request, User $user): string
    {
        $code = (string) random_int(100000, 999999);
        $request->session()->put('mfa_code', [
            'hash' => Hash::make($code),
            'expires' => now()->addMinutes(config('mfa.code_ttl_minutes'))->timestamp,
            'sent' => now()->timestamp,
            'attempts' => 0,
            'user' => $user->id,
        ]);

        $this->sms->send($user->phone, 'Your '.config('app.name')." login code is {$code}. It expires in ".config('mfa.code_ttl_minutes').' minutes.');

        return self::mask($user->phone);
    }

    public function canResend(Request $request): bool
    {
        $pending = $request->session()->get('mfa_code');

        return ! $pending || now()->timestamp - $pending['sent'] >= config('mfa.resend_after_seconds');
    }

    /** @return true|string true on success, otherwise the reason */
    public function verify(Request $request, User $user, string $code): true|string
    {
        $pending = $request->session()->get('mfa_code');
        if (! $pending || $pending['user'] !== $user->id) {
            return 'No code has been sent. Request a new one.';
        }
        if (now()->timestamp > $pending['expires']) {
            return 'That code has expired. Request a new one.';
        }
        if ($pending['attempts'] >= config('mfa.max_attempts')) {
            return 'Too many attempts. Request a new code.';
        }

        $pending['attempts']++;
        $request->session()->put('mfa_code', $pending);

        if (! Hash::check(trim($code), $pending['hash'])) {
            return 'That code is not right.';
        }

        $request->session()->forget('mfa_code');
        $request->session()->put('mfa_verified_user', $user->id);

        return true;
    }

    public function trustThisBrowser(Request $request, User $user): void
    {
        $token = Str::random(64);
        $days = (int) config('mfa.trust_days');

        $user->trustedDevices()->create([
            'token_hash' => hash('sha256', $token),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'ip_address' => $request->ip(),
            'last_used_at' => now(),
            'expires_at' => now()->addDays($days),
        ]);
        TrustedDevice::where('expires_at', '<', now())->delete();

        Cookie::queue(Cookie::make(config('mfa.cookie'), $token, $days * 24 * 60, httpOnly: true, secure: $request->isSecure(), sameSite: 'lax'));
    }

    public function forgetThisBrowser(Request $request): void
    {
        if ($device = $this->trustedDevice($request)) {
            $device->delete();
        }
        Cookie::queue(Cookie::forget(config('mfa.cookie')));
    }

    public static function mask(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return $digits ? str_repeat('•', max(strlen($digits) - 4, 0)).substr($digits, -4) : '';
    }
}
