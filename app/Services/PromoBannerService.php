<?php

namespace App\Services;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\EventServiceInterface;
use App\Contracts\PremiumShowcaseServiceInterface;
use App\Contracts\PricingServiceInterface;
use App\Contracts\PromoBannerServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\TryoutCatalogServiceInterface;
use App\Data\PriceQuote;
use App\Enums\TryoutAttemptStatus;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Builds the promo slides shown next to the bell, inside the bell panel and as the sidebar card (revisi 2026-12-07,
 * diperluas 2026-12-05 agar beragam). Every claim is true and personal: Lucky Draw and the Pro saving only while
 * premium is on and the mentee is not Pro (real top percent from config('voucher.spin_weights'), real saving from
 * PricingService); the next event the mentee may join; Try Out / Tes IQ invitations only until the mentee tried
 * them; free Pilihanku slots from the plan limit; the Diamond balance only when there is one; testimonials only
 * from active, permitted rows; the quiz game and Arena always.
 */
class PromoBannerService implements PromoBannerServiceInterface
{
    /**
     * Create the service.
     */
    public function __construct(
        private EntitlementServiceInterface $entitlements,
        private PremiumShowcaseServiceInterface $showcase,
        private PricingServiceInterface $pricing,
        private EventServiceInterface $events,
        private TryoutCatalogServiceInterface $tryouts,
        private ScholarshipApplicationServiceInterface $applications,
    ) {}

    /**
     * Display order of the slide kinds: offers first, then things to try, then the voices and games.
     *
     * @var array<string, int>
     */
    private const ORDER = ['gacha' => 0, 'diskon' => 1, 'event' => 2, 'tryout' => 3, 'beasiswa' => 4, 'testimoni' => 5, 'iq' => 6, 'diamond' => 7, 'kuis' => 8, 'arena' => 9];

