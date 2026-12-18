{{--
    Modal konfirmasi "Tolak Verifikasi" (desain 461x369).

    Dibuka dari tombol "Tolak Verifikasi" pada modal Detail Perusahaan lewat
    `data-modal-ganti`, sehingga modal detail tertutup lebih dulu dan tidak
    bertumpuk (lihat AppShared.initModals).
--}}
@php
    $tombol = 'h-[34px] cursor-pointer rounded-lg text-sm font-medium tracking-[0.12px] transition-colors';
@endphp

<div id="admin-tolak-verifikasi" role="dialog" aria-modal="true" aria-labelledby="admin-tolak-verifikasi-judul"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <form method="POST" action="#" tabindex="-1"
        class="flex w-full max-w-[461px] flex-col items-center gap-[18px] rounded-2xl border border-[#e0e7f0] bg-white px-6 py-6 text-center shadow-xl focus:outline-none">
        @csrf

        <div class="flex size-[53px] shrink-0 items-center justify-center rounded-[15px] bg-[#fde6e6]">
            <img src="{{ asset('assets/image/sekolah/hapus.svg') }}" alt="" class="size-6" width="24"
                height="24">
        </div>

        <div class="flex flex-col gap-2">
            <p id="admin-tolak-verifikasi-judul" class="text-[20px] leading-[26px] font-bold text-[#172640]">Tolak
                Verifikasi?</p>
            <p class="max-w-[387px] text-sm leading-5 text-[#6b7c93]">Apakah Anda yakin ingin menolak pengajuan
                verifikasi perusahaan ini? Berikan alasan penolakan agar perusahaan dapat mengetahui dan memperbaiki
                kekurangan datanya.</p>
        </div>

        <hr class="w-full border-t border-[#e9eef5]">

        <div class="flex w-full flex-col gap-[6px] text-left">
            <label for="admin-alasan-penolakan"
                class="text-sm font-medium leading-[19px] text-[#3d444e]">Alasan Penolakan</label>
            <textarea id="admin-alasan-penolakan" name="catatan_verifikasi" rows="1" maxlength="500"
                placeholder="Tulis alasan penolakan..."
                class="h-10 w-full resize-none rounded-lg border border-[#8897ad] bg-white px-3 py-2 text-sm leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none"></textarea>
        </div>

        <div class="flex items-center justify-center gap-[10px]">
            <button type="button" data-modal-close
                class="{{ $tombol }} w-[94px] border border-[#8897ad] text-[#667182] hover:bg-[#f4f7fb]">Batal</button>
            <button type="submit"
                class="{{ $tombol }} w-[122px] bg-[#ee0202] text-white hover:bg-[#c70000]">Tolak
                Verifikasi</button>
        </div>
    </form>
</div>