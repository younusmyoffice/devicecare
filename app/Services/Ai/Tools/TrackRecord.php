<?php

namespace App\Services\Ai\Tools;

use App\Models\AiConversation;
use App\Models\BuybackRequest;
use App\Models\Order;
use App\Models\RepairJob;
use App\Models\ScrapPickup;
use App\Services\Ai\AssistantTool;
use App\Services\Ai\ConversationAccess;
use Illuminate\Support\Facades\Gate;

abstract class TrackRecord implements AssistantTool
{
    /** @var class-string<RepairJob|Order|ScrapPickup|BuybackRequest> */
    protected const MODEL = RepairJob::class;

    public function description(): string
    {
        return 'Look up the current customer’s record by its booking code.';
    }

    public function rules(): array
    {
        return ['code' => 'required|string|alpha_dash:ascii|max:30'];
    }

    public function execute(AiConversation $conversation, array $input): array
    {
        $missing = ['message' => 'Could not find that record.'];
        if (! ConversationAccess::owns($conversation)) {
            return $missing;
        }

        $query = static::MODEL::query()->where('code', strtoupper($input['code']));
        if (auth()->check()) {
            $record = $query->where('user_id', auth()->id())->first();
            if (! $record || ! Gate::allows('own', $record)) {
                return $missing;
            }
        } else {
            if (! $conversation->verified_until?->isFuture() || ! $conversation->verified_phone_hash) {
                return $missing;
            }
            $record = $query->first();
            if (! $record) {
                return $missing;
            }
            $phone = match (true) {
                $record instanceof BuybackRequest => $record->seller_phone,
                $record instanceof RepairJob => $record->address_snapshot['phone'] ?? $record->user()->value('phone'),
                default => $record->customer_phone,
            };
            if (! $phone || ! hash_equals($conversation->verified_phone_hash, ConversationAccess::phoneHash($phone))) {
                return $missing;
            }
        }

        $timeline = [['event' => 'created', 'date' => $record->created_at?->toDateString()]];
        if ($record instanceof RepairJob) {
            foreach ($record->statusLogs()->latest('id')->limit(8)->get()->reverse() as $event) {
                $timeline[] = ['event' => $event->status->value, 'date' => $event->created_at?->toDateString()];
            }
        } else {
            $timeline[] = ['event' => $record->status->value, 'date' => $record->updated_at?->toDateString()];
        }

        return [
            'timeline' => $timeline,
            'next_step' => match ($record->status->value) {
                'quote_sent' => 'Review the repair quote in your account.',
                'offer_final' => 'Review the final buyback offer in your account.',
                default => 'See the tracking page for updates.',
            },
            'status' => $record->status->value,
            'updated_at' => $record->updated_at?->toDateString(),
            'appointment_date' => $record instanceof Order ? null : $record->slot_date?->toDateString(),
            'link' => route('track.show', $record->code),
        ];
    }
}
