<?php

namespace App\Contracts;

/**
 * Drill-down behind one "Keluhan & kebutuhan" item on the CEO dashboard (revisi 2026-12-10, Farhan: "bisa diklik
 * untuk detail lebih lanjut terus sampai saya ketemu bottleneck-nya"): the item's facts, a breakdown that filters the
 * rows (per page, scholarship, stage, product...), a funnel where the item is a journey, and the concrete rows with
 * the mentee behind each one, so the admin can open that mentee's Jejak page. Super Admin only (the widget checks).
 */
interface IssueDrillServiceInterface
{
    /**
     * The drill-down of one item, or null when the id is unknown or its data is gone.
     *
     * @param  string  $id  Item id from SkularDashboardReports::issues() (ticket-12, pick-5, checkout-unpaid, ...).
     * @return array{title: string, summary: string, facts: list<array{label: string, value: string}>, group_label: string, groups: list<array{key: string, label: string, count: int, pct: int}>, funnel: list<array{label: string, count: int, pct: int, drop: int, key: string}>, trail: list<array{at: string, label: string, seconds: int|null}>, rows: list<array{group: string, at: string, user_id: int|null, who: string, text: string, meta: string}>}|null
     */
    public function drill(string $id): ?array;
}
