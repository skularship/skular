<?php

namespace App\Livewire\Concerns;

/**
 * Small wins (revisi 2026-12-04 malam): after a save, a check or a finished step the component sends a short
 * celebratory line that resources/js/small-win.js shows as a pill, also across a wire:navigate redirect.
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
}
