<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Filament\Support\Pages\ContentList;

class ListTestimonials extends ContentList
{
    protected static string $resource = TestimonialResource::class;
}
