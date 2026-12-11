{{-- Kartu "Melamar Di" -- tampil di semua langkah pengajuan --}}
<aside
    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
    <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">Melamar Di</h2>

    <div class="h-px w-full bg-[#e9eef5]"></div>

    <div class="flex items-center gap-5">
        <div class="flex size-[64px] shrink-0 items-center justify-center overflow-clip rounded-[11px] bg-[#eaf1ff]">
            @if ($lowongan['perusahaan_logo'])
                <img src="{{ $lowongan['perusahaan_logo'] }}" alt="Logo {{ $lowongan['perusahaan_nama'] }}"
                    class="size-full object-cover">
            @else
                <span class="text-lg font-semibold text-[#2563eb]"
                    aria-hidden="true">{{ $lowongan['perusahaan_inisial'] }}</span>
            @endif
        </div>
        <div class="flex min-w-0 flex-1 flex-col gap-[2px]">
            <h3 class="text-[18px] font-bold leading-[23px] text-[#172640]">{{ $lowongan['posisi'] }}</h3>
            <p class="text-[13px] font-semibold leading-[18px] text-[#34445f]">{{ $lowongan['perusahaan_nama'] }}</p>
            <p class="text-xs leading-[17px] text-[#566984]">{{ $lowongan['perusahaan_industri'] }}</p>
        </div>
    </div>

    <div class="h-px w-full bg-[#e9eef5]"></div>

    <dl class="flex flex-col gap-[10px]">
        @foreach ([
            'Posisi PKL' => $lowongan['posisi'],
            'Tempat Kerja' => $lowongan['mode_kerja'],
            'Lokasi PKL' => $lowongan['lokasi'],
            'Jam Kerja' => $lowongan['jam_masuk_mulai'] . ' - ' . $lowongan['jam_pulang'] . ' WIB',
            'Kuota Tersisa' => $lowongan['sisa_kuota'] . ' Siswa',
            'Kompetensi Keahlian' => ! empty($lowongan['kompetensi']) ? implode(', ', $lowongan['kompetensi']) : $lowongan['divisi'],
        ] as $label => $nilai)
            <div class="flex flex-col gap-[2px]">
                <dt class="text-xs font-medium leading-4 text-[#566984]">{{ $label }}</dt>
                <dd class="text-[13px] font-semibold leading-[19px] text-[#172640]">{{ $nilai }}</dd>
            </div>
        @endforeach
    </dl>
</aside>
