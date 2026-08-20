<?php

namespace DutchCodingCompany\FilamentSocialite\Tests;

use DutchCodingCompany\FilamentSocialite\FilamentSocialitePlugin;
use DutchCodingCompany\FilamentSocialite\Tests\Fixtures\TestSocialiteUser;
use DutchCodingCompany\FilamentSocialite\Tests\Fixtures\TestUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Laravel\Socialite\Facades\Socialite;

class LastUsedLoginTest extends TestCase
{
    /**
     * @inheritDoc
     */
    protected function getPackageProviders($app)
    {
        // Rendering the full login page needs the icon packages that the
        // package itself only requires transitively.
        return [
            ...parent::getPackageProviders($app),
            \BladeUI\Icons\BladeIconsServiceProvider::class,
            \BladeUI\Heroicons\BladeHeroiconsServiceProvider::class,
            \Filament\Actions\ActionsServiceProvider::class,
            \Filament\Forms\FormsServiceProvider::class,
            \Filament\Notifications\NotificationsServiceProvider::class,
            \Filament\Schemas\SchemasServiceProvider::class,
            \Filament\Widgets\WidgetsServiceProvider::class,
        ];
    }

    /**
     * @inheritDoc
     */
    protected function registerTestPanel(): void
    {
        // The default test panel uses Font Awesome icons, which are not
        // installed. Use icon-less providers so the login page can render.
        \Filament\Facades\Filament::registerPanel(
            fn (): \Filament\Panel => \Filament\Panel::make()
                ->default()
                ->id($this::getPanelName())
                ->path($this::getPanelName())
                ->login()
                ->pages([
                    \Filament\Pages\Dashboard::class,
                ])
                ->plugins([
                    \DutchCodingCompany\FilamentSocialite\FilamentSocialitePlugin::make()
                        ->providers([
                            \DutchCodingCompany\FilamentSocialite\Provider::make('github')
                                ->label('GitHub')
                                ->icon(null),
                        ])
                        ->registration(true)
                        ->userModelClass($this->userModelClass)
                        ->domainAllowList(['example.com']),
                ]),
        );
    }

    public function testSocialiteLoginStoresTheProviderAsLastUsedLoginMethod(): void
    {
        $this
            ->getJson(route("socialite.filament.{$this::getPanelName()}.oauth.redirect", ['provider' => 'github']))
            ->assertStatus(302);

        $state = session()->get('state');

        Socialite::shouldReceive('driver')
            ->with('github')
            ->andReturn(static::makeOAuthProviderMock(
                request()->merge(['state' => $state]),
                new TestSocialiteUser(),
            ));

        $response = $this
            ->getJson(route("socialite.filament.{$this::getPanelName()}.oauth.callback", ['provider' => 'github', 'state' => $state]))
            ->assertStatus(302);

        $response->assertCookie(FilamentSocialitePlugin::LAST_LOGIN_COOKIE, 'github');
    }

    public function testCredentialsLoginStoresCredentialsAsLastUsedLoginMethod(): void
    {
        $user = TestUser::query()->create([
            'name' => 'test-user',
            'email' => 'test@example.com',
        ]);

        Auth::guard('web')->login($user);

        $cookie = Cookie::queued(FilamentSocialitePlugin::LAST_LOGIN_COOKIE);

        $this->assertNotNull($cookie);
        $this->assertSame(FilamentSocialitePlugin::LAST_LOGIN_CREDENTIALS, $cookie->getValue());
    }

    public function testLoginOnAnotherGuardDoesNotStoreALastUsedLoginMethod(): void
    {
        $user = TestUser::query()->create([
            'name' => 'test-user',
            'email' => 'test@example.com',
        ]);

        config()->set('auth.guards.other', ['driver' => 'session', 'provider' => 'users']);

        Auth::guard('other')->login($user);

        $this->assertNull(Cookie::queued(FilamentSocialitePlugin::LAST_LOGIN_COOKIE));
    }

    public function testLoginPageShowsTheLastUsedBadgeOnTheProviderButton(): void
    {
        $this
            ->disableCookieEncryption()
            ->withCookie(FilamentSocialitePlugin::LAST_LOGIN_COOKIE, 'github')
            ->get(route("filament.{$this::getPanelName()}.auth.login"))
            ->assertOk()
            ->assertSeeInOrder(['GitHub', 'Last used'])
            ->assertDontSee('fi-socialite-last-used-hint');
    }

    public function testLoginPageShowsTheLastUsedBadgeOnTheCredentialsForm(): void
    {
        $this
            ->disableCookieEncryption()
            ->withCookie(FilamentSocialitePlugin::LAST_LOGIN_COOKIE, FilamentSocialitePlugin::LAST_LOGIN_CREDENTIALS)
            ->get(route("filament.{$this::getPanelName()}.auth.login"))
            ->assertOk()
            ->assertSee('fi-socialite-last-used-hint')
            ->assertSee('Last used');
    }

    public function testLoginPageShowsNoLastUsedBadgeWithoutTheCookie(): void
    {
        $this
            ->get(route("filament.{$this::getPanelName()}.auth.login"))
            ->assertOk()
            ->assertDontSee('Last used')
            ->assertDontSee('fi-socialite-last-used-hint');
    }
}
