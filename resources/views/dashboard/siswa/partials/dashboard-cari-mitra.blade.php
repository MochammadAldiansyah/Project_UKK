{{--
    Kartu ajakan mencari mitra PKL untuk siswa yang belum memiliki mitra.

    Menampilkan ikon pencarian (sama dengan kartu "belum ada mitra" di halaman
    Absensi), ajakan mengajukan PKL, serta progres kelengkapan profil siswa.

    Props:
    - $profileCompleteness : int 0-100, dihitung dari field profil yang terisi
--}}
@php
    $lengkap = $profileCompleteness >= 100;
@endphp

<section class="flex flex-col justify-between gap-4 rounded-2xl border border-[#dadfe6] bg-white p-6 shadow-sm">
    <div class="flex flex-1 flex-col items-center justify-center gap-2 text-center">
        <div class="flex size-[53px] shrink-0 items-center justify-center rounded-[15px] bg-[#e9effd]">
            <img src="{{ asset('assets/image/lowongan/icon-empty-search.svg') }}" alt="" class="size-[27px]"
                width="27" height="27">
        </div>

        <p class="text-[20px] font-bold leading-[28px] text-[#172640]">Kamu belum memiliki Mitra Aktif</p>
        <p class="max-w-[520px] text-sm leading-5 text-[#566984]">Ajukan ke lowongan yang sesuai kompetensi
            keahlianmu. Pengajuan yang disetujui perusahaan akan menjadi mitra PKL kamu.</p>

        <a href="{{ route('dashboard.siswa.lowongan') }}"
            class="mt-1 inline-flex cursor-pointer items-center self-center rounded-lg bg-[#2563eb] px-4 py-2 text-xs font-medium text-white transition-colors hover:bg-[#1e4fbc]">
            Cari Mitra PKL
        </a>
    </div>

    {{-- Progres kelengkapan profil: dihitung dari field yang wajib terisi. --}}
    <div class="flex flex-col gap-2 border-t border-[#e9eef5] pt-3">
        <div class="flex items-center justify-between gap-3">
            <p class="text-[13px] font-semibold text-[#172640]">Kelengkapan Profil</p>
            <p class="text-[13px] font-bold text-[#172640]">{{ $profileCompleteness }}%</p>
        </div>

        <span class="h-3 w-full overflow-hidden rounded-full bg-[#e9effd]">
            <span class="block h-3 rounded-full bg-[#2563eb]"
                style="width: {{ $profileCompleteness }}%"></span>
        </span>

        @if (! $lengkap)
            <a href="{{ route('dashboard.siswa.profil') }}"
                class="w-fit text-[13px] leading-[18px] text-[#2563eb] underline">Lengkapi Profil agar bisa mengajukan
                Mitra PKL</a>
        @endif
    </div>
</section>
