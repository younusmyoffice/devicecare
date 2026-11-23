<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class CodeGenerator
{
    /**
     * Generate the next unique human code, e.g. RPR-26001.
     * Sequence is per prefix + 2-digit year and stored in settings.
     */
    public static function next(string $prefix): string
    {
        $year = now()->format('y');

        return DB::transaction(function () use ($prefix, $year) {
            $key = "sequence.{$prefix}.{$year}";

            $existing = DB::table('settings')->where('key', $key)->lockForUpdate()->first();

            if ($existing) {
                $sequence = (int) json_decode($existing->value, true);
                $sequence++;
                DB::table('settings')->where('key', $key)->update(['value' => (string) $sequence, 'updated_at' => now()]);
            } else {
                $sequence = 1;
                DB::table('settings')->insert([
                    'key' => $key,
                    'value' => '1',
                    'group' => 'sequences',
                    'type' => 'integer',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return sprintf('%s-%s%04d', $prefix, $year, $sequence);
        });
    }
}
