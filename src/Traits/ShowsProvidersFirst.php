<?php

namespace DutchCodingCompany\FilamentSocialite\Traits;

use DutchCodingCompany\FilamentSocialite\FilamentSocialitePlugin;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\Alignment;
use Filament\View\PanelsRenderHook;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * For a login page that extends Filament's: the buttons of the providers come
 * first, and a link below them opens the email & password form.
 *
 * @phpstan-require-extends \Filament\Auth\Pages\Login
 */
trait ShowsProvidersFirst
{
    // Filament versions without the Unexposed attribute ignore it.
    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        // Without a button to click, the form is the only way in.
        if (! $this->hasVisibleProvider()) {
            return parent::content($schema);
        }

        // Closures, because Livewire may build the schema before the password is
        // checked: the multi-factor step after it is laid out as Filament does.
        $isAtFirstStep = fn (): bool => blank($this->userUndertakingMultiFactorAuthentication);
        $isAtMultiFactorStep = fn (): bool => ! $isAtFirstStep();

        return $schema->components([
            // The trait as the scope tells this package's own hooks to leave
            // out the divider here, and the last-used badge in the form below.
            RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, ShowsProvidersFirst::class)
                ->visible($isAtFirstStep),
            Group::make([
                Actions::make([
                    Action::make('loginWithEmail')
                        ->label(__('filament-socialite::auth.login-with-email'))
                        ->link()
                        ->color('gray')
                        ->badge(fn () => $this->wereCredentialsLastUsed() ? __('filament-socialite::auth.last-used') : null)
                        ->badgeColor('gray')
                        ->alpineClickHandler('isOpen = ! isOpen')
                        ->extraAttributes([
                            'class' => 'fi-socialite-email-link',
                            'x-bind:aria-expanded' => 'isOpen',
                        ]),
                ])->alignment(Alignment::Center),
                Group::make([
                    RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, ShowsProvidersFirst::class),
                    $this->getFormContentComponent(),
                ])->extraAttributes([
                    'class' => 'fi-socialite-email-form',
                    'x-show' => 'isOpen',
                    'x-cloak' => true,
                    // Filament's event to open whatever hides an error.
                    'x-on:expand' => 'isOpen = true',
                    // The browser refuses to submit an empty required field, also a hidden one.
                    'x-on:invalid.capture' => 'isOpen = true',
                    // Alpine shows the form in the next frame, and a hidden field takes no focus.
                    // A field of the form that got it meanwhile keeps it.
                    'x-effect' => "isOpen && requestAnimationFrame(() => requestAnimationFrame(() => \$el.contains(document.activeElement) || \$el.querySelector('.fi-sc-form input:not([type=hidden], :disabled)')?.focus()))",
                ]),
            ])->extraAttributes([
                'class' => 'fi-socialite-email',
                'x-data' => '{ isOpen: false }',
            ])->visible($isAtFirstStep),
            RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE)
                ->visible($isAtMultiFactorStep),
            $this->getMultiFactorChallengeFormContentComponent(),
            RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER)
                ->visible($isAtMultiFactorStep),
        ]);
    }

    /**
     * Livewire calls this for an exception. Filament opens what hides an error
     * when a form is invalid, but not for a wrong password, which the page
     * itself reports. A password manager can submit the form while it is closed.
     */
    #[Unexposed]
    public function exceptionShowsProvidersFirst(Throwable $e): void
    {
        if ($e instanceof ValidationException) {
            $this->dispatch('form-validation-error', livewireId: $this->getId());
        }
    }

    protected function hasVisibleProvider(): bool
    {
        if (! Filament::getCurrentPanel()?->hasPlugin('filament-socialite')) {
            return false;
        }

        foreach (FilamentSocialitePlugin::current()->getProviders() as $provider) {
            if ($provider->isVisible()) {
                return true;
            }
        }

        return false;
    }

    protected function wereCredentialsLastUsed(): bool
    {
        return request()->cookie(FilamentSocialitePlugin::LAST_LOGIN_COOKIE) === FilamentSocialitePlugin::LAST_LOGIN_CREDENTIALS;
    }
}
