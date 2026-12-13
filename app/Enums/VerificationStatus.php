<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Enum VerificationStatus
 *
 * Status verifikasi NIB sebuah perusahaan. Nilainya menentukan badge pada kartu
 * "Verifikasi Perusahaan" sekaligus apakah perusahaan boleh menerbitkan lowongan
 * yang tayang ke siswa.
 *
 * Alur: Belum -> Menunggu -> Terverifikasi | Ditolak, dan perusahaan yang ditolak
 * dapat mengajukan ulang sehingga kembali ke Menunggu.
 */
enum VerificationStatus: string
{
    case Belum = 'belum';
    case Menunggu = 'menunggu';
    case Terverifikasi = 'terverifikasi';
    case Ditolak = 'ditolak';

    /**
     * Label yang tampil di badge kartu verifikasi.
     */
    public function label(): string
    {
        return match ($this) {
            self::Belum => 'Belum Diverifikasi',
            self::Menunggu => 'Menunggu Pengecekan',
            self::Terverifikasi => 'Terverifikasi',
            self::Ditolak => 'Ditolak',
        };
    }

    /**
     * Kelas Tailwind badge (latar + teks). Warnanya disamakan dengan bubble
     * "Terkunci" pada kartu profil siswa agar status berbunyi sama di semua halaman.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Belum => 'bg-[#fff7e6] text-[#b45309]',
            self::Menunggu => 'bg-[#e9effd] text-[#2563eb]',
            self::Terverifikasi => 'bg-[#e6fcee] text-[#15803d]',
            self::Ditolak => 'bg-[#fef2f2] text-[#b91c1c]',
        };
    }

    /**
     * Keterangan singkat di bawah judul kartu verifikasi.
     */
    public function keterangan(): string
    {
        return match ($this) {
            self::Belum => 'Lowongan baru tampil ke siswa setelah verifikasi. Kamu tetap bisa membuat draf.',
            self::Menunggu => 'Data sedang dicek admin portal. Kamu mendapat notifikasi saat selesai.',
            self::Terverifikasi => 'Perusahaan sudah terverifikasi. Lowongan dapat tayang ke siswa.',
            self::Ditolak => 'Pengajuan verifikasi ditolak. Perbaiki data lalu ajukan ulang.',
        };
    }

    /**
     * Apakah data verifikasi masih boleh diubah perusahaan.
     */
    public function dapatDiubah(): bool
    {
        return $this === self::Belum || $this === self::Ditolak;
    }
}