<?php

namespace App\Enums;

enum BusinessQuoteStatus: string
{
    case New = 'new';
    case Quoted = 'quoted';
    case Accepted = 'accepted';
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
