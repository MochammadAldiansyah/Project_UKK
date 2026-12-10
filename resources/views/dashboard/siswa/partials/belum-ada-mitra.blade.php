{{--
    Kartu status "belum punya mitra PKL". Dipakai di tiga halaman siswa:
    Absensi, Jurnal, dan Mitra PKL Saya, supaya tampilannya seragam.

    Props:
    - $judul      : judul kartu (mis. "Kamu belum memiliki Mitra Aktif")
    - $deskripsi  : penjelasan singkat di bawah judul
    - $tombol     : label tombol (default "Cari Mitra PKL")
    - $href       : tujuan tombol (default halaman Cari Lowongan)

    Bukan data backend: backend cukup mengirim flag $belumPunyaMitra ke view.
--}}
@php
    $tombol = $tombol ?? 'Cari Mitra PKL';
    $href = $href ?? route('dashboard.siswa.lowongan');
@endphp

<div class="flex flex-col gap-2 overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white px-6 py-[38px] text-center">
    <div class="flex size-[53px] shrink-0 items-center justify-center self-center rounded-[15px] bg-[#e9effd]">
        <img src="{{ asset('assets/image/lowongan/icon-empty-search.svg') }}" alt="" class="size-[27px]"
            width="27" height="27">
    </div>
    <p class="text-[20px] font-bold leading-[28px] text-[#172640]">{{ $judul }}</p>
    <p class="text-sm leading-5 text-[#566984]">{{ $deskripsi }}</p>
    <a href="{{ $href }}"
        class="mt-1 inline-flex cursor-pointer items-center self-center rounded-lg bg-[#e9effd] px-[14px] py-[9px] text-[13px] font-medium leading-[18px] text-[#2563eb] transition-colors hover:bg-[#dee8fc]">{{ $tombol }}</a>
</div>