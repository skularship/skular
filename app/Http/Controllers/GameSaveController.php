<?php

namespace App\Http\Controllers;

use App\Contracts\GameSaveServiceInterface;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * JSON save game endpoints (revisi 2026-12-10): a game reads its saved progress on boot and writes it back while
 * the mentee plays, with the mentee's session. Rules live in GameSaveServiceInterface.
 */
class GameSaveController extends Controller
{
    /**
     * Inject the save rules.
     */
    public function __construct(private readonly GameSaveServiceInterface $saves) {}

    /**
     * The saved progress, plus an account key so the game can tell whose local copy it holds.
     */
    public function show(Request $request, string $game): JsonResponse
    {
        abort_unless($this->saves->supports($game), 404);
        $user = $this->user($request);

        return response()->json([
            ...$this->saves->load($user, $game),
            'account' => substr(hash_hmac('sha256', 'game-save:'.$user->id, (string) config('app.key')), 0, 16),
            'csrf' => csrf_token(),
        ]);
    }

    /**
     * Replace the saved progress.
     */
    public function store(Request $request, string $game): JsonResponse
    {
        abort_unless($this->saves->supports($game), 404);
        $data = $request->validate(['data' => ['required', 'array']]);

        try {
            $version = $this->saves->save($this->user($request), $game, (array) $data['data']);
        } catch (ValidationException $exception) {
            return response()->json(['error' => collect($exception->errors())->flatten()->first()], 422);
        }

        return response()->json(['version' => $version]);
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
