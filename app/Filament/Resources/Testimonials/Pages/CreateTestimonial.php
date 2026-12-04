<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create page of the testimonial resource (TestimonialResource).
 */
class CreateTestimonial extends CreateRecord
{
    protected static string $resource = TestimonialResource::class;
}
