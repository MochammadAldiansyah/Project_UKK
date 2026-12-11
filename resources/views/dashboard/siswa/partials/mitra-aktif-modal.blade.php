{{--
    Popup "Kamu sudah memiliki Mitra Aktif". Muncul saat siswa yang sudah
    ditempatkan menekan tombol Ajukan PKL di halaman Detail Lowongan —
    siswa masih boleh melihat lowongan, hanya pengajuannya yang ditahan.

    Dipicu & ditutup oleh public/assets/js/lowongan/ajukan-blocked-modal.js.
    Patuh kontrak modal (AGENTS.md » Modal Rules): backdrop transparan, scroll
    halaman dikunci selama terbuka, fokus balik ke tombol pemicu saat ditutup.

    Spacing pakai gap/padding pada induk, bukan mt-* — preflight Tailwind v4
    menolkan margin elemen teks.
--}}
<div id="mitra-aktif-modal" role="dialog" aria-modal="true" aria-labelledby="mitra-aktif-modal-judul"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div data-mitra-aktif-panel tabindex="-1"
        class="flex w-full max-w-[712px] flex-col gap-2 rounded-[15px] border border-[#e0e7f0] bg-white px-6 py-[38px] text-center shadow-xl focus:outline-none">
        <div class="flex size-[53px] shrink-0 items-center justify-center self-center rounded-[15px] bg-[#e9effd]">
            <img src="{{ asset('assets/image/lowongan/icon-circle-alert.svg') }}" alt="" class="size-[27px]"
                width="27" height="27">
        </div>
        <p id="mitra-aktif-modal-judul" class="text-[20px] font-bold leading-[28px] text-[#172640]">
            Kamu sudah memiliki Mitra Aktif
        </p>
        <p class="text-sm leading-5 text-[#566984]">
            Kamu tidak dapat mengajukan lowongan PKL baru karena sudah memiliki mitra PKL aktif.
            Silakan tuntaskan kegiatan PKL bersama mitra yang sedang berlangsung.
        </p>
    </div>
</div>