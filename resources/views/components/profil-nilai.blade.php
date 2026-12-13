{{--
    Satu pasang label–nilai pada tampilan ringkas Profil Perusahaan.

    Dipakai kartu Identitas, Kontak Dan Alamat, dan Penanggung Jawab PKL supaya
    tipografi & jaraknya seragam. Bila tidak ada slot dan `$nilai` kosong,
    nilainya ditampilkan sebagai "-".

    Props:
    - $label : judul kecil di atas nilai
    - $nilai : teks nilai (di-escape otomatis)
    - $penuh : true bila baris memakai lebar satu kolom penuh

    Slot:
    - default : isi nilai kaya (mis. tautan situs); menggantikan `$nilai`
--}}
@props([
    'label',
    'nilai' => null,
    'penuh' => false,
])

@php
    $adaSlot = isset($slot) && trim((string) $slot) !== '';
    $terisi = $adaSlot || filled($nilai);
@endphp

<div {{ $attributes->class(['flex flex-col gap-[4px]', 'sm:col-span-2' => $penuh]) }}>
    <dt class="text-[14px] font-medium leading-[18px] text-[#3d444e]">{{ $label }}</dt>
    <dd class="text-[15px] leading-[20px] {{ $terisi ? 'text-[#667182]' : 'text-[#8897ad]' }}">
        @if ($adaSlot)
            {{ $slot }}
        @else
            {{ filled($nilai) ? $nilai : '-' }}
        @endif
    </dd>
</div>