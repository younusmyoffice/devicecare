<?php

namespace App\Services;

use App\Models\AiConversation;
use App\Models\BuybackRequest;
use App\Models\Lead;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SupportPrivacy
{
    public const NOTICE = '<h3>Support chat and tickets</h3><p>We store chat messages, support tickets and service activity to answer requests and help our staff follow up. Authorized support staff can read transcripts. We mask email addresses and phone numbers in analytics. By default we retain inactive chats for 180 days. Your account data download includes your chats, public ticket replies and service activity. You can request deletion from My profile.</p>';

    public static function mask(string $text): string
    {
        $text = preg_replace('/[\pL\pN.!#$%&\x27*+\/=?^_`{|}~-]+@[\pL\pN.-]+\.[\pL]{2,}/iu', '[email]', $text);

        return preg_replace_callback('/(?<![\pL\d])\+?\d(?:[ ()\-.]*\d){9,14}(?!\d)/u', fn ($match) => '••••'.substr(preg_replace('/\D/', '', $match[0]), -4), $text);
    }

    public function export(User $user): array
    {
        return [
            'chats' => AiConversation::where('user_id', $user->id)->with(['messages' => fn ($q) => $q->whereIn('role', ['assistant', 'user'])->where(fn ($q) => $q->whereNull('stop_reason')->orWhere('stop_reason', '!=', 'tool_use'))->orderBy('id')->select(['id', 'conversation_id', 'role', 'content', 'feedback', 'created_at'])])
                ->get(['id', 'uuid', 'channel', 'locale', 'status', 'rating', 'created_at']),
            'tickets' => Ticket::where('user_id', $user->id)->with(['messages' => fn ($q) => $q->where('is_internal', false)->orderBy('id')->select(['id', 'ticket_id', 'body', 'created_at'])])->get(['id', 'code', 'subject', 'channel', 'status', 'csat', 'created_at']),
            'activities' => DB::table('customer_activities')->where('user_id', $user->id)->orderBy('occurred_at')->get(['event', 'detail', 'occurred_at']),
        ];
    }

    public function anonymise(User $user): void
    {
        DB::transaction(function () use ($user) {
            foreach (BuybackRequest::where('user_id', $user->id)->whereNotNull('id_proof_path')->lazyById() as $record) {
                app(BuybackIdentity::class)->erase($record);
            }
            $chats = AiConversation::where('user_id', $user->id);
            $ids = (clone $chats)->select('id');
            DB::table('ai_messages')->whereIn('conversation_id', $ids)->update(['content' => json_encode('[removed]'), 'analytics_text' => null]);
            Lead::where('source_type', AiConversation::class)->whereIn('source_id', $ids)->delete();
            $chats->update(['user_id' => null, 'session_id' => null, 'reply_email' => null, 'waiting_at' => null, 'verified_phone_hash' => null, 'verified_until' => null, 'ticket_id' => null, 'status' => 'closed']);
            $tickets = Ticket::where('user_id', $user->id);
            DB::table('support_attachments')->whereIn('ticket_message_id', DB::table('ticket_messages')->select('id')->whereIn('ticket_id', (clone $tickets)->select('id')))->delete();
            DB::table('inbound_support_receipts')->whereIn('ticket_id', (clone $tickets)->select('id'))->delete();
            DB::table('ticket_messages')->whereIn('ticket_id', (clone $tickets)->select('id'))->update(['body' => '[removed]', 'attachments' => null, 'author_id' => null]);
            $tickets->update(['user_id' => null, 'contact_phone' => null, 'contact_email' => null, 'subject' => '[removed]', 'related_id' => null, 'related_type' => null]);
            DB::table('customer_activities')->where('user_id', $user->id)->delete();
            DB::table('crm_follow_ups')->where('user_id', $user->id)->delete();
            Lead::where('user_id', $user->id)->delete();
        });
    }
}
