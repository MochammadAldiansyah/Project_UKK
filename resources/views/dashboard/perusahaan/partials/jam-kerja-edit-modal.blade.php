{{--
    "Edit Jam Kerja Standar Perusahaan" popup (Figma node 1459:1928: 1198x422).

    Slicing only: nothing submits. Every yellow edit button on the Unit & Jam
    Kerja page and on the unit detail page opens it through
    data-modal-open="jam-kerja-edit" (see unit-kerja.js).
--}}
<div id="jam-kerja-edit" role="dialog" aria-modal="true" aria-labelledby="jam-kerja-edit-judul"
    data-jam-kerja-form data-update-url="{{ route('perusahaan.unit-kerja.jam-kerja') }}"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div tabindex="-1"
        class="flex w-full max-w-[1198px] flex-col gap-4 rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-xl focus:outline-none">
        <div class="relative flex items-start gap-3.5">
            <div class="flex flex-1 flex-col gap-[3px]">
                <h2 id="jam-kerja-edit-judul" class="text-[18px] font-bold leading-[23px] text-[#172640]">
                    Edit Jam Kerja Standar Perusahaan</h2>
                <p class="text-[12px] leading-[17px] text-[#566984]">Dipakai oleh divisi yang memilih "Ikuti jam kerja
                    perusahaan" dan siswa yang belum punya divisi.</p>
            </div>
            <button type="button" data-modal-close
                class="absolute -top-[18px] -right-[18px] flex size-6 cursor-pointer items-center justify-center"
                aria-label="Tutup dialog">
                <img src="{{ asset('assets/image/perusahaan/icon-close.svg') }}" alt="" class="size-6" width="24"
                    height="24">
            </button>
        </div>

        <hr class="border-t border-[#e9eef5]">

        @include('dashboard.perusahaan.partials.jam-kerja-fields', ['editable' => true])

        <div class="flex justify-end pt-2">
            <div class="flex items-center gap-4">
                <button type="button" data-modal-close
                    class="cursor-pointer rounded-lg border border-[#8897ad] px-4 py-3 text-xs font-medium tracking-[0.12px] text-[#667182] transition-colors hover:bg-[#f4f7fb]">
                    Batal
                </button>
                <button type="button" data-jam-kerja-submit
                    class="cursor-pointer rounded-lg bg-[#2563eb] px-4 py-3 text-xs font-medium tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc] disabled:cursor-not-allowed disabled:opacity-60">
                    Simpan Perubahan
                </button>
            </div>
        </div>
        <p data-jam-kerja-error role="alert" class="hidden text-xs font-medium text-[#ee0202]"></p>
    </div>
</div>