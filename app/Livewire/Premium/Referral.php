<?php

namespace App\Livewire\Premium;

use App\Contracts\ReferralServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\ReferralPayout;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * "Kode referralmu" (revisi 2026-12-10, Farhan): the mentee's cute code with copy/share, renaming while unused,
 * and for Pro the commission (config('referral.commission_percent') of each friend's payment) with a payout request
 * from config('referral.payout_min'). All rules live in ReferralServiceInterface.
 */
class Referral extends Component
{
    use CelebratesSmallWins;

    public string $new_code = '';

    public string $payout_method = '';

    public string $payout_name = '';

    public string $payout_number = '';

    /**
     * Rename the code.
     */
    public function changeCode(ReferralServiceInterface $referrals): void
    {
        $code = $referrals->changeCode($this->user(), $this->new_code);
        $this->new_code = '';
        $this->smallWin(__('Kode barumu: :code', ['code' => $code->code]));
    }

    /**
     * Ask the team to transfer the available commission.
     */
    public function requestPayout(ReferralServiceInterface $referrals): void
    {
        $referrals->requestPayout($this->user(), $this->payout_method, $this->payout_name, $this->payout_number);
        $this->reset('payout_method', 'payout_name', 'payout_number');
        $this->smallWin(__('Permintaan pencairan terkirim ke tim'));
    }

    /**
     * Render the card.
     */
    public function render(ReferralServiceInterface $referrals): View
    {
        $user = $this->user();

        return view('livewire.premium.referral', [
            'code' => $referrals->codeFor($user)->code,
            'changes_left' => $referrals->changesLeft($user),
            'has_pro' => $user->hasPro(),
            'earnings' => $referrals->earnings($user),
            'percent' => (int) config('referral.commission_percent', 5),
            'payout_min' => (int) config('referral.payout_min', 100000),
            'methods' => array_map('strval', (array) config('referral.payout_methods', [])),
            'payouts' => ReferralPayout::query()->where('user_id', $user->id)->latest('id')->limit(5)->get(),
            'shop_open' => (bool) config('pricing.enabled'),
        ]);
    }

    /**
     * The signed-in mentee.
     */
    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
