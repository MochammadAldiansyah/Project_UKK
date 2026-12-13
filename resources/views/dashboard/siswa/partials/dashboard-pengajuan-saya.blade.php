{{--
    Kartu "Pengajuan Saya" untuk dashboard siswa yang belum memiliki mitra.

    Menampilkan pengajuan terbaru siswa beserta statusnya, dengan tautan ke
    halaman Mitra PKL Saya untuk riwayat lengkap.

    Props:
    - $pengajuans : Collection daftar pengajuan (hasil LowonganService::formatApplicationCard)
--}}
@php
    // Warna badge mengikuti makna status pada halaman Mitra PKL.
    $badge = [
        'Diterima' => 'bg-[#e6fcee] text-[#00b242]',
        'Ditolak' => 'bg-[#fde6e6] text-[#ee0202]',
        'Dalam Proses' => 'bg-[#e9effd] text-[#2563eb]',
    ];
@endphp

<section class="flex flex-col gap-3 rounded-2xl border border-[#dadfe6] bg-white p-6 shadow-sm">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-lg font-semibold text-[#171d1c]">Pengajuan Saya</h2>
        <a href="{{ route('dashboard.siswa.mitra-pkl') }}"
            class="shrink-0 text-[13px] leading-[18px] text-[#2563eb] underline">Lihat Detail</a>
    </div>

    <div class="flex flex-col">
        @forelse ($pengajuans as $pengajuan)
            <div class="flex items-center justify-between gap-3 border-t border-[#e9eef5] py-3 first:border-t-0">
                <div class="flex min-w-0 flex-col gap-[2px]">
                    <p class="truncate text-[13px] font-semibold leading-[18px] text-[#171d1c]">
                        {{ $pengajuan['posisi'] }}</p>
                    <p class="truncate text-xs leading-[17px] text-[#566984]">{{ $pengajuan['perusahaan'] }}</p>
                </div>

                <span
                    class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-medium leading-4 {{ $badge[$pengajuan['status']] ?? 'bg-[#e9effd] text-[#2563eb]' }}">{{ $pengajuan['status'] }}</span>
            </div>
        @empty
            <p class="border-t border-[#e9eef5] pt-3 text-sm leading-5 text-[#566984]">Belum ada pengajuan. Ajukan ke
                lowongan yang sesuai kompetensi keahlianmu.</p>
        @endforelse
    </div>
</section>
