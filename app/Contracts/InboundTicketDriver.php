<?php

namespace App\Contracts;

use App\Models\Ticket;

interface InboundTicketDriver
{
    public function receive(string $sender, string $subject, string $body): Ticket;
}
