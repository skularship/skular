<?php

namespace App\Services;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\PremiumShowcaseServiceInterface;
use App\Contracts\PromoBannerServiceInterface;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Builds the promo slides (revisi 2026-12-07). Every claim is true: the Lucky Draw slide only while premium is on
 * and the mentee is not Pro, with the real top percent from config('voucher.spin_weights'); testimonials only from
 * active, permitted rows (PremiumShowcaseService); Arena always, with its recorded preview.
 */
class PromoBannerService implements PromoBannerServiceInterface
{
    /**
     * Create the service.
     */
    public function __construct(
        private EntitlementServiceInterface $entitlements,
        private PremiumShowcaseServiceInterface $showcase,
    ) {}

    /**
     * The slides for a mentee.
     *
     * @param  User  $user  The mentee.
     * @return array<int, array{id: string, kind: string, label: string, title: string, body: string|null, url: string|null, cta: string, icon: string, grad: string, image: string|null}>
     */
    public function slides(User $user): array
    {
        $slides = [];
        $sells = $this->entitlements->premiumEnabled() && ! $this->entitlements->isPro($user);

        if ($sells) {
            $top = max(array_keys(array_filter((array) config('voucher.spin_weights', []))) ?: [0]);

            $slides[] = [
                'id' => 'gacha',
                'kind' => 'gacha',
                'label' => __('Lucky Draw'),
                'title' => $top > 0 ? __('Klaim diskon gacha sampai :p%', ['p' => $top]) : __('Klaim diskon gacha harian'),
                'body' => __(':n kesempatan tiap hari, bisa digabung sama voucher.', ['n' => (int) config('voucher.spins_per_day', 3)]),
                'url' => route('premium').'#voucher',
                'cta' => __('Coba sekarang'),
                'icon' => 'gift',
                'grad' => 'sk-grad-sunrise',
                'image' => null,
            ];
        }

        $slides[] = [
            'id' => 'arena',
            'kind' => 'arena',
            'label' => __('Game baru'),
            'title' => __('Coba Skular Arena'),
            'body' => __('Battle 5 lawan 5 pakai hero orisinal. Menang dapat XP Skular.'),
            'url' => route('game.arena'),
            'cta' => __('Main'),
            'icon' => 'fire',
            'grad' => 'sk-grad-coral',
            'image' => asset('games/previews/arena.jpg'),
        ];

        foreach ($this->showcase->testimonials(3) as $index => $testimonial) {
            $slides[] = [
                'id' => 'testimoni-'.$index,
                'kind' => 'testimoni',
                'label' => __('Kata mereka'),
                'title' => '"'.Str::limit($testimonial['quote'], 90).'"',
                'body' => trim($testimonial['name'].($testimonial['context'] ? ' · '.$testimonial['context'] : '')),
                'url' => $sells ? route('premium').'#testimoni' : null,
                'cta' => __('Lihat cerita lain'),
                'icon' => 'chat-bubble-left-right',
                'grad' => 'sk-grad-ocean',
                'image' => null,
            ];
        }

        // The offer first, then the voices, then the game.
        usort($slides, fn (array $a, array $b): int => ['gacha' => 0, 'testimoni' => 1, 'arena' => 2][$a['kind']] <=> ['gacha' => 0, 'testimoni' => 1, 'arena' => 2][$b['kind']]);

        return $slides;
    }
}
