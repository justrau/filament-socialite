<?php

namespace DutchCodingCompany\FilamentSocialite;

use DutchCodingCompany\FilamentSocialite\Traits\ShowsProvidersFirst;
use DutchCodingCompany\FilamentSocialite\View\Components\Buttons;
use Filament\Facades\Filament;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Facades\FilamentView;
use Illuminate\Auth\Events\Login as AuthLoginEvent;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\HtmlString;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentSocialiteServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('filament-socialite')
            ->hasConfigFile()
            ->hasTranslations()
            ->hasViews()
            ->hasRoute('web')
            ->hasMigration('create_socialite_users_table');
    }

    public function packageRegistered(): void
    {
        //
    }

    public function packageBooted(): void
    {
        Blade::componentNamespace('DutchCodingCompany\FilamentSocialite\View\Components', 'filament-socialite');
        Blade::component('buttons', Buttons::class);

        FilamentIcon::register([
            Provider::GOOGLE_ICON_ALIAS => new HtmlString(
                view()->make('filament-socialite::icons.google')->render(),
            ),
        ]);

        // Remember a plain email & password login as the last used method.
        // A socialite login also fires this event via the guard, but the
        // socialite controller queues the provider cookie afterwards, which
        // replaces this queued value.
        Event::listen(AuthLoginEvent::class, static function (AuthLoginEvent $event): void {
            $panel = Filament::getCurrentPanel();

            if (! $panel?->hasPlugin('filament-socialite')) {
                return;
            }

            if ($event->guard !== $panel->getAuthGuard()) {
                return;
            }

            Cookie::queue(
                FilamentSocialitePlugin::LAST_LOGIN_COOKIE,
                FilamentSocialitePlugin::LAST_LOGIN_CREDENTIALS,
                FilamentSocialitePlugin::LAST_LOGIN_COOKIE_DURATION,
            );
        });

        FilamentView::registerRenderHook(
            'panels::auth.login.form.before',
            static function (array $scopes = []): ?string {
                // The link that opens the form has the badge there.
                if (in_array(ShowsProvidersFirst::class, $scopes, true)) {
                    return null;
                }

                $panel = Filament::getCurrentPanel();

                if (! $panel?->hasPlugin('filament-socialite')) {
                    return null;
                }

                if (request()->cookie(FilamentSocialitePlugin::LAST_LOGIN_COOKIE) !== FilamentSocialitePlugin::LAST_LOGIN_CREDENTIALS) {
                    return null;
                }

                return Blade::render('<div class="fi-socialite-last-used-hint"><x-filament::badge color="gray">{{ __(\'filament-socialite::auth.last-used\') }}</x-filament::badge></div>');
            },
        );

        FilamentView::registerRenderHook(
            'panels::auth.login.form.after',
            static function (array $scopes = []): ?string {
                $panel = Filament::getCurrentPanel();

                if (! $panel?->hasPlugin('filament-socialite')) {
                    return null;
                }

                /** @var \DutchCodingCompany\FilamentSocialite\FilamentSocialitePlugin $plugin */
                $plugin = $panel->getPlugin('filament-socialite');

                // The divider parts the buttons from the form above them, so it
                // has nothing to part where the buttons come first.
                $showDivider = $plugin->getShowDivider() && ! in_array(ShowsProvidersFirst::class, $scopes, true);

                return Blade::render('<x-filament-socialite::buttons :show-divider="'.($showDivider ? 'true' : 'false').'" />');
            },
        );

        if (
            version_compare(app()->version(), '11.0', '>=')
            && method_exists(VerifyCsrfToken::class, 'except')
        ) {
            VerifyCsrfToken::except([
                '*/oauth/callback/*',
                'oauth/callback/*',
            ]);
        }
    }
}
