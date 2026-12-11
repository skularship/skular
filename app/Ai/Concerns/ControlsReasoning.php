<?php

namespace App\Ai\Concerns;

use Laravel\Ai\Enums\Lab;

/**
 * Keeps OpenRouter calls fast (QC 2026-12-05): turns off the model's hidden reasoning unless
 * config('ai.reasoning.enabled') is on, and asks OpenRouter to route to the fastest host of the same model
 * (config('ai.reasoning.provider_sort'), default throughput) below a price cap (config('ai.reasoning.max_price')). Live measurements: 32 s with ~5.600 hidden reasoning
 * tokens vs 5-8 s without, and a slow host still took 29 s, vs 4-7 s with throughput routing. The model itself
 * still comes from config/ai.php.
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

        if ($driver !== Lab::OpenRouter->value) {
            return [];
        }

        $sort = (string) config('ai.reasoning.provider_sort', 'throughput');

        return array_filter([
            'reasoning' => (bool) config('ai.reasoning.enabled', false) ? null : ['enabled' => false],
            'provider' => array_filter([
                'sort' => in_array($sort, ['throughput', 'latency', 'price'], true) ? $sort : null,
                'max_price' => $this->maxHostPrice(),
            ]) ?: null,
        ]);
    }

    /**
     * Price cap per host (USD per 1M tokens) so throughput routing never picks a host far pricier than an
     * equally fast one (cost check 2026-12-08: blended $0.79/1M vs $0.05/$0.48 on the cheapest fast host).
     *
     * @return array{prompt?: float, completion?: float}
     */
    private function maxHostPrice(): array
    {
        $prices = [];

        foreach (['prompt', 'completion'] as $kind) {
            $value = config("ai.reasoning.max_price.{$kind}");

            if (is_numeric($value) && (float) $value > 0) {
                $prices[$kind] = (float) $value;
            }
        }

        return $prices;
    }
}
