{{-- Kartu "Melamar Di" -- tampil di semua langkah pengajuan --}}
<aside
    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
    <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">Melamar Di</h2>

    <div class="h-px w-full bg-[#e9eef5]"></div>

    <div class="flex items-center gap-5">
        <img src="{{ asset('assets/image/lowongan/arunika.png') }}" alt="Logo PT Arunika Digital Nusantara"
            class="size-[64px] shrink-0 object-cover">
        <div class="flex min-w-0 flex-1 flex-col gap-[2px]">
            <h3 class="text-[18px] font-bold leading-[23px] text-[#172640]">Software Development</h3>
            <p class="text-[13px] font-semibold leading-[18px] text-[#34445f]">PT Arunika Digital Nusantara</p>
            <p class="text-xs leading-[17px] text-[#566984]">Teknologi Informasi</p>
        </div>
    </div>

    <div class="h-px w-full bg-[#e9eef5]"></div>

    <dl class="flex flex-col gap-[10px]">
        @foreach ([
            'Posisi PKL' => 'Software Development',
            'Tempat Kerja' => 'WFO',
            'Lokasi PKL' => 'Surabaya, Jawa Timur',
            'Tanggal pembukaan' => '1 Desember 2026',
            'Batas akhir pendaftaran' => '23 Desember 2026',
            'Kompetensi Keahlian' => 'Rekayasa Perangkat Lunak (RPL)',
        ] as $label => $nilai)
            <div class="flex flex-col gap-[2px]">
                <dt class="text-xs font-medium leading-4 text-[#566984]">{{ $label }}</dt>
                <dd class="text-[13px] font-semibold leading-[19px] text-[#172640]">{{ $nilai }}</dd>
            </div>
        @endforeach
    </dl>
</aside>
