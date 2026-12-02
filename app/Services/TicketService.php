<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\AiConversation;
use App\Models\AmcContract;
use App\Models\BuybackRequest;
use App\Models\Order;
use App\Models\RepairJob;
use App\Models\ScrapPickup;
use App\Models\Setting;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Support\CodeGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function open(string $channel, string $subject, ?User $customer = null, array $contact = [], TicketPriority $priority = TicketPriority::Normal): Ticket
    {
        return DB::transaction(function () use ($channel, $subject, $customer, $contact, $priority) {
            $policy = SlaPolicy::where('priority', $priority->value)->first();
            $now = CarbonImmutable::now();

            $ticket = Ticket::create([
                'code' => CodeGenerator::next('TKT'), 'user_id' => $customer?->id,
                'channel' => $channel, 'subject' => $subject, 'priority' => $priority->value,
                'status' => TicketStatus::Open->value,
                'contact_phone' => $contact['phone'] ?? $customer?->phone,
                'contact_email' => $contact['email'] ?? $customer?->email,
                'first_response_due_at' => $this->deadline($now, $policy?->response_minutes ?? 240),
                'resolution_due_at' => $this->deadline($now, $policy?->resolution_minutes ?? 960),
            ]);
            foreach (User::role(['support_agent', 'admin', 'super_admin'])->where('is_active', true)->get() as $staff) {
                app(NotificationService::class)->send('ticket_new', $staff, ['code' => $ticket->code]);
            }

            return $ticket;
        });
    }

    public function deadline(CarbonImmutable $start, int $minutes): CarbonImmutable
    {
        $opens = (int) Setting::get('support.open_hour', 9);
        $closes = (int) Setting::get('support.close_hour', 18);
        if ($opens < 0 || $opens > 23 || $closes <= $opens || $closes > 23 || $minutes < 0) {
            throw ValidationException::withMessages(['hours' => 'Invalid support business hours or duration.']);
        }
        $time = $start;
        while ($minutes > 0) {
            if ($time->isWeekend() || $time->hour >= $closes) {
                $time = $time->addDay()->setTime($opens, 0);

                continue;
            }
            if ($time->hour < $opens) {
                $time = $time->setTime($opens, 0);
            }
            $available = (int) $time->diffInMinutes($time->setTime($closes, 0));
            if ($minutes <= $available) {
                return $time->addMinutes($minutes);
            }
            $minutes -= $available;
            $time = $time->addDay()->setTime($opens, 0);
        }

        return $time;
    }

    public function reply(Ticket $ticket, User $author, string $body, bool $internal = false): TicketMessage
    {
        return DB::transaction(function () use ($ticket, $author, $body, $internal) {
            $ticket = Ticket::lockForUpdate()->findOrFail($ticket->id);
            $staff = $author->hasAnyRole(['admin', 'super_admin', 'support_agent']);
            abort_unless($staff || (! $internal && $ticket->user_id === $author->id), 403);
            abort_if($ticket->status === TicketStatus::Closed->value, 409);
            $message = $ticket->messages()->create(['author_id' => $author->id, 'is_internal' => $internal, 'body' => $body]);
            if ($staff && ! $internal && $ticket->first_response_at === null) {
                $ticket->update(['first_response_at' => now()]);
            }

            if ($staff && ! $internal) {
                $this->notifyCustomer($ticket, 'ticket_reply');
            }

            return $message;
        });
    }

    public function transition(Ticket $ticket, TicketStatus $next): void
    {
        DB::transaction(function () use ($ticket, $next) {
            $current = Ticket::lockForUpdate()->findOrFail($ticket->id);
            if (! TicketStatus::from($current->status)->canTransitionTo($next)) {
                throw ValidationException::withMessages(['status' => 'This status transition is unavailable.']);
            }
            $current->update(['status' => $next->value, 'resolved_at' => match ($next) {
                TicketStatus::Resolved => now(), TicketStatus::Closed => $current->resolved_at, default => null,
            }]);
            if ($next === TicketStatus::Resolved) {
                $this->notifyCustomer($current, 'ticket_resolved');
            }
        });
    }

    private function notifyCustomer(Ticket $ticket, string $key): void
    {
        app(NotificationService::class)->send($key, User::find($ticket->user_id), ['code' => $ticket->code], $ticket->contact_phone, $ticket->contact_email);
    }

    public function assign(Ticket $ticket, User $agent): void
    {
        abort_unless($agent->is_active && $agent->hasAnyRole(['admin', 'super_admin', 'support_agent']), 422);
        $ticket->update(['assigned_to' => $agent->id]);
        app(NotificationService::class)->send('ticket_assigned', $agent, ['code' => $ticket->code]);
    }

    public const RELATED = [
        'repair' => RepairJob::class,
        'order' => Order::class,
        'pickup' => ScrapPickup::class,
        'buyback' => BuybackRequest::class,
        'amc' => AmcContract::class,
    ];

    public function link(Ticket $ticket, string $type, int $id): void
    {
        $class = self::RELATED[$type] ?? null;
        abort_unless($class && $ticket->user_id, 422);
        $record = $class::where('user_id', $ticket->user_id)->findOrFail($id);
        $ticket->forceFill(['related_type' => $record->getMorphClass(), 'related_id' => $record->id])->save();
    }

    public function merge(Ticket $source, string $destinationCode): void
    {
        DB::transaction(function () use ($source, $destinationCode) {
            $rows = Ticket::whereIn('code', [$source->code, $destinationCode])->orderBy('id')->lockForUpdate()->get()->keyBy('code');
            $source = $rows->get($source->code);
            $target = $rows->get($destinationCode);
            if (! $source || ! $target || $target->id === $source->id || ! $source->user_id || $target->user_id !== $source->user_id
                || $source->merged_into_id || $target->merged_into_id || $target->status === 'closed') {
                throw ValidationException::withMessages(['destination' => 'Choose an open ticket for the same customer.']);
            }
            $source->messages()->update(['ticket_id' => $target->id]);
            AiConversation::where('ticket_id', $source->id)->update(['ticket_id' => $target->id]);
            $source->forceFill(['merged_into_id' => $target->id, 'status' => 'closed'])->save();
        });
    }
}
