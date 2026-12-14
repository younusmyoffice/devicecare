<?php

namespace App\Livewire\Auth;

use App\Enums\OtpPurpose;
use App\Models\User;
use App\Services\CartService;
use App\Services\OtpService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.site')]
class Login extends Component
{
    public string $email = '';

    public string $phone = '';

    public string $otp = '';

    public string $name = '';

    public bool $otpSent = false;

    public string $channel = 'email';

    public function sendOtp(OtpService $otp): void
    {
        $email = $otp->normaliseEmail($this->email);

        if ($email !== '') {
            $this->validate(['email' => ['required', 'email', 'max:190']], [], ['email' => 'email address']);
            $otp->sendEmail($email, OtpPurpose::Login);
            $this->email = $email;
            $this->channel = 'email';
        } else {
            $this->validate(['phone' => ['required', 'regex:/^[6-9]\d{9}$/']], [], ['phone' => 'mobile number']);
            $otp->send($this->phone, OtpPurpose::Login);
            $this->channel = 'phone';
        }

        $this->otpSent = true;
        session()->flash('status', __('OTP sent.'));
    }

    public function verify(OtpService $otp, CartService $carts): void
    {
        $this->validate([
            'otp' => ['required', 'digits:6'],
            'name' => ['nullable', 'string', 'max:100'],
        ], [], ['otp' => 'OTP']);

        $isEmail = $this->channel === 'email';

        if ($isEmail) {
            $email = $otp->normaliseEmail($this->email);
            $verified = $otp->verifyEmail($email, $this->otp, OtpPurpose::Login);
        } else {
            $phone = $otp->normalise($this->phone);
            $verified = $otp->verify($phone, $this->otp, OtpPurpose::Login);
        }

        if (! $verified) {
            $this->addError('otp', 'That OTP is incorrect or has expired.');

            return;
        }

        if ($isEmail) {
            $phone = $this->phone !== '' && $otp->isValidIndianMobile($this->phone) ? $otp->normalise($this->phone) : null;

            if ($phone && User::where('phone', $phone)->exists()) {
                $phone = null;
            }

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'phone' => $phone,
                    'name' => $this->name ?: 'Customer',
                    'type' => 'customer',
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'referral_code' => $this->referralCode(),
                ]
            );

            if ($user->email_verified_at === null) {
                $user->update(['email_verified_at' => now()]);
            }

            if ($phone && ! $user->phone && ! User::where('phone', $phone)->whereKeyNot($user->id)->exists()) {
                $user->update(['phone' => $phone]);
            }

            $errorField = 'email';
        } else {
            $user = User::firstOrCreate(
                ['phone' => $phone],
                [
                    'name' => $this->name ?: 'Customer',
                    'type' => 'customer',
                    'is_active' => true,
                    'phone_verified_at' => now(),
                    'referral_code' => $this->referralCode(),
                ]
            );

            if ($user->phone_verified_at === null) {
                $user->update(['phone_verified_at' => now()]);
            }

            $errorField = 'phone';
        }

        if ($user->wasRecentlyCreated && session('ref')) {
            $referrer = User::where('referral_code', strtoupper((string) session('ref')))->first();

            if ($referrer && $referrer->id !== $user->id) {
                $user->update(['referred_by_id' => $referrer->id]);
            }
        }

        if (! $user->is_active) {
            $this->addError($errorField, 'This account is disabled. Please contact support.');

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

    protected function referralCode(): string
    {
        do {
            $code = strtoupper('DC'.substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 6));
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }
}
