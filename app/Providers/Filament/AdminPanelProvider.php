<?php

namespace App\Providers\Filament;

use App\Enums\AdminRole;
use App\Filament\Pages\Dashboard;
use App\Models\User;
use App\Support\AdminFocus;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Jeffgreco13\FilamentBreezy\BreezyCore;

/**
 * Defines the Filament admin panel at /admin (resources, widgets, Shield
 * authorization and Breezy profile).
 */
class AdminPanelProvider extends PanelProvider
{
    /**
     * Configure the admin panel.
     *
     * @param  Panel  $panel  The panel instance provided by Filament.
     * @return Panel The configured panel.
     */
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('Skular Admin')
            ->font('Rubik')
            // The whole product is light-only, including the admin panel.
            ->darkMode(false)
            // Root-relative: a bare "skular-logo.png" resolved against nested
            // admin URLs (/admin/users/...) and 404'd. Same icon as the public
            // layouts (resources/views/partials/head.blade.php).
            ->favicon('/favicon.png')
            // The module preview and the Inti Materi rich editor render curriculum
            // material exactly like the mentee view, so they need the same .sk-prose
            // stylesheet and the self-hosted material fonts (config/content.php).
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => Blade::render("@fonts(['plus-jakarta-sans', 'nunito', 'poppins', 'lora', 'merriweather'])\n@vite('resources/css/prose.css')"))
            // Ukuran tampilan Kecil/Sedang/Besar (revisi 2026-12-06): root font size + page width per browser, default Besar.
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => view('filament.partials.display-size-head')->render())
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn (): string => view('filament.partials.display-size-switch')->render())
            ->colors([
                // Skular amber-to-orange primary palette.
                'primary' => [
                    50 => '#fdfaef',
                    100 => '#fcf3cf',
                    200 => '#fae79b',
                    300 => '#f6d969',
                    400 => '#f2c94c',
                    500 => '#f0b34b',
                    600 => '#f2994a',
                    700 => '#cf7a34',
                    800 => '#a85c2b',
                    900 => '#864826',
                    950 => '#4a2411',
                ],
                // Skular teal for info accents.
                'info' => [
                    50 => '#eef7f9',
                    100 => '#d4ebef',
                    200 => '#a9d7df',
                    300 => '#7cc0cd',
                    400 => '#56a5b2',
                    500 => '#3d8b9a',
                    600 => '#277c93',
                    700 => '#206476',
                    800 => '#1d5361',
                    900 => '#1c4652',
                    950 => '#0c2c35',
                ],
                'gray' => Color::Zinc,
            ])
            ->sidebarCollapsibleOnDesktop()
            // Groups follow the mentee menus (revisi 2026-12-05): whoever edits "Beasiswa" in the admin finds it
            // next to what the mentee sees under Beasiswa. Curriculum and product are one team (Admin Product).
            // Revisi 2026-12-06: the old module curriculum (Fase, Modul, form praktik, Quick Question, checkpoint,
            // jawaban praktik, feedback modul) is no longer a mentee menu; it stays reachable, folded at the bottom,
            // for history and the Try Out theory modules. Revisi 2026-12-06 (second pass): every group starts folded so the
            // sidebar reads like a short table of contents; Filament remembers what each admin opens. Revisi 2026-12-06 malam:
            // the archived module resources leave the menu (URLs and data stay), "Modul teori Try Out" moves to Latihan.
            ->navigationGroups([
                NavigationGroup::make('Beasiswa')->collapsed(),
                NavigationGroup::make('Latihan')->collapsed(),
                NavigationGroup::make('Game')->collapsed(),
                NavigationGroup::make('Toko & Diamond')->collapsed(),
                NavigationGroup::make('Lonceng & Event')->collapsed(),
                NavigationGroup::make('Landing & Bantuan')->collapsed(),
                NavigationGroup::make('Pemantauan Mentee')->collapsed(),
                NavigationGroup::make('Pengaturan Situs')->collapsed(),
                NavigationGroup::make('Administrasi Sistem')->collapsed(),
            ])
            // Revisi 2026-12-07 (Farhan): charts, behaviour, retention and complaints live in the team dashboard; the
            // panel keeps only what is acted on here. Super Admin only (the dashboard has its own login).
            ->navigationItems([
                NavigationItem::make('Insight lengkap')
                    ->url((string) config('skular_dashboard.public_url'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedPresentationChartLine)
                    ->sort(-10)
                    ->visible(fn (): bool => auth()->user() instanceof User && auth()->user()->hasRole(AdminRole::SuperAdmin->value)),
                // Keputusan Farhan 2026-12-08: the menu follows the dashboard view; Super Admin can still open all.
                NavigationItem::make('menu-focus')
                    ->label(fn (): string => AdminFocus::showsAll(auth()->user() instanceof User ? auth()->user() : null) ? 'Menu ringkas' : 'Semua menu')
                    ->url(fn (): string => request()->fullUrlWithQuery(['menu' => AdminFocus::showsAll(auth()->user() instanceof User ? auth()->user() : null) ? 'ringkas' : 'semua']))
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->sort(1000)
                    ->visible(fn (): bool => auth()->user() instanceof User && auth()->user()->hasRole(AdminRole::SuperAdmin->value)),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->plugins([
                // Roles sit with the other system menus instead of their own "Filament Shield" group (revisi 2026-12-06).
                FilamentShieldPlugin::make()->navigationGroup('Administrasi Sistem'),
                BreezyCore::make(),
                // Google Analytics lives in App\Filament\Pages\SiteAnalytics. The
                // filament-google-analytics plugin page is not registered: its
                // widgets ran every filter's GA4 queries on each render (~50
                // untimed calls) and crashed on any API error.
            ]);
    }
}
