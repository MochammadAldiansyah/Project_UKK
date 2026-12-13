{{--
    Tampilan ringkas kartu "Kontak Dan Alamat".

    Peta statis OpenStreetMap menggantikan gambar contoh: titik diambil dari
    koordinat tersimpan, atau dari alamat bila koordinat belum diatur.

    Props:
    - $perusahaan : data perusahaan dari CompanyProfileService::formatProfile()
--}}
@php
    $adaKoordinat = $perusahaan['latitude'] !== null && $perusahaan['longitude'] !== null;
    // Tanpa koordinat, peta memakai alamat sebagai titik pencarian.
    $titik = $adaKoordinat
        ? $perusahaan['latitude'] . ',' . $perusahaan['longitude']
        : $perusahaan['alamat_lengkap'];

    $tautanPeta = $adaKoordinat
        ? 'https://www.openstreetmap.org/?mlat=' . $perusahaan['latitude'] . '&mlon=' . $perusahaan['longitude']
            . '#map=17/' . $perusahaan['latitude'] . '/' . $perusahaan['longitude']
        : 'https://www.google.com/maps/search/?api=1&query=' . urlencode($perusahaan['alamat_lengkap']);

    // Peta disematkan lewat iframe resmi OpenStreetMap. Layanan "staticmap"
    // pihak ketiga sudah tidak berjalan, jadi gambar statis tidak dipakai lagi.
    $embedPeta = $adaKoordinat
        ? sprintf(
            'https://www.openstreetmap.org/export/embed.html?bbox=%1$s,%2$s,%3$s,%4$s&layer=mapnik&marker=%5$s,%6$s',
            $perusahaan['longitude'] - 0.004,
            $perusahaan['latitude'] - 0.002,
            $perusahaan['longitude'] + 0.004,
            $perusahaan['latitude'] + 0.002,
            $perusahaan['latitude'],
            $perusahaan['longitude']
        )
        : null;
@endphp

<div class="flex flex-col gap-[14px]">
    {{-- Kartu ini memuat peta di antara dua blok label–nilai, jadi daftarnya
         dipecah dua <dl> agar setiap dt/dd tetap punya induk yang sah. --}}
    <dl class="grid grid-cols-1 gap-x-6">
        <x-profil-nilai label="Alamat Lengkap Perusahaan" :nilai="$perusahaan['alamat']" penuh />
    </dl>

    <div class="flex flex-col gap-[6px]">
        <span class="text-[14px] font-medium leading-[18px] text-[#3d444e]">Titik Perusahaan</span>

        <div class="flex flex-col gap-[8px] overflow-clip rounded-[8px] border border-[#e0e7f0]">
            @if ($embedPeta)
                <iframe src="{{ $embedPeta }}" title="Peta lokasi {{ $perusahaan['nama'] }}"
                    class="h-[180px] w-full border-0" width="754" height="180" loading="lazy"></iframe>
            @else
                <span
                    class="flex h-[120px] items-center justify-center px-4 text-center text-[13px] leading-[18px] text-[#566984]">{{ $titik ?: 'Titik perusahaan belum diatur.' }}</span>
            @endif

            <a href="{{ $tautanPeta }}" target="_blank" rel="noopener"
                class="flex items-center gap-[6px] px-[12px] pb-[10px] text-[13px] font-medium leading-[18px] text-[#2563eb]">
                <img src="{{ asset('assets/image/lowongan/icon-pin.svg') }}" alt="" class="size-[16px]"
                    width="16" height="16">
                Lihat di peta
            </a>
        </div>
    </div>

    <dl class="grid grid-cols-1 gap-x-6 gap-y-[14px] sm:grid-cols-2">
        <x-profil-nilai label="Kota" :nilai="$perusahaan['kota']" />
        <x-profil-nilai label="Provinsi" :nilai="$perusahaan['provinsi']" />
        <x-profil-nilai label="Kode Pos" :nilai="$perusahaan['kode_pos']" />
        <x-profil-nilai label="Nomor Telepon" :nilai="$perusahaan['telepon']" />
        <x-profil-nilai label="Email Perusahaan" :nilai="$perusahaan['email']" />

        <x-profil-nilai label="Link Situs Website">
            @if (filled($perusahaan['situs']))
                <a href="{{ $perusahaan['situs'] }}" target="_blank" rel="noopener"
                    class="text-[#2563eb] underline">{{ $perusahaan['situs'] }}</a>
            @endif
        </x-profil-nilai>
    </dl>
</div>