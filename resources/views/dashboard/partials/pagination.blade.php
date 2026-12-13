{{--
    Paginasi bergaya halaman Detail Perusahaan: < · 1 2 3 · >
    Dipakai halaman ber-backend (Absensi Siswa, Absensi Perusahaan, Jurnal Perusahaan).

    Dua mode:
    1. Tanpa `urlForPage` — tombol `<button>`; markup awal dari server lalu
       tombol angka dibangun ulang oleh AttendanceApp.renderPaginationControls()
       di public/assets/js/attendance/utils.js dan klik ditangani lewat event
       delegation pada elemen dengan data-pagination-root.
    2. Dengan `urlForPage` — tautan `<a href>` biasa, sehingga paginasi berfungsi
       tanpa JavaScript (dipakai tabel yang dirender penuh di server).

    Parameter:
    - rootId      id container (jadi target delegation)
    - textId      id teks ringkasan
    - prevId      id tombol sebelumnya
    - nextId      id tombol berikutnya
    - pagination  array {current_page, last_page, total, from, to}
    - urlForPage  callable(int $halaman): string — bila diisi, mode tautan dipakai
--}}
@php
    $urlForPage = $urlForPage ?? null;
    $pageCount = max(1, $pagination['last_page']);
    $pageStart = max(1, min($pagination['current_page'] - 2, $pageCount - 4));
    $pageEnd = min($pageCount, $pageStart + 4);
    $navClass =
        'flex size-9 items-center justify-center rounded-lg border border-[#e0e7f0] bg-white transition-colors hover:bg-[#f8fafd] disabled:cursor-not-allowed disabled:opacity-40';
    $nomorClass = fn (int $page): string => 'flex size-9 items-center justify-center rounded-lg border text-[13px] font-semibold leading-[18px] transition-colors '
        . ($page === $pagination['current_page']
            ? 'border-[#2563eb] bg-[#2563eb] text-white'
            : 'border-[#e0e7f0] bg-white text-[#34445f] hover:bg-[#f8fafd]');
@endphp

<div class="flex flex-wrap items-center justify-between gap-4">
    <p id="{{ $textId }}" class="text-sm text-[#6d798a]">
        @if ($pagination['total'] > 0)
            {{ $pagination['from'] }}-{{ $pagination['to'] }} dari {{ $pagination['total'] }} data
        @else
            0 dari 0 data
        @endif
    </p>

    <div id="{{ $rootId }}" class="flex items-center gap-1.5" data-pagination-root>
        @if ($urlForPage)
            {{-- Mode tautan: seluruh tombol memakai <a> supaya tetap bekerja
                 saat JavaScript dimatikan. --}}
            <a href="{{ $pagination['current_page'] > 1 ? $urlForPage($pagination['current_page'] - 1) : '#' }}"
                @if ($pagination['current_page'] <= 1) aria-disabled="true" tabindex="-1" @endif
                class="{{ $navClass }} {{ $pagination['current_page'] <= 1 ? 'pointer-events-none opacity-40' : '' }}"
                aria-label="Halaman sebelumnya">
                <img src="{{ asset('assets/image/lowongan/icon-prev.svg') }}" alt="" class="h-[10px] w-[6px]"
                    width="6" height="10">
            </a>

            @for ($page = $pageStart; $page <= $pageEnd; $page++)
                <a href="{{ $urlForPage($page) }}" @if ($page === $pagination['current_page']) aria-current="page" @endif
                    class="{{ $nomorClass($page) }}">{{ $page }}</a>
            @endfor

            <a href="{{ $pagination['current_page'] < $pagination['last_page'] ? $urlForPage($pagination['current_page'] + 1) : '#' }}"
                @if ($pagination['current_page'] >= $pagination['last_page']) aria-disabled="true" tabindex="-1" @endif
                class="{{ $navClass }} {{ $pagination['current_page'] >= $pagination['last_page'] ? 'pointer-events-none opacity-40' : '' }}"
                aria-label="Halaman berikutnya">
                <img src="{{ asset('assets/image/lowongan/icon-next.svg') }}" alt="" class="h-[10px] w-[6px]"
                    width="6" height="10">
            </a>
        @else
            <button id="{{ $prevId }}" type="button" @disabled($pagination['current_page'] <= 1)
                class="{{ $navClass }}" aria-label="Halaman sebelumnya">
                <img src="{{ asset('assets/image/lowongan/icon-prev.svg') }}" alt="" class="h-[10px] w-[6px]"
                    width="6" height="10">
            </button>

            @for ($page = $pageStart; $page <= $pageEnd; $page++)
                <button type="button" data-page-number="{{ $page }}"
                    @if ($page === $pagination['current_page']) aria-current="page" @endif
                    class="{{ $nomorClass($page) }}">{{ $page }}</button>
            @endfor

            <button id="{{ $nextId }}" type="button" @disabled($pagination['current_page'] >= $pagination['last_page'])
                class="{{ $navClass }}" aria-label="Halaman berikutnya">
                <img src="{{ asset('assets/image/lowongan/icon-next.svg') }}" alt="" class="h-[10px] w-[6px]"
                    width="6" height="10">
            </button>
        @endif
    </div>
</div>