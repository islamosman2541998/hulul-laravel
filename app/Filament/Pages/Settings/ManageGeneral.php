<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Lang;
use App\Filament\Support\SettingsBase;
use App\Settings\GeneralSettings;
use App\Support\Uploads;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageGeneral extends SettingsBase
{
    use HasPageShield;

    protected static string $settings = GeneralSettings::class;

    protected static string $langKey = 'general';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 10;

    public function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('admin.general.'.$k);

        return $schema->components([
            Section::make(__('admin.common.texts'))->schema([
                Lang::tabs(fn (string $l) => [
                    TextInput::make("site_name.{$l}")->label($t('site_name'))->required()->maxLength(60),
                    TextInput::make("tagline.{$l}")->label($t('tagline'))->maxLength(120),
                    Textarea::make("footer_tag.{$l}")->label($t('footer_tag'))->rows(2),
                ], ['site_name']),
            ]),
            Section::make($t('contact'))->columns(2)->schema([
                TextInput::make('email')->label($t('email'))->email()->required(),
                TextInput::make('phone')->label($t('phone'))->tel()->required(),
            ]),
            Section::make($t('company_profile'))->schema([
                FileUpload::make('company_profile')->label($t('company_profile'))->helperText($t('company_profile_help'))
                    ->disk('public')->directory('files')->preserveFilenames()->acceptedFileTypes(['application/pdf'])->maxSize(Uploads::kb(30720))
                    ->downloadable()->openable(),
                FileUpload::make('case_study')->label($t('case_study'))->helperText($t('case_study_help'))
                    ->disk('public')->directory('files')->preserveFilenames()->acceptedFileTypes(['application/pdf'])->maxSize(Uploads::kb(30720))
                    ->downloadable()->openable(),
            ]),
        ]);
    }
}
