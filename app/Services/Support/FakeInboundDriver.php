<?php

namespace App\Services\Support;

use App\Contracts\InboundTicketDriver;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Support\Facades\DB;

class FakeInboundDriver implements InboundTicketDriver
{
    public function __construct(private readonly string $channel)
    {
        if (! in_array($channel, ['email', 'whatsapp'], true)) {
            throw new \InvalidArgumentException('Unknown support channel.');
        }
    }

    public function receive(string $sender, string $subject, string $body): Ticket
    {
        validator(compact('sender', 'subject', 'body'), [
            'sender' => $this->channel === 'email' ? 'required|email|max:255' : ['required', 'regex:/^\+?[0-9]{10,15}$/'],
            'subject' => 'required|string|max:255', 'body' => 'required|string|max:5000',
        ])->validate();

        return DB::transaction(function () use ($sender, $subject, $body) {
            $key = $this->channel === 'email' ? 'email' : 'phone';
            $ticket = app(TicketService::class)->open($this->channel, $subject, null, [$key => $sender]);
            $ticket->messages()->create(['body' => $body]);

            return $ticket;
        });
    }
}
