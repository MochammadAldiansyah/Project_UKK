{{-- Kartu "Data Profil" + "Dokumen" -- dipakai di langkah 1 dan 3.
     Parameter: $profilSiswa (array datar dari controller). --}}
@php
    $profilSiswa = $profilSiswa ?? [];
    $profil = [
        'Nama Lengkap' => $profilSiswa['nama'] ?? '-',
        'NISN' => $profilSiswa['nisn'] ?? '-',
        'Kelas' => $profilSiswa['kelas'] ?? '-',
        'Sekolah' => $profilSiswa['sekolah'] ?? '-',
        'Kompetensi Keahlian' => $profilSiswa['kompetensi'] ?? '-',
        'Nomor HP' => $profilSiswa['no_hp'] ?? '-',
        'Email' => $profilSiswa['email'] ?? '-',
        'Alamat' => $profilSiswa['alamat'] ?? '-',
        'Pembimbing Sekolah' => ($profilSiswa['pembimbing_sekolah'] ?? null)
            ? $profilSiswa['pembimbing_sekolah']
                . (($profilSiswa['pembimbing_sekolah_hp'] ?? null)
                    ? ' <span class="mx-[6px] inline-block size-[5px] rounded-full bg-[#c3c6d7] align-middle"></span> ' . $profilSiswa['pembimbing_sekolah_hp']
                    : '')
            : '-',
    ];
@endphp

<section
    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">Data Profil</h2>
            <img src="{{ asset('assets/image/lowongan/icon-circle-check.svg') }}" alt="" class="size-[19px] shrink-0"
                width="19" height="19">
        </div>
        <a href="{{ route('dashboard.siswa.profil') }}"
            class="text-[14px] leading-[21px] text-[#1e4fbc] underline">Ubah di profil</a>
    </div>

    <div class="h-px w-full bg-[#e9eef5]"></div>

    <dl class="grid grid-cols-1 gap-x-4 gap-y-[12px] sm:grid-cols-2">
        @foreach ($profil as $label => $nilai)
            <div class="flex flex-col gap-[4px]">
                <dt class="text-[16px] font-medium leading-[22px] text-[#3d444e]">{{ $label }}</dt>
                <dd class="text-[16px] leading-[19px] tracking-[0.16px] text-[#667182]">{!! $nilai !!}</dd>
            </div>
        @endforeach
    </dl>
</section>

<section
    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">Dokumen</h2>
            <img src="{{ asset('assets/image/lowongan/icon-circle-check.svg') }}" alt="" class="size-[19px] shrink-0"
                width="19" height="19">
        </div>
        <a href="{{ route('dashboard.siswa.profil') }}"
            class="text-[14px] leading-[21px] text-[#1e4fbc] underline">Ubah di profil</a>
    </div>

    <div class="h-px w-full bg-[#e9eef5]"></div>

    <div class="flex items-center justify-between gap-3">
        <span class="text-[16px] leading-[22px] text-[#3d444e]">CV</span>
        @if ($profilSiswa['cv_url'] ?? null)
            {{-- CV sudah diunggah siswa pada halaman Profil Siswa. --}}
            <a href="{{ $profilSiswa['cv_url'] }}" target="_blank" rel="noopener"
                class="text-[14px] leading-[21px] text-[#1e4fbc] underline">Lihat</a>
        @else
            <a href="{{ route('dashboard.siswa.profil') }}"
                class="text-[14px] leading-[21px] text-[#8897ad] underline">Belum diunggah</a>
        @endif
    </div>
</section>
