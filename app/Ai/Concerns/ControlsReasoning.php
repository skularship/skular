<?php

namespace App\Ai\Concerns;

use Laravel\Ai\Enums\Lab;

/**
 * Turns off the model's hidden reasoning on OpenRouter unless config('ai.reasoning.enabled') is on (QC 2026-12-05).
 * Live measurements: the same request took 32 s with ~5.600 hidden reasoning tokens and 5-8 s without, so with
 * reasoning on the 40-60 s request budgets were hit at random. The model itself still comes from config/ai.php.
 */
trait ControlsReasoning
{
    /**
     * Provider options sent with every prompt of this agent.
     *
     * @return array<string, mixed>
     */
    public function providerOptions(Lab|string $provider): array
    {
        $driver = $provider instanceof Lab ? $provider->value : $provider;

        if ($driver !== Lab::OpenRouter->value || (bool) config('ai.reasoning.enabled', false)) {
            return [];
        }

        return ['reasoning' => ['enabled' => false]];
    }
}
