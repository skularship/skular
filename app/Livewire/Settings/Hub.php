<?php

namespace App\Livewire\Settings;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Pengaturan" (route settings.hub), the third main menu (revisi 2026-12-04): everything that is not the
 * five-Langkah path or the scholarships, grouped as a short list (Profil Diri & CV, extra practice, documents and
 * plan, help, account). Links only; each destination keeps its own rules (Pro features, Premium switch).
 */
#[Title('Pengaturan')]
class Hub extends Component
{
    /**
     * Render the menu list.
     *
     * @return View The livewire.settings.hub view.
     */
    public function render(): View
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return view('livewire.settings.hub', [
            'user' => $user,
            'groups' => $this->groups($user),
        ]);
    }

    /**
     * The grouped menu rows; Vault and Paket only while Premium is switched on, the admin panel only for staff.
     *
     * @return array<int, array{key: string, title: string, rows: array<int, array{label: string, note: string, url: string, icon: string, grad: string, test: string}>}>
     */
    private function groups(User $user): array
    {
        $groups = [
            [
                'key' => 'kamu',
                'title' => __('Tentang kamu'),
                'rows' => [
                    ['label' => __('Profil Diri'), 'note' => __('Jenjang, IPK, dan target studimu'), 'url' => route('profiling'), 'icon' => 'user-circle', 'grad' => 'sk-grad-sunrise', 'test' => 'profiling'],
                    ['label' => __('Ringkasan ceritaku'), 'note' => __('Hasil lima langkah, siap dipakai di esai'), 'url' => route('profile.self'), 'icon' => 'book-open', 'grad' => 'sk-grad-coral', 'test' => 'profile-self'],
                    ['label' => __('CV Saya'), 'note' => __('Data diri yang rapi dalam satu halaman'), 'url' => route('cv.show'), 'icon' => 'document-text', 'grad' => 'sk-grad-ocean', 'test' => 'cv'],
                ],
            ],
            [
                'key' => 'latihan',
                'title' => __('Latihan tambahan'),
                'rows' => [
                    ['label' => __('Try Out IELTS'), 'note' => __('Simulasi empat subtes, estimasi latihan'), 'url' => route('tryout.index'), 'icon' => 'academic-cap', 'grad' => 'sk-grad-leaf', 'test' => 'tryout'],
                    ['label' => __('Tes IQ Latihan'), 'note' => __('Latihan soal berwaktu, bukan tes resmi'), 'url' => route('iq.index'), 'icon' => 'puzzle-piece', 'grad' => 'sk-grad-ocean', 'test' => 'iq'],
                    ['label' => __('Event'), 'note' => __('Webinar, kelas, dan rekamannya'), 'url' => route('events.index'), 'icon' => 'video-camera', 'grad' => 'sk-grad-coral', 'test' => 'events'],
                ],
            ],
        ];

        if (config('pricing.enabled')) {
            $groups[] = [
                'key' => 'paket',
                'title' => __('Dokumen dan paket'),
                'rows' => [
                    ['label' => __('Vault Dokumen'), 'note' => __('Sekali unggah, dipakai di semua beasiswa'), 'url' => route('vault.index'), 'icon' => 'folder', 'grad' => 'sk-grad-sunrise', 'test' => 'vault'],
                    ['label' => __('Paket dan Tagihan'), 'note' => __('Status Pro dan riwayat bayar'), 'url' => route('payment.index'), 'icon' => 'star', 'grad' => 'sk-grad-leaf', 'test' => 'payment'],
                ],
            ];
        }

        $help = [
            ['label' => __('Panduan'), 'note' => __('Ulangi tur tiap halaman'), 'url' => route('guide.index'), 'icon' => 'question-mark-circle', 'grad' => 'sk-grad-ocean', 'test' => 'guide'],
            ['label' => __('Bantuan'), 'note' => __('Ada kendala? Kabari tim Skular'), 'url' => route('support.index'), 'icon' => 'lifebuoy', 'grad' => 'sk-grad-coral', 'test' => 'support'],
            ['label' => __('Akun dan keamanan'), 'note' => __('Nama, email, dan kata sandi'), 'url' => route('profile.edit'), 'icon' => 'lock-closed', 'grad' => 'sk-grad-leaf', 'test' => 'account'],
        ];

        if ($user->canAccessPanel(filament()->getPanel('admin'))) {
            $help[] = ['label' => __('Panel Admin'), 'note' => __('Khusus tim Skular'), 'url' => route('filament.admin.pages.dashboard'), 'icon' => 'shield-check', 'grad' => 'sk-grad-sunrise', 'test' => 'admin'];
        }

        $groups[] = ['key' => 'akun', 'title' => __('Bantuan dan akun'), 'rows' => $help];

        return $groups;
    }
}
