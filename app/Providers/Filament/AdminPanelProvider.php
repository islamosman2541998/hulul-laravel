<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\Auth\Login;
use App\Filament\Support\DatabaseNotifications;
use App\Http\Middleware\SetAdminLocale;
use App\Settings\LoginSettings;
use App\Support\LoginAppearance;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use LaraZeus\SpatieTranslatable\SpatieTranslatablePlugin;

/** Dashboard (spec 7.1): Hulul colors and fonts, collapsible sidebar, dark mode, Arabic + English. */
class AdminPanelProvider extends PanelProvider
{
    /** Neutral in light mode, Hulul navy in dark mode (950 = #0B0340, the site background). */
    private const GRAY = [
        50 => '#F7F7FB', 100 => '#EEEEF6', 200 => '#DCDCEA', 300 => '#BDBCD6', 400 => '#8F8DB4',
        500 => '#66639A', 600 => '#4A467F', 700 => '#332F66', 800 => '#1F1A52', 900 => '#140D47', 950 => '#0B0340',
    ];

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path(config('hulul.admin_path'))
            ->login(Login::class)
            ->passwordReset()
            // every resource needs a policy (app/Policies): a missing one is an error, never open access
            ->strictAuthorization()
            ->profile(EditProfile::class, isSimple: false)
            ->databaseNotifications(livewireComponent: DatabaseNotifications::class)
            ->databaseNotificationsPollingInterval('30s')
            ->brandName('Hulul')
            ->brandLogo(fn () => $this->loginLogo() ?? asset('assets/img/brand/logo-navy.svg'))
            ->darkModeBrandLogo(fn () => $this->loginLogo() ?? asset('assets/img/brand/logo-white.svg'))
            ->brandLogoHeight('2.1rem')
            ->favicon(asset('images/favicon.png'))
            ->colors([
                'primary' => '#F2BF04',
                'gray' => self::GRAY,
                'info' => '#54E0C5',
            ])
            ->font('Hulul', url: asset('css/admin-fonts.css'), provider: LocalFontProvider::class)
            ->darkMode(true)
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            ->maxContentWidth(Width::Full)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->navigationGroups([
                NavigationGroup::make(fn () => __('admin.nav.messages')),
                NavigationGroup::make(fn () => __('admin.nav.jobs')),
                NavigationGroup::make(fn () => __('admin.nav.content')),
                NavigationGroup::make(fn () => __('admin.nav.blog')),
                NavigationGroup::make(fn () => __('admin.nav.seo')),
                NavigationGroup::make(fn () => __('admin.nav.marketing')),
                NavigationGroup::make(fn () => __('admin.nav.settings')),
                NavigationGroup::make(fn () => __('admin.nav.system')),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationGroup(fn () => __('admin.nav.system'))
                    ->navigationSort(10),
                SpatieTranslatablePlugin::make()->defaultLocales(['ar', 'en']),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<link rel="stylesheet" href="'.asset('css/admin.css').'?v='.@filemtime(public_path('css/admin.css')).'">',
            )
            ->renderHook(
                PanelsRenderHook::SCRIPTS_AFTER,
                fn (): string => '<script src="'.asset('js/admin.js').'?v='.@filemtime(public_path('js/admin.js')).'" defer></script>',
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => view('filament.partials.locale-switcher', ['class' => 'hl-locale--topbar'])->render(),
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_START,
                fn (): string => view('filament.login.background')->render(),
                scopes: Login::class,
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                fn (): string => view('filament.login.welcome')->render(),
                scopes: Login::class,
            )
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SetAdminLocale::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /** Custom logo from the login settings, on the login page only. */
    private function loginLogo(): ?string
    {
        if (! request()->routeIs('filament.admin.auth.login')) {
            return null;
        }

        try {
            return LoginAppearance::url(app(LoginSettings::class)->logo);
        } catch (\Throwable) {
            return null;
        }
    }
}
