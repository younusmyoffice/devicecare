<?php

namespace App\Services;

use App\Mail\OperationsAlert;
use App\Models\Grievance;
use App\Models\PrivacyRequest;
use App\Models\RepairJob;
use App\Models\Ticket;
use Illuminate\Support\Facades\Mail;

class ShopAlerts
{
    public function send(string $subject, string $body): void
    {
        if ($address = brand('email')) {
            Mail::to($address)->queue((new OperationsAlert($subject, $body))->afterCommit());
        }
    }

    public function summary(): void
    {
        $day = today()->toDateString();
        $lines = ['Pickups and drops for '.$day, route('staff.runs')];
        foreach (app(RepairDispatch::class)->sheet($day) as $job) {
            $lines[] = RepairDispatch::slot($job).' '.($job->isUncollected() ? 'Drop' : 'Pickup').' '.$job->code;
        }
        foreach (['quote_sent' => 'Awaiting approval', 'ready' => 'Ready and uncollected'] as $status => $label) {
            $codes = RepairJob::where('status', $status)->whereNull('abandoned_at')->pluck('code');
            $lines[] = $label.' ('.$codes->count().') '.$codes->join(', ');
        }
        $lines[] = 'Overdue SLAs';
        $lines[] = 'Tickets '.Ticket::whereNotIn('status', ['closed', 'resolved'])->where(fn ($q) => $q->whereNotNull('breached_at')->orWhere('resolution_due_at', '<', now())->orWhere(fn ($q) => $q->whereNull('first_response_at')->where('first_response_due_at', '<', now())))->pluck('code')->join(', ');
        $lines[] = 'Privacy '.PrivacyRequest::whereNull('completed_at')->where('due_at', '<', now())->pluck('reference')->join(', ');
        $lines[] = 'Grievances '.Grievance::whereNull('resolved_at')->where(fn ($q) => $q->where('due_resolve_at', '<', now())->orWhere(fn ($q) => $q->whereNull('acknowledged_at')->where('due_acknowledge_at', '<', now())))->pluck('reference')->join(', ');
        $this->send('Daily repair summary — '.$day, implode("\n", $lines));
    }
}