    /**
     * The slides for a mentee.
     *
     * @param  User  $user  The mentee.
     * @return array<int, array{id: string, kind: string, label: string, title: string, body: string|null, url: string|null, cta: string, icon: string, grad: string, image: string|null}>
     */
    public function slides(User $user): array
    {
        // Pengaturan > "Banner promo" off: no slides anywhere (bell, sidebar, top).
        if ($user->promo_banner_enabled === false) {
            return [];
        }

        $slides = [];
        $sells = $this->entitlements->premiumEnabled() && ! $this->entitlements->isPro($user);

        if ($sells) {
            $top = max(array_keys(array_filter((array) config('voucher.spin_weights', []))) ?: [0]);

            $slides[] = [
                'id' => 'gacha',
                'kind' => 'gacha',
                'label' => (string) __('Lucky Draw'),
                'title' => (string) ($top > 0 ? __('Klaim diskon gacha sampai :p%', ['p' => $top]) : __('Klaim diskon gacha harian')),
                'body' => (string) __(':n kesempatan tiap hari, bisa digabung sama voucher.', ['n' => (int) config('voucher.spins_per_day', 3)]),
                'url' => route('premium').'#voucher',
                'cta' => (string) __('Coba sekarang'),
                'icon' => 'gift',
                'grad' => 'sk-grad-sunrise',
                'image' => null,
            ];
        }

        $slides[] = [
            'id' => 'arena',
            'kind' => 'arena',
            'label' => (string) __('Game baru'),
            'title' => (string) __('Coba Skular Arena'),
            'body' => (string) __('Battle 5 lawan 5 pakai hero orisinal. Menang dapat XP Skular.'),
            'url' => route('game.arena'),
            'cta' => (string) __('Main'),
            'icon' => 'fire',
            'grad' => 'sk-grad-coral',
            'image' => asset('games/previews/arena.jpg'),
        ];

        if ($sells) {
            $best = $this->pricing->quotes()->sortByDesc(fn (PriceQuote $quote): int => (int) $quote->saving_percent)->first();

            if ($best instanceof PriceQuote && (int) $best->saving_percent > 0) {
                $slides[] = $this->slide('diskon', __('Diskon Pro'), __('Pro hemat :p% di paket :name', ['p' => $best->saving_percent, 'name' => $best->name]),
                    $best->is_launching && $best->launching_until !== null
                        ? __('Harga launching sampai :date.', ['date' => $best->launching_until->translatedFormat('j F Y')])
                        : __('Buka pembahasan Try Out, Setoran Berkas, dan kuota AI lebih besar.'),
                    route('premium'), __('Lihat harga'), 'tag', 'sk-grad-dawn');
            }
        }

        $event = $this->events->nextFor($user);

        if ($event !== null) {
            $slides[] = $this->slide('event', __('Event'), Str::limit($event->title, 70),
                $event->starts_at->timezone('Asia/Jakarta')->translatedFormat('l, j F · H.i').' WIB',
                route('events.show', $event), __('Lihat event'), 'calendar-days', 'sk-grad-ocean');
        }

        if ($this->tryouts->published($user)->isNotEmpty()) {
            $tried = $user->tryoutAttempts()->where('status', TryoutAttemptStatus::Completed->value)->exists();
            $slides[] = $tried
                ? $this->slide('tryout', __('Try Out'), __('Coba jenis tes lain'), __('IELTS, TOEFL, SAT, TOEFL ITP, atau Tes Bakat Skolastik. Bandingkan skormu.'), route('tryout.index'), __('Pilih tes'), 'academic-cap', 'sk-grad-leaf')
                : $this->slide('tryout', __('Coba gratis'), __('Coba Try Out pertamamu'), __('Format mirip aslinya, skor estimasi langsung keluar. Gratis.'), route('tryout.index'), __('Mulai'), 'academic-cap', 'sk-grad-leaf');
        }

        $chosen = $user->scholarshipApplications()->count();
        $max = $this->applications->maxSelections($user);

        if ($chosen < $max) {
            $slides[] = $this->slide('beasiswa', __('Pilihanku'), $chosen === 0 ? __('Pilih beasiswa pertamamu') : __('Masih ada :n slot Pilihanku', ['n' => $max - $chosen]),
                __('Centang beasiswa yang cocok, langkahnya langsung disiapkan di Daftar.'), route('scholarships.index'), __('Cari beasiswa'), 'academic-cap', 'sk-grad-mist');
        }

        if (! $user->iqAttempts()->exists()) {
            $slides[] = $this->slide('iq', __('Coba fitur'), __('Tes IQ Latihan'), __('Soal logika berwaktu, mirip tes potensi seleksi beasiswa. Soalnya gratis.'), route('iq.index'), __('Coba'), 'light-bulb', 'sk-grad-leaf');
        }

        if ((int) $user->coin_balance > 0) {
            $slides[] = $this->slide('diamond', __('Diamond'), __('Kamu punya :n Diamond', ['n' => (int) $user->coin_balance]),
                __('Tukar jadi tambahan bantuan AI, atau ulangi paket Try Out.'), route('diamond.index'), __('Tukar'), 'sparkles', 'sk-grad-sunrise');
        }

        $slides[] = $this->slide('kuis', __('Game 2 menit'), __('Benar atau Mitos?'), __('Tebak fakta seputar beasiswa, langsung tahu alasannya.'), route('game.index'), __('Main'), 'puzzle-piece', 'sk-grad-coral');

        foreach ($this->showcase->testimonials(3) as $index => $testimonial) {
            $slides[] = [
                'id' => 'testimoni-'.$index,
                'kind' => 'testimoni',
                'label' => (string) __('Kata mereka'),
                'title' => '"'.Str::limit($testimonial['quote'], 90).'"',
                'body' => trim($testimonial['name'].($testimonial['context'] ? ' · '.$testimonial['context'] : '')),
                'url' => $sells ? route('premium').'#testimoni' : null,
                'cta' => (string) __('Lihat cerita lain'),
                'icon' => 'chat-bubble-left-right',
                'grad' => 'sk-grad-ocean',
                'image' => null,
            ];
        }

        // Offers first, then things to try, then the voices and the games (stable within a kind).
        usort($slides, fn (array $a, array $b): int => (self::ORDER[$a['kind']] ?? 99) <=> (self::ORDER[$b['kind']] ?? 99));

        return $slides;
    }

    /**
     * One slide without an image.
     *
     * @return array{id: string, kind: string, label: string, title: string, body: string|null, url: string|null, cta: string, icon: string, grad: string, image: string|null}
     */
    private function slide(string $kind, string $label, string $title, ?string $body, ?string $url, string $cta, string $icon, string $grad): array
    {
        return ['id' => $kind, 'kind' => $kind, 'label' => $label, 'title' => $title, 'body' => $body, 'url' => $url, 'cta' => $cta, 'icon' => $icon, 'grad' => $grad, 'image' => null];
    }
}
