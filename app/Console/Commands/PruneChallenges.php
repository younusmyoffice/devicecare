<?php

namespace App\Console\Commands;

use App\Models\OtpCode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneChallenges extends Command
{
    protected $signature = 'privacy:prune-challenges';

    protected $description = 'Remove expired verification codes and idle database sessions';

    public function handle(): void
    {
        OtpCode::where('expires_at', '<=', now())->delete();
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->where('last_activity', '<=', now()->subMinutes((int) config('session.lifetime', 120))->timestamp)->delete();
        }
    }
}
