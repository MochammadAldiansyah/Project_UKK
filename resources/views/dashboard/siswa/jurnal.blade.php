@extends('dashboard.layouts.app')

@section('page_title', 'Jurnal')

@php
    // Varian "belum punya mitra". Default mati supaya perilaku halaman dengan
    // backend tetap sama; backend cukup mengirim $belumPunyaMitra = true
    // (lihat AGENTS.md » Aturan tampilan cadangan).
    $belumPunyaMitra = $belumPunyaMitra ?? false;

    if ($belumPunyaMitra) {
        // Statistik tetap tampil dengan angka 0 (sesuai design), data-* di root
        // div diberi nilai default supaya JS jurnal tidak error.
        $summary = $summary ?? ['day_number' => 0, 'total_filled' => 0, 'total_missed' => 0];
        $pagination = $pagination ?? ['current_page' => 1, 'last_page' => 1, 'from' => 0];
        $week_info = $week_info ?? [
            'value' => now()->toDateString(),
            'prev' => now()->subWeek()->toDateString(),
            'next' => now()->addWeek()->toDateString(),
            'number' => 1,
            'month_label' => now()->locale('id')->translatedFormat('F Y'),
        ];
        $today_label = $today_label ?? now()->locale('id')->translatedFormat('l, d F Y');
        $today_value = $today_value ?? now()->toDateString();
    }
@endphp

