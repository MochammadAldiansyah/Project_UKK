{{--
    "Edit Unit Kerja" popup (Figma node 1459:1882: 461x598).

    Form yang sama dengan modal buat, diisi dari data unit yang dibawa tombol
    kuning (lihat unit-kerja.js). Field diisi saat popup dibuka, jadi tidak ada
    nilai contoh yang ditulis di markup.
--}}
<div id="unit-kerja-edit" role="dialog" aria-modal="true" aria-labelledby="unit-kerja-edit-judul"
    data-unit-form="edit" data-update-url-template="{{ route('perusahaan.unit-kerja.update', ['workUnit' => '__ID__']) }}"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div tabindex="-1"
        class="flex w-full max-w-[461px] flex-col gap-6 rounded-2xl bg-white p-6 shadow-xl focus:outline-none">
        <div class="relative flex flex-col gap-4">
            <p id="unit-kerja-edit-judul" class="text-2xl leading-[29px] font-medium text-[#3d444e]">Edit Unit Kerja</p>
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
                <label for="unit-edit-nama" class="text-base font-medium leading-[19px] text-[#3d444e]">Nama Unit Kerja</label>
                <input id="unit-edit-nama" data-unit-nama type="text"
                    class="h-10 rounded-lg border border-[#8897ad] px-2 text-sm tracking-[0.14px] text-[#3d444e] focus:border-[#2563eb] focus:ring-0 focus:outline-none">
            </div>

            <div class="flex flex-col gap-4">
                <label for="unit-edit-deskripsi" class="text-base font-medium leading-[19px] text-[#3d444e]">Deskripsi</label>
                <textarea id="unit-edit-deskripsi" data-unit-deskripsi rows="4"
                    class="h-[92px] resize-none rounded-lg border border-[#8897ad] px-2 py-2 text-sm leading-[17px] tracking-[0.14px] text-[#3d444e] focus:border-[#2563eb] focus:ring-0 focus:outline-none"></textarea>
            </div>

            <div class="flex flex-col gap-4">
                <label for="unit-edit-pembimbing" class="text-base font-medium leading-[19px] text-[#3d444e]">Nama Pembimbing
                    Industri</label>
                <input id="unit-edit-pembimbing" data-unit-pembimbing type="text"
                    class="h-10 rounded-lg border border-[#8897ad] px-2 text-sm tracking-[0.14px] text-[#3d444e] focus:border-[#2563eb] focus:ring-0 focus:outline-none">
            </div>

            <div class="flex flex-col gap-4">
                <label for="unit-edit-hp" class="text-base font-medium leading-[19px] text-[#3d444e]">Nomor HP Pembimbing
                    Industri</label>
                <input id="unit-edit-hp" data-unit-hp data-hanya-angka type="tel" inputmode="numeric"
                    pattern="[0-9+\-() ]*" maxlength="20" autocomplete="tel"
                    class="h-10 rounded-lg border border-[#8897ad] px-2 text-sm tracking-[0.14px] text-[#3d444e] focus:border-[#2563eb] focus:ring-0 focus:outline-none">
            </div>

            {{-- Jadwal unit disunting lewat partial yang sama dengan halaman & modal
                 jam kerja, agar tampilan dan id field tetap konsisten. --}}
            <div data-unit-schedule>
                @include('dashboard.perusahaan.partials.jam-kerja-fields', ['editable' => true])
            </div>
        </div>

        <div class="flex items-center gap-4">
            <button type="button" data-modal-close
                class="flex-1 cursor-pointer rounded-lg border border-[#8897ad] px-4 py-2 text-xs font-medium tracking-[0.12px] text-[#667182] transition-colors hover:bg-[#f4f7fb]">
                Batal
            </button>
            <button type="button" data-unit-submit
                class="flex-1 cursor-pointer rounded-lg bg-[#2563eb] px-4 py-2 text-xs font-medium tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc] disabled:cursor-not-allowed disabled:opacity-60">
                Simpan Perubahan
            </button>
        </div>
        <p data-unit-form-error role="alert" class="hidden text-xs font-medium text-[#ee0202]"></p>
    </div>
</div>