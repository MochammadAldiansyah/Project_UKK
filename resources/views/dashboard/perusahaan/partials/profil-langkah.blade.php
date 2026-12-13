{{--
    Penunjuk langkah halaman Profil Perusahaan.

    Lingkaran 46x46: biru penuh (#2563eb, sama dengan tombol) untuk langkah yang
    sudah dicapai, dan warna bubble "Terkunci" (#e9effd dengan teks biru) untuk
    langkah yang belum dibuka. Begitu langkah 1 selesai, nomor 2 ikut menjadi biru.

    Props:
    - $aktif : langkah yang sedang dibuka (1 atau 2)
--}}
@php
    $langkah = [
        ['judul' => 'Lengkapi Profil Perusahaan'],
        ['judul' => 'Verifikasi Perusahaan'],
    ];
@endphp

<div class="flex items-start justify-center gap-x-[120px] gap-y-6 py-[10px] sm:gap-x-[200px]" role="list"
    aria-label="Langkah profil perusahaan">
    @foreach ($langkah as $index => $item)
        @php
            $nomor = $index + 1;
            $dicapai = $nomor <= $aktif;
        @endphp

        <div class="relative flex flex-col items-center gap-[10px]" role="listitem">
            {{-- Garis putus-putus penghubung antar langkah, digambar dari langkah 1. --}}
            @if ($nomor === 1)
                <span
                    class="absolute top-[23px] left-[calc(100%+4px)] h-0 w-[112px] border-t-2 border-dashed border-[#c3c6d7] sm:w-[192px]"
                    aria-hidden="true"></span>
            @endif

            <span
                class="relative z-10 flex size-[46px] shrink-0 items-center justify-center rounded-[10px] text-[20px] font-medium leading-none transition-colors {{ $dicapai ? 'bg-[#2563eb] text-white' : 'bg-[#e9effd] text-[#2563eb]' }}"
                @if ($nomor === $aktif) aria-current="step" @endif>{{ $nomor }}</span>
            <span
                class="text-center text-[14px] leading-5 {{ $nomor === $aktif ? 'font-semibold text-[#172640]' : 'text-[#667182]' }}">{{ $item['judul'] }}</span>
        </div>
    @endforeach
</div>