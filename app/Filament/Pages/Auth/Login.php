<?php

namespace App\Filament\Pages\Auth;

use App\Settings\LoginSettings;
use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;

/** Login page: heading and subheading come from the login settings (spec 7.2). */
class Login extends BaseLogin
{
    public function getHeading(): string|Htmlable|null
    {
        return app(LoginSettings::class)->text('title') ?: parent::getHeading();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return app(LoginSettings::class)->text('subtitle') ?: parent::getSubheading();
    }
}
