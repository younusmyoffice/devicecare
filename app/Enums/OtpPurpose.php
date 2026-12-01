<?php

namespace App\Enums;

enum OtpPurpose: string
{
    case Support = 'support';
    case Login = 'login';
    case Booking = 'booking';
    case Delivery = 'delivery';
    case Pickup = 'pickup';
}
