<?php

namespace App\Livewire\Practice;

use App\Contracts\EntitlementServiceInterface;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Latihan" (route practice.index, revisi 2026-12-05): one page with every timed practice of the app (Try Out
 * IELTS, Tes IQ Latihan), the learning game and the tests per scholarship that come later. Links only; each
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
    public function render(EntitlementServiceInterface $entitlements): View
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return view('livewire.practice.hub', [
            'cards' => $this->cards(),
            'has_review' => $entitlements->can($user, 'tryout_review'),
        ]);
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
                'key' => 'tryout',
                'title' => __('Try Out IELTS'),
                'note' => __('Listening, Reading, Writing, Speaking. Pakai timer kayak hari H.'),
                'example' => __('Contoh hasil: estimasi band per subtes plus catatan apa yang perlu kamu latih.'),
                'url' => route('tryout.index'),
                'icon' => 'academic-cap',
                'grad' => 'sk-grad-ocean',
                'tag' => __('Tes bahasa'),
            ],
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
