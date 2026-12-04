<?php

use App\Enums\BuybackStatus;
use App\Enums\OrderStatus;
use App\Enums\RepairStatus;
use App\Enums\ScrapStatus;
use App\Enums\TicketStatus;

/*
|--------------------------------------------------------------------------
| Status state machines
|--------------------------------------------------------------------------
|
| Every allowed transition and every rejected transition is asserted here so
| a future edit to an enum cannot silently open (or close) a workflow step.
|
*/

dataset('state machines', [
    'ticket' => [TicketStatus::class, [
        'open' => ['pending_customer', 'pending_internal', 'resolved', 'closed'],
        'pending_customer' => ['open', 'pending_internal', 'resolved', 'closed'],
        'pending_internal' => ['open', 'pending_customer', 'resolved', 'closed'],
        'resolved' => ['open', 'closed'],
        'closed' => [],
    ]],
    'repair' => [RepairStatus::class, [
        'booked' => ['technician_assigned', 'diagnosed', 'cancelled'],
        'technician_assigned' => ['picked_up', 'diagnosed', 'on_hold', 'cancelled'],
        'picked_up' => ['diagnosed', 'on_hold', 'cancelled'],
        'diagnosed' => ['quote_sent', 'in_progress', 'ready', 'cancelled'],
        'quote_sent' => ['approved', 'rejected', 'cancelled'],
        'approved' => ['in_progress', 'on_hold'],
        'rejected' => ['ready', 'completed', 'cancelled'],
        'in_progress' => ['quality_check', 'on_hold', 'ready'],
        'on_hold' => ['in_progress', 'diagnosed', 'cancelled'],
        'quality_check' => ['ready'],
        'ready' => ['delivered', 'completed'],
        'delivered' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ]],
    'order' => [OrderStatus::class, [
        'placed' => ['confirmed', 'cancelled'],
        'confirmed' => ['packed', 'cancelled'],
        'packed' => ['shipped', 'cancelled'],
        'shipped' => ['delivered'],
        'delivered' => ['return_requested'],
        'return_requested' => ['return_approved', 'delivered'],
        'return_approved' => ['return_received'],
        'return_received' => ['returned'],
        'returned' => ['refunded'],
        'refunded' => [],
        'cancelled' => [],
    ]],
    'scrap' => [ScrapStatus::class, [
        'requested' => ['scheduled', 'agent_assigned', 'cancelled'],
        'scheduled' => ['agent_assigned', 'cancelled'],
        'agent_assigned' => ['collected', 'cancelled'],
        'collected' => ['paid'],
        'paid' => ['delivered'],
        'delivered' => ['processed'],
        'processed' => ['certificate_issued'],
        'certificate_issued' => [],
        'cancelled' => [],
    ]],
    'buyback' => [BuybackStatus::class, [
        'requested' => ['agent_assigned', 'cancelled'],
        'agent_assigned' => ['inspected', 'cancelled'],
        'inspected' => ['offer_final', 'cancelled'],
        'offer_final' => ['accepted', 'rejected'],
        'accepted' => ['paid'],
        'paid' => ['received'],
        'rejected' => [],
        'received' => [],
        'cancelled' => [],
    ]],
]);

it('permits exactly the documented transitions and rejects every other pair', function (string $enum, array $allowed) {
    foreach ($enum::cases() as $from) {
        foreach ($enum::cases() as $to) {
            $expected = in_array($to->value, $allowed[$from->value], true);

            expect($from->canTransitionTo($to))->toBe(
                $expected,
                "{$enum} transition {$from->value} -> {$to->value} should be ".($expected ? 'allowed' : 'rejected')
            );
        }
    }
})->with('state machines');

it('treats only terminal repair states as final', function () {
    $final = array_values(array_filter(RepairStatus::cases(), fn (RepairStatus $s) => $s->isFinal()));

    expect(array_map(fn (RepairStatus $s) => $s->value, $final))->toBe(['completed', 'cancelled']);

    foreach (RepairStatus::cases() as $status) {
        expect($status->isActive())->toBe(! $status->isFinal());
    }
});

it('exposes a label and option entry for every status value', function (string $enum) {
    $options = $enum::options();

    foreach ($enum::cases() as $case) {
        expect($options)->toHaveKey($case->value)
            ->and($options[$case->value])->not->toBe('');
    }
})->with([
    RepairStatus::class,
    OrderStatus::class,
    ScrapStatus::class,
    BuybackStatus::class,
]);
