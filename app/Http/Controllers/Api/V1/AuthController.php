<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OtpPurpose;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\OtpService;
use App\Services\StaffFactor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function sendOtp(Request $request, OtpService $otp): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:20', 'required_without:email'],
            'email' => ['nullable', 'email', 'max:190', 'required_without:phone'],
        ]);

        if (! empty($data['email'])) {
            $code = $otp->sendEmail($data['email'], OtpPurpose::Login);
            $message = 'OTP sent to your email address.';
        } else {
            if (! $otp->isValidIndianMobile($data['phone'])) {
                throw ValidationException::withMessages(['phone' => 'Enter a valid 10-digit Indian mobile number.']);
            }

            $code = $otp->send($data['phone'], OtpPurpose::Login);
            $message = 'OTP sent to your mobile number.';
        }

        return response()->json([
            'message' => $message,
            'expires_in' => 600,
            // Local/testing only: the fake driver always accepts 123456.
            'debug_code' => app()->environment(['local', 'testing']) ? $code : null,
        ]);
    }

    public function verify(Request $request, OtpService $otp): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:20', 'required_without:email'],
            'email' => ['nullable', 'email', 'max:190', 'required_without:phone'],
            'channel' => ['nullable', 'in:phone,email'],
            'code' => ['required', 'digits:6'],
            'name' => ['nullable', 'string', 'max:120'],
            'referral_code' => ['nullable', 'string', 'max:20'],
        ]);

        $isEmail = $request->input('channel') === 'email'
            || ($request->input('channel') !== 'phone' && empty($data['phone']) && ! empty($data['email']));

        if (empty($data[$isEmail ? 'email' : 'phone']) || (! $isEmail && ! $otp->isValidIndianMobile($data['phone']))) {
            throw ValidationException::withMessages(['channel' => 'Choose a valid sign-in address.']);
        }

        if ($isEmail) {
            $email = $otp->normaliseEmail($data['email']);

            if (! $otp->verifyEmail($email, $data['code'], OtpPurpose::Login)) {
                throw ValidationException::withMessages(['code' => 'That OTP is incorrect or expired.']);
            }

            $phone = ! empty($data['phone']) && $otp->isValidIndianMobile($data['phone']) ? $otp->normalise($data['phone']) : null;

            if ($phone && User::where('phone', $phone)->where(fn ($q) => $q->whereNull('email')->orWhere('email', '!=', $email))->exists()) {
                $phone = null;
            }

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'phone' => $phone,
                    'name' => $data['name'] ?? 'mydeviceservice customer',
                    'type' => UserType::Customer,
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'referral_code' => $this->referralCode($email),
                ]
            );

            if ($user->email_verified_at === null) {
                $user->update(['email_verified_at' => now()]);
            }
        } else {
            $phone = $otp->normalise($data['phone']);

            if (! $otp->verify($phone, $data['code'], OtpPurpose::Login)) {
                throw ValidationException::withMessages(['code' => 'That OTP is incorrect or expired.']);
            }

            $user = User::firstOrCreate(
                ['phone' => $phone],
                [
                    'name' => $data['name'] ?? 'mydeviceservice customer',

                    'type' => UserType::Customer,
                    'is_active' => true,
                    'referral_code' => $this->referralCode($phone),
                ]
            );

            if ($user->phone_verified_at === null) {
                $user->update(['phone_verified_at' => now()]);
            }
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['code' => 'This account is disabled. Please contact support.']);
        }

        if ($user->wasRecentlyCreated && ! empty($data['referral_code'])) {
            $referrer = User::where('referral_code', strtoupper($data['referral_code']))->first();

            if ($referrer && $referrer->id !== $user->id) {
                $user->update(['referred_by_id' => $referrer->id]);
            }
        }

        if (in_array($user->name, ['DeviceCare customer', 'mydeviceservice customer'], true) && ! empty($data['name'])) {
            $user->update(['name' => $data['name']]);
        }

        $factor = app(StaffFactor::class);
        $abilities = ['*'];
        if ($factor->enrolled($user) || $factor->due($user)) {
            $factor->verify($user, (string) $request->input('factor', ''));
            $abilities[] = 'factor-verified';
        }
        $token = $user->createToken('mobile-app', $abilities, now()->addDays(90));

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => new UserResource($user->load('city')),
        ], $user->wasRecentlyCreated ? 201 : 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Signed out.']);
    }

    protected function referralCode(string $phone): string
    {
        do {
            $code = 'DC'.strtoupper(substr(md5($phone.microtime(true)), 0, 6));
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }
}
