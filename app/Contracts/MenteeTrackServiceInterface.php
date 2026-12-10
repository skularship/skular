<?php

namespace App\Contracts;

use App\Models\User;

/**
 * "Jejak mentee" for the admin (permintaan Farhan 2026-12-10): one mentee seen whole, assembled from the tables that
 * already record them by user id (profile, scholarship choices, step feedback, page views, orders, Diamond ledger,
 * support tickets). Read-only, Super Admin only; nothing is written.
 */
interface MenteeTrackServiceInterface
{
    /**
     * Everything the admin needs to understand one mentee.
     *
     * @param  User  $user  The mentee.
     * @return array{
     *     identity: array<string, string|int|bool|null>,
     *     preferences: list<array{label: string, value: string}>,
     *     scholarships: list<array{id: int, name: string, level: string, status: string, primary: bool, selected_at: string|null, checked: bool, documents: bool, exported: bool, submitted: bool, result: string|null, confused: list<string>}>,
     *     behavior: array{visits: int, pageviews: int, minutes: int, active_days: int, first_seen: string|null, last_seen: string|null, mobile_pct: int, hours: list<int>, pages: list<array{label: string, views: int, avg_seconds: int|null}>, sources: list<array{source: string, visits: int}>, timeline: list<array{at: string, label: string, seconds: int|null, source: string|null}>},
     *     money: array{orders: list<array{at: string, product: string, amount: int, status: string}>, diamonds: list<array{at: string, amount: int, reason: string, balance: int}>},
     *     support: list<array{at: string, subject: string, status: string, kind: string|null}>
     * }
     */
    public function profile(User $user): array;
}
