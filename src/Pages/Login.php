<?php

namespace DutchCodingCompany\FilamentSocialite\Pages;

use DutchCodingCompany\FilamentSocialite\Traits\ShowsProvidersFirst;
use Filament\Auth\Pages\Login as BaseLogin;

class Login extends BaseLogin
{
    use ShowsProvidersFirst;
}
