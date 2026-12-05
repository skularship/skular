{{-- Try Out disclaimer (config tryout.disclaimer), folded behind a toggle (<x-ui.disclaimer>). Props: align. --}}
@props(['align' => 'center'])

<x-ui.disclaimer :text="config('tryout.disclaimer')" :align="$align" {{ $attributes }} />
