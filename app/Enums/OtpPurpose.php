<?php

namespace App\Enums;

enum OtpPurpose: string
{
    case Login = 'login';
    case Booking = 'booking';
    case Delivery = 'delivery';
    case Pickup = 'pickup';
}
