<?php

namespace App\Enums;

enum CertificateType: string
{
    case Recycling = 'recycling';
    case DataDestruction = 'data_destruction';

    public function label(): string
    {
        return match ($this) {
            self::Recycling => 'Recycling Certificate',
            self::DataDestruction => 'Data Destruction Certificate',
        };
    }
}
