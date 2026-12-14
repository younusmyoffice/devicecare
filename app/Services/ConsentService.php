<?php

namespace App\Services;

use App\Models\ConsentRecord;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Records consent choices with the time and the wording version. */
class ConsentService
{
    public static function version(): string
    {
        return (string) (setting('privacy.consent_version') ?: config('brand.consent_version', '2026-12-14'));
    }

    public function record(?User $user, string $subject, string $value, ?Request $request = null): ConsentRecord
    {
        return DB::transaction(function () use ($user, $subject, $value, $request) {
            $record = ConsentRecord::create([
                'user_id' => $user?->id,
                'subject_key' => $subject,
                'value' => $value,
                'version' => self::version(),
                'ip' => $request?->ip(),
            ]);

            if ($user && $subject === ConsentRecord::MARKETING) {
                $user->forceFill($value === 'granted'
                    ? ['marketing_opt_in_at' => now(), 'marketing_opt_out_at' => null]
                    : ['marketing_opt_out_at' => now()])->save();
            }

            activity()->causedBy($user)->withProperties([
                'subject' => $subject, 'value' => $value, 'version' => $record->version,
            ])->log('Consent recorded');

            return $record;
        });
    }
}
