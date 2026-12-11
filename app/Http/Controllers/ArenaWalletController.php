<?php

namespace App\Http\Controllers;

use App\Contracts\ArenaServiceInterface;
use App\Contracts\LeaderboardServiceInterface;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * JSON endpoints the Skular Arena game (public/games/arena) calls with the mentee's session: wallet state, free Koin
 * from game rewards, spending Koin on game items, and XP for a finished match. All rules live in ArenaServiceInterface.
 */
class ArenaWalletController extends Controller
{
    /**
     * Inject the arena rules.
     */
    public function __construct(private readonly ArenaServiceInterface $arena) {}

    /**
     * Wallet state plus a CSRF token for the game's POST requests.
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json([...$this->arena->state($this->user($request)), 'csrf' => csrf_token()]);
    }

    /**
     * Free Koin from a game reward (capped per day).
     */
    public function earn(Request $request): JsonResponse
    {
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1', 'max:1000']]);
        $user = $this->user($request);
        $added = $this->arena->earn($user, (int) $data['amount']);

        return response()->json([...$this->arena->state($user), 'added' => $added]);
    }

    /**
     * Spend Koin on a game item.
     */
    public function spend(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'item' => ['nullable', 'string', 'max:60'],
        ]);
        $user = $this->user($request);

        try {
            $this->arena->spend($user, (int) $data['amount'], (string) ($data['item'] ?? 'item'));
        } catch (ValidationException $exception) {
            return response()->json([...$this->arena->state($user), 'error' => collect($exception->errors())->flatten()->first()], 422);
        }

        return response()->json($this->arena->state($user));
    }

    /**
     * XP Skular for one finished match.
     */
    public function match(Request $request): JsonResponse
    {
        $data = $request->validate(['match_id' => ['required', 'string', 'max:60']]);
        $user = $this->user($request);
        $xp = $this->arena->finishMatch($user, (string) $data['match_id']);

        return response()->json([...$this->arena->state($user), 'xp_added' => $xp]);
    }

    /**
     * This week's Arena board (battles played) with the mentee's own place, for the game's home screen.
     */
    public function leaderboard(Request $request, LeaderboardServiceInterface $leaderboards): JsonResponse
    {
        return response()->json($leaderboards->arenaBoard($this->user($request)));
    }

    /**
     * The signed-in mentee.
     */
    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }
}
