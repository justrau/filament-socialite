<?php

namespace DutchCodingCompany\FilamentSocialite\Tests\Fixtures;

use Filament\Auth\MultiFactor\Contracts\MultiFactorAuthenticationProvider;
use Filament\Forms\Components\TextInput;
use Illuminate\Contracts\Auth\Authenticatable;

class TestMultiFactorAuthentication implements MultiFactorAuthenticationProvider
{
    public function isEnabled(Authenticatable $user): bool
    {
        return true;
    }

    public function getId(): string
    {
        return 'test';
    }

    public function getLoginFormLabel(): string
    {
        return 'Test';
    }

    public function getManagementSchemaComponents(): array
    {
        return [];
    }

    public function getChallengeFormComponents(Authenticatable $user): array
    {
        return [
            TextInput::make('code')->id('test-code')->required(),
        ];
    }
}
