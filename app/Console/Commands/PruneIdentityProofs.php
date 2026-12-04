<?php

namespace App\Console\Commands;

use App\Models\BuybackRequest;
use App\Services\BuybackIdentity;
use Illuminate\Console\Command;

class PruneIdentityProofs extends Command
{
    protected $signature = 'buyback:prune-proofs';

    protected $description = 'Erase identity files after the configured retention period';

    public function handle(BuybackIdentity $identity): void
    {
        foreach (BuybackRequest::whereNotNull('id_proof_path')->whereIn('status', ['received', 'cancelled', 'rejected', 'paid'])
            ->where('updated_at', '<', now()->subDays(max(1, (int) config('brand.proof_retention_days'))))->lazyById() as $record) {
            $identity->erase($record);
        }
    }
}
