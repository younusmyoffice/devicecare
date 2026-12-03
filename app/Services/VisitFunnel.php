<?php

namespace App\Services;

use App\Models\AiConversation;
use App\Models\Order;
use App\Models\RepairJob;
use Illuminate\Support\Facades\DB;

class VisitFunnel
{
    public function listen(): void
    {
        AiConversation::created(fn (AiConversation $record) => $this->mark('chatted_at', $record->user_id));
        foreach ([Order::class, RepairJob::class] as $class) {
            $class::created(fn ($record) => $this->mark('converted_at', $record->user_id));
        }
    }

    private function mark(string $step, ?int $customer): void
    {
        if (! request()->hasSession() || ! ($visit = request()->session()->get('crm_visit'))) {
            return;
        }
        $row = DB::table('crm_visits')->where('visit', $visit)->whereNull($step);
        if ($step === 'converted_at') {
            $row->whereNotNull('chatted_at');
        }
        $data = [$step => now()];
        if ($customer && $customer === auth()->id() && auth()->user()?->city_id) {
            $data['city_id'] = auth()->user()->city_id;
        }
        $row->update($data);
    }
}
