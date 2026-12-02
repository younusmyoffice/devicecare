<?php

namespace App\Services\Ai\Tools;

use App\Models\AiConversation;
use App\Services\TicketService;

class CreateTicket extends CreateRequest
{
    public function name(): string
    {
        return 'create_ticket';
    }

    public function description(): string
    {
        return 'Open a support ticket with this transcript and hand the conversation to staff.';
    }

    public function rules(): array
    {
        return ['subject' => 'required|string|max:160'];
    }

    protected function createRecord(AiConversation $conversation, array $input): string
    {
        $ticket = app(TicketService::class)->open('chat', $input['subject'], auth()->user());
        $conversation->forceFill(['ticket_id' => $ticket->id, 'status' => 'handed_off'])->save();

        return $ticket->code;
    }
}
