<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\AgentPanelProvider;
use App\Providers\Filament\TechnicianPanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    AgentPanelProvider::class,
    TechnicianPanelProvider::class,
];
