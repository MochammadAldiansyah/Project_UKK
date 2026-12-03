@extends('dashboard.layouts.app')

@section('page_title', 'Jurnal Siswa PKL')

@section('content')
    <div id="jurnal-perusahaan-page" class="flex flex-col gap-6 font-inter"
        data-fetch-url="{{ route('perusahaan.jurnal') }}"
        data-export-url="{{ route('perusahaan.jurnal.export') }}"
        data-detail-url-template="{{ route('perusahaan.jurnal.show', ['jurnal' => '__ID__']) }}"
        data-current-date="{{ $date_info['value'] }}"
        data-prev-date="{{ $date_info['prev'] }}"
        data-next-date="{{ $date_info['next'] }}"
        data-current-page="{{ $pagination['current_page'] }}"
        data-last-page="{{ $pagination['last_page'] }}">

        {{-- Welcome section --}}
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-6 py-8 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)]">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="text-2xl font-semibold leading-tight tracking-[-0.9px] text-[#3d444e] sm:text-[36px]">
                    Jurnal Harian Siswa PKL
                </h1>
                <div class="flex items-center gap-2 text-sm text-[#434655]">
                    <span>Dashboard</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Jurnal Siswa PKL</span>
                </div>
            </div>
            <div
                class="pointer-events-none absolute -top-24 -right-[42px] size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
            </div>
        </section>

        {{-- Ringkasan jurnal --}}
        <section class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">

            {{-- Total Siswa PKL --}}
            <div
                class="relative h-[143px] overflow-clip rounded-xl bg-[#e9effd] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#2563eb]">
                    <img src="{{ asset('assets/image/perusahaan/stat-total.svg') }}" alt="" class="size-[26px]"
                        width="26" height="26">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Siswa PKL</p>
                <p data-company-jurnal-stat="total_siswa"
                    class="font-inter absolute left-6 top-[86px] text-[32px] font-semibold leading-none text-[#233b56]">
                    {{ $stats['total_siswa'] }}</p>
            </div>

            {{-- Total Siswa Mengisi --}}
            <div
                class="relative h-[143px] overflow-clip rounded-xl bg-[#e6fcee] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#00df52]">
                    <img src="{{ asset('assets/image/perusahaan/stat-hadir.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Siswa Mengisi</p>
                <div class="font-inter absolute left-6 top-[86px] flex items-baseline gap-2">
                    <p data-company-jurnal-stat="total_mengisi"
                        class="text-[32px] font-semibold leading-none text-[#233b56]">{{ $stats['total_mengisi'] }}</p>
                    <span class="text-[13px] text-[#667182]">Siswa</span>
                </div>
            </div>

            {{-- Belum Mengisi --}}
            <div
                class="relative h-[143px] overflow-clip rounded-xl bg-[#ffe3fc] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#eb25d7]">
                    <img src="{{ asset('assets/image/perusahaan/stat-belum.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Belum Mengisi</p>
                <div class="font-inter absolute left-6 top-[86px] flex items-baseline gap-2">
                    <p data-company-jurnal-stat="belum_mengisi"
                        class="text-[32px] font-semibold leading-none text-[#233b56]">{{ $stats['belum_mengisi'] }}</p>
                    <span class="text-[13px] text-[#667182]">Siswa</span>
                </div>
            </div>

            {{-- Total Tidak Mengisi --}}
            <div
                class="relative h-[143px] overflow-clip rounded-xl bg-[#fde6e6] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#ee0202]">
                    <img src="{{ asset('assets/image/perusahaan/stat-alpha.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Tidak Mengisi</p>
                <div class="font-inter absolute left-6 top-[86px] flex items-baseline gap-2">
                    <p data-company-jurnal-stat="total_tidak_mengisi"
                        class="text-[32px] font-semibold leading-none text-[#233b56]">{{ $stats['total_tidak_mengisi'] }}</p>
                    <span class="text-[13px] text-[#667182]">Siswa</span>
                </div>
            </div>
        </section>

        {{-- Aksi & Filter Jurnal --}}
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">

            {{-- Pencarian nama siswa --}}
            <label
                class="flex items-center gap-2 rounded-lg border border-[#8897ad] bg-white px-4 py-2 focus-within:border-[#2563eb] lg:min-w-0 lg:flex-1 lg:max-w-[345px]">
                <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-4" width="16"
                    height="16">
                <input id="jurnal-search-input" type="search" value="{{ $filters['search'] }}"
                    placeholder="Cari nama siswa..."
                    class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
            </label>

            {{-- Navigasi tanggal --}}
            <div class="flex items-center gap-2">
                <button id="jurnal-prev-date" type="button"
                    class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] bg-white transition-all duration-200 hover:bg-slate-50 cursor-pointer"
                    aria-label="Tanggal sebelumnya">
                    <img src="{{ asset('assets/image/perusahaan/arrow-left.svg') }}" alt="" class="size-4"
                        width="16" height="16">
                </button>

                <div class="relative">
                    <button id="jurnal-date-trigger" type="button"
                        class="flex h-8 items-center gap-2 rounded-lg border border-[#8897ad] bg-white px-4 text-sm font-medium text-[#3d444e] transition-all duration-200 hover:bg-slate-50 cursor-pointer">
                        <img src="{{ asset('assets/image/perusahaan/calendar.svg') }}" alt="" class="size-5"
                            width="20" height="20">
                        <span id="jurnal-date-display">{{ $date_info['display'] }}</span>
                    </button>
                    <input id="jurnal-date-input" type="date" value="{{ $date_info['value'] }}"
                        aria-label="Pilih tanggal jurnal" class="sr-only">
                </div>

                <button id="jurnal-next-date" type="button"
                    class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] bg-white transition-all duration-200 hover:bg-slate-50 cursor-pointer"
                    aria-label="Tanggal berikutnya">
                    <img src="{{ asset('assets/image/perusahaan/arrow-right.svg') }}" alt="" class="size-4"
                        width="16" height="16">
                </button>
            </div>

            {{-- Ekspor Rekap --}}
            <div class="flex flex-wrap items-center gap-3 lg:ml-auto lg:shrink-0">
                <a id="jurnal-export-btn"
                    href="{{ route('perusahaan.jurnal.export', ['tanggal' => $date_info['value'], 'search' => $filters['search'], 'divisi' => $filters['divisi'], 'kegiatan' => $filters['kegiatan']]) }}"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-all duration-200 hover:bg-[#ffecc7] cursor-pointer">
                    <img src="{{ asset('assets/image/perusahaan/export.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                    Ekspor Rekap
                </a>
            </div>
        </div>

        {{-- Daftar Jurnal Harian --}}
        <section
            class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
            <h2 class="text-2xl font-medium text-[#233b56]">Daftar Jurnal Harian</h2>

            <div class="mt-4 overflow-x-auto rounded-xl border border-[#e7edf5]">
                <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                    <thead class="border-b border-[#e7edf5]">
                        <tr class="divide-x divide-[#e7edf5]">
                            <th class="px-4 py-3 font-medium text-[#667182]">No</th>
                            <th class="px-4 py-3 font-medium text-[#667182]">Nama</th>
                            <th class="px-4 py-3 font-medium text-[#667182]">Waktu Pengisian</th>
                            <th class="px-4 py-3 font-medium text-[#667182]">Kegiatan</th>
                            <th class="px-4 py-3 font-medium text-[#667182]">Bukti</th>
                            <th class="px-4 py-3 text-center font-medium text-[#667182]">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#e7edf5] text-[#667182]">
                        @forelse ($rows as $index => $row)
                            <tr class="divide-x divide-[#e7edf5]">
                                <td class="px-4 py-4">{{ ($pagination['from'] ?? 0) > 0 ? $pagination['from'] + $index : $index + 1 }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $row["nama"] }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $row["waktu"] }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $row["kegiatan"] }}</td>
                                <td class="px-4 py-4">
                                    @if ($row["bukti_url"])
                                        <img src="{{ $row["bukti_url"] }}" alt="Bukti jurnal {{ $row["kegiatan"] }}"
                                            class="h-[60px] w-[88px] rounded object-cover" width="88" height="60">
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex justify-center">
                                        <button type="button"
                                            data-open-jurnal-detail
                                            data-jurnal-id="{{ $row["id"] }}"
                                            data-tanggal="{{ $row["tanggal_formatted"] }}"
                                            data-nama="{{ $row["nama"] }}"
                                            data-sekolah="{{ $row["sekolah"] }}"
                                            data-kegiatan="{{ $row["kegiatan"] }}"
                                            data-waktu="{{ $row["waktu"] }}"
                                            data-deskripsi="{{ $row["deskripsi"] }}"
                                            data-bukti="{{ $row["bukti_url"] }}"
                                            class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                            aria-label="Lihat jurnal {{ $row["kegiatan"] }}">
                                            <img src="{{ asset("assets/image/jurnal/icon-eye.svg") }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-[#667182]">Belum ada jurnal siswa.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
                <p id="jurnal-pagination-text" class="text-sm text-[#6d798a]">
                    @if ($pagination['total'] > 0)
                        {{ $pagination['from'] }}-{{ $pagination['to'] }} dari {{ $pagination['total'] }} data
                    @else
                        0 dari 0 data
                    @endif
                </p>

                <div class="flex items-center gap-4 sm:ml-auto">
                    <select id="jurnal-page-select"
                        class="h-8 rounded-lg border border-[#8897ad] bg-white py-0 pl-2.5 pr-8 text-sm text-[#3d444e] focus:border-[#2563eb] focus:ring-0"
                        aria-label="Halaman">
                        @for ($page = 1; $page <= max(1, $pagination['last_page']); $page++)
                            <option value="{{ $page }}" @selected($page === $pagination['current_page'])>{{ $page }}
                            </option>
                        @endfor
                    </select>

                    <div class="flex items-center gap-2">
                        <button id="jurnal-prev-page" type="button" @disabled($pagination['current_page'] <= 1)
                            class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 {{ $pagination['current_page'] <= 1 ? 'opacity-40 cursor-not-allowed' : '' }}"
                            aria-label="Halaman sebelumnya">
                            <img src="{{ asset('assets/image/perusahaan/arrow-left.svg') }}" alt=""
                                class="size-4" width="16" height="16">
                        </button>
                        <button id="jurnal-next-page" type="button" @disabled($pagination['current_page'] >= $pagination['last_page'])
                            class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 {{ $pagination['current_page'] >= $pagination['last_page'] ? 'opacity-40 cursor-not-allowed' : '' }}"
                            aria-label="Halaman berikutnya">
                            <img src="{{ asset('assets/image/perusahaan/arrow-right.svg') }}" alt=""
                                class="size-4" width="16" height="16">
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <x-jurnal-detail-modal />
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/jurnal/utils.js') }}"></script>
    <script src="{{ asset('assets/js/jurnal/create-modal.js') }}"></script>
    <script src="{{ asset('assets/js/jurnal/detail-modal.js') }}"></script>
    <script src="{{ asset('assets/js/jurnal/student.js') }}"></script>
    <script src="{{ asset('assets/js/jurnal/company.js') }}"></script>
    <script src="{{ asset('assets/js/jurnal.js') }}"></script>
@endpush
