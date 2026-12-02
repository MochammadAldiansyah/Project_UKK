{{-- Modal Detail Izin/Sakit/Dispensasi Siswa --}}
<div id="izin-detail-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div class="max-h-[90vh] w-full max-w-[440px] overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">

        {{-- Header --}}
        <div class="mb-4 flex items-start justify-between gap-4 border-b border-[#e7edf5] pb-4">
            <div>
                <h3 class="text-xl font-medium text-[#233b56]">Detail Izin</h3>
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
        <div class="space-y-3.5">
            <div>
                <p class="text-xs font-medium text-[#233b56]">Nama</p>
                <p id="detail-izin-nama" class="mt-0.5 text-sm text-[#667182]">-</p>
            </div>

            <div>
                <p class="text-xs font-medium text-[#233b56]">Sekolah</p>
                <p id="detail-izin-sekolah" class="mt-0.5 text-sm text-[#667182]">-</p>
            </div>

            <div>
                <p class="text-xs font-medium text-[#233b56]">Divisi</p>
                <p id="detail-izin-divisi" class="mt-0.5 text-sm text-[#667182]">-</p>
            </div>

            <div>
                <p class="text-xs font-medium text-[#233b56]">Jenis Ketidakhadiran</p>
                <p class="mt-1 text-sm text-[#667182]">
                    <span id="detail-izin-status"
                        class="inline-flex justify-center rounded px-3.5 py-1.5 bg-[#fff7e6] text-[#cc8b00]">-</span>
                </p>
            </div>

            <div>
                <p class="text-xs font-medium text-[#233b56]">Jumlah Hari</p>
                <p id="detail-izin-jumlah-hari" class="mt-0.5 text-sm text-[#667182]">-</p>
            </div>

            <div>
                <p class="text-xs font-medium text-[#233b56]">Alasan/Keterangan</p>
                <p id="detail-izin-keterangan" class="mt-1 text-sm leading-relaxed text-[#667182]">-</p>
            </div>

            <div id="detail-izin-lampiran-wrapper">
                <p class="mb-2 text-xs font-medium text-[#233b56]">Lampiran Bukti Pendukung</p>
                <img id="detail-izin-lampiran" src="" alt="Lampiran Bukti Pendukung"
                    class="hidden max-h-[240px] w-full rounded-xl object-cover">
                <p id="detail-izin-lampiran-kosong" class="text-sm text-[#667182]">Tidak ada lampiran.</p>
            </div>
        </div>
    </div>
</div>