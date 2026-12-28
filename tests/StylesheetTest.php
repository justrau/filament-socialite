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

    // Would still pass if a site published the stylesheet late, after the address changed.
    public function testAddressOfTheStylesheetChangesWithTheStylesheetOfThisPackage(): void
    {
        [$style] = FilamentAsset::getStyles(['filament-socialite']);
        $original = $style->getVersion();
        $path = tempnam(sys_get_temp_dir(), 'filament-socialite');

        try {
            File::copy(__DIR__.'/../resources/css/plugin.css', $path);
            $class = $style::class;
            $copy = new $class('filament-socialite-styles', $path);

            $this->assertSame($original, $copy->getVersion());

            // As long as before, so that a version from the length of the file would not do.
            File::replaceInFile('position: absolute', 'position: relative', $path);

            $this->assertNotSame($original, $copy->getVersion());
        } finally {
            File::delete($path);
        }

        $this->assertSame('css/filament-socialite/filament-socialite-styles.css', $style->getRelativePublicPath());
        $this->assertStringEndsWith('/css/filament-socialite/filament-socialite-styles.css?v='.$original, $style->getHref());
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
