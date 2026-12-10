<?php

namespace App\Contracts;

/**
 * AI eval set (P4 2026-12-08, objektif 5 "AI sesuai ekspektasi"): fixed cases per agent in database/data/ai-eval/*.json,
 * run against the configured model before a release (`php artisan ai:eval`), with deterministic checks (wording,
 * length, no new numbers, berkas/tahapan only from the source). The model always comes from config/ai.php.
 */
interface AiEvalServiceInterface
{
    /**
     * Agents that have a runner.
     */
    public const AGENTS = ['live_mentor', 'journey_tidy', 'scholarship_research'];

    /**
     * Every case, optionally of one agent.
     *
     * @param  string|null  $agent  One of AGENTS, or null for all.
     * @return list<array<string, mixed>> Cases with their "agent" key.
     */
    public function cases(?string $agent = null): array;

    /**
     * Problems with the shape of the case files (unknown agent, missing fields, unknown check), empty = valid.
     *
     * @return list<string>
     */
    public function validate(): array;

    /**
     * Run one case against the model and check the answer. A model error counts as a failed case.
     *
     * @param  array<string, mixed>  $case  One case from cases().
     * @return array{id: string, agent: string, passed: bool, failures: list<string>, output: string, seconds: float}
     */
    public function run(array $case): array;

    /**
     * Check an answer against the case's checks, without calling any model.
     *
     * @param  array<string, mixed>  $case  One case from cases().
     * @param  string|array<string, mixed>  $output  Text answer, or the structured payload (research).
     * @return list<string> Failed checks in Indonesian, empty = passed.
     */
    public function check(array $case, string|array $output): array;
}
