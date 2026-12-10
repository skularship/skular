{{-- Admin Beasiswa editor (revisi 2026-12-10, Farhan: "form edit hampir seperti tampilan user, preview + edit
     sekaligus"): a live "Pratinjau mentee" card next to the form. It reads the unsaved form state from $wire.data
     (Alpine, no server round trip), so every keystroke shows how the mentee will see the info and the stages.
     Used as a Filament schema View in ScholarshipForm. --}}
@php
    $record = $getRecord();
    $level_labels = collect(\App\Enums\EducationLevel::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])->all();
    $funding_labels = collect(\App\Enums\FundingType::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])->all();
    $kind_labels = collect(\App\Enums\ScholarshipStepKind::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()])->all();
@endphp

<style>
    .skp { position: sticky; top: 5rem; display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.75rem; }
    .skp-row { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; }
    .skp-head { font-size: 0.875rem; font-weight: 600; }
    .skp-link { font-weight: 600; color: #277c93; }
    .skp-card { overflow: hidden; border-radius: 1rem; border: 1px solid rgba(127,127,127,0.25); background: #fff; color: #1b1b18; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
    .skp-hero { display: flex; align-items: flex-start; gap: 0.75rem; padding: 1rem; background: linear-gradient(135deg, #e3f1f3, #fdf1cd); }
    .skp-logo { display: grid; place-items: center; flex-shrink: 0; width: 2.75rem; height: 2.75rem; border-radius: 0.75rem; background: #fff; object-fit: contain; padding: 0.25rem; color: #277c93; box-shadow: 0 0 0 1px rgba(0,0,0,0.08); }
    .skp-title { font-size: 1rem; line-height: 1.3; font-weight: 700; }
    .skp-sub, .skp-muted { color: #6b6b66; }
    .skp-pills { display: flex; flex-wrap: wrap; gap: 0.25rem; margin-top: 0.375rem; }
    .skp-pill { border-radius: 9999px; background: #fff; padding: 0.125rem 0.5rem; font-size: 0.6875rem; font-weight: 600; box-shadow: 0 0 0 1px rgba(0,0,0,0.08); }
    .skp-facts { display: grid; grid-template-columns: 1fr 1fr; gap: 1px; background: rgba(127,127,127,0.15); }
    .skp-facts > div { background: #fff; padding: 0.75rem; }
    .skp-strong { font-weight: 600; }
    .skp-sec { display: flex; flex-direction: column; gap: 0.5rem; padding: 1rem; }
    .skp-line { border-top: 1px solid rgba(127,127,127,0.15); }
    .skp-label { font-weight: 700; }
    .skp-list { display: flex; flex-direction: column; gap: 0.375rem; }
    .skp-item { display: flex; align-items: flex-start; gap: 0.5rem; }
    .skp-col { display: flex; flex-direction: column; }
    .skp-box { flex-shrink: 0; width: 0.875rem; height: 0.875rem; margin-top: 1px; border-radius: 0.25rem; border: 1px solid #c9c9c4; }
    .skp-req { font-size: 0.625rem; font-weight: 600; color: #c2410c; }
    .skp-after { font-size: 0.625rem; font-weight: 600; color: #b7791f; }
    .skp-num { display: grid; place-items: center; flex-shrink: 0; width: 1.25rem; height: 1.25rem; border-radius: 9999px; background: #277c93; font-size: 0.625rem; font-weight: 700; color: #fff; }
    .skp-empty, .skp-foot, .skp-hint { color: #9a9a94; }
    .skp-foot { border-top: 1px solid rgba(127,127,127,0.15); padding: 0.5rem 1rem; font-size: 0.625rem; }
    .skp-hint { font-size: 0.6875rem; }
</style>

<div
    class="skp"
    x-data="{
        levels: @js($level_labels),
        fundings: @js($funding_labels),
        kinds: @js($kind_labels),
        get d() { return $wire.data ?? {} },
        list(value) { return value ? Object.values(value) : [] },
        level(value) { return this.levels[value] ?? value ?? '' },
        date(value) {
            if (! value) return '';
            const parsed = new Date(value);
            return isNaN(parsed) ? value : parsed.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        },
        money(value) { return value ? 'Rp' + Number(value).toLocaleString('id-ID') : '' },
    }"
    data-test="scholarship-mentee-preview"
>
    <div class="skp-row">
        <p class="skp-head">Pratinjau mentee</p>
        @if ($record)
            <a href="{{ route('scholarships.show', $record) }}" target="_blank" rel="noopener" class="skp-link">Buka halaman asli</a>
        @endif
    </div>

    <div class="skp-card">
        <div class="skp-hero">
            @if ($record?->logo_path)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->logo_path) }}" alt="" class="skp-logo" />
            @else
                <span class="skp-logo"><x-filament::icon icon="heroicon-o-academic-cap" style="width:1.5rem;height:1.5rem" /></span>
            @endif
            <div style="min-width:0">
                <p class="skp-title" x-text="d.scholarship_name || 'Nama beasiswa'"></p>
                <p class="skp-sub" x-text="d.institution || 'Penyelenggara'"></p>
                <div class="skp-pills">
                    <span class="skp-pill" x-show="d.level" x-text="level(d.level)"></span>
                    <span class="skp-pill" x-show="d.location" x-text="d.location"></span>
                    <span class="skp-pill" x-show="d.funding_type" x-text="fundings[d.funding_type] ?? d.funding_type"></span>
                </div>
            </div>
        </div>

        <dl class="skp-facts">
            <div>
                <dt class="skp-muted">Dana</dt>
                <dd class="skp-strong" x-text="d.funding_summary || money(d.benefit_value) || '-'"></dd>
            </div>
            <div>
                <dt class="skp-muted">Tutup</dt>
                <dd class="skp-strong" x-text="date(d.closing_date) || 'Belum ada kabar'"></dd>
            </div>
            <div>
                <dt class="skp-muted">Min. IPK / rapor</dt>
                <dd class="skp-strong" x-text="[d.minimum_value, d.minimum_report].filter(Boolean).join(' / ') || '-'"></dd>
            </div>
            <div>
                <dt class="skp-muted">Usia maks.</dt>
                <dd class="skp-strong" x-text="d.maximum_age ? d.maximum_age + ' tahun' : '-'"></dd>
            </div>
        </dl>

        <div class="skp-sec">
            <p class="skp-label">Berkas <span class="skp-muted" x-text="'(' + list(d.research_documents).length + ')'"></span></p>
            <ul class="skp-list">
                <template x-for="(doc, index) in list(d.research_documents).slice(0, 8)" :key="index">
                    <li class="skp-item">
                        <span class="skp-box"></span>
                        <span x-text="doc.name || 'Berkas baru'"></span>
                        <span class="skp-req" x-show="doc.required">wajib</span>
                    </li>
                </template>
                <li class="skp-empty" x-show="list(d.research_documents).length === 0">Belum ada berkas.</li>
            </ul>
        </div>

        <div class="skp-sec skp-line">
            <p class="skp-label">Tahapan seleksi</p>
            <ol class="skp-list">
                <template x-for="(step, index) in list(d.steps)" :key="index">
                    <li class="skp-item">
                        <span class="skp-num" x-text="index + 1"></span>
                        <span class="skp-col">
                            <span class="skp-strong" x-text="step.title || kinds[step.kind] || 'Tahap baru'"></span>
                            <span class="skp-muted" x-show="step.timing" x-text="step.timing"></span>
                            <span class="skp-after" x-show="step.after_submit">setelah kirim</span>
                        </span>
                    </li>
                </template>
                <li class="skp-empty" x-show="list(d.steps).length === 0">Belum ada tahapan. Mentee melihat "Cek Tahap Seleksi".</li>
            </ol>
        </div>

        <p class="skp-foot">Skular tidak berafiliasi dengan penyelenggara.</p>
    </div>
    <p class="skp-hint">Berubah langsung saat kamu mengetik. Tekan Simpan agar mentee melihatnya.</p>
</div>
