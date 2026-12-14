<?php

namespace App\Console\Commands;

use App\Mail\OperationsAlert;
use App\Models\Grievance;
use App\Models\PrivacyRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class CheckPrivacyDeadlines extends Command
{
    protected $signature = 'privacy:check-deadlines';

    protected $description = 'Alert staff about overdue privacy requests and grievance SLAs';

    public function handle(): void
    {
        $privacy = PrivacyRequest::whereNull('completed_at')->where('due_at', '<', now());
        $ack = Grievance::whereNull('acknowledged_at')->where('due_acknowledge_at', '<', now());
        $resolve = Grievance::whereNull('resolved_at')->where('due_resolve_at', '<', now());

        $lines = [];
        foreach ($privacy->get() as $request) {
            $lines[] = 'Privacy '.$request->reference.' ('.$request->typeLabel().') due '.$request->due_at->format('d M Y');
        }
        foreach ($ack->get() as $grievance) {
            $lines[] = 'Grievance '.$grievance->reference.' not acknowledged (due '.$grievance->due_acknowledge_at->format('d M Y').')';
        }
        foreach ($resolve->get() as $grievance) {
            $lines[] = 'Grievance '.$grievance->reference.' not resolved (due '.$grievance->due_resolve_at->format('d M Y').')';
        }

        if ($lines !== [] && ($to = brand('email'))) {
            Mail::to($to)->send(new OperationsAlert('Overdue privacy and grievance cases', implode("\n", $lines)));
        }

        $this->info(count($lines).' overdue case(s).');
    }
}
