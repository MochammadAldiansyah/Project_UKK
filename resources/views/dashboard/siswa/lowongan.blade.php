@extends('dashboard.layouts.app')

@section('page_title', 'Cari Lowongan')

@section('content')
    <div class="flex flex-col gap-6 font-inter">

        <!-- Welcome section -->
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-5 py-6 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] sm:px-8 sm:py-8">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="pt-2 text-2xl font-semibold leading-tight tracking-[-0.9px] text-[#3d444e] sm:text-4xl">Cari Lowongan PKL</h1>
                <div class="flex items-center gap-2 text-sm text-[#434655]">
                    <span>Dashboard</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Cari Lowongan</span>
                </div>
            </div>
            <div
                class="pointer-events-none absolute -top-24 -right-10 size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
            </div>
        </section>

        {{-- Pencarian dan filter --}}
        <form method="GET"
            class="rounded-2xl border border-[#e0e7f0] bg-white p-4 shadow-[0px_4px_14px_0px_rgba(15,38,82,0.05)]">
            <div class="flex flex-col gap-3 lg:flex-row">
                <label
                    class="flex flex-1 items-center gap-2.5 rounded-[10px] border border-[#dde6f1] bg-[#f8fafd] px-[13px] py-3">
                    <img src="{{ asset('assets/image/lowongan/icon-search.svg') }}" alt="" class="size-[18px] shrink-0"
                        width="18" height="18">
                    <input type="search" name="search" value="{{ request('search') }}"
                        placeholder="Cari nama perusahaan atau posisi..."
                        class="w-full bg-transparent text-sm text-[#3d444e] placeholder:text-[#667182] border-none focus-visible:ring-0">
                </label>

                <label
                    class="flex flex-1 items-center gap-2.5 rounded-[10px] border border-[#dde6f1] bg-[#f8fafd] px-[13px] py-3 lg:w-[300px] lg:flex-none">
                    <img src="{{ asset('assets/image/lowongan/icon-location.svg') }}" alt=""
                        class="size-[19px] shrink-0" width="19" height="19">
                    <input type="text" name="lokasi" value="{{ request('lokasi') }}"
                        placeholder="Masukkan Kota atau Wilayah"
                        class="w-full bg-transparent text-sm text-[#3d444e] placeholder:text-[#667182] border-none focus-visible:ring-0">
                </label>

                <button type="submit"
                    class="inline-flex h-[46px] w-[78px] shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#2563eb] px-6 text-sm font-semibold tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc]">
                    Cari
                </button>
            </div>

            {{-- Baris filter --}}
            <div class="mt-3 flex flex-wrap items-center gap-2">
                {{-- Filter: Kompetensi keahlian --}}
                <div class="relative" data-filter-dropdown>
                    <button type="button" data-filter-trigger aria-expanded="false"
                        class="inline-flex cursor-pointer items-center gap-[9px] rounded-lg border border-[#dadfe6] bg-white px-[12px] py-[8px] text-[13px] font-medium leading-[18px] text-[#667182] transition-colors">
                        <span>Kompetensi keahlian</span>
                        <svg data-filter-chevron class="size-[14px] shrink-0 transition-transform duration-150" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                        </svg>
                    </button>

                    <div data-filter-menu
                        class="hidden absolute left-0 top-full z-30 mt-2 w-[300px] sm:w-[320px] rounded-2xl border border-[#e0e7f0] bg-white p-4 shadow-[0px_10px_30px_rgba(15,38,82,0.12)]">
                        <div class="space-y-4">
                            <div>
                                <p class="mb-2.5 text-xs font-semibold text-[#233b56]">Teknologi Informasi</p>
                                <div class="space-y-2.5">
                                    <label class="flex cursor-pointer items-start gap-2.5 select-none">
                                        <input type="checkbox" name="kompetensi[]" value="Pengembangan Perangkat Lunak"
                                            class="peer sr-only">
                                        <span
                                            class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#2563eb] peer-checked:bg-[#2563eb]">
                                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                stroke-width="3">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                        <span class="text-xs leading-relaxed text-[#667182]">Pengembangan Perangkat Lunak</span>
                                    </label>

                                    <label class="flex cursor-pointer items-start gap-2.5 select-none">
                                        <input type="checkbox" name="kompetensi[]"
                                            value="Teknik Jaringan Komputer dan Telekomunikasi" class="peer sr-only">
                                        <span
                                            class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#2563eb] peer-checked:bg-[#2563eb]">
                                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                stroke-width="3">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                        <span class="text-xs leading-relaxed text-[#667182]">Teknik Jaringan Komputer dan Telekomunikasi</span>
                                    </label>

                                    <label class="flex cursor-pointer items-center gap-2.5 select-none">
                                        <input type="checkbox" name="kompetensi[]" value="Animasi" class="peer sr-only">
                                        <span
                                            class="flex size-5 shrink-0 items-center justify-center rounded border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#2563eb] peer-checked:bg-[#2563eb]">
                                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                stroke-width="3">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                        <span class="text-xs text-[#667182]">Animasi</span>
                                    </label>
                                </div>
                            </div>

                            <div>
                                <p class="mb-2.5 text-xs font-semibold text-[#233b56]">Teknik Elektro &amp; Otomasi</p>
                                <div class="space-y-2.5">
                                    <label class="flex cursor-pointer items-center gap-2.5 select-none">
                                        <input type="checkbox" name="kompetensi[]" value="Teknik Instalasi Tenaga Listrik"
                                            class="peer sr-only">
                                        <span
                                            class="flex size-5 shrink-0 items-center justify-center rounded border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#2563eb] peer-checked:bg-[#2563eb]">
                                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                stroke-width="3">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                        <span class="text-xs text-[#667182]">Teknik Instalasi Tenaga Listrik</span>
                                    </label>

                                    <label class="flex cursor-pointer items-center gap-2.5 select-none">
                                        <input type="checkbox" name="kompetensi[]" value="Teknik Otomasi Industri"
                                            class="peer sr-only">
                                        <span
                                            class="flex size-5 shrink-0 items-center justify-center rounded border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#2563eb] peer-checked:bg-[#2563eb]">
                                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                stroke-width="3">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                        <span class="text-xs text-[#667182]">Teknik Otomasi Industri</span>
                                    </label>

                                    <label class="flex cursor-pointer items-center gap-2.5 select-none">
                                        <input type="checkbox" name="kompetensi[]" value="Teknik Elektronika Industri"
                                            class="peer sr-only">
                                        <span
                                            class="flex size-5 shrink-0 items-center justify-center rounded border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#2563eb] peer-checked:bg-[#2563eb    ]">
                                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                stroke-width="3">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </span>
                                        <span class="text-xs text-[#667182]">Teknik Elektronika Industri</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Filter: Tempat Kerja --}}
                <div class="relative" data-filter-dropdown>
                    <button type="button" data-filter-trigger aria-expanded="false"
                        class="inline-flex cursor-pointer items-center gap-[9px] rounded-lg border border-[#dadfe6] bg-white px-[12px] py-[8px] text-[13px] font-medium leading-[18px] text-[#667182] transition-colors">
                        <span>Tempat Kerja</span>
                        <svg data-filter-chevron class="size-[14px] shrink-0 transition-transform duration-150" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                        </svg>
                    </button>

                    <div data-filter-menu
                        class="hidden absolute left-0 top-full z-30 mt-2 w-[220px] rounded-2xl border border-[#e0e7f0] bg-white p-4 shadow-[0px_10px_30px_rgba(15,38,82,0.12)]">
                        <div class="space-y-3">
                            <label class="flex cursor-pointer items-center gap-2.5 select-none">
                                <input type="checkbox" name="tempat_kerja[]" value="WFO" class="peer sr-only">
                                <span
                                    class="flex size-5 shrink-0 items-center justify-center rounded border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#2563eb] peer-checked:bg-[#2563eb]">
                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                <span class="text-xs text-[#667182]">WFO</span>
                            </label>

                            <label class="flex cursor-pointer items-center gap-2.5 select-none">
                                <input type="checkbox" name="tempat_kerja[]" value="WFH" class="peer sr-only">
                                <span
                                    class="flex size-5 shrink-0 items-center justify-center rounded border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#2563eb] peer-checked:bg-[#2563eb]">
                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                <span class="text-xs text-[#667182]">WFH</span>
                            </label>

                            <label class="flex cursor-pointer items-center gap-2.5 select-none">
                                <input type="checkbox" name="tempat_kerja[]" value="Hybrid" class="peer sr-only">
                                <span
                                    class="flex size-5 shrink-0 items-center justify-center rounded border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#2563eb] peer-checked:bg-[#2563eb]">
                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                <span class="text-xs text-[#667182]">Hybrid</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        {{-- Judul hasil pencarian + grid --}}
        <div class="flex flex-col gap-[14px]">
            <section class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-col gap-[3px]">
                    <h2 class="text-[22px] font-bold leading-[28px] text-[#172640]">Semua lowongan</h2>
                    <p id="hasil-jumlah" class="text-[13px] leading-[19px] text-[#566984]">{{ count($lowongan) }} lowongan ditemukan</p>
                </div>

                <button type="button" id="hasil-urutkan"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-[#dadfe6] bg-white px-[12px] py-[8px]">
                    <span class="text-xs leading-[18px] text-[#566984]">Urutkan:</span>
                    <span class="text-[13px] font-semibold leading-[18px] text-[#172640]">Terbaru</span>
                    <svg class="size-[15px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="#172640"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                    </svg>
                </button>
            </section>

            {{-- Grid lowongan --}}
            <div id="lowongan-grid" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($lowongan as $item)
                <article data-search="{{ strtolower($item['posisi'] . ' ' . $item['perusahaan'] . ' ' . $item['lokasi'] . ' ' . $item['jurusan'] . ' ' . $item['industri']) }}"
                    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    {{-- Logo dan status --}}
                    <div class="flex items-center justify-between">
                        <div class="flex size-[46px] shrink-0 items-center justify-center overflow-clip rounded-[11px] bg-[#eaf1ff]">
                            @if ($item['logo'])
                                <img src="{{ $item['logo'] }}" alt="Logo {{ $item['perusahaan'] }}"
                                    class="size-full object-cover">
                            @else
                                <span class="text-sm font-semibold text-[#2563eb]"
                                    aria-hidden="true">{{ $item['inisial'] }}</span>
                            @endif
                        </div>
                        <span
                            class="rounded-full bg-[#e9effd] px-[9px] py-[5px] text-[11px] font-semibold leading-[15px] text-[#1e4fbc]">{{ $item['mode'] }}</span>
                    </div>

                    {{-- Posisi dan perusahaan --}}
                    <div class="flex flex-col gap-[3px]">
                        <h3 class="text-[18px] font-bold leading-[23px] text-[#172640]">{{ $item['posisi'] }}</h3>
                        <p class="text-[13px] font-semibold leading-[18px] text-[#34445f]">{{ $item['perusahaan'] }}</p>
                        <p class="text-xs leading-[17px] text-[#566984]">{{ $item['industri'] }}</p>
                    </div>

                    <div class="h-px w-full bg-[#e9eef5]"></div>

                    {{-- Informasi lowongan --}}
                    <div class="flex flex-col gap-[7px]">
                        <div class="flex items-center gap-2">
                            <svg class="size-[17px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="#566984"
                                stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 21s7-4.35 7-10a7 7 0 10-14 0c0 5.65 7 10 7 10z" />
                                <circle cx="12" cy="11" r="2.6" />
                            </svg>
                            <span class="text-[13px] leading-[18px] text-[#465872]">{{ $item['lokasi'] }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <svg class="size-[17px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="#566984"
                                stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M22 10L12 5 2 10l10 5 10-5z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12v5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5" />
                            </svg>
                            <span class="text-[13px] leading-[18px] text-[#465872]">{{ $item['jurusan'] }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <svg class="size-[17px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="#566984"
                                stroke-width="1.7">
                                <rect x="3" y="5" width="18" height="16" rx="2" />
                                <path stroke-linecap="round" d="M8 3v4M16 3v4M3 10h18" />
                            </svg>
                            <span class="text-[13px] leading-[18px] text-[#465872]">{{ $item['periode'] }}</span>
                        </div>
                    </div>

                    <a href="{{ route('dashboard.siswa.lowongan.show', $item['id']) }}"
                        class="inline-flex h-[40px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#e9effd] px-4 text-xs font-medium leading-[16px] tracking-[0.12px] text-[#2563eb] transition-colors hover:bg-[#dee8fc]">
                        Lihat Detail
                        <img src="{{ asset('assets/image/lowongan/icon-arrow-right.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                    </a>
                </article>
            @endforeach
            </div>

            {{-- Empty state --}}
            <div id="lowongan-kosong"
                class="{{ count($lowongan) === 0 ? 'flex' : 'hidden' }} flex-col gap-2 rounded-[15px] border border-[#e0e7f0] bg-white px-6 py-[38px] text-center">
                <div class="flex size-[53px] shrink-0 items-center justify-center self-center rounded-[15px] bg-[#e9effd]">
                    <img src="{{ asset('assets/image/lowongan/icon-empty-search.svg') }}" alt=""
                        class="size-[27px]">
                </div>
                <p class="text-[20px] font-bold leading-[28px] text-[#172640]">Belum ada lowongan yang cocok</p>
                <p class="text-sm leading-5 text-[#566984]">Coba kata kunci lain atau hapus filter untuk melihat lebih
                    banyak lowongan.</p>
                <a href="{{ route('dashboard.siswa.lowongan') }}"
                    class="mt-1 inline-flex cursor-pointer items-center self-center rounded-lg bg-[#e9effd] px-[14px] py-[9px] text-[13px] font-semibold leading-[18px] text-[#2563eb]">Reset
                    pencarian</a>
            </div>
        </div>

        {{-- Paginasi --}}
        @php
            $pageCount = max(1, $pagination['last_page']);
            $pageStart = max(1, min($pagination['current_page'] - 2, $pageCount - 4));
            $pageEnd = min($pageCount, $pageStart + 4);
            $navClass = 'flex size-9 items-center justify-center rounded-lg border border-[#e0e7f0] bg-white';
            $disabledClass = 'pointer-events-none opacity-40';
        @endphp

        <section id="lowongan-paginasi"
            class="{{ $pagination['total'] === 0 ? 'hidden' : 'flex' }} flex-wrap items-center justify-between gap-4">
            <p class="text-[13px] leading-[18px] text-[#566984]">
                @if ($pagination['total'] > 0)
                    Menampilkan {{ $pagination['from'] }}–{{ $pagination['to'] }} dari {{ $pagination['total'] }} lowongan
                @else
                    0 dari 0 lowongan
                @endif
            </p>

            <div class="flex items-center gap-1.5">
                <a href="{{ request()->fullUrlWithQuery(['page' => max(1, $pagination['current_page'] - 1)]) }}"
                    aria-label="Halaman sebelumnya"
                    class="{{ $navClass }} {{ $pagination['current_page'] <= 1 ? $disabledClass : '' }}">
                    <img src="{{ asset('assets/image/lowongan/icon-prev.svg') }}" alt="" class="h-[10px] w-[6px]"
                        width="6" height="10">
                </a>

                @for ($page = $pageStart; $page <= $pageEnd; $page++)
                    <a href="{{ request()->fullUrlWithQuery(['page' => $page]) }}"
                        @if ($page === $pagination['current_page']) aria-current="page" @endif
                        class="flex size-9 items-center justify-center rounded-lg border text-[13px] font-semibold leading-[18px] {{ $page === $pagination['current_page'] ? 'border-[#2563eb] bg-[#2563eb] text-white' : 'border-[#e0e7f0] bg-white text-[#34445f]' }}">{{ $page }}</a>
                @endfor

                <a href="{{ request()->fullUrlWithQuery(['page' => min($pageCount, $pagination['current_page'] + 1)]) }}"
                    aria-label="Halaman berikutnya"
                    class="{{ $navClass }} {{ $pagination['current_page'] >= $pageCount ? $disabledClass : '' }}">
                    <img src="{{ asset('assets/image/lowongan/icon-next.svg') }}" alt="" class="h-[10px] w-[6px]"
                        width="6" height="10">
                </a>
            </div>
        </section>
    </div>

    @endsection

@push('scripts')
    <script src="{{ asset('assets/js/lowongan-filter.js') }}"></script>
@endpush
