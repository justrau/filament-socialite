<?php

namespace DutchCodingCompany\FilamentSocialite\Tests;

use DOMDocument;
use DOMElement;
use DOMNodeList;
use DOMXPath;
use DutchCodingCompany\FilamentSocialite\FilamentSocialitePlugin;
use DutchCodingCompany\FilamentSocialite\LoginPicture;
use DutchCodingCompany\FilamentSocialite\Pages\Login;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Filament\Pages\SimplePage;
use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Vite;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

class LoginPictureTest extends TestCase
{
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
            ->login(Login::class)
            ->passwordReset()
            ->pages([Dashboard::class]);

        Filament::registerPanel(static fn (): Panel => $panel(self::getPanelName())
            ->default()
            ->plugin(FilamentSocialitePlugin::make()->loginPicture(
                LoginPicture::make(static fn (): ?string => config('test.url', '/summer.webp'))
                    ->sky(static fn (): string => config('test.sky', '#B2C9BD'))
                    ->formOnThe('left')
                    ->phoneOffset(-410)
                    ->onDarkSky(static fn (): bool => config('test.dark', false)),
            )));

        Filament::registerPanel(static fn (): Panel => $panel('plain')->plugin(FilamentSocialitePlugin::make()));

        Filament::registerPanel(static fn (): Panel => $panel('without-plugin'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function guestPages(): array
    {
        return [
            'login' => ['auth.login'],
            'password reset request' => ['auth.password-reset.request'],
            'password reset' => ['auth.password-reset.reset'],
        ];
    }

    // Would still pass if the stylesheet did not know the classes.
    #[DataProvider('guestPages')]
    public function testPictureIsOnEveryPageForGuests(string $route): void
    {
        $picture = $this->picture($this->visit($route));

        $this->assertSame('fi-socialite-picture fi-socialite-picture-left', $picture->getAttribute('class'));
        $this->assertSame('--fi-socialite-picture-offset: -410px; background-color: #B2C9BD', $picture->getAttribute('style'));
        $this->assertSame('/summer.webp', $this->image($picture)->getAttribute('src'));
    }

    // Would still pass if the stylesheet changed the page without the picture on it.
    #[DataProvider('guestPages')]
    public function testNothingIsAddedWithoutTheSetting(string $route): void
    {
        $html = $this->visit($route, 'plain');

        $this->assertStringNotContainsString('fi-socialite-picture', $html);
        $this->assertStringNotContainsString('MutationObserver', $html);
        $this->assertStringNotContainsString('fi-socialite-picture', $this->visit($route, 'without-plugin'));
        $this->assertSame('', $this->layoutStart('plain'));
    }

    // Would still pass if an address of only spaces were taken as a picture.
    public function testNothingIsAddedWithoutAnAddress(): void
    {
        foreach ([null, ''] as $url) {
            config()->set('test.url', $url);

            $this->assertStringNotContainsString('fi-socialite-picture', $this->visit('auth.login'));
        }
    }

    // Would still pass if the picture were tied to the default guard and not to the one of the panel.
    public function testPictureIsNotOnTheSimplePagesOfSignedInUsers(): void
    {
        $this->assertStringContainsString('fi-socialite-picture', $this->layoutStart());

        $this->actingAs((new User())->forceFill(['id' => 1]));

        $this->assertSame('', $this->layoutStart());
    }

    // Would still pass if the closures were evaluated twice for one page.
    public function testClosuresAreEvaluatedForEachPage(): void
    {
        $this->visit('auth.login');

        config()->set(['test.url' => '/winter.webp', 'test.sky' => 'rgb(2 22 44 / 90%)', 'test.dark' => true]);

        $picture = $this->picture($this->visit('auth.login'));

        $this->assertSame('/winter.webp', $this->image($picture)->getAttribute('src'));
        $this->assertStringEndsWith('background-color: rgb(2 22 44 / 90%)', $picture->getAttribute('style'));
        $this->assertStringContainsString('fi-socialite-picture-dark-sky', $picture->getAttribute('class'));
    }

    // Would still pass if a value that is no colour reached the style as harmless text.
    public function testValuesCannotBreakOutOfTheirAttributes(): void
    {
        config()->set([
            'test.url' => $url = '/a.webp?b="><script>alert(1)</script>\')(;color:red&c=1',
            'test.sky' => 'red"><b>;position:fixed;background:url(//example.com)',
        ]);

        $html = $this->visit('auth.login');
        $picture = $this->picture($html);

        $this->assertSame($url, $this->image($picture)->getAttribute('src'));
        $this->assertSame(['src', 'alt'], array_keys(iterator_to_array($this->image($picture)->attributes)));
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertSame(1, substr_count($picture->getAttribute('style'), ';'));
        $this->assertSame(2, substr_count($picture->getAttribute('style'), ':'));
        $this->assertSame(1, $picture->childElementCount);
    }

    // Would still pass if the nonce were not escaped.
    public function testScriptHasTheNonceOfTheApp(): void
    {
        $this->assertStringNotContainsString('nonce', $this->layoutStart());

        Vite::useCspNonce('abc');

        $this->assertStringContainsString('nonce="abc"', $this->layoutStart());
    }

    // Would still pass if the stylesheet did not know the class.
    public function testPictureCanCoverTheWindowWithTheFormInTheMiddle(): void
    {
        $class = fn (LoginPicture $picture): string => $this->picture(Blade::render(
            '<div class="fi-simple-layout"><x-filament-socialite::login-picture :picture="$picture" /></div>',
            ['picture' => $picture],
        ))->getAttribute('class');

        $this->assertSame(
            'fi-socialite-picture fi-socialite-picture-middle fi-socialite-picture-cover',
            $class(LoginPicture::make('/a.webp')->coverWindow()->formOnThe('left')),
        );
        $this->assertSame(
            'fi-socialite-picture fi-socialite-picture-left',
            $class(LoginPicture::make('/a.webp')->coverWindow(false)->formOnThe('left')),
        );
    }

    // Would still pass if a wrong side were found only when the page is shown.
    public function testUnknownSideIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        LoginPicture::make('/a.webp')->formOnThe('centre');
    }

    protected function visit(string $route, ?string $panel = null): string
    {
        $panel ??= self::getPanelName();

        Filament::setCurrentPanel($panel);

        $url = $route === 'auth.password-reset.reset'
            ? Filament::getResetPasswordUrl('token', (new User())->forceFill(['email' => 'jane@example.com']))
            : route("filament.{$panel}.{$route}");

        return (string) $this->get($url)->assertOk()->getContent();
    }

    protected function layoutStart(?string $panel = null): string
    {
        if ($panel !== null) {
            Filament::setCurrentPanel($panel);
        }

        // Registers the render hooks of the panel, the first time.
        Filament::bootCurrentPanel();

        return FilamentView::renderHook(PanelsRenderHook::SIMPLE_LAYOUT_START, SimplePage::class)->toHtml();
    }

    protected function picture(string $html): DOMElement
    {
        $document = new DOMDocument();
        $document->loadHTML($html, LIBXML_NOERROR);

        $pictures = (new DOMXPath($document))->query('//*[@class="fi-simple-layout"]/*[contains(@class, "fi-socialite-picture")]');

        $this->assertInstanceOf(DOMNodeList::class, $pictures);
        $this->assertCount(1, $pictures);
        $picture = $pictures->item(0);
        $this->assertInstanceOf(DOMElement::class, $picture);

        return $picture;
    }

    protected function image(DOMElement $picture): DOMElement
    {
        $image = $picture->getElementsByTagName('img')->item(0);

        $this->assertInstanceOf(DOMElement::class, $image);

        return $image;
    }
}
