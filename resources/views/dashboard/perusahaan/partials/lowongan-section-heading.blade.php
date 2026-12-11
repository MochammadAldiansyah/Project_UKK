{{--
    Numbered section heading for the lowongan create/edit form.

    Props:
    - $nomor      : section number shown before the title
    - $judul      : section title
    - $terkunci   : this whole section is locked
    - $adaPelamar : the form is in the "already has applicants" state

    On a form with applicants the title carries a filled check and locked
    sections add a padlock at the end of the row; otherwise the title carries
    the plain outline circle.
--}}
@php
    $ikon = $adaPelamar
        ? 'assets/image/perusahaan/circle-check-fill.svg'
        : 'assets/image/lowongan/icon-circle-outline.svg';
    $ukuranIkon = $adaPelamar ? 'size-[20px]' : 'size-[17.4px]';
@endphp

<div class="flex items-center gap-3.5 border-b border-[#e9eef5] pb-3">
    <div class="flex min-w-0 flex-1 items-center gap-2 overflow-clip">
        <h2 class="text-lg leading-[23px] font-semibold text-[#172640]">{{ $nomor }}. {{ $judul }}</h2>
        <img src="{{ asset($ikon) }}" alt="" class="{{ $ukuranIkon }} shrink-0" aria-hidden="true">
    </div>
    @if ($terkunci)
        <img src="{{ asset('assets/image/perusahaan/lock.svg') }}" alt="" class="size-6 shrink-0"
            aria-hidden="true">
    @endif
</div>
