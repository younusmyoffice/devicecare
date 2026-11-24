<?php

namespace App\Livewire\Auth;

use App\Enums\OtpPurpose;
use App\Models\User;
use App\Services\CartService;
use App\Services\OtpService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.site')]
class Login extends Component
{
    public string $phone = '';

    public string $otp = '';

    public string $name = '';

    public bool $otpSent = false;

    public function sendOtp(OtpService $otp): void
    {
        $this->validate(['phone' => ['required', 'regex:/^[6-9]\d{9}$/']], [], ['phone' => 'mobile number']);

        $key = 'otp-send:'.$otp->normalise($this->phone);

        if (RateLimiter::tooManyAttempts($key, (int) config('brand.otp_send_limit', 3))) {
            $this->addError('phone', 'Too many OTP requests. Please wait a few minutes.');

            return;
        }

        $otp->send($this->phone, OtpPurpose::Login);
        $this->otpSent = true;
        session()->flash('status', 'OTP sent. In local mode use 123456.');
    }

    public function verify(OtpService $otp, CartService $carts): void
    {
        $this->validate([
            'otp' => ['required', 'digits:6'],
            'name' => ['nullable', 'string', 'max:100'],
        ], [], ['otp' => 'OTP']);

        if (! $otp->verify($this->phone, $this->otp, OtpPurpose::Login)) {
            $this->addError('otp', 'That OTP is incorrect or has expired.');

            return;
        }

        $phone = $otp->normalise($this->phone);

        $user = User::firstOrCreate(
            ['phone' => $phone],
            [
                'name' => $this->name ?: 'Customer',
                'type' => 'customer',
                'is_active' => true,
                'phone_verified_at' => now(),
                'referral_code' => strtoupper('DC'.substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 6)),
            ]
        );

        if ($user->wasRecentlyCreated && session('ref')) {
            $referrer = User::where('referral_code', strtoupper((string) session('ref')))->first();

            if ($referrer && $referrer->id !== $user->id) {
                $user->update(['referred_by_id' => $referrer->id]);
            }
        }

        if (! $user->is_active) {
            $this->addError('phone', 'This account is disabled. Please contact support.');

            return;
        }

        Auth::login($user, true);
        $carts->mergeForUser($user);

        $this->redirectIntended(route('account.dashboard'));
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
