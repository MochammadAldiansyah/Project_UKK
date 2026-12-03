{{-- Modal Detail Izin Ketidakhadiran PKL --}}
<div id="izin-detail-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div class="max-h-[90vh] w-full max-w-[440px] overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">

        {{-- Header --}}
        <div class="mb-4 flex items-start justify-between gap-4 border-b border-[#e7edf5] pb-4">
            <div>
                <h3 class="text-xl font-medium text-[#233b56]">Detail Izin Ketidakhadiran PKL</h3>
                <p id="detail-izin-rentang" class="mt-1 text-xs text-[#667182]">-</p>
            </div>
            <button type="button" data-close-izin-detail
                class="rounded-lg p-1 text-[#667182] transition-colors hover:bg-slate-100 hover:text-[#233b56] cursor-pointer"
                aria-label="Tutup detail izin">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Body --}}
        <div class="space-y-4">
            <div>
                <p class="text-xs font-medium text-[#233b56]">Nama</p>
                <p id="detail-izin-nama" class="mt-0.5 text-sm text-[#667182]">-</p>
            </div>

            <div>
                <p class="text-xs font-medium text-[#233b56]">Sekolah</p>
                <p id="detail-izin-sekolah" class="mt-0.5 text-sm text-[#667182]">-</p>
            </div>

            {{-- Rentang Tanggal Izin --}}
            <div>
                <p class="mb-2 text-xs font-medium text-[#233b56]">Rentang Tanggal Izin</p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <p class="mb-1 text-[11px] text-[#667182]">Tanggal Mulai :</p>
                        <div class="flex items-center gap-2 rounded-lg border border-[#dadfe6] bg-white px-3 py-2 text-xs text-[#667182]">
                            <img src="{{ asset('assets/image/icon/calendar-days-muted.svg') }}" alt="">
                            <span id="detail-izin-tanggal-mulai">-</span>
                        </div>
                    </div>

                    <div>
                        <p class="mb-1 text-[11px] text-[#667182]">Tanggal Selesai :</p>
                        <div class="flex items-center gap-2 rounded-lg border border-[#dadfe6] bg-white px-3 py-2 text-xs text-[#667182]">
                                <svg class="size-4 shrink-0 text-[#434655]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            <span id="detail-izin-tanggal-selesai">-</span>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <p class="text-xs font-medium text-[#233b56]">Tanggal/Waktu Perizinan</p>
                <p id="detail-izin-waktu" class="mt-0.5 text-sm text-[#667182]">-</p>
            </div>

            <div>
                <p class="text-xs font-medium text-[#233b56]">Alasan/Keterangan Lengkap</p>
                <p id="detail-izin-keterangan" class="mt-1 text-sm leading-relaxed text-[#667182]">-</p>
            </div>

            <div id="detail-izin-lampiran-wrapper">
                <p class="mb-2 text-xs font-medium text-[#233b56]">Lampiran Bukti Pendukung</p>
                <div id="detail-izin-lampiran" class="max-h-[240px] w-full overflow-hidden rounded-xl [&_img]:max-h-[240px] [&_img]:w-full [&_img]:object-cover"></div>
                <p id="detail-izin-lampiran-kosong" class="text-sm text-[#667182]">Tidak ada lampiran.</p>
            </div>
        </div>
    </div>
</div>
