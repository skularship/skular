<?php

namespace App\Data;

use App\Models\JourneyExperience;
use Illuminate\Support\Collection;

/**
 * Everything the Kenali Diri pages and the Beranda need about one mentee's journey.
 *
 * Built once per request by JourneyService::snapshot(); only counts, flags and
 * the mentee's own answers, never another mentee's data.
 */
final readonly class JourneySnapshot
{
    /**
     * @param  Collection<int, JourneyExperience>  $experiences  All experiences, oldest first.
     * @param  int  $complete_count  Experiences with S, T and A filled.
     * @param  Collection<int, JourneyExperience>  $champions  Jagoan in chosen order.
     * @param  array<string, string>  $answers  Question key => saved answer.
     * @param  array{l1: bool, jagoan: bool, l2: bool, l3a: bool, l3b: bool, l5: bool}  $unlocked  Which steps are open.
     * @param  array<string, array{done: int, total: int}>  $step_progress  Answers per step.
     * @param  bool  $l1_done  5 complete experiences and 3-6 Jagoan.
     * @param  bool  $l2_done  Peta diri answered.
     * @param  bool  $l3a_done  Arah answered.
     * @param  bool  $l3b_done  Rencana kontribusi answered.
     * @param  bool  $needs_3b  A chosen scholarship asks for a contribution plan.
     * @param  bool  $profile_complete  Everything needed for Profil Diri is filled.
     * @param  int  $kenali_diri_percent  0-100 across Langkah 1-3A.
     * @param  int  $xp  Total XP.
     * @param  string  $badge  Badge for the XP.
     * @param  int  $streak  Days in a row with progress.
     * @param  array{title: string, note: string, url: string, label: string, icon: string}  $next_action  The one next step.
     */
    public function __construct(
        public Collection $experiences,
        public int $complete_count,
        public Collection $champions,
        public array $answers,
        public array $unlocked,
        public array $step_progress,
        public bool $l1_done,
        public bool $l2_done,
        public bool $l3a_done,
        public bool $l3b_done,
        public bool $needs_3b,
        public bool $profile_complete,
        public int $kenali_diri_percent,
        public int $xp,
        public string $badge,
        public int $streak,
        public array $next_action,
    ) {}

    /**
     * Copy this snapshot with another next step.
     *
     * @param  array{title: string, note: string, url: string, label: string, icon: string}  $next_action  The one next step.
     * @return self The copy.
     */
    public function withNextAction(array $next_action): self
    {
        return new self(
            experiences: $this->experiences,
            complete_count: $this->complete_count,
            champions: $this->champions,
            answers: $this->answers,
            unlocked: $this->unlocked,
            step_progress: $this->step_progress,
            l1_done: $this->l1_done,
            l2_done: $this->l2_done,
            l3a_done: $this->l3a_done,
            l3b_done: $this->l3b_done,
            needs_3b: $this->needs_3b,
            profile_complete: $this->profile_complete,
            kenali_diri_percent: $this->kenali_diri_percent,
            xp: $this->xp,
            badge: $this->badge,
            streak: $this->streak,
            next_action: $next_action,
        );
    }

    /**
     * Get the saved answer of a question, or an empty string.
     *
     * @param  string  $key  Question key.
     * @return string Saved text.
     */
    public function answer(string $key): string
    {
        return $this->answers[$key] ?? '';
    }

    /**
     * Split the Benang merah answer ("Akar: ... Sekarang: ... Arah: ...") into its three parts.
     *
     * @return array<int, array{label: string, text: string}> Akar, Sekarang, Arah.
     */
    public function thread(): array
    {
        return $this->labelledParts($this->answer('benang_merah'), ['Akar', 'Sekarang', 'Arah']);
    }

    /**
     * Split the SMART answer ("S: ... M: ... A: ... R: ... T: ...") into its five parts.
     *
     * @return array<int, array{label: string, text: string}> S, M, A, R, T.
     */
    public function smart(): array
    {
        return $this->labelledParts($this->answer('kontribusi.smart'), ['S', 'M', 'A', 'R', 'T']);
    }

    /**
     * Read "Label: text" parts in order; missing parts are empty.
     *
     * @param  array<int, string>  $labels
     * @return array<int, array{label: string, text: string}>
     */
    private function labelledParts(string $text, array $labels): array
    {
        $parts = [];

        foreach ($labels as $index => $label) {
            $next = $labels[$index + 1] ?? null;
            $pattern = '/(?:^|\s)'.preg_quote($label, '/').':\s*(.*?)(?='.($next !== null ? '\s'.preg_quote($next, '/').':' : '$').')/isu';
            $value = preg_match($pattern, $text, $match) ? trim($match[1]) : '';

            $parts[] = ['label' => $label, 'text' => $value === '' ? '' : mb_strtoupper(mb_substr($value, 0, 1)).mb_substr($value, 1)];
        }

        return $parts;
    }

    /**
     * The three story doors shown in the essay and interview pages (keputusan Farhan 2026-12-10, economic moat):
     * Pengalaman (masa lalu + sekarang), Benang merah (Ikigai) and Masa depan, each done or not with its page.
     *
     * @return list<array{key: string, label: string, hint: string, done: bool, url: string, icon: string}>
     */
    public function storyDoors(): array
    {
        return [
            ['key' => 'pengalaman', 'label' => __('Pengalaman'), 'hint' => __('Masa lalu & sekarang'), 'done' => $this->l1_done, 'url' => route('journey.index'), 'icon' => 'clock'],
            ['key' => 'benang_merah', 'label' => __('Benang merah'), 'hint' => __('Ikigai-mu'), 'done' => $this->l2_done, 'url' => route('journey.step', ['step' => 'l2']), 'icon' => 'link'],
            ['key' => 'masa_depan', 'label' => __('Masa depan'), 'hint' => __('Mau jadi apa'), 'done' => $this->l3a_done, 'url' => route('journey.step', ['step' => 'l3a']), 'icon' => 'rocket-launch'],
        ];
    }
}
