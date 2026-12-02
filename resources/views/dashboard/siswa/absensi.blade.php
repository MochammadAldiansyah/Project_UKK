@extends('dashboard.layouts.app')

@section('page_title', 'Absensi')

@section('content')
    <div id="siswa-absensi-page"
        data-fetch-url="{{ route('dashboard.siswa.absensi') }}"
        data-store-url="{{ route('dashboard.siswa.absensi.store') }}"
        data-izin-url="{{ route('dashboard.siswa.absensi.izin') }}"
        data-current-page="{{ $pagination['current_page'] }}"
        data-last-page="{{ $pagination['last_page'] }}"
        class="flex flex-col gap-6 font-inter">

        {{-- Welcome section --}}
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-5 py-6 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] sm:px-8 sm:py-8">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="text-2xl font-semibold leading-tight tracking-[-0.9px] text-[#3d444e] sm:text-4xl">Absensi
                    Harian Siswa PKL</h1>
                <div class="flex items-center gap-2 text-sm text-[#434655]">
                    <span>Siswa PKL</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Absensi</span>
                </div>
            </div>
            <div
                class="pointer-events-none absolute -top-24 -right-10 size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
            </div>
        </section>

        {{-- Ringkasan Absensi --}}
        <section class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">

            {{-- Total Absensi --}}
            <div class="relative h-[143px] overflow-clip rounded-xl bg-[#e9effd] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#2563eb]">
                    <img src="{{ asset('assets/image/icon/stat-total-absensi.svg') }}" alt="" class="size-[26px]"
                        width="26" height="26">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Absensi</p>
                <p data-stat="total_absensi" class="font-sans absolute left-6 top-[86px] text-[26px] leading-none text-[#233b56]">{{ $summary['total_absensi'] }} Kali</p>
                <p class="absolute right-6 top-[97px] text-[13px] text-[#667182]">Absensi</p>
            </div>

            {{-- Total Kehadiran --}}
            <div class="relative h-[143px] overflow-clip rounded-xl bg-[#e6fcee] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#00df52]">
                    <img src="{{ asset('assets/image/icon/stat-kehadiran.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Kehadiran</p>
                <p data-stat="total_kehadiran" class="font-sans absolute left-6 top-[86px] text-[26px] leading-none text-[#233b56]">{{ $summary['total_kehadiran'] }} Kali</p>
                <p class="absolute right-6 top-[97px] text-[13px] text-[#667182]">Absensi</p>
            </div>

            {{-- Total Izin & Sakit --}}
            <div class="relative h-[143px] overflow-clip rounded-xl bg-[#fff7e6] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#ffae00]">
                    <img src="{{ asset('assets/image/icon/stat-izin-sakit.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Izin &amp; Sakit</p>
                <p data-stat="total_izin_sakit" class="font-sans absolute left-6 top-[86px] text-[26px] leading-none text-[#233b56]">{{ $summary['total_izin_sakit'] }} Kali</p>
                <p class="absolute right-6 top-[97px] text-[13px] text-[#667182]">Absensi</p>
            </div>

            {{-- Total Alpha --}}
            <div class="relative h-[143px] overflow-clip rounded-xl bg-[#fde6e6] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#ee0202]">
                    <img src="{{ asset('assets/image/icon/stat-alpha.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Alpha</p>
                <p data-stat="total_alpha" class="font-sans absolute left-6 top-[86px] text-[26px] leading-none text-[#233b56]">{{ $summary['total_alpha'] }} Kali</p>
                <p class="absolute right-6 top-[97px] text-[13px] text-[#667182]">Absensi</p>
            </div>
        </section>

        {{-- Notifikasi Status --}}
        @if (session('status'))
            <div id="siswa-absensi-alert"
                class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                <span>{{ session('status') }}</span>
            </div>
        @elseif ($errors->any())
            <div id="siswa-absensi-alert"
                class="flex items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                <span>{{ $errors->first() }}</span>
            </div>
        @else
            <div id="siswa-absensi-alert" class="hidden"></div>
        @endif

        {{-- Aksi Absensi --}}
        <div class="flex items-center justify-end gap-3 sm:gap-4">
            <button id="btn-absen-siswa" type="button"
                data-action="{{ $buttonState['action'] }}"
                title="{{ $buttonState['hint'] }}"
                @disabled($buttonState['disabled'])
                class="inline-flex h-10 items-center justify-center whitespace-nowrap rounded-lg bg-[#00df52] px-4 text-xs font-medium text-white transition-all duration-200 hover:brightness-95 disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm">
                Absen
            </button>
            <a href="{{ route('dashboard.siswa.absensi.export') }}"
                class="inline-flex h-10 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-[#fff7e6] px-4 text-xs font-medium text-[#e69d00] transition-all duration-200 hover:bg-[#ffecc7] sm:text-sm">
                <img src="{{ asset('assets/image/icon/export.svg') }}" alt="" class="size-6" width="24"
                    height="24">
                Ekspor Absensi
            </a>
            <button id="btn-open-izin-modal" type="button"
                title="{{ $leaveButtonState['hint'] }}"
                @disabled($leaveButtonState['disabled'])
                class="inline-flex h-10 items-center justify-center whitespace-nowrap rounded-lg bg-[#2563eb] px-4 text-xs font-medium text-white transition-all duration-200 hover:bg-[#1e4fbc] disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm cursor-pointer">
                Buat Izin
            </button>
        </div>

        {{-- Daftar Kehadiran --}}
        <section class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
            <h2 class="mb-5 text-xl font-medium text-[#233b56] sm:text-2xl">Daftar Kehadiran</h2>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="text-[#667182]">
                            <th
                                class="w-[60px] rounded-l-lg border-y border-l border-[#dadfe6] px-4 py-2 font-medium">
                                NO</th>
                            <th class="w-[220px] border-y border-[#dadfe6] px-4 py-2 font-medium">Nama</th>
                            <th class="w-[240px] border-y border-[#dadfe6] px-4 py-2 font-medium">Tanggal</th>
                            <th class="w-[150px] border-y border-[#dadfe6] px-4 py-2 font-medium">Status</th>
                            <th class="w-[150px] border-y border-[#dadfe6] px-4 py-2 font-medium">Masuk</th>
                            <th class="w-[170px] border-y border-[#dadfe6] px-4 py-2 font-medium">Pulang</th>
                            <th
                                class="rounded-r-lg border-y border-r border-[#dadfe6] px-4 py-2 font-medium">
                                Keterangan</th>
                        </tr>
                    </thead>
                    <tbody id="siswa-attendance-tbody" class="text-[#667182]">
                        @forelse ($rows as $index => $row)
                            <tr class="border-b border-[#e7edf5]">
                                <td class="px-4 py-4">{{ $pagination['from'] + $index }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $row['name'] }}</td>
                                <td class="whitespace-nowrap px-4 py-4">{{ $row['tanggal_formatted'] }}</td>
                                <td class="px-4 py-4">
                                    <span
                                        class="inline-flex w-[84px] justify-center rounded px-3.5 py-1.5 {{ $row['status_badge_class'] }}">{{ $row['status_label'] }}</span>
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
                                <td class="px-4 py-4">{{ $row['keterangan'] === '-' ? '' : $row['keterangan'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-[#667182]">Belum ada data absensi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
                <p id="siswa-pagination-text" class="text-sm text-[#6d798a]">
                    @if ($pagination['total'] > 0)
                        {{ $pagination['from'] }}-{{ $pagination['to'] }} dari {{ $pagination['total'] }} data
                    @else
                        0 dari 0 data
                    @endif
                </p>
                <div class="flex items-center gap-2">
                    <div class="relative">
                        <select id="siswa-page-select"
                            class="appearance-none rounded-lg border border-[#8897ad] bg-white py-0 h-8 pl-2.5 pr-8 text-sm text-[#3d444e] transition-all duration-200 hover:bg-slate-50 focus:outline-none"
                            aria-label="Halaman">
                            @for ($page = 1; $page <= max(1, $pagination['last_page']); $page++)
                                <option value="{{ $page }}" @selected($page === $pagination['current_page'])>{{ $page }}</option>
                            @endfor
                        </select>

                    </div>
                    <button id="siswa-prev-page" type="button"
                        @disabled($pagination['current_page'] <= 1)
                        class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 {{ $pagination['current_page'] <= 1 ? 'opacity-40 cursor-not-allowed' : '' }}"
                        aria-label="Halaman sebelumnya">
                        <img src="{{ asset('assets/image/icon/arrow-right.svg') }}" alt=""
                            class="size-4 rotate-90" width="16" height="16">
                    </button>
                    <button id="siswa-next-page" type="button"
                        @disabled($pagination['current_page'] >= $pagination['last_page'])
                        class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 {{ $pagination['current_page'] >= $pagination['last_page'] ? 'opacity-40 cursor-not-allowed' : '' }}"
                        aria-label="Halaman berikutnya">
                        <img src="{{ asset('assets/image/icon/arrow-left.svg') }}" alt=""
                            class="size-4 -rotate-90" width="16" height="16">
                    </button>
                </div>
            </div>
        </section>
    </div>

    {{-- Modal Buat Izin Ketidakhadiran PKL --}}
    <div id="izin-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div class="w-full max-w-[460px] rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="mb-5 text-xl font-medium text-[#233b56]">Buat Izin Ketidakhadiran PKL</h3>

            <div id="izin-form-error" class="mb-4 hidden rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700"></div>

            <form id="izin-form" method="POST" action="{{ route('dashboard.siswa.absensi.izin') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                {{-- Jenis Ketidakhadiran --}}
                <div>
                    <p class="mb-2.5 text-sm font-medium text-[#233b56]">Jenis Ketidakhadiran</p>
                    <div class="flex flex-wrap items-center gap-5">
                        <label class="inline-flex cursor-pointer items-center gap-2.5 select-none">
                            <input type="radio" name="status" value="sakit" checked class="peer sr-only">
                            <span class="flex size-5 items-center justify-center rounded border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#4F11F0] peer-checked:bg-[#4F11F0]">
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <span class="text-sm text-[#3d444e]">Sakit</span>
                        </label>

                        <label class="inline-flex cursor-pointer items-center gap-2.5 select-none">
                            <input type="radio" name="status" value="izin" class="peer sr-only">
                            <span class="flex size-5 items-center justify-center rounded border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#4F11F0] peer-checked:bg-[#4F11F0]">
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <span class="text-sm text-[#3d444e]">Izin</span>
                        </label>

                        <label class="inline-flex cursor-pointer items-center gap-2.5 select-none">
                            <input type="radio" name="status" value="dispensasi" class="peer sr-only">
                            <span class="flex size-5 items-center justify-center rounded border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#4F11F0] peer-checked:bg-[#4F11F0]">
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <span class="text-sm text-[#3d444e]">Dispensasi Sekolah</span>
                        </label>
                    </div>
                </div>

                {{-- Rentang Tanggal Izin --}}
                <div>
                    <p class="mb-2 text-sm font-medium text-[#233b56]">Rentang tanggal izin</p>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="izin-tanggal-mulai" class="mb-1 block text-xs text-[#667182]">Tanggal Mulai :</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-[#434655]">
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </span>
                                <input id="izin-tanggal-mulai" type="date" name="tanggal_mulai"
                                    class="w-full rounded-lg border border-[#dadfe6] bg-white py-2 pl-9 pr-3 text-xs text-[#3d444e] focus:border-[#4F11F0] focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label for="izin-tanggal-selesai" class="mb-1 block text-xs text-[#667182]">Tanggal Selesai :</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-[#434655]">
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </span>
                                <input id="izin-tanggal-selesai" type="date" name="tanggal_selesai"
                                    class="w-full rounded-lg border border-[#dadfe6] bg-white py-2 pl-9 pr-3 text-xs text-[#3d444e] focus:border-[#4F11F0] focus:outline-none">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Alasan/Keterangan Lengkap --}}
                <div>
                    <label for="izin-keterangan" class="mb-2 block text-sm font-medium text-[#233b56]">Alasan/Keterangan Lengkap</label>
                    <textarea id="izin-keterangan" name="keterangan" rows="4" required minlength="10" maxlength="500"
                        placeholder="Tuliskan alasan ketidakhadiran"
                        class="w-full rounded-xl border border-[#dadfe6] bg-white px-3.5 py-2.5 text-sm text-[#3d444e] placeholder:text-[#98a2b3] focus:border-[#4F11F0] focus:outline-none"></textarea>
                    <p id="izin-keterangan-error" class="mt-1.5 {{ $errors->has('keterangan') ? '' : 'hidden' }} text-xs font-medium text-red-500">
                        {{ $errors->first('keterangan') }}
                    </p>
                </div>

                {{-- Lampiran Bukti Pendukung --}}
                <div>
                    <p class="mb-2 text-sm font-medium text-[#233b56]">Lampiran Bukti Pendukung</p>
                    <label for="izin-lampiran"
                        class="flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-[#c7d0dd] bg-white px-4 py-6 text-center transition-colors hover:border-[#4F11F0] hover:bg-slate-50/50">
                        <span class="mb-2 flex size-9 items-center justify-center rounded-full bg-[#4F11F0]/10 text-[#4F11F0]">
                            <img src="{{ asset('assets/image/icon/upload_image.svg') }}" alt="">
                        </span>
                        <span class="text-xs font-medium text-[#3d444e]">
                            Seret file Anda atau <span class="font-semibold text-[#4F11F0] underline-offset-2 hover:underline">browse</span>
                        </span>
                        <span class="mt-1 text-[11px] text-[#98a2b3]">Ukuran maksimal file 10 MB</span>
                        <input id="izin-lampiran" type="file" name="lampiran" class="sr-only">
                    </label>
                </div>

                {{-- Action Buttons --}}
                <div class="grid grid-cols-2 gap-3 pt-1">
                    <button type="button" data-close-izin-modal
                        class="w-full cursor-pointer rounded-lg border border-[#dadfe6] bg-white px-4 py-2.5 text-xs font-medium text-[#3d444e] transition-colors hover:bg-slate-50 sm:text-sm">
                        Batal
                    </button>
                    <button id="btn-submit-izin" type="submit"
                        class="w-full cursor-pointer rounded-lg bg-[#4F11F0] px-4 py-2.5 text-xs font-medium text-white transition-colors hover:bg-[#3f0ec4] sm:text-sm">
                        Kirim Izin
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
