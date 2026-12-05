<?php

namespace App\Http\Controllers;

use App\Contracts\ArcadeServiceInterface;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * JSON endpoints shared by Skular Arcade games (Skular Bird, Skular Run, Skular vs Zombie)
 * using session authentication: state, server-validated Diamond purchases, character equip,
 * booster consumption, and run completion (score, weekly leaderboard, EXP).
 */
class ArcadeController extends Controller
{
    public function __construct(private readonly ArcadeServiceInterface $arcade) {}

    /**
     * Initial state, inventory, weekly leaderboard, questions, and CSRF token.
     */
    public function state(Request $request, string $game): JsonResponse
    {
        $user = $this->user($request);

        return response()->json([
            ...$this->arcade->state($user, $game),
            'csrf' => csrf_token(),
        ]);
    }

    /**
     * Buy a character, upgrade level, booster, or instant revive with Diamond Skular.
     */
    public function buy(Request $request, string $game): JsonResponse
    {
        $data = $request->validate([
            'item' => ['required', 'string', 'max:60'],
        ]);
        $user = $this->user($request);

        try {
            return response()->json($this->arcade->buy($user, $game, (string) $data['item']));
        } catch (ValidationException $exception) {
            return response()->json([
                ...$this->arcade->state($user, $game),
                'error' => collect($exception->errors())->flatten()->first(),
            ], 422);
        }
    }

    /**
     * Equip an owned character/skin.
     */
    public function equip(Request $request, string $game): JsonResponse
    {
        $data = $request->validate([
            'item' => ['required', 'string', 'max:60'],
        ]);
        $user = $this->user($request);

        try {
            return response()->json($this->arcade->equip($user, $game, (string) $data['item']));
        } catch (ValidationException $exception) {
            return response()->json([
                ...$this->arcade->state($user, $game),
                'error' => collect($exception->errors())->flatten()->first(),
            ], 422);
        }
    }

    /**
     * Consume 1 unit of an owned pre-run booster.
     */
    public function consume(Request $request, string $game): JsonResponse
    {
        $data = $request->validate([
            'item' => ['required', 'string', 'max:60'],
        ]);
        $user = $this->user($request);

        return response()->json($this->arcade->consume($user, $game, (string) $data['item']));
    }

    /**
     * Save run score, award EXP and milestone Diamonds, and return refreshed leaderboard.
     */
    public function finish(Request $request, string $game): JsonResponse
    {
        $data = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:9999999'],
            'run_id' => ['required', 'string', 'max:60'],
            'meta' => ['nullable', 'array'],
        ]);
        $user = $this->user($request);

        /** @var array<string, mixed> $meta */
        $meta = is_array($data['meta'] ?? null) ? $data['meta'] : [];

        return response()->json(
            $this->arcade->finish($user, $game, (int) $data['score'], $meta, (string) $data['run_id']),
        );
    }

    /**
     * Resolve the signed-in mentee.
     */
    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
