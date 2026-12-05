<?php

use Database\Seeders\TestimonialKnowledgeSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Puts the 35 quotes from "Knowledge Testimoni Mentee BU 2026" into the testimonials table on every environment.
 *
 * Data-only and additive: the seeder inserts a quote only when it is not there yet, always with has_permission = false
 * and is_active = false, so nothing appears to mentees until the team collects permission and switches the row on in
 * Filament (Testimoni). Existing rows, including ones the team already edited, are never changed.
 */
return new class extends Migration
{
    /**
     * Insert the missing quotes.
     */
    public function up(): void
    {
        (new TestimonialKnowledgeSeeder)->run();
    }

    /**
     * Data-only migration: rolling back leaves the rows, since the team may have edited or switched them on.
     */
    public function down(): void {}
};
