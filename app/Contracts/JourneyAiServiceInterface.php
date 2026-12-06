<?php

namespace App\Contracts;

use App\Exceptions\JourneyAiException;
use App\Models\JourneyAiDraft;
use App\Models\JourneyExperience;
use App\Models\ScholarshipApplication;
use App\Models\User;

/**
 * AI writing help for Kenali Diri and the essay: drafts from the mentee's own
 * saved facts, tidy suggestions, and non-personal material. Every result is a
 * JourneyAiDraft the mentee rewrites; nothing here saves an answer.
 */
interface JourneyAiServiceInterface
{
    /**
     * Requests the mentee may still make today.
     *
     * @param  User  $user  The mentee.
     * @return int Remaining requests, never below zero.
     */
    public function remaining(User $user): int;

    /**
     * Diamond one "Rapikan dengan AI" / "Minta bantuan AI" request costs (0 = free).
     */
    public function diamondCost(): int;

    /**
     * Draft (M3) or prepare material (M4) for a Langkah 2/3 question.
     *
     * @param  User  $user  The mentee.
     * @param  string  $key  Question key.
     * @return JourneyAiDraft The stored suggestion.
     *
     * @throws JourneyAiException When locked, prerequisites are missing, the quota is used or AI fails.
     */
    public function draftAnswer(User $user, string $key): JourneyAiDraft;

    /**
     * Tidy the mentee's own text for an M2 question.
     *
     * @param  User  $user  The mentee.
     * @param  string  $key  Question key.
     * @param  string  $text  The mentee's text.
     * @return JourneyAiDraft The stored suggestion.
     *
     * @throws JourneyAiException
     */
    public function tidyAnswer(User $user, string $key, string $text): JourneyAiDraft;

    /**
     * Tidy and sort the mentee's own story for any STAR+L part: text for this part, moved text for LATER parts in
     * facts.carry, earlier-part content dropped.
     *
     * @param  User  $user  The mentee.
     * @param  JourneyExperience  $experience  The experience.
     * @param  string  $part  Part key.
     * @param  string  $text  The mentee's text.
     * @return JourneyAiDraft The stored suggestion.
     *
     * @throws JourneyAiException
     */
    public function tidyExperiencePart(User $user, JourneyExperience $experience, string $part, string $text): JourneyAiDraft;

    /**
     * The mentee used a sorted tidy as the base of their answer: keep its moved text as "carry" drafts of the later
     * parts (journey_ai_drafts kind carry, never an answer). No AI call, no Diamond.
     *
     * @return array<int, string> The parts that received moved text.
     */
    public function keepCarriedParts(User $user, JourneyExperience $experience, JourneyAiDraft $draft): array;

    /**
     * The newest moved text waiting for a STAR+L part of this experience, or null.
     */
    public function carriedDraft(User $user, JourneyExperience $experience, string $part): ?JourneyAiDraft;

    /**
     * Draft one essay block from the mentee's Profil Diri answers.
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The mentee's application.
     * @param  string  $block  Block key from config('journey.essay.blocks').
     * @return JourneyAiDraft The stored suggestion.
     *
     * @throws JourneyAiException
     */
    public function draftEssayBlock(User $user, ScholarshipApplication $application, string $block): JourneyAiDraft;

    /**
     * Tidy an essay block the mentee wrote.
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The mentee's application.
     * @param  string  $block  Block key.
     * @param  string  $text  The mentee's text.
     * @return JourneyAiDraft The stored suggestion.
     *
     * @throws JourneyAiException
     */
    public function tidyEssayBlock(User $user, ScholarshipApplication $application, string $block, string $text): JourneyAiDraft;

    /**
     * Whether "Isi dengan AI" for the whole essay is open: every experience written, jagoan picked, benang merah
     * filled.
     *
     * @param  User  $user  The mentee.
     * @return array{ok: bool, missing: array<int, string>, links: array<int, array{label: string, url: string}>}
     */
    public function fullEssayReadiness(User $user): array;

    /**
     * Draft the whole essay from the mentee's own facts, following the essay research rules. Stored as a draft
     * with a paraphrase checklist; never as the mentee's essay.
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The mentee's Jalur.
     * @return JourneyAiDraft The draft.
     *
     * @throws JourneyAiException When it is not open yet, the quota is used up or the model fails.
     */
    public function draftFullEssay(User $user, ScholarshipApplication $application): JourneyAiDraft;
}
