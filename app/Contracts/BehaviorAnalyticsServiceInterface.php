<?php

namespace App\Contracts;

/**
 * Summarises first-party behaviour data for the Super Admin "Perilaku Pengguna" page (revisi 2026-12-05):
 * funnel from visit to payment and return, traffic sources, top pages and flows, time on the purchase page,
 * who started a payment without finishing, who paid, and weekly retention. Aggregates are cached briefly.
 */
interface BehaviorAnalyticsServiceInterface
{
    /**
     * Headline numbers for the last $days days.
     *
     * @param  int  $days  Window size.
     * @return array{visits: int, page_views: int, signups: int, paid_users: int, revenue: int, average_seconds: int|null, mobile_share: int|null}
     */
    public function overview(int $days): array;

    /**
     * Funnel of visits and of the mentees who signed up in the window.
     *
     * @param  int  $days  Window size.
     * @return list<array{label: string, count: int, of_previous: int|null, of_first: int|null}>
     */
    public function funnel(int $days): array;

    /**
     * Traffic sources: visits, sign-ups (first touch), paying mentees and conversion.
     *
     * @param  int  $days  Window size.
     * @return list<array{source: string, visits: int, signups: int, paid: int, conversion: float|null}>
     */
    public function sources(int $days): array;

    /**
     * Most viewed pages with unique visits and average visible time.
     *
     * @param  int  $days  Window size.
     * @return list<array{page: string, views: int, visits: int, average_seconds: int|null}>
     */
    public function topPages(int $days): array;

    /**
     * Most common page-to-page moves in a visit, and the pages visits start on.
     *
     * @param  int  $days  Window size.
     * @return array{flows: list<array{from: string, to: string, count: int}>, landings: list<array{page: string, count: int}>, exits: list<array{page: string, count: int}>}
     */
    public function flows(int $days): array;

    /**
     * Purchase page (Toko, Pembayaran): visits, views, average and median visible time.
     *
     * @param  int  $days  Window size.
     * @return array{visits: int, views: int, signed_in: int, average_seconds: int|null, median_seconds: int|null}
     */
    public function purchase(int $days): array;

    /**
     * Mentees who started a payment in the window and have not paid since (latest unpaid order each).
     *
     * @param  int  $days  Window size.
     * @return list<array{order_id: int, user_id: int, name: string, email: string, phone: string|null, product: string, amount: int, status: string, created_at: string, source: string|null}>
     */
    public function unpaidCheckouts(int $days): array;

    /**
     * Paid orders in the window, newest first.
     *
     * @param  int  $days  Window size.
     * @return list<array{order_id: int, user_id: int, name: string, email: string, product: string, amount: int, paid_at: string, days_to_pay: int|null, source: string|null}>
     */
    public function paidOrders(int $days): array;

    /**
     * Weekly sign-up cohorts (last $weeks weeks) and the share active in each later week.
     *
     * @param  int  $weeks  Number of cohorts.
     * @return list<array{cohort: string, size: int, weeks: list<int|null>}>
     */
    public function retention(int $weeks = 8): array;
}
