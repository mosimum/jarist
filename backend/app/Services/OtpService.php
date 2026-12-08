<?php

namespace App\Services;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function __construct(
        private readonly SmsService $sms,
        private readonly AccountProvisioningService $accounts,
    ) {}

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        if (str_starts_with($digits, '0098')) {
            $digits = substr($digits, 4);
            $digits = '0'.$digits;
        } elseif (str_starts_with($digits, '98') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        } elseif (str_starts_with($digits, '9') && strlen($digits) === 10) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    public function isValidIranianMobile(string $phone): bool
    {
        return (bool) preg_match('/^09\d{9}$/', $this->normalizePhone($phone));
    }

    public function send(string $phone, ?string $ip = null): array
    {
        $phone = $this->normalizePhone($phone);

        if (! $this->isValidIranianMobile($phone)) {
            throw ValidationException::withMessages(['phone' => 'شماره موبایل معتبر نیست.']);
        }

        $this->ensureRateLimit($phone, $ip);

        $code = (string) random_int(10000, 99999);

        OtpCode::query()
            ->where('phone', $phone)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        OtpCode::create([
            'phone' => $phone,
            'purpose' => 'login',
            'code_hash' => $this->hash($code),
            'ip' => $ip,
            'expires_at' => now()->addSeconds((int) config('jarist.sms.otp_ttl', 120)),
        ]);

        $this->sms->sendOtp($phone, $code);

        return [
            'sent' => true,
            'expires_in' => (int) config('jarist.sms.otp_ttl', 120),
            // Never expose codes in production; local helps development.
            'debug_code' => app()->environment('local') ? $code : null,
        ];
    }

    public function verify(string $phone, string $code): User
    {
        $phone = $this->normalizePhone($phone);

        $otp = OtpCode::query()
            ->where('phone', $phone)
            ->where('purpose', 'login')
            ->whereNull('used_at')
            ->latest('created_at')
            ->first();

        if (! $otp || $otp->expires_at->isPast()) {
            throw ValidationException::withMessages(['code' => 'کد منقضی شده است. لطفاً کد جدید بگیرید.']);
        }

        if ($otp->attempts >= (int) config('jarist.sms.otp_max_attempts', 5)) {
            throw ValidationException::withMessages(['code' => 'تعداد تلاش‌ها بیش از حد مجاز است. کد جدید بگیرید.']);
        }

        $otp->increment('attempts');

        if (! $this->check($code, $otp->code_hash)) {
            throw ValidationException::withMessages(['code' => 'کد وارد شده درست نیست.']);
        }

        $otp->update(['used_at' => now()]);

        $user = User::where('phone', $phone)->first();

        if (! $user) {
            $user = $this->accounts->register($phone);
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages(['phone' => 'این حساب فعال نیست. با پشتیبانی تماس بگیرید.']);
        }

        $user->update(['last_login_at' => now()]);

        return $user;
    }

    private function ensureRateLimit(string $phone, ?string $ip): void
    {
        $max = (int) config('jarist.sms.otp_max_send_per_window', 3);
        $window = (int) config('jarist.sms.otp_window', 600);

        $keys = [
            'otp:phone:'.$phone => $max,
            'otp:ip:'.($ip ?: 'unknown') => $max * 3,
        ];

        foreach ($keys as $key => $limit) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                $seconds = RateLimiter::availableIn($key);
                throw ValidationException::withMessages([
                    'phone' => 'تعداد درخواست‌ها زیاد است. لطفاً '.ceil($seconds / 60).' دقیقه دیگر تلاش کنید.',
                ]);
            }
        }

        foreach ($keys as $key => $limit) {
            RateLimiter::hit($key, $window);
        }
    }

    private function hash(string $code): string
    {
        try {
            return Hash::driver('argon')->make($code);
        } catch (\Throwable) {
            return Hash::make($code);
        }
    }

    private function check(string $code, string $hash): bool
    {
        try {
            return Hash::driver('argon')->check($code, $hash);
        } catch (\Throwable) {
            return Hash::check($code, $hash);
        }
    }
}
