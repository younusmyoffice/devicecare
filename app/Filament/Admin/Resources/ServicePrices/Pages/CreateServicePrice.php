<?php

namespace App\Filament\Admin\Resources\ServicePrices\Pages;

use App\Filament\Admin\Resources\ServicePrices\ServicePriceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateServicePrice extends CreateRecord
{
    protected static string $resource = ServicePriceResource::class;
}
