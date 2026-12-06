{{-- Kartu "Data Profil" + "Dokumen" -- dipakai di langkah 1 dan 3 --}}
@php
    $profil = [
        'Nama Lengkap' => 'NATHAN GRISELLA',
        'NISN' => '000800080008',
        'Kelas' => 'XII RPL 1',
        'Sekolah' => 'SMK Antartika 1 Sidoarjo',
        'Kompetensi Keahlian' => 'RPL/PPLG',
        'Nomor HP' => '08123456789',
        'Email' => 'nathansella@gmail.com',
        'Pembimbing Sekolah' => 'Pak Rizal <span class="mx-[6px] inline-block size-[5px] rounded-full bg-[#c3c6d7] align-middle"></span> 08111111111',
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
        <a href="{{ route('profile.edit') }}"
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
        <a href="{{ route('profile.edit') }}"
            class="text-[14px] leading-[21px] text-[#1e4fbc] underline">Ubah di profil</a>
    </div>

    <div class="h-px w-full bg-[#e9eef5]"></div>

    <div class="flex items-center justify-between gap-3">
        <span class="text-[16px] leading-[22px] text-[#3d444e]">CV</span>
        <button type="button"
            class="cursor-pointer text-[14px] leading-[21px] text-[#1e4fbc] underline">Lihat</button>
    </div>
</section>
