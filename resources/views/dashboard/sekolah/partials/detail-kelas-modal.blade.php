{{--
    Dua modal halaman Detail Kelas (Figma):

    1. "Detail Kelas" (image 37) — dibuka dari tautan "Lihat Detail & Sandi
       Awal". Menampilkan nama kelas, deskripsi, dan kata sandi awal akun siswa
       kelas tersebut. Tombolnya Batal dan Edit, keduanya 199x32 radius 8.

    2. "Detail Pembimbing" (image 36) — dibuka dari tautan "Lihat Detail" pada
       kartu pembimbing. Menampilkan data wali kelas beserta kata sandi akun
       pembimbing, dengan tombol Ganti Pembimbing dan Edit.

    Keduanya memakai kontrak modal yang sama dengan halaman lain
    (AppShared.initModals), jadi Escape, klik area gelap, dan pengembalian fokus
    bekerja tanpa penanganan tambahan di sini.

    Props:
    - $kelas      : App\Models\Kelas
    - $pembimbing : array{nama, hp, email, sandi}
--}}
@php
    // Gaya bersama kedua modal: satu tempat untuk ukuran, warna, dan bobot huruf.
    $kartu = 'flex w-full max-w-[461px] flex-col rounded-2xl bg-white p-6 font-inter shadow-xl';
    $judul = 'text-2xl leading-[29px] font-medium text-[#3d444e]';
    $label = 'text-sm font-medium leading-[19px] text-[#3d444e]';
    $nilai = 'text-sm font-normal leading-[19px] text-[#6d798a]';
    $tombol = 'h-8 w-full max-w-[199px] cursor-pointer rounded-lg text-xs font-medium tracking-[0.12px] transition-colors';
    $tombolSekunder = $tombol . ' border border-[#8897ad] text-[#667182] hover:bg-[#f4f7fb]';
    $tombolUtama = $tombol . ' bg-[#2563eb] text-white hover:bg-[#1e4fbc]';
    $tombolLembut = $tombol . ' bg-[#e9effd] text-[#2563eb] hover:bg-[#dee8fc]';
@endphp

{{-- Modal detail kelas --}}
<div id="detail-kelas-modal" role="dialog" aria-modal="true" aria-labelledby="detail-kelas-judul"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div tabindex="-1" class="{{ $kartu }} gap-8 focus:outline-none">
        <div class="relative flex flex-col gap-4">
            <p id="detail-kelas-judul" class="{{ $judul }}">Detail Kelas</p>
            <button type="button" data-modal-close
                class="absolute -top-1 -right-1.5 flex size-6 cursor-pointer items-center justify-center"
                aria-label="Tutup dialog">
                <img src="{{ asset('assets/image/perusahaan/icon-close.svg') }}" alt="" class="size-6" width="24"
                    height="24">
            </button>
            <hr class="border-t border-[#dadfe6]">
        </div>

        <div class="flex flex-col gap-4">
            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Nama Kelas</p>
                <p class="{{ $nilai }}">{{ $kelas->nama }}</p>
            </div>

            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Deskripsi</p>
                <p class="{{ $nilai }}">{{ $kelas->deskripsi ?: '-' }}</p>
            </div>

            {{-- Kata sandi awal dipakai siswa untuk login pertama kali, jadi
                 ditampilkan apa adanya agar bisa diteruskan sekolah. --}}
            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Kata Sandi Awal</p>
                <p class="{{ $nilai }}">{{ $kelas->sandiAwal() ?? 'Belum ditetapkan' }}</p>
            </div>
        </div>

        <div class="flex w-full items-center justify-center gap-[15px]">
            <button type="button" data-modal-close class="{{ $tombolSekunder }}">Batal</button>
            <button type="button" data-modal-ganti="edit-kelas-modal" class="{{ $tombolUtama }}">Edit</button>
        </div>
    </div>
</div>

{{-- Modal detail pembimbing --}}
<div id="detail-pembimbing-modal" role="dialog" aria-modal="true" aria-labelledby="detail-pembimbing-judul"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div tabindex="-1" class="{{ $kartu }} gap-8 focus:outline-none">
        <div class="relative flex flex-col gap-4">
            <p id="detail-pembimbing-judul" class="{{ $judul }}">Detail Pembimbing</p>
            <button type="button" data-modal-close
                class="absolute -top-1 -right-1.5 flex size-6 cursor-pointer items-center justify-center"
                aria-label="Tutup dialog">
                <img src="{{ asset('assets/image/perusahaan/icon-close.svg') }}" alt="" class="size-6" width="24"
                    height="24">
            </button>
            <hr class="border-t border-[#dadfe6]">
        </div>

        <div class="flex flex-col gap-4">
            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Nama Pembimbing/Wali Kelas</p>
                <p class="{{ $nilai }}">{{ $pembimbing['nama'] }}</p>
            </div>

            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Nomor HP</p>
                <p class="{{ $nilai }}">{{ $pembimbing['hp'] ?: 'Belum diisi' }}</p>
            </div>

            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Email Akun Pembimbing (Dibuat Otomatis)</p>
                <p class="{{ $nilai }}">{{ $pembimbing['email'] ?: 'Belum dibuat' }}</p>
            </div>

            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Kata Sandi</p>
                <p class="{{ $nilai }}">{{ $pembimbing['sandi'] ?? 'Belum ditetapkan' }}</p>
            </div>
        </div>

        <div class="flex w-full items-center justify-center gap-[15px]">
            <button type="button" data-modal-ganti="ganti-pembimbing-modal" class="{{ $tombolLembut }}">Ganti
                Pembimbing</button>
            <button type="button" data-modal-ganti="edit-pembimbing-modal" class="{{ $tombolUtama }}">Edit</button>
        </div>
    </div>
</div>
