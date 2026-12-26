{{-- modal detail kandidat --}}
@php
    // Kepala kartu: judul + garis bawah, dipakai 4 kartu supaya konsisten.
    $kepalaKartu = 'border-b border-[#e9eef5] pb-[9px] text-xl font-bold leading-7 text-[#172640]';
@endphp

<div id="kandidat-detail-modal"
    class="fixed inset-0 z-50 hidden items-start justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-xs">
        {{-- jangan pakai my-auto/items-center: panel bisa lebih tinggi --}}
    <div class="w-full max-w-[800px] rounded-2xl bg-white shadow-xl">

        <div class="flex items-start justify-between gap-4 border-b border-[#dadfe6] px-6 pt-[22px] pb-[17px]">
            <div class="flex flex-col gap-[9px]">
                <h3 class="text-2xl font-semibold leading-7 text-[#3d444e]">Detail Kandidat PKL</h3>
                <p data-kandidat-posisi class="text-sm leading-[17px] text-[#667182]">-</p>
            </div>
            <button type="button" data-close-kandidat-detail
                class="cursor-pointer text-[#6d798a] transition-colors hover:text-[#233b56]"
                aria-label="Tutup detail kandidat">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6L6 18M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="flex flex-wrap items-start justify-between gap-4 px-6 pt-[25px] pb-[24px]">
            <div class="flex items-center gap-[15px]">
                                {{-- foto profil --}}
                <div data-kandidat-foto class="shrink-0"></div>
                <div class="flex min-w-0 flex-col gap-[10px]">
                    <p data-kandidat-nama class="text-[26px] font-bold leading-[19px] tracking-[-0.2px] text-[#172640]">-</p>
                    <p data-kandidat-sekolah class="text-[13px] font-medium leading-[13px] text-[#34445f]">-</p>
                    <span data-kandidat-kelas
                        class="w-fit rounded bg-[#e9effd] px-[7px] py-[4px] text-xs leading-4 text-[#3763c4]">-</span>
                </div>
            </div>

            <span data-kandidat-diajukan
                class="shrink-0 rounded bg-[#e9effd] px-3 py-[6px] text-sm leading-[13px] text-[#3763c4]">
                Diajukan : -
            </span>
        </div>

        <section class="mx-6 mb-[24px] rounded-xl border border-[#dadfe6] px-5 pt-[14px] pb-[16px]">
            <div class="flex items-center justify-between gap-3 pb-[10px]">
                <h4 class="text-sm font-bold leading-4 text-[#172640]">Kelengkapan Profil</h4>
                <p data-kandidat-kelengkapan-persen class="text-sm font-bold leading-4 text-[#172640]">0%</p>
            </div>

            <span class="block h-[6px] w-full overflow-hidden rounded-full bg-[#e9effd]">
                <span data-kandidat-kelengkapan-bar class="block h-[6px] rounded-full bg-[#2563eb]" style="width: 0%"></span>
            </span>

            <div data-kandidat-kelengkapan-list class="flex flex-wrap gap-x-5 gap-y-[8px] pt-[12px]"></div>
        </section>

        <section class="mx-6 rounded-xl border border-[#dadfe6] px-5 pt-[6px] pb-[7px]">
            <h4 class="{{ $kepalaKartu }}">Data Profil</h4>

            <dl data-kandidat-profil class="grid grid-cols-1 gap-x-6 gap-y-[15px] pt-[14px] sm:grid-cols-2"></dl>
        </section>

        <section class="mx-6 mt-[41px] rounded-xl border border-[#dadfe6] px-5 pt-[6px] pb-[8px]">
            <h4 class="{{ $kepalaKartu }}">Dokumen</h4>
            <div data-kandidat-dokumen class="flex flex-col gap-3 pt-[14px]"></div>
        </section>

        <section class="mx-6 mt-[41px] rounded-xl border border-[#dadfe6] px-5 pt-[6px] pb-[20px]">
            <h4 class="{{ $kepalaKartu }}">Jawaban Pertanyaan</h4>
            <div data-kandidat-jawaban class="flex flex-col gap-[19px] pt-[14px]"></div>
        </section>

        <section class="mx-6 mt-[41px] rounded-xl border border-[#dadfe6] px-5 pt-[6px] pb-[26px]">
            <h4 class="{{ $kepalaKartu }}">Keputusan</h4>

            <div class="flex flex-col gap-[8px] pt-[14px]">
                <div class="flex flex-col gap-[6px]">
                    <label for="kandidat-catatan" class="text-sm font-medium leading-[16px] text-[#3d444e]">
                        Catatan untuk Siswa (Dianjurkan mengisi apabila menolak)
                    </label>

                    <textarea id="kandidat-catatan" placeholder="Tulis Jawaban"
                        class="h-[86px] w-full resize-none rounded-lg border border-[#8897ad] px-3 py-2 text-sm leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none"></textarea>
                </div>

                <p class="text-[13px] leading-4 text-[#959fb0]">Setelah diterima, Siswa tampil di Kelola Siswa PKL</p>
            </div>
        </section>

        <p data-kandidat-error role="alert"
            class="mx-6 mt-3 hidden rounded-lg border border-[#fecaca] bg-[#fef2f2] px-3 py-2 text-sm text-[#b91c1c]"></p>

        <div class="flex flex-wrap items-center justify-between gap-4 px-6 pt-[16px] pb-[16px]">
            <button type="button" data-close-kandidat-detail
                class="inline-flex h-10 w-[110px] cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#e9effd] text-sm font-medium text-[#2563eb] transition-colors hover:bg-[#dee8fc]">
                <img src="{{ asset('assets/image/lowongan/icon-arrow-left-blue.svg') }}" alt="" class="size-4"
                    width="16" height="16">
                Kembali
            </button>

            <div data-kandidat-actions class="flex items-center gap-[17px]">
                <button type="button" data-kandidat-tolak
                    class="inline-flex h-10 w-[69px] cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] text-sm font-bold text-white transition-colors hover:bg-[#d10000] disabled:cursor-not-allowed disabled:opacity-60">Tolak</button>
                <button type="button" data-kandidat-terima
                    class="inline-flex h-10 w-[79px] cursor-pointer items-center justify-center rounded-lg bg-[#00df52] text-sm font-bold text-white transition-colors hover:bg-[#00c948] disabled:cursor-not-allowed disabled:opacity-60">Terima</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('assets/js/lowongan/kandidat-detail-modal.js') }}"></script>
@endpush
