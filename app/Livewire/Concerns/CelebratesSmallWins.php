<?php

namespace App\Livewire\Concerns;

/**
 * Small wins (revisi 2026-12-04 malam): after a save, a check or a finished step the component sends a short
 * celebratory line that resources/js/small-win.js shows as a pill, also across a wire:navigate redirect.
 * Big wins (revisi 2026-12-05) open the full-screen celebration of resources/js/celebrate.js.
 */
trait CelebratesSmallWins
{
    /**
     * Celebrate a bit of progress.
     *
     * @param  string  $text  Short, friendly line in Bahasa Indonesia ("kamu").
     */
    protected function smallWin(string $text): void
    {
        $this->dispatch('small-win', text: $text);
    }

    /**
     * Open the full-screen, game-like celebration after a long task (never for scores).
     *
     * @param  string  $title  Big line, e.g. "Pengalaman ke-3 masuk!".
     * @param  array<int, string>  $lines  Up to three short personal lines.
     * @param  string  $badge  trophy | star | gift | fire | sparkles.
     * @param  string|null  $cta  Button label.
     */
    protected function celebrate(string $title, array $lines = [], string $badge = 'trophy', ?string $cta = null): void
    {
        $this->dispatch('celebrate', title: $title, lines: array_values(array_slice($lines, 0, 3)), badge: $badge, cta: $cta ?? __('Gas lanjut!'));
    }

    /**
     * Celebrate on the next full page load (a redirect with navigate: false, e.g. a finished test going to its
     * result page). The layout renders the flashed data in partials/celebrate-flash and celebrate.js opens it.
     *
     * @param  string  $title  Big line.
     * @param  array<int, string>  $lines  Up to three short personal lines.
     * @param  string  $badge  trophy | star | gift | fire | sparkles.
     * @param  string|null  $cta  Button label.
     */
    protected function celebrateNextPage(string $title, array $lines = [], string $badge = 'trophy', ?string $cta = null): void
    {
        session()->flash('celebrate', [
            'title' => $title,
            'lines' => array_values(array_slice($lines, 0, 3)),
            'badge' => $badge,
            'cta' => $cta ?? __('Gas lanjut!'),
        ]);
    }
}
