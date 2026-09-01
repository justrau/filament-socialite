<div class="fi-socialite">
    @if ($messageBag->isNotEmpty())
        @foreach ($messageBag->all() as $value)
            <p class="fi-socialite-error fi-fo-field-wrp-error-message">{{ __($value) }}</p>
        @endforeach
    @endif

    @if (count($visibleProviders))
        @if ($showDivider)
            <div class="fi-socialite-divider">
                <div class="fi-socialite-divider-line"></div>
                <p class="fi-socialite-divider-label">
                    {{ __('filament-socialite::auth.login-via') }}
                </p>
            </div>
        @endif

        <div @class([
            'fi-socialite-providers',
            'fi-socialite-providers-two-columns' => count($visibleProviders) > 1,
        ])>
            @foreach ($visibleProviders as $key => $provider)
                <x-filament::button
                    :color="$provider->getColor()"
                    :outlined="$provider->getOutlined()"
                    {{-- The alias is resolved eagerly because Filament v4's button
                         only renders an icon when :icon itself is set; v5 also
                         accepts a bare :icon-alias, but this works on both. --}}
                    :icon="$provider->getIcon() ?? \Filament\Support\Facades\FilamentIcon::resolve($provider->getIconAlias() ?? [])"
                    :icon-alias="$provider->getIconAlias()"
                    :badge="($lastUsedProvider ?? null) === $key ? __('filament-socialite::auth.last-used') : null"
                    badge-color="gray"
                    badge-size="md"
                    tag="a"
                    :href="route($socialiteRoute, $key)"
                    :spa-mode="false"
                >
                    {{ $provider->getLabel() }}
                </x-filament::button>
            @endforeach
        </div>
    @else
        <span></span>
    @endif
</div>
