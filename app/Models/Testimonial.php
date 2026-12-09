<?php

namespace App\Models;

use App\Models\Concerns\HasResponsiveImages;
use App\Models\Concerns\IsContent;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

/** Entered by the Hulul team only. A testimonial without a quote in a language is not shown in it (spec 3.2). */
class Testimonial extends Model implements HasMedia
{
    use HasResponsiveImages, IsContent;

    protected $guarded = ['id'];

    public array $translatable = ['client_name', 'role', 'quote', 'work_tags'];

    protected array $requiredTranslations = ['client_name', 'quote'];

    protected function casts(): array
    {
        return ['keep_color' => 'boolean'];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
    }
}
