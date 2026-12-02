<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class CheckTicketSla extends Command
{
    protected $signature = 'tickets:check-sla';

    protected $description = 'Flag open tickets past a response or resolution deadline';

    public function handle(NotificationService $notifications): int
    {
        $overdue = Ticket::whereNull('breached_at')->whereNotIn('status', ['closed', 'resolved'])
            ->where(fn ($query) => $query->where('resolution_due_at', '<=', now())
                ->orWhere(fn ($response) => $response->whereNull('first_response_at')->where('first_response_due_at', '<=', now())));
        foreach ((clone $overdue)->lazyById() as $ticket) {
            if ((clone $overdue)->whereKey($ticket->id)->update(['breached_at' => now()])) {
                $staff = User::role(['support_agent', 'admin', 'super_admin'])->where('is_active', true)
                    ->when($ticket->assigned_to, fn ($q) => $q->whereKey($ticket->assigned_to))->get();
                foreach ($staff as $recipient) {
                    $notifications->send('ticket_overdue', $recipient, ['code' => $ticket->code]);
                }
            }
        }

        return self::SUCCESS;
    }
}
