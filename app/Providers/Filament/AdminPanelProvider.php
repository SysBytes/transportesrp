<?php

namespace App\Providers\Filament;

use App\Filament\Resources\UserResource;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('/')
            ->domain(config('app.admin_domain'))
            ->login()
            ->profile(isSimple: false)
            ->darkMode(false)
            ->topNavigation()
            ->globalSearch(false)
            ->maxContentWidth(MaxWidth::Full)
            ->brandName('Transportes Ruiz Pino')
            ->brandLogo(fn (): View => view('filament.components.brand-logo'))
            ->brandLogoHeight('auto')
            ->favicon(asset('favicon.png'))
            ->colors([
                'primary' => Color::hex('#43248a'),
                'warning' => Color::hex('#e86a17'),
                'gray' => Color::Slate,
                'info' => Color::Blue,
                'success' => Color::Emerald,
                'danger' => Color::Rose,
            ])
            ->navigationGroups([
                NavigationGroup::make()->label('Finanzas'),
                NavigationGroup::make()->label('Operaciones'),
                NavigationGroup::make()->label('Administración'),
            ])
            ->userMenuItems([
                'profile' => MenuItem::make()
                    ->label('Mi Perfil')
                    ->icon('heroicon-o-user-circle'),
                'users' => MenuItem::make()
                    ->label('Gestión de Usuarios')
                    ->icon('heroicon-o-users')
                    ->url(fn (): string => UserResource::getUrl())
                    ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                    ->sort(10),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): View => view('filament.components.custom-styles'),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            ->middleware([
                SecurityHeadersMiddleware::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
