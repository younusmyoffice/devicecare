<?php

namespace App\Providers\Filament;

use App\Http\Middleware\RequireStaffFactor;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\StagingAccess;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class TechnicianPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('technician')
            ->path('technician')
            ->login()
            ->brandName(config('brand.name').' Technician')
            ->favicon(asset('favicon.svg'))
            ->colors(['primary' => '#0F766E'])
            ->renderHook(PanelsRenderHook::HEAD_START, fn () => view('components.panel-pwa-head', ['panel' => 'technician']))
            ->discoverResources(in: app_path('Filament/Technician/Resources'), for: 'App\\Filament\\Technician\\Resources')
            ->discoverPages(in: app_path('Filament/Technician/Pages'), for: 'App\\Filament\\Technician\\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Technician/Widgets'), for: 'App\\Filament\\Technician\\Widgets')
            ->widgets([AccountWidget::class])
            ->middleware([
                StagingAccess::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SecurityHeaders::class,
                RequireStaffFactor::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
