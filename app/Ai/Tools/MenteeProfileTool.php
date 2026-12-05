<?php

namespace App\Ai\Tools;

use Closure;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Lets Live Mentor AI look at the mentee's profile summary only when an answer needs it (revisi 2026-12-05): level,
 * targets, chosen scholarships and progress, never name, email, phone or written stories. The summary is built by
 * LiveMentorContextService; this tool only hands it over and remembers that it was used.
 */
class MenteeProfileTool implements Tool
{
    /**
     * Whether the model called the tool during this prompt.
     */
    public bool $used = false;

    /**
     * @param  Closure(): string  $summary  Builds the profile summary (lazy, so an unused tool costs no query).
     */
    public function __construct(
        private readonly Closure $summary,
    ) {}

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Ambil ringkasan profil mentee (jenjang, tujuan studi, bidang, beasiswa pilihan beserta tenggat, progres langkah, paket). Panggil HANYA bila jawabannya bergantung pada kondisi pribadi mentee, misalnya "cocok nggak buat aku", "aku harus mulai dari mana", atau pertanyaan tentang beasiswa/progresnya sendiri.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $this->used = true;

        return ($this->summary)();
    }

    /**
     * Get the tool's schema definition (no arguments).
     *
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
