<?php

namespace App\Console\Commands;

use App\Models\AiConversation;
use App\Models\Setting;
use App\Models\Ticket;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneTickets extends Command
{
    protected $signature = 'tickets:prune';

    protected $description = 'Remove completed tickets past the configured support retention period';

    public function handle(): void
    {
        $cutoff = now()->subDays(max(365, (int) Setting::get('ai.ticket_retention_days', 365)));
        $eligible = fn () => Ticket::whereIn('status', ['closed', 'resolved'])->where('updated_at', '<', $cutoff)->whereDoesntHave('messages', fn ($q) => $q->where('created_at', '>=', $cutoff));
        $count = 0;
        $eligible()->select('id')->chunkById(200, function ($rows) use ($eligible, &$count) {
            $count += DB::transaction(function () use ($rows, $eligible) {
                $ids = $eligible()->whereKey($rows->pluck('id'))->lockForUpdate()->pluck('id');
                AiConversation::whereIn('ticket_id', $ids)->update(['ticket_id' => null, 'status' => 'closed']);

                return Ticket::whereKey($ids)->delete();
            });
        });
        $this->info("Removed {$count} tickets.");
    }
}
