<?php

namespace App\Console\Commands;

use App\Models\AiConversation;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneChats extends Command
{
    protected $signature = 'ai:prune';

    protected $description = 'Remove inactive support conversations beyond the configured chat retention period';

    public function handle(): void
    {
        $cutoff = now()->subDays(max(180, (int) Setting::get('ai.chat_retention_days', 180)));
        $eligible = fn () => AiConversation::where('updated_at', '<', $cutoff)->whereDoesntHave('messages', fn ($q) => $q->where('created_at', '>=', $cutoff))
            ->where(fn ($q) => $q->whereNull('ticket_id')->orWhereNotIn('ticket_id', DB::table('tickets')->whereNotIn('status', ['closed', 'resolved'])->select('id')));
        $count = 0;
        $eligible()->select('id')->chunkById(200, function ($rows) use ($eligible, &$count) {
            $count += $eligible()->whereKey($rows->pluck('id'))->delete();
        });
        $this->info("Removed {$count} conversations.");
    }
}
