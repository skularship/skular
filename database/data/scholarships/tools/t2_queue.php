<?php
$q = app(App\Contracts\CuratedScholarshipServiceInterface::class)->reviewQueue();
$c = ['curated' => 0, 'similar' => 0, 'none' => 0];
$out = fopen('/tmp/claude-0/s/259968571950/scratchpad/t2data/local_queue.csv', 'w');
foreach ($q as $r) { $c[$r['coverage'] ?? 'none']++; fputcsv($out, [$r['id'], $r['name'], $r['level'], $r['coverage'] ?? 'none', implode(' ', $r['slugs'])], ',', '"', ''); }
echo json_encode($c), "\n";
