{{--
    Kartu ringkasan dashboard (125px, radius 12, pembungkus ikon 38x38 radius 8).

    Dipakai role Sekolah maupun role lain supaya ukuran, jarak, dan tipografinya
    seragam; sebelumnya markup ini ditulis ulang di tiap halaman dashboard.

    Ikon memakai berkas SVG yang sudah putih, jadi cukup `asset()` biasa — tidak
    perlu aturan warna di CSS. Berkasnya dioper per halaman lewat prop `$ikon`
    supaya mengganti ikon satu halaman tidak menyentuh halaman lain.

    Props:
    - $label : judul kartu
    - $nilai : angka utama
    - $unit  : keterangan kecil di samping angka (opsional)
    - $ikon  : path relatif di bawah assets/image/, mis. "sekolah/total-siswa.svg"
    - $bg    : kelas Tailwind latar kartu
    - $tile  : kelas Tailwind latar pembungkus ikon
    - $bobot : bobot huruf angka; "semibold" (bawaan) atau "medium"
    - $bobotLabel : bobot huruf judul; kosong (bawaan) atau "medium"
--}}
@props([
    'label',
    'nilai',
    'unit' => null,
    'ikon',
    'bg' => 'bg-[#e9effd]',
    'tile' => 'bg-[#2563eb]',
    'warnaTile' => 'text-white',
    'bobot' => 'font-semibold',
    'bobotLabel' => '',
])

<div
    {{ $attributes->class(['relative h-[125px] w-full overflow-clip rounded-xl shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]', $bg]) }}>
    <span class="absolute top-4 left-6 flex size-[38px] items-center justify-center rounded-lg {{ $tile }} {{ $warnaTile }}">
        <img src="{{ asset('assets/image/' . $ikon) }}" alt="" class="size-[24px]">
    </span>

    <p class="absolute top-[25px] left-[78px] text-base {{ $bobotLabel }} text-[#233b56]">{{ $label }}</p>

    <p class="absolute top-[72px] left-6 flex items-baseline gap-2 text-[#233b56]">
        <span class="{{ $bobot }} text-[32px] leading-none">{{ $nilai }}</span>
        @if ($unit)
            <span class="font-normal text-[13px] text-[#667182]">{{ $unit }}</span>
        @endif
    </p>
</div>
