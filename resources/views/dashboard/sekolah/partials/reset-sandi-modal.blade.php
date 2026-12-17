{{--
    Modal konfirmasi "Reset Sandi Siswa" (desain 461x237).

    Pemicunya menu aksi "Reset Sandi" pada tabel Detail Kelas; detail-kelas.js
    mengisi alamat tujuan form lalu membukanya.

    Kata sandi barunya tetap ditentukan server (sandi awal kelas, lihat
    SekolahSiswaService::resetSandi). Persetujuan sekolah dikirim lewat isian
    tersembunyi, bukan kotak centang, sesuai desain yang tidak memuatnya.
--}}
@php
    $tombol = 'h-[34px] shrink-0 cursor-pointer rounded-lg text-sm font-medium tracking-[0.12px] transition-colors';
@endphp

<div id="reset-sandi-modal" role="dialog" aria-modal="true" aria-labelledby="reset-sandi-judul"
    data-siswa-reset class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <form method="POST" action="" data-siswa-form tabindex="-1"
        class="flex w-full max-w-[461px] flex-col items-center gap-[18px] rounded-2xl border border-[#e0e7f0] bg-white px-6 py-6 text-center shadow-xl focus:outline-none">
        @csrf

        {{-- Persetujuan reset: desain tidak memuat kotak centang, tetapi server
             tetap mewajibkan `konfirmasi` diterima. --}}
        <input type="hidden" name="konfirmasi" value="1">

        <div class="flex size-[53px] shrink-0 items-center justify-center rounded-[15px] bg-[#e9effd]">
            <img src="{{ asset('assets/image/sekolah/icon-reset-sandi.svg') }}" alt="" class="size-6" width="24"
                height="24">
        </div>

        <div class="flex flex-col gap-[14px]">
            <p id="reset-sandi-judul" class="text-[20px] leading-[26px] font-bold text-[#172640]">Reset Sandi Siswa?
            </p>
            <p class="w-[313px] max-w-full text-sm leading-5 text-[#6b7c93]">Sandi Siswa akan kembali di sandi awal.
                Sandi dapat dilihat di Detail Kelas</p>
        </div>

        <div class="flex items-center justify-center gap-[10px]">
            <button type="button" data-modal-close
                class="{{ $tombol }} w-[115px] border border-[#8897ad] text-[#667182] hover:bg-[#f4f7fb]">Batal</button>
            <button type="submit" class="{{ $tombol }} w-[101px] bg-[#2563eb] text-white hover:bg-[#1e4fbc]">Reset
                Sandi</button>
        </div>
    </form>
</div>
