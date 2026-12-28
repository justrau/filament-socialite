<?php

namespace DutchCodingCompany\FilamentSocialite\Tests;

use DOMDocument;
use DOMXPath;
use DutchCodingCompany\FilamentSocialite\FilamentSocialitePlugin;
use DutchCodingCompany\FilamentSocialite\Pages\Login;
use DutchCodingCompany\FilamentSocialite\Provider;
use DutchCodingCompany\FilamentSocialite\Tests\Fixtures\TestMultiFactorAuthentication;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Illuminate\Foundation\Auth\User;
use Livewire\Livewire;

class ProvidersFirstLoginTest extends TestCase
{
    protected const FORM = '//input[@type="email"]';
    protected const CLOSED_FORM = '//*[@x-show="isOpen" and @x-cloak]';
    protected const LINK = '//button[@x-bind:aria-expanded="isOpen"]';
    protected const PROVIDERS = '//*[@class="fi-socialite"]';
    protected const DIVIDER = '//*[@class="fi-socialite-divider"]';
    protected const BADGE = '//*[normalize-space(text())="Last used"]';

    /**
     * @inheritDoc
     */
    protected function getPackageProviders($app)
    {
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
        $panel = static fn (string $id): Panel => Panel::make()
            ->id($id)
            ->path($id)
            ->pages([Dashboard::class]);

        $plugin = static fn (): FilamentSocialitePlugin => FilamentSocialitePlugin::make()->providers([
            Provider::make('gitlab')->label('GitLab')->icon(null)->hidden(),
            Provider::make('github')
                ->label('GitHub')
                ->icon(null)
                ->visible(static fn (): bool => config('services.github.visible', true)),
        ]);

        Filament::registerPanel(static fn (): Panel => $panel(self::getPanelName())
            ->default()
            ->login(Login::class)
            ->multiFactorAuthentication([new TestMultiFactorAuthentication()])
            ->plugin($plugin()));

        Filament::registerPanel(static fn (): Panel => $panel('ordinary')->login()->plugin($plugin()));

        Filament::registerPanel(static fn (): Panel => $panel('without-plugin')->login(Login::class));
    }

    protected function defineDatabaseMigrations()
    {
        $this->loadLaravelMigrations();
    }

    // Would still pass if a script opened the form at once.
    public function testProvidersComeFirstAndTheFormIsClosedBehindALink(): void
    {
        $page = $this->loginPage();

        $this->assertSeen($page, self::PROVIDERS.'//a[contains(., "GitHub")]');
        $this->assertNotSeen($page, self::PROVIDERS.'//a[contains(., "GitLab")]');
        $this->assertCount(1, $page->query(self::PROVIDERS.'/following::button[@x-bind:aria-expanded="isOpen"]') ?: []);
        $this->assertCount(1, $page->query(self::LINK.'[contains(., "Log in with email")]/following::input[@type="email"]') ?: []);
        $this->assertSeen($page, self::CLOSED_FORM.self::FORM);
        $this->assertSeen($page, '//*[@x-data="{ isOpen: false }"]'.self::CLOSED_FORM);
        $this->assertNotSeen($page, self::CLOSED_FORM.self::PROVIDERS);
        $this->assertNotSeen($page, self::CLOSED_FORM.self::LINK);
    }

    // Would still pass if the page asked only the last provider whether it is visible.
    public function testFormIsThereAtOnceWithoutAVisibleProvider(): void
    {
        config()->set('services.github.visible', false);

        $page = $this->loginPage();

        $this->assertSeen($page, self::FORM);
        $this->assertNotSeen($page, self::CLOSED_FORM);
        $this->assertNotSeen($page, self::LINK);
    }

    // Would still pass if the page caught the exception for a missing plugin instead of asking the panel.
    public function testFormIsThereAtOnceOnAPanelWithoutThePlugin(): void
    {
        $page = $this->loginPage('without-plugin');

        $this->assertSeen($page, self::FORM);
        $this->assertNotSeen($page, self::CLOSED_FORM);
        $this->assertNotSeen($page, self::LINK);
        $this->assertNotSeen($page, self::PROVIDERS);
    }

    // Would still pass if the form did not listen to the event (the next test checks that it does).
    public function testWrongPasswordDispatchesTheEventThatOpensTheForm(): void
    {
        $this->createUser();

        Livewire::test(Login::class)
            ->fillForm(['email' => 'jane@example.com', 'password' => 'wrong'])
            ->call('authenticate')
            ->assertHasErrors('data.email')
            ->assertDispatched('form-validation-error');
    }

