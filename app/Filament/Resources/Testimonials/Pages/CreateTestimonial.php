<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Filament\Support\Pages\ContentCreate;

class CreateTestimonial extends ContentCreate
{
    protected static string $resource = TestimonialResource::class;
}
