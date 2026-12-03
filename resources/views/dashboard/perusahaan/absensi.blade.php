@extends('dashboard.layouts.app')

@section('page_title', 'Absensi')

@section('content')
    <div id="perusahaan-absensi-page" data-fetch-url="{{ route('perusahaan.absensi') }}"
        data-export-url="{{ route('perusahaan.absensi.export') }}" data-current-date="{{ $date_info['value'] }}"
        data-prev-date="{{ $date_info['prev'] }}" data-next-date="{{ $date_info['next'] }}"
        data-current-page="{{ $pagination['current_page'] }}" data-last-page="{{ $pagination['last_page'] }}"
        data-izin-detail-url-template="{{ route('perusahaan.absensi.izin.detail', ['student' => '__ID__']) }}"
        class="flex flex-col gap-6 font-inter">

        <!-- Welcome section -->
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-6 py-8 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)]">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="text-2xl font-semibold leading-tight tracking-[-0.9px] text-[#3d444e] sm:text-[36px]">Absensi
                    Harian Siswa PKL</h1>
                <div class="flex items-center gap-2 text-sm text-[#434655]">
                    <span>Perusahaan</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Absensi</span>
                </div>
            </div>
            <div
                class="pointer-events-none absolute -top-24 -right-[42px] size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
            </div>
        </section>

        <!-- Ringkasan absensi -->
        <section class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-5">

            <!-- Total siswa PKL -->
            <div
                class="relative h-[143px] overflow-clip rounded-xl bg-[#e9effd] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#2563eb]">
                    <img src="{{ asset('assets/image/perusahaan/stat-total.svg') }}" alt="" class="size-[26px]"
                        width="26" height="26">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Siswa PKL</p>
                <p data-company-stat="total_siswa"
                    class="font-inter absolute left-6 top-[86px] text-[32px] font-semibold leading-none text-[#233b56]">
                    {{ $stats['total_siswa'] }}</p>
                <p class="absolute right-6 top-[103px] text-[13px] text-[#667182]">Siswa</p>
            </div>

            <!-- Total kehadiran -->
            <div
                class="relative h-[143px] overflow-clip rounded-xl bg-[#e6fcee] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#00df52]">
                    <img src="{{ asset('assets/image/perusahaan/stat-hadir.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Kehadiran</p>
                <p data-company-stat="total_kehadiran"
                    class="font-inter absolute left-6 top-[86px] text-[32px] font-semibold leading-none text-[#233b56]">
                    {{ $stats['total_kehadiran'] }}</p>
                <p class="absolute right-6 top-[103px] text-[13px] text-[#667182]">Siswa</p>
            </div>

            <!-- Belum absen -->
            <div
                class="relative h-[143px] overflow-clip rounded-xl bg-[#ffe3fc] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#eb25d7]">
                    <img src="{{ asset('assets/image/perusahaan/stat-belum.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Belum Absen</p>
                <p data-company-stat="belum_absen"
                    class="font-inter absolute left-6 top-[86px] text-[32px] font-semibold leading-none text-[#233b56]">
                    {{ $stats['belum_absen'] }}</p>
                <p class="absolute right-6 top-[103px] text-[13px] text-[#667182]">Siswa</p>
            </div>

            <!-- Total izin & sakit -->
            <div
                class="relative h-[143px] overflow-clip rounded-xl bg-[#fff7e6] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#ffae00]">
                    <img src="{{ asset('assets/image/perusahaan/stat-izin.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Izin &amp; Sakit</p>
                <p data-company-stat="total_izin_sakit"
                    class="font-inter absolute left-6 top-[86px] text-[32px] font-semibold leading-none text-[#233b56]">
                    {{ $stats['total_izin_sakit'] }}</p>
                <p class="absolute right-6 top-[103px] text-[13px] text-[#667182]">Siswa</p>
            </div>

            <!-- Total alpha -->
            <div
                class="relative h-[143px] overflow-clip rounded-xl bg-[#fde6e6] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#ee0202]">
                    <img src="{{ asset('assets/image/perusahaan/stat-alpha.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Alpha</p>
                <p data-company-stat="total_alpha"
                    class="font-inter absolute left-6 top-[86px] text-[32px] font-semibold leading-none text-[#233b56]">
                    {{ $stats['total_alpha'] }}</p>
                <p class="absolute right-6 top-[103px] text-[13px] text-[#667182]">Siswa</p>
            </div>
        </section>

        <!-- Aksi absensi -->
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">

            <!-- Pencarian nama siswa -->
            <label
                class="flex items-center gap-2 rounded-lg border border-[#8897ad] px-4 py-2 focus-within:border-[#2563eb] lg:min-w-0 lg:flex-1 lg:max-w-[345px]">
                <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-4" width="16"
                    height="16">
                <input id="perusahaan-search-input" type="search" value="{{ $filters['search'] }}"
                    placeholder="Cari nama siswa..."
                    class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
            </label>

            <!-- Filter divisi -->
            <div class="relative lg:w-[168px] lg:shrink-0">
                <select id="perusahaan-divisi-select"
                    class="w-full appearance-none rounded-lg border border-[#8897ad] bg-none bg-white px-4 py-2 pr-9 text-sm text-[#3d444e] focus:border-[#2563eb] focus:ring-0">
                    <option value="semua" @selected($filters['divisi'] === 'semua')>Semua Divisi</option>
                    @foreach ($divisions as $division)
                        <option value="{{ $division }}" @selected($filters['divisi'] === $division)>{{ $division }}</option>
                    @endforeach
                </select>
                <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                    class="pointer-events-none absolute right-4 -mt-3 size-4 -translate-y-1/2" width="16"
                    height="16">
            </div>

            <!-- Filter status -->
            <div class="relative lg:w-[168px] lg:shrink-0">
                <select id="perusahaan-status-select"
                    class="w-full appearance-none rounded-lg border border-[#8897ad] bg-none bg-white px-4 py-2 pr-9 text-sm text-[#3d444e] focus:border-[#2563eb] focus:ring-0">
                    <option value="semua" @selected($filters['status'] === 'semua')>Semua Status</option>
                    <option value="hadir" @selected($filters['status'] === 'hadir')>Hadir</option>
                    <option value="terlambat" @selected($filters['status'] === 'terlambat')>Terlambat</option>
                    <option value="izin" @selected($filters['status'] === 'izin')>Izin</option>
                    <option value="sakit" @selected($filters['status'] === 'sakit')>Sakit</option>
                    <option value="belum_absen" @selected($filters['status'] === 'belum_absen')>Belum Absen</option>
                    <option value="alpha" @selected($filters['status'] === 'alpha')>Alpha</option>
                </select>
                <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                    class="pointer-events-none absolute right-4 -mt-3 size-4 -translate-y-1/2" width="16"
                    height="16">
            </div>

            <div class="flex flex-wrap items-center gap-3 lg:ml-auto lg:shrink-0">
                <!-- Navigasi tanggal -->
                <div class="flex items-center gap-2">
                    <button id="perusahaan-prev-date" type="button"
                        class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 active:translate-y-0"
                        aria-label="Tanggal sebelumnya">
                        <img src="{{ asset('assets/image/perusahaan/arrow-left.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                    </button>

                    <div class="relative">
                        <button id="perusahaan-date-trigger" type="button"
                            class="flex h-8 items-center gap-2 rounded-lg border border-[#8897ad] px-4 text-sm font-medium text-[#3d444e] transition-all duration-200 hover:bg-slate-50">
                            <img src="{{ asset('assets/image/perusahaan/calendar.svg') }}" alt="" class="size-5"
                                width="20" height="20">
                            <span id="perusahaan-date-display">{{ $date_info['display'] }}</span>
                        </button>
                        <input id="perusahaan-date-input" type="date" value="{{ $date_info['value'] }}"
                            aria-label="Pilih tanggal absensi" class="sr-only">
                    </div>

                    <button id="perusahaan-next-date" type="button"
                        class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 active:translate-y-0"
                        aria-label="Tanggal berikutnya">
                        <img src="{{ asset('assets/image/perusahaan/arrow-right.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                    </button>
                </div>

                <a id="perusahaan-export-btn"
                    href="{{ route('perusahaan.absensi.export', ['tanggal' => $date_info['value'], 'search' => $filters['search'], 'divisi' => $filters['divisi'], 'status' => $filters['status']]) }}"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-all duration-200 hover:bg-[#ffecc7]">
                    <img src="{{ asset('assets/image/perusahaan/export.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                    Ekspor Rekap
                </a>
            </div>
        </div>

        <!-- Daftar kehadiran -->
        <section
            class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
            <h2 class="text-2xl font-medium text-[#233b56]">Daftar Kehadiran</h2>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[1000px] border-collapse text-left text-sm">
                    <thead>
                        <tr>
                            <th
                                class="rounded-l-lg border-y border-l border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">
                                NO</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Nama</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Tanggal</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 text-center font-medium text-[#667182]">Status
                            </th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Masuk</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Pulang</th>
                            <th
                                class="rounded-r-lg border-y border-r border-[#dadfe6] px-4 py-2 text-center font-medium text-[#667182]">
                                Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="perusahaan-attendance-tbody" class="text-[#667182]">
                        @forelse ($rows as $index => $row)
                            <tr class="border-b border-[#e7edf5]">
                                <td class="px-4 py-4">{{ $pagination['from'] + $index }}</td>
                                <td class="px-4 py-4">{{ $row['name'] }}</td>
                                <td class="px-4 py-4">{{ $row['tanggal_formatted'] }}</td>
                                <td class="px-4 py-4 text-center">
                                    <span
                                        class="inline-flex min-w-[84px] justify-center whitespace-nowrap rounded px-3.5 py-1.5 {{ $row['status_badge_class'] }}">{{ $row['status_label'] }}</span>
                                </td>
                                <td class="px-4 py-4">
                                    @if ($row['jam_masuk'])
                                        <span
                                            class="inline-flex w-[84px] justify-center rounded px-3.5 py-1.5 {{ $row['jam_masuk_badge_class'] }}">{{ $row['jam_masuk'] }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    @if ($row['jam_pulang'])
                                        <span
                                            class="inline-flex w-[84px] justify-center rounded px-3.5 py-1.5 {{ $row['jam_pulang_badge_class'] }}">{{ $row['jam_pulang'] }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex justify-center">
                                        @if (in_array($row['status_key'], ['izin', 'sakit', 'dispensasi'], true))
                                            <button type="button"
                                                data-open-izin-detail
                                                data-student-id="{{ $row['user_id'] }}"
                                                data-date="{{ $row['tanggal_value'] ?? $date_info['value'] }}"
                                                class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                                aria-label="Lihat detail {{ $row['status_label'] }}">
                                                <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                    class="h-5 w-[22px]" width="22" height="20">
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-[#667182]">Tidak ada data siswa.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center">
                <p id="perusahaan-pagination-text" class="text-sm text-[#6d798a]">
                    @if ($pagination['total'] > 0)
                        {{ $pagination['from'] }}-{{ $pagination['to'] }} dari {{ $pagination['total'] }} data
                    @else
                        0 dari 0 data
                    @endif
                </p>

                <div class="flex items-center gap-4 sm:ml-auto">
                    <select id="perusahaan-page-select"
                        class="h-8 rounded-lg border border-[#8897ad] bg-white py-0 pl-2.5 pr-8 text-sm text-[#3d444e] focus:border-[#2563eb] focus:ring-0"
                        aria-label="Halaman">
                        @for ($page = 1; $page <= max(1, $pagination['last_page']); $page++)
                            <option value="{{ $page }}" @selected($page === $pagination['current_page'])>{{ $page }}
                            </option>
                        @endfor
                    </select>

                    <div class="flex items-center gap-2">
                        <button id="perusahaan-prev-page" type="button" @disabled($pagination['current_page'] <= 1)
                            class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 active:translate-y-0 {{ $pagination['current_page'] <= 1 ? 'opacity-40 cursor-not-allowed' : '' }}"
                            aria-label="Halaman sebelumnya">
                            <img src="{{ asset('assets/image/perusahaan/arrow-left.svg') }}" alt=""
                                class="size-4" width="16" height="16">
                        </button>
                        <button id="perusahaan-next-page" type="button" @disabled($pagination['current_page'] >= $pagination['last_page'])
                            class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 active:translate-y-0 {{ $pagination['current_page'] >= $pagination['last_page'] ? 'opacity-40 cursor-not-allowed' : '' }}"
                            aria-label="Halaman berikutnya">
                            <img src="{{ asset('assets/image/perusahaan/arrow-right.svg') }}" alt=""
                                class="size-4" width="16" height="16">
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <x-izin-detail-modal />
@endsection
