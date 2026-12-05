<?php

namespace App\Livewire\Practice;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\TryoutCatalogServiceInterface;
use App\Enums\TryoutExamType;
use App\Models\Tryout;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Latihan" (route practice.index, revisi 2026-12-05): one page with every timed practice of the app (one card per
 * Try Out exam, IELTS/TOEFL/SAT/TOEFL ITP/TBS, each opening its packages; Tes IQ Latihan), the learning game and the tests per scholarship that come later. Links only; each
 * destination keeps its own rules (attempt limits, Pro review, disclaimers).
 */
#[Title('Latihan')]
class Hub extends Component
{
    /**
     * Render the practice cards.
     *
     * @return View The livewire.practice.hub view.
     */
    public function render(EntitlementServiceInterface $entitlements, TryoutCatalogServiceInterface $catalog): View
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $packages = $catalog->published($user)->countBy(fn (Tryout $tryout): string => $tryout->exam_type->value)->all();

        return view('livewire.practice.hub', [
            'cards' => [...$this->tryoutCards($packages), ...$this->cards()],
            'has_review' => $entitlements->can($user, 'tryout_review'),
        ]);
    }

    /**
     * One card per enabled Try Out exam (IELTS, TOEFL iBT, SAT, TOEFL ITP, Tes Bakat Skolastik); the card opens the
     * Try Out page filtered to that exam, where its packages are listed.
     *
     * @param  array<string, int>  $packages  Published packages per exam type value.
     * @return array<int, array{key: string, title: string, note: string, example: string, url: string|null, icon: string, grad: string, tag: string}>
     */
    private function tryoutCards(array $packages): array
    {
        $copy = [
            'ielts' => [__('Listening, Reading, Writing, Speaking. Pakai timer kayak hari H.'), __('Contoh hasil: estimasi band per subtes plus catatan apa yang perlu kamu latih.'), 'sk-grad-ocean', __('Tes bahasa')],
            'toefl' => [__('Format baru 2026: Reading, Listening, Writing, Speaking dengan skor band 1-6.'), __('Contoh hasil: band per subtes dan bagian mana yang masih bocor.'), 'sk-grad-coral', __('Tes bahasa')],
            'sat' => [__('Reading and Writing plus Math, format digital. Buat kamu yang incar kampus luar negeri.'), __('Contoh hasil: estimasi skor 400-1600 dan topik Math yang perlu diulang.'), 'sk-grad-dawn', __('Tes masuk kampus')],
            'toefl_itp' => [__('Listening, Structure, Reading. Sering diminta beasiswa dalam negeri dan kampus.'), __('Contoh hasil: estimasi skor 310-677 dan subtes terlemahmu.'), 'sk-grad-mist', __('Tes bahasa')],
            'tbs' => [__('Verbal, Kuantitatif, Penalaran. Mirip tes bakat di seleksi beasiswa.'), __('Contoh hasil: skor 0-100 per subtes dan pola soal yang sering salah.'), 'sk-grad-leaf', __('Tes potensi')],
        ];

        $cards = [];

        foreach (TryoutExamType::cases() as $exam) {
            if (! $exam->isEnabled()) {
                continue;
            }

            [$note, $example, $grad, $tag] = $copy[$exam->value] ?? [__('Simulasi lengkap dengan timer.'), '', 'sk-grad-ocean', __('Try Out')];
            $count = (int) ($packages[$exam->value] ?? 0);

            $cards[] = [
                'key' => 'tryout-'.$exam->value,
                'title' => __('Try Out :exam', ['exam' => $exam->getLabel()]),
                'note' => $note,
                'example' => $count > 0 ? $example : __('Paket soal lagi kami siapkan.'),
                'url' => $count > 0 ? route('tryout.index', ['ujian' => $exam->value]) : null,
                'icon' => 'academic-cap',
                'grad' => $grad,
                'tag' => $count > 0 ? trans_choice(':n paket|:n paket', $count, ['n' => $count]) : __('Segera hadir'),
            ];
        }

        return $cards;
    }

    /**
     * The practice cards in display order; "soon" cards have no link yet.
     *
     * @return array<int, array{key: string, title: string, note: string, example: string, url: string|null, icon: string, grad: string, tag: string}>
     */
    private function cards(): array
    {
        return [
            [
                'key' => 'iq',
                'title' => __('Tes IQ Latihan'),
                'note' => __('Soal logika berwaktu, mirip tes potensi di seleksi beasiswa.'),
                'example' => __('Contoh hasil: jumlah benar per subtes, mana yang kuat dan mana yang perlu diasah.'),
                'url' => route('iq.index'),
                'icon' => 'light-bulb',
                'grad' => 'sk-grad-leaf',
                'tag' => __('Tes potensi'),
            ],
            [
                'key' => 'game',
                'title' => __('Game: Benar atau Mitos?'),
                'note' => __('Tebak fakta seputar beasiswa. Satu ronde cuma dua menit.'),
                'example' => __('Contoh: "IELTS berlaku dua tahun" itu benar. Kamu jawab, langsung tahu alasannya.'),
                'url' => route('game.index'),
                'icon' => 'puzzle-piece',
                'grad' => 'sk-grad-dawn',
                'tag' => __('Santai'),
            ],
            [
                'key' => 'khusus',
                'title' => __('Tes khusus beasiswa'),
                'note' => __('Latihan tes per beasiswa, misalnya tes skolastik dan wawasan kebangsaan.'),
                'example' => __('Lagi kami siapkan. Nanti muncul di sini dan di kabar lonceng kanan atas.'),
                'url' => null,
                'icon' => 'clipboard-document-check',
                'grad' => 'sk-grad-mist',
                'tag' => __('Segera hadir'),
            ],
        ];
    }
}
