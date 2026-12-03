<?php

namespace App\Services\Crm;

use App\Models\AiConversation;
use App\Models\AmcContract;
use App\Models\BuybackRequest;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RepairJob;
use App\Models\Review;
use App\Models\ScrapPickup;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

class CustomerTimeline
{
    public const SOURCES = [RepairJob::class => 'Repair booked', Order::class => 'Order placed', BuybackRequest::class => 'Buyback requested', ScrapPickup::class => 'Pickup booked', AmcContract::class => 'AMC created', Payment::class => 'Payment recorded', Ticket::class => 'Ticket opened', AiConversation::class => 'Chat opened', NotificationLog::class => 'Notification', Review::class => 'Review submitted'];

    public function listen(): void
    {
        foreach (array_keys(self::SOURCES) as $class) {
            $class::created(fn (Model $record) => $this->created($record));
            $class::updated(function (Model $record) {
                foreach (['status', 'payment_status'] as $field) {
                    if ($record->wasChanged($field)) {
                        $this->write($record, self::SOURCES[$record::class].' · '.str_replace('_', ' ', $field), (string) $record->getRawOriginal($field).' → '.(string) $record->getAttributes()[$field]);
                    }
                }
            });
        }
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User && ! $event->user->isStaff()) {
                $this->write($event->user, 'Login');
            }
        });
    }

    public function created(Model $record): void
    {
        $this->write($record, self::SOURCES[$record::class], null, true);
    }

    private function write(Model $record, string $event, ?string $detail = null, bool $created = false): void
    {
        $owner = match (true) {
            $record instanceof Payment => $record->payable()->first()?->getAttribute('user_id'),
            $record instanceof User => $record->getKey(),
            default => $record->getAttribute('user_id'),
        };
        if (! $owner) {
            return;
        }
        $entry = ['user_id' => $owner, 'source_type' => $record->getMorphClass(), 'source_id' => $record->getKey(),
            'event' => $event, 'detail' => $detail, 'occurred_at' => $created ? ($record->getAttribute('created_at') ?? now()) : now()];
        if ($created) {
            DB::table('customer_activities')->insertOrIgnore($entry + ['creation_key' => $record->getMorphClass().':'.$record->getKey()]);
        } else {
            DB::table('customer_activities')->insert($entry);
        }
    }
}
