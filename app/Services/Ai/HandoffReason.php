<?php

namespace App\Services\Ai;

use App\Enums\TicketPriority;

enum HandoffReason: string
{
    case Refund = 'refund';
    case Dispute = 'dispute';
    case Complaint = 'complaint';
    case Requested = 'human_requested';
    case Unanswered = 'unanswered';

    public static function detect(string $message): ?self
    {
        return match (true) {
            (bool) preg_match('/\brefund\b|रिफंड|पैसे वापस/iu', $message) => self::Refund,
            (bool) preg_match('/\blegal\b|lawsuit|warranty dispute|कानूनी|वारंटी विवाद/iu', $message) => self::Dispute,
            (bool) preg_match('/complain|frustrated|furious|angry|unacceptable|शिकायत|नाराज़|गुस्सा/iu', $message) => self::Complaint,
            (bool) preg_match('/talk to (a |an )?(person|human|agent)|speak (to|with) (a |an )?(human|agent|person)|human agent|कर्मचारी से बात|agent se baat/iu', $message) => self::Requested,
            default => null,
        };
    }

    public function priority(): TicketPriority
    {
        return in_array($this, [self::Refund, self::Dispute, self::Complaint], true) ? TicketPriority::High : TicketPriority::Normal;
    }
}
