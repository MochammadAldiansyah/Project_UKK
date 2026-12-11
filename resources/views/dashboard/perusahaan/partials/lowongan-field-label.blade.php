{{--
    Field label for the lowongan create/edit form. When the field is locked the
    padlock sits at the far right of the label row.

    Props:
    - $teks     : label text
    - $untuk    : matching input id (optional)
    - $terkunci : this single field is locked
--}}
@php
    $labelClass = 'text-base leading-[19px] text-[#3d444e]';
    $untuk = $untuk ?? null;
@endphp

@if ($terkunci)
    <div class="flex items-center justify-between gap-4">
        <label @if ($untuk) for="{{ $untuk }}" @endif class="{{ $labelClass }}">{{ $teks }}</label>
        <img src="{{ asset('assets/image/perusahaan/lock.svg') }}" alt="" class="size-6 shrink-0"
            aria-hidden="true">
    </div>
@else
    <label @if ($untuk) for="{{ $untuk }}" @endif class="{{ $labelClass }}">{{ $teks }}</label>
@endif