    // Would still pass if Filament renamed its "expand" event.
    public function testClosedFormOpensForAnErrorOfFilamentOrTheBrowser(): void
    {
        $page = $this->loginPage();

        $this->assertSeen($page, self::CLOSED_FORM.'[@x-on:expand="isOpen = true"]');
        $this->assertSeen($page, self::CLOSED_FORM.'[@x-on:invalid.capture="isOpen = true"]');
    }

    // Would still pass if the badge were also there for a provider (the next test checks that it is not).
    public function testLastUsedBadgeOfTheFormIsAtTheLinkOnly(): void
    {
        $page = $this->loginPage(lastUsed: FilamentSocialitePlugin::LAST_LOGIN_CREDENTIALS);

        $this->assertSeen($page, self::LINK.self::BADGE);
        $this->assertCount(1, $page->query(self::BADGE) ?: []);
    }

    // Would still pass if the badge were on the button of another provider.
    public function testLastUsedBadgeOfAProviderStaysOnItsButton(): void
    {
        $page = $this->loginPage(lastUsed: 'github');

        $this->assertSeen($page, self::PROVIDERS.self::BADGE);
        $this->assertCount(1, $page->query(self::BADGE) ?: []);
    }

    // Would still pass if the setting of the plugin itself were changed after the page is rendered.
    public function testDividerIsLeftOutOnlyAboveTheFirstButtons(): void
    {
        $this->assertNotSeen($this->loginPage(), self::DIVIDER);
        $this->assertSeen($this->loginPage('ordinary'), self::DIVIDER);
    }

    // Would still pass if the order inside the form changed.
    public function testOrdinaryLoginPageIsUnchanged(): void
    {
        $page = $this->loginPage('ordinary', FilamentSocialitePlugin::LAST_LOGIN_CREDENTIALS);

        $this->assertSeen($page, self::FORM.'/following::*[@class="fi-socialite"]');
        $this->assertSeen($page, '//*[@class="fi-socialite-last-used-hint"]'.self::BADGE);
        $this->assertNotSeen($page, self::CLOSED_FORM);
        $this->assertNotSeen($page, self::LINK);
    }

    // Would still pass if the challenge accepted any code.
    public function testMultiFactorStepIsTheOneOfFilament(): void
    {
        $this->createUser();

        $html = Livewire::test(Login::class)
            ->fillForm(['email' => 'jane@example.com', 'password' => 'secret'])
            ->call('authenticate')
            ->assertHasNoErrors()
            ->html();

        $page = $this->parse($html);
        $code = '//input[contains(@id, "test-code")]';

        $this->assertSeen($page, $code.'/following::*[@class="fi-socialite"]');
        $this->assertSeen($page, self::DIVIDER);
        $this->assertNotSeen($page, self::CLOSED_FORM);
        $this->assertNotSeen($page, self::LINK);
        $this->assertNotSeen($page, self::FORM);
    }

    protected function createUser(): void
    {
        config()->set('auth.providers.users.model', User::class);

        User::query()->forceCreate([
            'name' => 'Jane',
            'email' => 'jane@example.com',
            'password' => bcrypt('secret'),
        ]);
    }

    protected function loginPage(?string $panel = null, ?string $lastUsed = null): DOMXPath
    {
        $panel ??= self::getPanelName();

        Filament::setCurrentPanel($panel);

        if ($lastUsed !== null) {
            $this->disableCookieEncryption()->withCookie(FilamentSocialitePlugin::LAST_LOGIN_COOKIE, $lastUsed);
        }

        return $this->parse((string) $this->get(route("filament.{$panel}.auth.login"))->assertOk()->getContent());
    }

    protected function parse(string $html): DOMXPath
    {
        $document = new DOMDocument();
        $document->loadHTML($html, LIBXML_NOERROR);

        // An attribute with a colon has no namespace here, so XPath cannot name it.
        return new class($document) extends DOMXPath {
            public function query(string $expression, ?\DOMNode $contextNode = null, bool $registerNodeNS = true): mixed
            {
                return parent::query(
                    (string) preg_replace('/@(x-[a-z]+:[a-z.-]+)/', '@*[name()="$1"]', $expression),
                    $contextNode,
                    $registerNodeNS,
                );
            }
        };
    }

    protected function assertSeen(DOMXPath $page, string $expression): void
    {
        $this->assertGreaterThan(0, count($page->query($expression) ?: []), "Not on the page: {$expression}");
    }

    protected function assertNotSeen(DOMXPath $page, string $expression): void
    {
        $this->assertCount(0, $page->query($expression) ?: [], "On the page: {$expression}");
    }
}
