{{-- CEO dashboard "Keluhan & kebutuhan" (App\Filament\Widgets\IssueBoard): two tabs with counts, rows by priority with a count badge, click a row for its detail, admin link and the suggested fix (App\Support\IssuePlaybook, revisi 2026-12-09). Folded until opened; the heading carries the counts. --}}
@php
    $high = count(array_filter($issues['keluhan'], fn (array $item): bool => ($item['severity'] ?? '') === 'tinggi'));
    $heading = 'Keluhan & kebutuhan · '.count($issues['keluhan']).' keluhan'.($high > 0 ? ' ('.$high.' prioritas tinggi)' : '').' · '.count($issues['kebutuhan']).' kebutuhan';
@endphp
<x-filament-widgets::widget>
    <style>
        .ski2 { display: grid; gap: .7rem; }
        .ski2-tabs { display: inline-flex; padding: 2px; border-radius: 9999px; background: #f4f4f5; justify-self: start; }
        .ski2-tabs button { font-size: .8rem; padding: .3rem .85rem; border: 0; border-radius: 9999px; background: none; color: #52525b; cursor: pointer; }
        .ski2-tabs button[aria-pressed="true"] { background: #fff; color: #18181b; font-weight: 700; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
        .ski2-item { border: 1px solid #e4e4e7; border-radius: .8rem; background: #fff; }
        .ski2-row { display: grid; grid-template-columns: .7rem 1fr auto; gap: .7rem; align-items: center; width: 100%; text-align: left; padding: .65rem .9rem; border: 0; background: none; cursor: pointer; }
        .ski2-dot { width: .6rem; height: .6rem; border-radius: 9999px; }
        .ski2-title { font-weight: 600; font-size: .875rem; color: #18181b; }
        .ski2-meta { font-size: .72rem; color: #71717a; }
        .ski2-count { font-weight: 800; font-variant-numeric: tabular-nums; color: #18181b; }
        .ski2-detail { padding: 0 .9rem .75rem 2.3rem; font-size: .8rem; color: #3f3f46; }
        .ski2-detail a { color: #2f6fde; font-weight: 600; }
        .ski2-note { font-size: .75rem; color: #71717a; }
        .ski2-fix { margin-top: .5rem; padding: .55rem .7rem; border-radius: .6rem; background: #ecfdf5; color: #065f46; }
    </style>

    <x-filament::section :heading="$heading" collapsible collapsed data-test="issue-board">
        <div class="ski2" x-data="{ tab: 'keluhan', open: null }">
            <div class="ski2-tabs" role="group">
                <button type="button" x-on:click="tab = 'keluhan'; open = null" x-bind:aria-pressed="tab === 'keluhan'">Keluhan {{ count($issues['keluhan']) }}</button>
                <button type="button" x-on:click="tab = 'kebutuhan'; open = null" x-bind:aria-pressed="tab === 'kebutuhan'">Kebutuhan {{ count($issues['kebutuhan']) }}</button>
            </div>

            @foreach (['keluhan', 'kebutuhan'] as $kind)
                <div class="ski2" x-show="tab === '{{ $kind }}'" @if ($kind !== 'keluhan') x-cloak @endif>
                    @forelse ($issues[$kind] as $item)
                        @php $id = (string) ($item['id'] ?? $loop->index); @endphp
                        <div class="ski2-item">
                            <button type="button" class="ski2-row" x-on:click="open = open === @js($id) ? null : @js($id)">
                                <span class="ski2-dot" style="background: {{ match ($item['severity'] ?? 'sedang') { 'tinggi' => '#dc2626', 'rendah' => '#a1a1aa', default => '#d97706' } }}"></span>
                                <span>
                                    <span class="ski2-title">{{ $item['title'] ?? '' }}</span><br>
                                    <span class="ski2-meta">{{ collect([$item['source'] ?? null, $item['category'] ?? null, $item['page'] ?? null])->filter()->implode(' · ') }}</span>
                                </span>
                                <span class="ski2-count">{{ number_format((int) ($item['count'] ?? 1), 0, ',', '.') }}×</span>
                            </button>
                            <div class="ski2-detail" x-show="open === @js($id)" x-cloak>
                                {{ $item['detail'] ?? '' }}
                                @if (! empty($item['link']))
                                    · <a href="{{ $item['link'] }}">Buka</a>
                                @endif
                                @php $fix = \App\Support\IssuePlaybook::for($item); @endphp
                                <div class="ski2-fix" data-test="issue-fix">
                                    <b>Saran solusi:</b> {{ $fix['action'] }}
                                    @if ($fix['link'] !== null)
                                        <a href="{{ $fix['link'] }}">{{ $fix['label'] }} →</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="ski2-note">0 {{ $kind }}</div>
                    @endforelse
                </div>
            @endforeach

            <div class="ski2-note" data-test="ai-autofix-note">📝 Catatan: AI yang memperbaiki keluhan otomatis · belum dibuat</div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
