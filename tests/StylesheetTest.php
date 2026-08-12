<?php

namespace DutchCodingCompany\FilamentSocialite\Tests;

use DutchCodingCompany\FilamentSocialite\Provider;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Facades\File;
use Illuminate\Support\MessageBag;

class StylesheetTest extends TestCase
{
    public function testStylesheetLoadsWithoutJavaScript(): void
    {
        $styles = FilamentAsset::renderStyles(['filament-socialite']);
        $content = view()->make('filament-socialite::components.buttons', [
            'messageBag' => new MessageBag(),
            'showDivider' => true,
            'socialiteRoute' => 'socialite.filament.testpanel.oauth.redirect',
            'visibleProviders' => ['google' => Provider::make('google')],
        ])->render();

        $this->assertStringContainsString('filament-socialite-styles.css', $styles);
        $this->assertStringNotContainsString('x-load-css', $content);
        $this->assertStringContainsString('class="fi-socialite"', $content);
    }

    public function testStylesheetIsScopedAndDoesNotContainATailwindReset(): void
    {
        $stylesheet = File::get(__DIR__.'/../resources/css/plugin.css');

        $this->assertStringContainsString('.fi-socialite {', $stylesheet);
        $this->assertStringContainsString('row-gap: 1.5rem;', $stylesheet);
        $this->assertStringNotContainsString('@import "tailwindcss"', $stylesheet);
        $this->assertStringNotContainsString('@layer base', $stylesheet);
        $this->assertStringNotContainsString('::file-selector-button', $stylesheet);
    }
}
