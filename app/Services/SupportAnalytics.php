<?php

namespace App\Services;

use App\Models\CustomerSegment;
use App\Models\User;
use App\Services\Crm\CustomerProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SupportAnalytics
{
    public function report(Carbon $from, Carbon $until, ?int $city): array
    {
        $customers = User::customers()->when($city, fn ($q) => $q->where('city_id', $city));
        $scope = fn ($table) => DB::table($table)->whereBetween('created_at', [$from, $until])
            ->when($city, fn ($q) => $q->whereIn('user_id', (clone $customers)->select('id')));
        $tickets = $scope('tickets')->get();
        $chats = $scope('ai_conversations')->get();
        $messages = DB::table('ai_messages')->whereBetween('ai_messages.created_at', [$from, $until])
            ->join('ai_conversations', 'ai_conversations.id', '=', 'ai_messages.conversation_id')
            ->when($city, fn ($q) => $q->whereIn('ai_conversations.user_id', (clone $customers)->select('id')))
            ->get(['ai_messages.id', 'ai_messages.conversation_id', 'ai_messages.role', 'ai_messages.created_at', 'ai_messages.tool_calls', 'ai_messages.stop_reason', 'ai_messages.feedback', 'ai_messages.cache_read_tokens', 'ai_messages.input_tokens', 'ai_messages.cost_paise']);
        $turns = $messages->where('role', 'assistant');
        $counts = fn ($rows, $field) => $rows->groupBy(fn ($r) => $r->{$field} ?? 'Unspecified')->map->count()->sortDesc()->all();
        $minutes = fn ($field) => round($tickets->whereNotNull($field)->avg(fn ($r) => Carbon::parse($r->created_at)->diffInSeconds(Carbon::parse($r->{$field})) / 60) ?? 0, 1);
        $closed = $chats->where('status', 'closed');
        $percent = fn ($n, $total) => $total ? round($n * 100 / $total, 2) : 0;
        $tools = $turns->flatMap(fn ($r) => json_decode($r->tool_calls ?? '[]', true) ?: [])->countBy()->sortDesc()->all();
        $orders = $scope('orders')->whereNotNull('user_id')->where('payment_status', 'paid')->pluck('user_id');
        $leads = DB::table('leads')->whereBetween('created_at', [$from, $until])->when($city, fn ($q) => $q->where('city_id', $city))->get();
        $visits = DB::table('crm_visits')->whereBetween('created_at', [$from, $until])->when($city, fn ($q) => $q->where('city_id', $city))->get();
        $agents = User::withTrashed()->whereIn('id', $tickets->pluck('assigned_to')->filter()->unique())->pluck('name', 'id');
        $cohort = (clone $customers)->whereBetween('created_at', [$from, $until]);
        $segmentSizes = CustomerSegment::orderBy('name')->get()->mapWithKeys(fn ($s) => [$s->name => $s->members()->whereIn('id', (clone $cohort)->select('id'))->count()])->all();

        return [
            'Support' => [
                'Open tickets' => $tickets->whereNotIn('status', ['resolved', 'closed'])->count(),
                'First response (mean minutes)' => $minutes('first_response_at'),
                'Resolution (mean minutes)' => $minutes('resolved_at'),
                'SLA breaches' => $tickets->whereNotNull('breached_at')->count(),
                'Mean CSAT' => round($tickets->avg('csat') ?? 0, 2),
                'Tickets by channel' => $counts($tickets, 'channel'),
                'Tickets by category' => $counts($tickets, 'category'),
                'Resolved by assigned agent' => $tickets->whereNotNull('resolved_at')->whereNotNull('assigned_to')->countBy(fn ($t) => ($agents[$t->assigned_to] ?? 'Retired').' (#'.$t->assigned_to.')')->sortDesc()->all(),
            ],
            'AI' => [
                'Conversations' => $chats->count(), 'Messages' => $messages->count(),
                'Closed without handoff (%)' => $percent($closed->whereNull('ticket_id')->count(), $closed->count()),
                'Handoff reasons' => $counts(DB::table('tickets')->whereIn('id', $chats->pluck('ticket_id')->filter())->get(), 'category'),
                'Top intents (first tool per conversation)' => $turns->whereNotNull('tool_calls')->sortBy('id')->groupBy('conversation_id')->map(fn ($g) => $g->flatMap(fn ($m) => json_decode($m->tool_calls, true) ?: [])->first())->filter()->countBy()->sortDesc()->all(),
                'Tool calls' => $tools,
                'Daily cost (paise)' => $turns->groupBy(fn ($m) => substr($m->created_at, 0, 10))->map->sum('cost_paise')->all(),
                'Mean cost per conversation (paise)' => round($chats->avg('total_cost_paise') ?? 0, 2),
                'Cached input tokens (%)' => $percent($turns->sum('cache_read_tokens'), $turns->sum('input_tokens') + $turns->sum('cache_read_tokens')),
                'Failed answers' => $turns->whereIn('stop_reason', ['provider_error', 'refusal', 'max_tokens'])->count(),
                'Thumbs down' => $turns->where('feedback', 'down')->count(),
            ],
            'CRM' => [
                'New customers' => (clone $cohort)->count(),
                'Repeat buyers (%)' => $percent($orders->countBy()->filter(fn ($n) => $n > 1)->count(), $orders->unique()->count()),
                'New customer cohort lifetime value (paise)' => (clone $cohort)->lazyById()->sum(fn ($user) => app(CustomerProfile::class)->lifetimeValue($user)),
                'Funnel (visiting sessions)' => ['Visited' => $visits->count(), 'Opened chat' => $visits->whereNotNull('chatted_at')->count(), 'Then booked or ordered' => $visits->whereNotNull('converted_at')->count()],
                'Lead conversion (%)' => $percent($leads->where('stage', 'won')->count(), $leads->count()),
                'Segment sizes in new customer cohort' => $segmentSizes,
            ],
        ];
    }
}