@section('content')
    <div id="jurnal-siswa-page" class="flex flex-col gap-6 font-inter"
        data-fetch-url="{{ route('dashboard.siswa.jurnal') }}"
        data-store-url="{{ route('dashboard.siswa.jurnal.store') }}"
        data-export-url="{{ route('dashboard.siswa.jurnal.export') }}"
        data-detail-url-template="{{ route('dashboard.siswa.jurnal.show', ['jurnal' => '__ID__']) }}"
        data-current-date="{{ $week_info['value'] }}"
        data-prev-date="{{ $week_info['prev'] }}"
        data-next-date="{{ $week_info['next'] }}"
        data-current-page="{{ $pagination['current_page'] }}"
        data-last-page="{{ $pagination['last_page'] }}">

        <!-- Welcome section -->
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-5 py-6 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] sm:px-8 sm:py-8">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="text-2xl font-semibold leading-tight tracking-[-0.9px] text-[#3d444e] sm:text-4xl">Jurnal
                    Harian PKL</h1>
                <div class="flex items-center gap-2 text-sm text-[#434655]">
                    <span>Dashboard</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Jurnal</span>
                </div>
            </div>
            <div
                class="pointer-events-none absolute -top-24 -right-10 size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
            </div>

        </section>
        <!-- Ringkasan jurnal -->
        <section class="grid grid-cols-1 gap-6 md:grid-cols-3">

            <!-- Hari ke -->
            <div
                class="relative h-[125px] overflow-clip rounded-xl bg-[#e9effd] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-4 flex size-[38px] items-center justify-center rounded-lg bg-[#2563eb]">
                    <img src="{{ asset('assets/image/icon/stat-total-absensi.svg') }}" alt="" class="size-[26px]"
                        width="26" height="26">
                </span>
                <p class="absolute left-[78px] top-[27px] text-base text-[#233b56]">Hari Ke</p>
                <p data-jurnal-stat="day_number"
                    class="font-inter absolute bottom-4 left-6 text-[32px] font-semibold leading-none text-[#233b56]">{{ $summary['day_number'] }}
                </p>
            </div>

            <!-- Total mengisi -->
            <div
                class="relative h-[125px] overflow-clip rounded-xl bg-[#e6fcee] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-4 flex size-[38px] items-center justify-center rounded-lg bg-[#00df52]">
                    <img src="{{ asset('assets/image/perusahaan/stat-hadir.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </span>
                <p class="absolute left-[78px] top-[27px] text-base text-[#233b56]">Total Mengisi</p>
                <p class="font-inter absolute bottom-4 left-6 flex items-baseline gap-2 text-[32px] font-semibold leading-none text-[#233b56]">
                    <span data-jurnal-stat="total_filled">{{ $summary['total_filled'] }}</span>
                    <span class="text-[13px] font-normal text-[#667182]">Kali</span>
                </p>
            </div>

            <!-- Total tidak mengisi -->
            <div
                class="relative h-[125px] overflow-clip rounded-xl bg-[#fde6e6] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-4 flex size-[38px] items-center justify-center rounded-lg bg-[#ee0202]">
                    <img src="{{ asset('assets/image/perusahaan/stat-alpha.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                </span>
                <p class="absolute left-[78px] top-[27px] text-base text-[#233b56]">Total Tidak Mengisi</p>
                <p class="font-inter absolute bottom-4 left-6 flex items-baseline gap-2 text-[32px] font-semibold leading-none text-[#233b56]">
                    <span data-jurnal-stat="total_missed">{{ $summary['total_missed'] }}</span>
                    <span class="text-[13px] font-normal text-[#667182]">Kali</span>
                </p>
            </div>
        </section>


        @if ($belumPunyaMitra)
            @include('dashboard.siswa.partials.belum-ada-mitra', [
                'judul' => 'Kamu belum memiliki Mitra Aktif',
                'deskripsi' => 'Miliki Mitra PKL untuk dapat menggunakan fitur Jurnal Harian PKL',
            ])
        @else
        <!-- Aksi jurnal -->
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">

            <!-- Periode bulan -->
            <button type="button"
                class="inline-flex h-10 items-center justify-center rounded-lg border border-[#8897ad] px-4 text-sm text-[#3d444e] transition-all duration-200 hover:bg-slate-50">
                <span data-jurnal-month-display>{{ $week_info['month_label'] }}</span>
            </button>

            <!-- Navigasi minggu -->
            <div class="flex items-center gap-2" data-jurnal-period-nav>
                <button type="button" data-jurnal-period-prev
                    class="flex size-10 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 active:translate-y-0"
                    aria-label="Minggu sebelumnya">
                    <img src="{{ asset('assets/image/icon/arrow-left.svg') }}" alt="" class="size-4" width="16"
                        height="16">
                </button>

                <button type="button"
                    class="inline-flex h-10 items-center gap-2 rounded-lg border border-[#8897ad] px-4 text-sm text-[#3d444e] transition-all duration-200 hover:bg-slate-50">
                    <img src="{{ asset('assets/image/icon/calendar-days-muted.svg') }}" alt="" class="size-5"
                        width="20" height="20">
                    <span data-jurnal-period-display>Minggu Ke {{ $week_info['number'] }}</span>
                </button>

                <button type="button" data-jurnal-period-next
                    class="flex size-10 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 active:translate-y-0"
                    aria-label="Minggu berikutnya">
                    <img src="{{ asset('assets/image/icon/arrow-right.svg') }}" alt="" class="size-4" width="16"
                        height="16">
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-3 lg:ml-auto lg:shrink-0">
                <a href="{{ route('dashboard.siswa.jurnal.export') }}" data-jurnal-export
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-all duration-200 hover:bg-[#ffecc7] cursor-pointer">
                    <img src="{{ asset('assets/image/jurnal/icon-export-check.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                    Ekspor Jurnal
                </a>
                <button id="btn-open-jurnal-modal" type="button"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-all duration-200 hover:bg-[#1e4fbc] cursor-pointer">
                    <img src="{{ asset('assets/image/jurnal/icon-plus.svg') }}" alt="" class="size-[22px]"
                        width="22" height="22">
                    Buat Laporan
                </button>
            </div>
        </div>

        <!-- Riwayat jurnal -->
        <section
            class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
            <h2 class="mb-4 text-2xl font-medium text-[#233b56]">Daftar Jurnal Harian</h2>

            <div class="overflow-x-auto rounded-xl border border-[#e7edf5]">
                <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                    <thead class="border-b border-[#e7edf5]">
                        <tr class="divide-x divide-[#e7edf5]">
                            <th class="px-4 py-3 font-medium text-[#667182]">No</th>
                            <th class="px-4 py-3 font-medium text-[#667182]">Tanggal</th>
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
                                <td class="whitespace-nowrap px-4 py-4">{{ $row["tanggal_formatted"] }}</td>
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
                                <td colspan="6" class="px-4 py-8 text-center text-[#667182]">Belum ada jurnal harian.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        @endif
    </div>

    {{-- Modal Buat Laporan Harian PKL --}}
    <div id="jurnal-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div class="w-full max-w-[440px] rounded-2xl bg-white p-6 shadow-xl">
            <div class="mb-5">
                <h3 class="text-xl font-medium text-[#233b56]">Buat Laporan Harian PKL</h3>
                <p class="mt-1 text-xs text-[#667182]">{{ $today_label }}</p>
            </div>

            <div id="jurnal-form-error"
                class="mb-4 hidden rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
            </div>

            <form id="jurnal-form" method="POST" action="{{ route('dashboard.siswa.jurnal.store') }}"
                enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="tanggal" value="{{ $today_value }}">

                {{-- Kegiatan --}}
                <div>
                    <label for="jurnal-kegiatan" class="mb-2 block text-sm font-medium text-[#233b56]">Kegiatan</label>
                    <select id="jurnal-kegiatan" name="kegiatan" required
                        class="w-full rounded-lg border border-[#dadfe6] bg-white px-3.5 py-2.5 text-sm text-[#3d444e] focus:border-[#4F11F0] focus:outline-none">
                        <option value="" disabled selected>Pilih Kegiatan</option>
                        <option value="Praktik Kerja">Praktik Kerja</option>
                        <option value="Pengerjaan Proyek/Tugas">Pengerjaan Proyek/Tugas</option>
                        <option value="Rapat/Koordinasi">Rapat/Koordinasi</option>
                        <option value="Pelatihan">Pelatihan</option>
                        <option value="Pengenalan Lingkungan Kerja">Pengenalan Lingkungan Kerja</option>
                        <option value="Evaluasi dan Monitoring">Evaluasi dan Monitoring</option>
                    </select>
                </div>

                {{-- Deskripsi Kegiatan --}}
                <div>
                    <label for="jurnal-deskripsi" class="mb-2 block text-sm font-medium text-[#233b56]">Deskripsi Kegiatan</label>
                    <textarea id="jurnal-deskripsi" name="deskripsi" rows="4" required minlength="10" maxlength="500"
                        placeholder="Tuliskan detail kegiatan yang dilakukan"
                        class="w-full rounded-xl border border-[#dadfe6] bg-white px-3.5 py-2.5 text-sm text-[#3d444e] placeholder:text-[#98a2b3] focus:border-[#4F11F0] focus:outline-none"></textarea>
                    <p class="mt-1 text-right text-[11px] text-[#667182]">
                        <span id="jurnal-char-count">0</span>/500 Karakter
                    </p>
                </div>

                {{-- Lampiran Bukti Pendukung --}}
                <div>
                    <p class="mb-2 text-sm font-medium text-[#233b56]">Lampiran Bukti Pendukung</p>
                    <label for="jurnal-bukti"
                        class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-[#c7d0dd] bg-white px-4 py-6 text-center transition-colors hover:border-[#4F11F0] hover:bg-slate-50/50">
                        <img src="{{ asset('assets/image/icon/upload_image.svg') }}" alt="" class="mb-2 size-8" width="32" height="32">
                        <span class="text-xs font-medium text-[#3d444e]">
                            Seret file Anda atau <span class="font-semibold text-[#2563EB] underline-offset-2 hover:underline">browse</span>
                        </span>
                        <span id="jurnal-file-name" class="mt-1 text-[11px] text-[#98a2b3]">Ukuran maksimal file 10 MB</span>
                        <input id="jurnal-bukti" type="file" name="bukti" accept=".jpg,.jpeg,.png,.webp,.pdf" class="sr-only">
                    </label>
                </div>

                {{-- Action Buttons --}}
                <div class="grid grid-cols-2 gap-3 pt-1">
                    <button type="button" data-close-jurnal-modal
                        class="w-full cursor-pointer rounded-lg border border-[#dadfe6] bg-white px-4 py-2 text-xs font-medium text-[#3d444e] transition-colors hover:bg-slate-50 sm:text-sm">
                        Batal
                    </button>
                    <button type="submit"
                        class="w-full cursor-pointer rounded-lg bg-[#2563EB] px-4 py-2 text-xs font-medium text-white transition-colors hover:bg-[#2563EB] sm:text-sm">
                        Kirim Laporan
                    </button>
                </div>
            </form>
        </div>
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
