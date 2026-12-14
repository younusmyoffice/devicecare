<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class StaffFactor
{
    public const GRACE_DAYS = 7;

    public function __construct(private Google2FA $totp) {}

    public function due(User $user): bool
    {
        if (! $user->isStaff() && ! $user->loadMissing(['roles', 'permissions'])->roles->whereNotIn('name', ['customer', 'business_customer'])->count() && $user->permissions->isEmpty()) {
            return false;
        }

        return ($user->staff_mfa_due_at ?? $user->created_at->copy()->addDays(self::GRACE_DAYS))->lte(now());
    }

    public function enrolled(User $user): bool
    {
        return $user->two_factor_confirmed_at && $user->two_factor_secret;
    }

    public function marker(User $user): string
    {
        return hash('sha256', $user->id.'|'.$user->two_factor_secret);
    }

    public function challenge(User $user): ?string
    {
        if ($this->enrolled($user)) {
            return null;
        }
        $key = 'factor_setup.'.$user->id;
        if (! session()->has($key)) {
            session()->put($key, Crypt::encryptString($this->totp->generateSecretKey()));
        }

        return Crypt::decryptString(session($key));
    }

    /** @return list<string> Recovery codes are shown once upon enrolment. */
    public function verify(User $actor, #[\SensitiveParameter] string $code, ?string $setup = null): array
    {
        return DB::transaction(function () use ($actor, $code, $setup) {
            $user = User::lockForUpdate()->findOrFail($actor->id);
            abort_unless($user->is_active, 403);
            $enrolled = $this->enrolled($user);
            if (! $enrolled && ! $setup) {
                throw ValidationException::withMessages(['factor' => __('Set up an authenticator in your browser first.')]);
            }
            $secret = $enrolled ? Crypt::decryptString($user->two_factor_secret) : $setup;
            $step = preg_match('/^\d{6}$/D', $code) ? $this->totp->verifyKeyNewer($secret, $code, (int) $user->last_totp_step, 1) : false;
            $recovery = $enrolled ? json_decode((string) $user->two_factor_recovery_codes, true) : [];
            $issued = [];
            if ($step === false) {
                $index = array_search(hash('sha256', strtoupper($code)), (array) $recovery, true);
                if (! $enrolled || $index === false) {
                    throw ValidationException::withMessages(['factor' => __('Use a new authenticator code or an unused recovery code.')]);
                }
                unset($recovery[$index]);
                $user->two_factor_recovery_codes = json_encode(array_values($recovery));
                activity()->performedOn($user)->log('Recovery code consumed');
            } else {
                $user->last_totp_step = $step;
                if (! $enrolled) {
                    for ($i = 0; $i < 8; $i++) {
                        $issued[] = Str::upper(Str::random(16));
                    }
                    $user->two_factor_secret = Crypt::encryptString($secret);
                    $user->two_factor_recovery_codes = json_encode(array_map(fn ($value) => hash('sha256', $value), $issued));
                    $user->two_factor_confirmed_at = now();
                    $user->tokens()->delete();
                    activity()->performedOn($user)->log('Authenticator enrolled');
                }
            }
            $user->save();

            return $issued;
        });
    }
}
