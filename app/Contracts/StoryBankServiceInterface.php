<?php

namespace App\Contracts;

use App\Models\JourneyExperience;
use App\Models\User;

/**
 * Bank cerita (revisi 2026-12-11, Farhan): the Kenali Diri story material as one overview page (the ordered steps from
 * experiences to the contribution plan, with what each holds) and the "Profil Diri ala Skular" document built only
 * from what the mentee saved. Nothing here writes or calls AI.
 */
interface StoryBankServiceInterface
{
    /**
     * The ordered story steps with their status and a short look at what is inside.
     *
     * @param  User  $user  The signed-in mentee; only their own answers are read.
     * @return array{percent: int, done: int, total: int, steps: list<array{key: string, number: int, title: string, subtitle: string, icon: string, done: bool, started: bool, optional: bool, meta: string, preview: list<array{label: string, text: string}>, url: string, cta: string}>, champions: list<array{name: string, meta: string, experience: JourneyExperience}>, has_content: bool}
     */
    public function overview(User $user): array;

    /**
     * Everything the printable profile shows; empty parts are left out by the view.
     *
     * @param  User  $user  The signed-in mentee; only their own answers are read.
     * @return array{name: string, initials: string, tags: list<string>, direction: string, thread: list<array{label: string, text: string}>, ikigai: list<array{label: string, text: string}>, strengths: list<array{label: string, text: string}>, champions: list<array{title: string, meta: string, category: string, situation: string, action: string, result: string, lesson: string}>, others: list<array{title: string, meta: string}>, contribution: array{solution: string, smart: list<array{label: string, text: string}>}|null, date: string}
     */
    public function document(User $user): array;
}
