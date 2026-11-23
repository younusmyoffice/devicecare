<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OtpPurpose;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function sendOtp(Request $request, OtpService $otp): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        if (! $otp->isValidIndianMobile($data['phone'])) {
            throw ValidationException::withMessages(['phone' => 'Enter a valid 10-digit Indian mobile number.']);
        }

        $code = $otp->send($data['phone'], OtpPurpose::Login);

        return response()->json([
            'message' => 'OTP sent to your mobile number.',
            'expires_in' => 600,
            // Local/testing only: the fake driver always accepts 123456.
            'debug_code' => app()->environment(['local', 'testing']) ? $code : null,
        ]);
    }

    public function verify(Request $request, OtpService $otp): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'code' => ['required', 'digits:6'],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'referral_code' => ['nullable', 'string', 'max:20'],
        ]);

        $phone = $otp->normalise($data['phone']);

        if (! $otp->verify($phone, $data['code'], OtpPurpose::Login)) {
            throw ValidationException::withMessages(['code' => 'That OTP is incorrect or expired.']);
        }

        $user = User::firstOrCreate(
            ['phone' => $phone],
            [
                'name' => $data['name'] ?? 'DeviceCare customer',
                'email' => $data['email'] ?? null,
                'type' => UserType::Customer,
                'is_active' => true,
                'referral_code' => $this->referralCode($phone),
            ]
        );

        if ($user->phone_verified_at === null) {
            $user->update(['phone_verified_at' => now()]);
        }

        if ($user->wasRecentlyCreated && ! empty($data['referral_code'])) {
            $referrer = User::where('referral_code', strtoupper($data['referral_code']))->first();

            if ($referrer && $referrer->id !== $user->id) {
                $user->update(['referred_by_id' => $referrer->id]);
            }
        }

        if ($user->name === 'DeviceCare customer' && ! empty($data['name'])) {
            $user->update(['name' => $data['name']]);
        }

        $token = $user->createToken('mobile-app', ['*'], now()->addDays(90));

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
