<?php

namespace DutchCodingCompany\FilamentSocialite\Tests;

use DutchCodingCompany\FilamentSocialite\Provider;
use Illuminate\Support\MessageBag;

class ProviderIconTest extends TestCase
{
    public function testGoogleProviderRendersBundledIconBeforeLabelByDefault(): void
    {
        $provider = Provider::make('google');

        $this->assertSame('filament-socialite-google', $provider->getIconAlias());

        $content = view()->make('filament-socialite::components.buttons', [
            'messageBag' => new MessageBag(),
            'showDivider' => false,
            'socialiteRoute' => 'socialite.filament.testpanel.oauth.redirect',
            'visibleProviders' => ['google' => $provider],
        ])->render();

        $iconPosition = strpos($content, 'viewBox="0 0 268.152 273.883"');
        $labelPosition = strpos($content, 'Google');

        $this->assertNotFalse($iconPosition);
        $this->assertNotFalse($labelPosition);
        $this->assertLessThan($labelPosition, $iconPosition);
    }

    public function testGoogleProviderDefaultIconCanBeOverridden(): void
    {
        $provider = Provider::make('google')->icon('heroicon-o-key');

        $this->assertSame('heroicon-o-key', $provider->getIcon());
        $this->assertNull($provider->getIconAlias());

        $provider->icon(null);

        $this->assertNull($provider->getIcon());
        $this->assertNull($provider->getIconAlias());
    }

    public function testOtherProvidersDoNotReceiveTheGoogleIcon(): void
    {
        $this->assertNull(Provider::make('github')->getIconAlias());
    }
}
