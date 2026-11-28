<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuditServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\AgentPanelProvider;
use App\Providers\Filament\TechnicianPanelProvider;

return [
    AppServiceProvider::class,
    AuditServiceProvider::class,
    AdminPanelProvider::class,
    AgentPanelProvider::class,
    TechnicianPanelProvider::class,
];
