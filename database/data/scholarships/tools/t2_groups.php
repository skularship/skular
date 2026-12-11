<?php
$q = app(App\Contracts\CuratedScholarshipServiceInterface::class)->reviewQueue();
$ids = collect($q)->filter(fn ($r) => ($r['coverage'] ?? 'none') !== 'curated')->pluck('id');
$rows = App\Models\Scholarship::whereIn('id', $ids)->withCount('applications')->get();
$names = collect($q)->pluck("name", "id"); $g = $rows->groupBy(fn ($s) => mb_strtolower(trim((string) $names[$s->id])));
$out = [];
foreach ($g as $k => $list) {
  $out[] = [$list->sum('applications_count'), $names[$list->first()->id], $list->map(fn ($s) => $s->level->value.'#'.$s->id.($s->status->value !== 'active' ? '('.$s->status->value.')' : '').($s->duplicate_of_id ? '(dup'.$s->duplicate_of_id.')' : ''))->implode(' '), $list->pluck('link')->filter()->unique()->implode(' ')];
}
usort($out, fn ($a, $b) => $b[0] <=> $a[0]);
$f = fopen('/tmp/claude-0/s/259968571950/scratchpad/t2data/groups.txt', 'w');
foreach ($out as $o) fwrite($f, implode(' | ', $o)."\n");
echo count($out), " groups\n";
