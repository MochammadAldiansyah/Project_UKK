{{-- Modal Detail Laporan Harian --}}
<div id="jurnal-detail-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div class="max-h-[90vh] w-full max-w-[440px] overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">

        {{-- Header --}}
        <div class="mb-4 flex items-start justify-between gap-4 border-b border-[#e7edf5] pb-4">
            <div>
                <h3 class="text-xl font-medium text-[#233b56]">Detail Laporan Harian</h3>
                <p id="detail-jurnal-tanggal" class="mt-1 text-xs text-[#667182]">Jum'at, 20 November 2026</p>
            </div>
            <button type="button" data-close-jurnal-detail
                class="rounded-lg p-1 text-[#667182] transition-colors hover:bg-slate-100 hover:text-[#233b56] cursor-pointer"
                aria-label="Tutup detail laporan">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Body --}}
        <div class="space-y-3.5">
            <div>
                <p class="text-xs font-medium text-[#233b56]">Nama</p>
                <p id="detail-jurnal-nama" class="mt-0.5 text-sm text-[#667182]">NATHAN GRISELLA</p>
            </div>

            <div>
                <p class="text-xs font-medium text-[#233b56]">Sekolah</p>
                <p id="detail-jurnal-sekolah" class="mt-0.5 text-sm text-[#667182]">SMK ANTARTIKA 1 SIDOARJO</p>
            </div>

            <div>
                <p class="text-xs font-medium text-[#233b56]">Kegiatan</p>
                <p id="detail-jurnal-kegiatan" class="mt-0.5 text-sm text-[#667182]">Pelatihan</p>
            </div>

            <div>
                <p class="text-xs font-medium text-[#233b56]">Waktu Pengisian</p>
                <p id="detail-jurnal-waktu" class="mt-0.5 text-sm text-[#667182]">19:00</p>
            </div>

            <div>
                <p class="text-xs font-medium text-[#233b56]">Deskripsi Kegiatan</p>
                <p id="detail-jurnal-deskripsi" class="mt-1 text-sm leading-relaxed text-[#667182]">
                    Mengikuti pelatihan internal untuk meningkatkan pemahaman, keterampilan, dan kesiapan dalam menjalankan tugas kerja.
                </p>
            </div>

            <div>
                <p class="mb-2 text-xs font-medium text-[#233b56]">Lampiran Bukti Pendukung</p>
                <img id="detail-jurnal-bukti"
                    src="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                    alt="Lampiran Bukti Pendukung"
                    class="max-h-[240px] w-full rounded-xl object-cover">
            </div>
        </div>
    </div>
</div>
