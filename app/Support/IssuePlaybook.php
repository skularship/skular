<?php

namespace App\Support;

use App\Filament\Resources\DiamondRedemptions\DiamondRedemptionResource;
use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\PaymentEvents\PaymentEventResource;
use App\Filament\Resources\ScholarshipInfoReports\ScholarshipInfoReportResource;
use App\Filament\Resources\Scholarships\ScholarshipResource;
use App\Filament\Resources\SupportTickets\SupportTicketResource;
use App\Filament\Resources\Users\UserResource;
use Throwable;

/**
 * The concrete fix for each kind of mentee complaint or need on "Keluhan & kebutuhan" (revisi 2026-12-09, Farhan:
 * "berikan solusi langsung"): one short action the team can do today, plus where in the admin to do it. Read from the
 * item's id, source and category as SkularDashboardReports builds them, so the dashboard payload stays unchanged.
 */
final class IssuePlaybook
{
    /**
     * The suggested fix for one item.
     *
     * @param  array<string, mixed>  $item  One item from CeoDashboardServiceInterface::issues().
     * @return array{action: string, link: string|null, label: string|null}
     */
    public static function for(array $item): array
    {
        $id = (string) ($item['id'] ?? '');
        $source = (string) ($item['source'] ?? '');
        $category = mb_strtolower((string) ($item['category'] ?? ''));

        return match (true) {
            str_starts_with($id, 'ticket-') => self::ticket($category),
            $source === 'Aduan info beasiswa' => self::fix(
                'Cek bagian yang dilaporkan di situs penyelenggara/pengumuman kampus, perbaiki datanya, lalu simpan checklist sebagai data tim (status Dicek tim) supaya riset AI tidak menimpanya lagi. Beasiswa yang sering diadukan masuk antrean data terkurasi (scholarships:apply-curated).',
                self::url(fn (): string => ScholarshipInfoReportResource::getUrl()), 'Buka aduan',
            ),
            str_starts_with($id, 'mentor-tag-') => self::fix(
                'Tag ini sudah otomatis jadi petunjuk gaya Live Mentor. Bila terus naik minggu depan, cek topik di Live Mentor Insights (Operasional) dan tambahkan jawaban tim untuk pertanyaan yang paling sering.',
                null, null,
            ),
            str_starts_with($id, 'match-low-') => self::fix(
                'Kecocokan dinilai kurang pas biasanya karena data beasiswa (jenjang, semester, IPK, usia) kosong atau salah. Lengkapi field itu di beasiswa yang paling banyak dipilih; data yang dicek tim langsung memperbaiki skor kecocokan.',
                self::url(fn (): string => ScholarshipResource::getUrl()), 'Buka beasiswa',
            ),
            str_starts_with($id, 'mentor-topic-') => self::fix(
                'Topik yang paling sering ditanya = bahan konten. Jadikan 3 pertanyaan teratas FAQ singkat atau notifikasi Info, supaya mentee dapat jawaban tanpa memakai Diamond.',
                self::url(fn (): string => FaqResource::getUrl()), 'Tambah FAQ',
            ),
            $id === 'checkout-unpaid' => self::fix(
                'Cek di Notifikasi Midtrans metode yang paling sering berhenti (mis. VA kedaluwarsa). Penyelamat diskon Diamond sudah otomatis; untuk paket Pro, kirim kode voucher klaim berbatas 24 jam lewat notifikasi Promo.',
                self::url(fn (): string => PaymentEventResource::getUrl()), 'Buka notifikasi Midtrans',
            ),
            str_starts_with($id, 'redeem-') => self::fix(
                'Proses permintaan yang menunggu dan ubah statusnya; mentee menunggu jawaban tim. Usahakan di bawah 2x24 jam.',
                self::url(fn (): string => DiamondRedemptionResource::getUrl()), 'Buka Tukar Diamond',
            ),
            str_starts_with($id, 'pick-') => self::fix(
                'Beasiswa ini paling banyak dikejar: prioritaskan untuk dicek manual tim (berkas, tahapan, jadwal) dan pasang lewat scholarships:apply-curated agar infonya terkunci dan akurat.',
                self::url(fn (): string => ScholarshipResource::getUrl()), 'Buka beasiswa',
            ),
            default => self::fix('Baca detailnya, tentukan pemilik, dan catat keputusan di tiket terkait.', null, null),
        };
    }

    /**
     * Fix for a mentee report, by its category label.
     *
     * @return array{action: string, link: string|null, label: string|null}
     */
    private static function ticket(string $category): array
    {
        $tickets = self::url(fn (): string => SupportTicketResource::getUrl());

        return match (true) {
            str_contains($category, 'akun') => self::fix(
                'Masalah akun hampir selalu soal email: cek kolom Email terverifikasi, kirim ulang verifikasi dari menu Pengguna, dan perbaiki alamat yang salah ketik. Tandai Selesai (mentee dapat 1 Diamond).',
                self::url(fn (): string => UserResource::getUrl()), 'Buka Pengguna',
            ),
            str_contains($category, 'beasiswa') => self::fix(
                'Perbaiki data beasiswanya lalu simpan sebagai data tim (Dicek tim). Balas mentee bahwa infonya sudah diperbarui dan tandai Selesai.',
                $tickets, 'Buka laporan',
            ),
            str_contains($category, 'fitur ai') => self::fix(
                'Cek status AI di Operasional (error sistem). Bila jawabannya keliru, tambahkan jawaban tim untuk pertanyaan itu; bila gagal, Diamond sudah dikembalikan otomatis.',
                $tickets, 'Buka laporan',
            ),
            str_contains($category, 'bingung') || str_contains($category, 'menarik') => self::fix(
                'Tambahkan satu langkah tur atau lipatan penjelasan satu kalimat di halaman itu (lihat tangkapan layar di laporan).',
                $tickets, 'Buka laporan',
            ),
            str_contains($category, 'bug') || str_contains($category, 'error') => self::fix(
                'Buka tangkapan layar di laporan, ulangi di HP dengan halaman yang sama, kirim ke developer dengan alamat halamannya. Tandai Selesai setelah diperbaiki (mentee otomatis dapat 1 Diamond).',
                $tickets, 'Buka laporan',
            ),
            str_contains($category, 'modul') => self::fix(
                'Cek modul/materi yang disebut di laporan; perbaiki teksnya lewat editor konten (tercatat di Riwayat konten), lalu tandai Selesai.',
                $tickets, 'Buka laporan',
            ),
            default => self::fix('Balas mentee, kerjakan perbaikannya, lalu tandai Selesai (mentee dapat 1 Diamond).', $tickets, 'Buka laporan'),
        };
    }

    /**
     * @return array{action: string, link: string|null, label: string|null}
     */
    private static function fix(string $action, ?string $link, ?string $label): array
    {
        return ['action' => $action, 'link' => $link, 'label' => $link === null ? null : $label];
    }

    /**
     * An admin URL, or null outside the panel (tests, console).
     *
     * @param  callable(): string  $url
     */
    private static function url(callable $url): ?string
    {
        try {
            return $url();
        } catch (Throwable) {
            return null;
        }
    }
}
