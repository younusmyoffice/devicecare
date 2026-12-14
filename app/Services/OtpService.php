<?php

namespace App\Services;

use App\Enums\OtpPurpose;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public const TEST_CODE = '123456';

    /**
     * Send an OTP to a phone number. With OTP_DRIVER=email the code goes to
     * the address on the matching account so sign-in needs no SMS provider.
     */
    public function send(string $phone, OtpPurpose $purpose = OtpPurpose::Login): string
    {
        $phone = $this->normalise($phone);

        if (config('services.otp.driver') === 'email') {
            $email = User::where('phone', $phone)->value('email');

            if (! $email) {
                throw ValidationException::withMessages([
                    'phone' => 'No email is linked to this number. Sign in with your email instead.',
                ]);
            }

            return $this->issue('phone:'.$phone, $phone, $this->normaliseEmail($email), $purpose, 'email');
        }

        if (config('services.sms.driver') === 'disabled') {
            throw ValidationException::withMessages([
                'phone' => 'SMS sign-in is disabled. Please sign in with your email.',
            ]);
        }

        return $this->issue('phone:'.$phone, $phone, null, $purpose, 'sms');
    }

    public function sendEmail(string $email, OtpPurpose $purpose = OtpPurpose::Login): string
    {
        return $this->issue('email:'.$this->normaliseEmail($email), null, $this->normaliseEmail($email), $purpose, 'email');
    }

    public function verify(string $phone, string $code, OtpPurpose $purpose = OtpPurpose::Login): bool
    {
        return $this->verifyCode($this->normalise($phone), $code, $purpose, 'phone');
    }

    public function verifyEmail(string $email, string $code, OtpPurpose $purpose = OtpPurpose::Login): bool
    {
        return $this->verifyCode($this->normaliseEmail($email), $code, $purpose, 'email');
    }

    protected function issue(string $limiter, ?string $phone, ?string $email, OtpPurpose $purpose, string $channel): string
    {
        $key = 'otp-send:'.$limiter;

        if (RateLimiter::tooManyAttempts($key, (int) config('brand.otp_send_limit', 3))) {
            throw ValidationException::withMessages([
                $channel === 'email' ? 'email' : 'phone' => 'Too many OTP requests. Please try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }
        RateLimiter::hit($key, 600);

        OtpCode::query()
            ->when($phone !== null, fn ($q) => $q->where('phone', $phone))
            ->when($email !== null, fn ($q) => $q->where('email', $email))
            ->where('purpose', $purpose->value)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = $this->isTestMode() ? self::TEST_CODE : (string) random_int(100000, 999999);

        OtpCode::create([
            'phone' => $phone ?? '',
            'email' => $email,
            'code' => $code,
            'purpose' => $purpose->value,
            'expires_at' => now()->addMinutes(10),
            'ip' => request()->ip(),
        ]);

        if (app()->environment(['testing', 'local'])) {
            Cache::put('otp-last:'.$limiter, $code, now()->addMinutes(10));
        }

        Log::info('OTP generated', ['purpose' => $purpose->value, 'channel' => $channel]);

        if ($email !== null) {
            app(NotificationService::class)->sendOtpEmail($email, $code);
        } else {
            app(NotificationService::class)->sendOtp((string) $phone, $code);
        }

        return $code;
    }

    protected function verifyCode(string $identifier, string $code, OtpPurpose $purpose, string $column): bool
    {
        if ($purpose !== OtpPurpose::Support && $this->isTestMode() && $code === self::TEST_CODE) {
            return true;
        }

        return DB::transaction(function () use ($column, $identifier, $purpose, $code) {
            $otp = OtpCode::where($column, $identifier)->lockForUpdate()
                ->where('purpose', $purpose->value)
                ->whereNull('consumed_at')
                ->latest('id')
                ->first();

            if (! $otp || ! $otp->isUsable()) {
                return false;
            }

            if ($otp->attempts >= 5) {
                return false;
            }

            if (! hash_equals($otp->code, $code)) {
                // Older MariaDB schemas implicitly update the first timestamp on writes.
                $otp->increment('attempts', 1, ['expires_at' => $otp->expires_at]);

                return false;
            }

            $otp->update(['consumed_at' => now()]);

            return true;
        });
    }

    public function normalise(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '91') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }

    public function normaliseEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public function isValidIndianMobile(string $phone): bool
    {
        return (bool) preg_match('/^[6-9]\d{9}$/', $this->normalise($phone));
    }

    /**
     * The fixed 123456 code is only available on a developer machine and in
     * the automated suite. A password-protected staging site may opt in with
     * OTP_STAGING_FIXED_CODE=true; production always sends a random code.
     */
    protected function isTestMode(): bool
    {
        if ((app()->environment('local') && config('services.otp.driver') !== 'email') || app()->runningUnitTests()) {
            return true;
        }

        return app()->environment('staging')
            && (bool) config('services.otp.staging_fixed_code', false)
            && (bool) config('app.staging_basic_auth', false);
    }
}
