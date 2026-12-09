<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Filament\Support\Pages\ContentEdit;

class EditTestimonial extends ContentEdit
{
    protected static string $resource = TestimonialResource::class;
}
