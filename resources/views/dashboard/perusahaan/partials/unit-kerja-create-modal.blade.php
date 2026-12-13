{{--
    "Buat Unit Kerja Baru" popup (Figma node 1459:1851: 461x598).

    Slicing only: the form is not wired to a request. Opened by any element
    carrying data-modal-open="unit-kerja-create" (see unit-kerja.js), which
    also handles the scroll lock, Escape and focus return.
--}}
<div id="unit-kerja-create" role="dialog" aria-modal="true" aria-labelledby="unit-kerja-create-judul"
    data-unit-form="create" data-store-url="{{ route('perusahaan.unit-kerja.store') }}"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div tabindex="-1"
        class="flex w-full max-w-[461px] flex-col gap-6 rounded-2xl bg-white p-6 shadow-xl focus:outline-none">
        <div class="relative flex flex-col gap-4">
            <p id="unit-kerja-create-judul" class="text-2xl leading-[29px] font-medium text-[#3d444e]">
                Buat Unit Kerja Baru</p>
            <button type="button" data-modal-close
                class="absolute -top-1 -right-1.5 flex size-6 cursor-pointer items-center justify-center"
                aria-label="Tutup dialog">
                <img src="{{ asset('assets/image/perusahaan/icon-close.svg') }}" alt="" class="size-6" width="24"
                    height="24">
            </button>
            <hr class="border-t border-[#dadfe6]">
        </div>

        <div class="flex flex-col gap-6">
            <div class="flex flex-col gap-4">
                <label for="unit-kerja-nama" class="text-base font-medium leading-[19px] text-[#3d444e]">Nama Unit Kerja</label>
                <input id="unit-kerja-nama" data-unit-nama type="text" placeholder="Tulis nama unit kerja"
                    class="h-10 rounded-lg border border-[#8897ad] px-2 text-sm tracking-[0.14px] text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none">
            </div>

            <div class="flex flex-col gap-4">
                <label for="unit-kerja-deskripsi" class="text-base font-medium leading-[19px] text-[#3d444e]">Deskripsi</label>
                <textarea id="unit-kerja-deskripsi" data-unit-deskripsi rows="4" placeholder="Tuliskan deskripsi singkat terkait Unit ini"
                    class="h-[92px] resize-none rounded-lg border border-[#8897ad] px-2 py-2 text-sm tracking-[0.14px] text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none"></textarea>
            </div>

            <div class="flex flex-col gap-4">
                <label for="unit-kerja-pembimbing" class="text-base font-medium leading-[19px] text-[#3d444e]">Nama Pembimbing
                    Industri</label>
                <input id="unit-kerja-pembimbing" data-unit-pembimbing type="text" placeholder="Tulis nama pembimbing"
                    class="h-10 rounded-lg border border-[#8897ad] px-2 text-sm tracking-[0.14px] text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none">
            </div>

            <div class="flex flex-col gap-4">
                <label for="unit-kerja-hp" class="text-base font-medium leading-[19px] text-[#3d444e]">Nomor HP Pembimbing
                    Industri</label>
                <input id="unit-kerja-hp" data-unit-hp data-hanya-angka type="tel" inputmode="numeric"
                    pattern="[0-9+\-() ]*" maxlength="20" autocomplete="tel"
                    placeholder="Tulis nomor hp pembimbing"
                    class="h-10 rounded-lg border border-[#8897ad] px-2 text-sm tracking-[0.14px] text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none">
            </div>
        </div>

        <div class="flex items-center gap-4">
            <button type="button" data-modal-close
                class="flex-1 cursor-pointer rounded-lg border border-[#8897ad] px-4 py-2 text-xs font-medium tracking-[0.12px] text-[#667182] transition-colors hover:bg-[#f4f7fb]">
                Batal
            </button>
            <button type="button" data-unit-submit
                class="flex-1 cursor-pointer rounded-lg bg-[#2563eb] px-4 py-2 text-xs font-medium tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc] disabled:cursor-not-allowed disabled:opacity-60">
                Buat Unit Kerja
            </button>
        </div>
        <p data-unit-form-error role="alert" class="hidden text-xs font-medium text-[#ee0202]"></p>
    </div>
</div>