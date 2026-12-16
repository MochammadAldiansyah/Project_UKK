{{--
    Modal konfirmasi "Reset Sandi" (desain 461x237, sama dengan hapus siswa).

    Pemicunya menu aksi "Reset Sandi" pada tabel; detail-kelas.js mengisi nama
    siswa serta alamat tujuannya, lalu membukanya.

    Sandi barunya adalah kata sandi awal kelas — nilai yang sudah ditampilkan
    pada popup Detail Kelas — sehingga sekolah bisa langsung meneruskannya ke
    siswa. Isian konfirmasi wajib dicentang karena aksi ini mengganti sandi yang
    mungkin sudah diubah siswa sendiri.
--}}
@php
    $tombol = 'h-[34px] w-[105px] shrink-0 cursor-pointer rounded-lg text-sm font-medium tracking-[0.12px] transition-colors';
@endphp

<div id="reset-sandi-modal" role="dialog" aria-modal="true" aria-labelledby="reset-sandi-judul"
    data-siswa-reset class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <form method="POST" action="" data-siswa-form tabindex="-1"
        class="flex w-full max-w-[461px] flex-col items-center gap-2 rounded-2xl border border-[#e0e7f0] bg-white px-6 py-6 text-center shadow-xl focus:outline-none">
        @csrf

        <div class="flex size-[53px] shrink-0 items-center justify-center rounded-[15px] bg-[#fff7e6]">
            <img src="{{ asset('assets/image/perusahaan/lock.svg') }}" alt="" class="size-6" width="24"
                height="24">
        </div>

        <p id="reset-sandi-judul" class="text-[20px] leading-[28px] font-bold text-[#172640]">Reset Kata Sandi?</p>
        <p class="text-sm leading-5 text-[#6b7c93]" data-siswa-reset-nama>Kata sandi akun siswa ini akan dikembalikan
            ke kata sandi awal kelas, sehingga sandi yang sedang dipakai tidak berlaku lagi.</p>

        <label class="flex items-start gap-2 pt-1 text-left text-xs leading-5 text-[#6b7c93]">
            <input type="checkbox" name="konfirmasi" value="1" class="mt-0.5 size-4 cursor-pointer accent-[#2563eb]">
            Saya mengerti dan ingin mengatur ulang kata sandi siswa ini.
        </label>

        <div class="flex items-center justify-center gap-3 pt-2">
            <button type="button" data-modal-close
                class="{{ $tombol }} border border-[#8897ad] text-[#667182] hover:bg-[#f4f7fb]">Batal</button>
            <button type="submit" class="{{ $tombol }} bg-[#2563eb] text-white hover:bg-[#1e4fbc]">Reset
                Sandi</button>
        </div>
    </form>
</div>