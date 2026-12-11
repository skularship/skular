<?php
// Local QA only: mirror the staging rows of the Tugas 2 queue (name, level, status, link) into qa_t2.sqlite.
use App\Models\Scholarship;
$f = fopen('/tmp/claude-0/s/259968571950/scratchpad/t2data/queue.csv', 'r');
$head = fgetcsv($f, null, ",", "\"", "");
Scholarship::query()->update(['duplicate_of_id' => null]);
\Illuminate\Support\Facades\DB::statement("PRAGMA foreign_keys = OFF"); \Illuminate\Support\Facades\DB::table("scholarships")->delete();
$n = 0;
while (($row = fgetcsv($f, null, ",", "\"", "")) !== false) {
    $r = array_combine($head, $row);
    $s = Scholarship::factory()->make(['scholarship_name' => $r['nama'], 'level' => $r['jenjang'], 'status' => $r['status'] === 'active' ? 'active' : ($r['status'] === 'closed' ? 'closed' : $r['status']), 'link' => $r['tautan_resmi'] ?: null]);
    $s->id = (int) $r['id'];
    $s->saveQuietly();
    $n++;
}
echo "imported $n\n";
