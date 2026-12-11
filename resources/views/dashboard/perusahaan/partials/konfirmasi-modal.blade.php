{{--
    Confirmation popup for destructive actions on the Lowongan PKL page.

    Opened and closed by public/assets/js/perusahaan/konfirmasi-modal.js. The
    trigger button supplies its own copy through data attributes, so the same
    modal serves any action that needs a confirmation step.

    Follows the modal contract in AGENTS.md: translucent backdrop, page scroll
    locked while open, focus returned to the trigger on close.
--}}
<div id="konfirmasi-modal" role="dialog" aria-modal="true" aria-labelledby="konfirmasi-modal-judul"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div data-konfirmasi-panel tabindex="-1"
        class="flex w-full max-w-[712px] flex-col items-center gap-2 rounded-[15px] border border-[#e0e7f0] bg-white px-6 py-[38px] text-center shadow-xl focus:outline-none">
        <div class="flex size-[53px] shrink-0 items-center justify-center rounded-[15px] bg-[#e9effd]">
            <img src="{{ asset('assets/image/lowongan/icon-circle-alert.svg') }}" alt="" class="size-6" width="24"
                height="24">
        </div>
        <p id="konfirmasi-modal-judul" data-konfirmasi-judul
            class="text-[20px] font-bold leading-[28px] text-[#172640]"></p>
        <p data-konfirmasi-deskripsi class="text-sm leading-5 text-[#566984]"></p>

        {{-- Centered, not right-aligned: the panel is a centred column, so the
             action row has to centre with it. --}}
        <div class="flex items-center justify-center gap-4 pt-2">
            <button type="button" data-konfirmasi-batal
                class="cursor-pointer rounded-lg bg-[#e9effd] px-4 py-3 text-sm font-medium leading-4 tracking-[0.12px] text-[#2563eb] transition-colors hover:bg-[#dee8fc]">
                Batal
            </button>
            <button type="button" data-konfirmasi-lanjut
                class="cursor-pointer rounded-lg bg-[#2563eb] px-4 py-3 text-sm font-medium leading-4 tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc]">
                Tutup Lowongan
            </button>
        </div>
    </div>
</div>
