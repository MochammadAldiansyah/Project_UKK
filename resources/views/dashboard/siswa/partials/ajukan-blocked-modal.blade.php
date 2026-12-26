{{-- popup penahan pengajuan --}}
@php
    $aksiLabel = $aksiLabel ?? null;
    $aksiUrl = $aksiUrl ?? null;
@endphp

<div id="{{ $id }}" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-judul"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div data-blocked-panel tabindex="-1"
        class="flex w-full max-w-[712px] flex-col gap-2 rounded-[15px] border border-[#e0e7f0] bg-white px-6 py-[38px] text-center shadow-xl focus:outline-none">
        <div class="flex size-[53px] shrink-0 items-center justify-center self-center rounded-[15px] bg-[#e9effd]">
            <img src="{{ asset('assets/image/lowongan/icon-circle-alert.svg') }}" alt="" class="size-[27px]"
                width="27" height="27">
        </div>

        <p id="{{ $id }}-judul" class="text-[20px] font-bold leading-[28px] text-[#172640]">{{ $judul }}</p>
        <p class="text-sm leading-5 text-[#566984]">{{ $deskripsi }}</p>

        @if ($aksiUrl !== null)
            <a href="{{ $aksiUrl }}"
                class="mt-2 inline-flex h-[41px] items-center justify-center self-center rounded-[8px] bg-[#2563eb] px-6 text-[14px] font-medium leading-5 text-white transition-colors hover:bg-[#1e4fbc]">{{ $aksiLabel }}</a>
        @endif
    </div>
</div>