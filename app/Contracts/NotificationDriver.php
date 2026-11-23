<?php

namespace App\Contracts;

use App\Models\NotificationLog;

interface NotificationDriver
{
    /**
     * Deliver a notification. Implementations must not throw for missing
     * credentials in local mode; they should throw only on real API errors.
     */
    public function send(NotificationLog $log): void;
}
