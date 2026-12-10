<?php

namespace App\Http\Controllers;

use App\Contracts\DailyDigestServiceInterface;
use App\Contracts\SupportAgentServiceInterface;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * JSON endpoints of the nightly repair agent (Feedback T3, 2026-12-08), behind AuthenticateSupportAgent.
 */
class SupportAgentController extends Controller
{
    /**
     * Verified tickets waiting for the agent, redacted.
     */
    public function index(Request $request, SupportAgentServiceInterface $agent): JsonResponse
    {
        return response()->json(['tickets' => $agent->queue((int) $request->integer('limit', 5))]);
    }

    /**
     * Today's digest (DailyDigestServiceInterface): the five things to fix first, without mentee identity.
     */
    public function digest(DailyDigestServiceInterface $digest): JsonResponse
    {
        return response()->json($digest->today());
    }

    /**
     * Store the agent's progress on one ticket (never resolves it).
     */
    public function update(Request $request, SupportTicket $ticket, SupportAgentServiceInterface $agent): JsonResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->only(['status', 'note', 'ref']);

        try {
            $ticket = $agent->report($ticket, $input);
        } catch (ValidationException $exception) {
            return response()->json(['message' => $exception->getMessage(), 'errors' => $exception->errors()], 422);
        }

        return response()->json([
            'id' => $ticket->id,
            'agent_status' => $ticket->agent_status,
            'status' => $ticket->status->value,
        ]);
    }
}
