<?php

namespace App\Contracts;

use App\Models\User;

/**
 * "Rumah Data" (Langkah v2, Manajemen Database): the mentee's data that is filled once and reused by every chosen
 * scholarship (Profil Diri, bank cerita, CV, Setoran Berkas, skor tes), with a plain status and where it is used.
 */
interface DataHomeServiceInterface
{
    /**
     * The data items of one mentee, in the order they matter for applying.
     *
     * @param  User  $user  The signed-in mentee; only their own data is read.
     * @return array<int, array{key: string, title: string, note: string, status: string, used_by: int, url: string, icon: string, grad: string}> Status: siap | sebagian | kosong | pro.
     */
    public function items(User $user): array;
}
