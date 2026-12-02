@extends('dashboard.layouts.app')

@section('page_title', 'Jurnal Siswa PKL')

@section('content')
    <div class="flex flex-col gap-6 font-inter">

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
                <p class="font-inter absolute left-6 top-[86px] text-[32px] font-semibold leading-none text-[#233b56]">60</p>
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
                    <p class="text-[32px] font-semibold leading-none text-[#233b56]">55</p>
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
                    <p class="text-[32px] font-semibold leading-none text-[#233b56]">2</p>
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
                    <p class="text-[32px] font-semibold leading-none text-[#233b56]">3</p>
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
                <input type="search" placeholder="Cari nama siswa..."
                    class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
            </label>

            {{-- Navigasi tanggal --}}
            <div class="flex items-center gap-2">
                <button type="button"
                    class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] bg-white transition-all duration-200 hover:bg-slate-50 cursor-pointer"
                    aria-label="Tanggal sebelumnya">
                    <img src="{{ asset('assets/image/perusahaan/arrow-left.svg') }}" alt="" class="size-4"
                        width="16" height="16">
                </button>

                <button type="button"
                    class="flex h-8 items-center gap-2 rounded-lg border border-[#8897ad] bg-white px-4 text-sm font-medium text-[#3d444e] transition-all duration-200 hover:bg-slate-50 cursor-pointer">
                    <img src="{{ asset('assets/image/perusahaan/calendar.svg') }}" alt="" class="size-5"
                        width="20" height="20">
                    <span>25/11/2026</span>
                </button>

                <button type="button"
                    class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] bg-white transition-all duration-200 hover:bg-slate-50 cursor-pointer"
                    aria-label="Tanggal berikutnya">
                    <img src="{{ asset('assets/image/perusahaan/arrow-right.svg') }}" alt="" class="size-4"
                        width="16" height="16">
                </button>
            </div>

            {{-- Ekspor Rekap --}}
            <div class="flex flex-wrap items-center gap-3 lg:ml-auto lg:shrink-0">
                <button type="button"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-all duration-200 hover:bg-[#ffecc7] cursor-pointer">
                    <img src="{{ asset('assets/image/perusahaan/export.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                    Ekspor Rekap
                </button>
            </div>
        </div>

        {{-- Daftar Jurnal Harian --}}
        <section
            class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
            <h2 class="text-2xl font-medium text-[#233b56]">Daftar Jurnal Harian</h2>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                    <thead>
                        <tr>
                            <th
                                class="rounded-l-lg border-y border-l border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">
                                Nama</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Judul</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Bukti</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Kegiatan</th>
                            <th
                                class="rounded-r-lg border-y border-r border-[#dadfe6] px-4 py-2 text-center font-medium text-[#667182]">
                                Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="text-[#667182]">
                        {{-- Baris 1 --}}
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-4 py-4">Rabu, 25 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">Bubut</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-1.png') }}" alt="Bukti jurnal Bubut"
                                    class="h-[60px] w-[88px] rounded object-cover" width="88" height="60">
                            </td>
                            <td class="px-4 py-4">Proses membubut permukaan benda kerja agar halus...</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        data-open-jurnal-detail
                                        data-tanggal="Rabu, 25 November 2026"
                                        data-nama="NATHAN GRISELLA"
                                        data-sekolah="SMK ANTARTIKA 1 SIDOARJO"
                                        data-kegiatan="Bubut"
                                        data-waktu="17:23"
                                        data-deskripsi="Proses membubut permukaan benda kerja agar halus dan presisi sesuai ukuran."
                                        data-bukti="{{ asset('assets/image/jurnal/bukti-1.png') }}"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                        aria-label="Lihat jurnal Bubut">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>

                        {{-- Baris 2 --}}
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-4 py-4">Selasa, 24 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">Penggunaan CNC</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-2.png') }}"
                                    alt="Bukti jurnal Penggunaan CNC" class="h-[60px] w-[88px] rounded object-cover"
                                    width="88" height="60">
                            </td>
                            <td class="px-4 py-4">Hari ini saya membuat benda kerja dengan mesin CNC...</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        data-open-jurnal-detail
                                        data-tanggal="Jum'at, 20 November 2026"
                                        data-nama="NATHAN GRISELLA"
                                        data-sekolah="SMK ANTARTIKA 1 SIDOARJO"
                                        data-kegiatan="Pelatihan"
                                        data-waktu="19:00"
                                        data-deskripsi="Mengikuti pelatihan internal untuk meningkatkan pemahaman, keterampilan, dan kesiapan dalam menjalankan tugas kerja."
                                        data-bukti="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                        aria-label="Lihat jurnal Penggunaan CNC">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>

                        {{-- Baris 3 --}}
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-4 py-4">Senin, 23 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">Penggunaan CNC</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-3.png') }}"
                                    alt="Bukti jurnal Penggunaan CNC" class="h-[60px] w-[88px] rounded object-cover"
                                    width="88" height="60">
                            </td>
                            <td class="px-4 py-4">Hari ini saya membuat benda kerja dengan mesin CNC...</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        data-open-jurnal-detail
                                        data-tanggal="Jum'at, 20 November 2026"
                                        data-nama="NATHAN GRISELLA"
                                        data-sekolah="SMK ANTARTIKA 1 SIDOARJO"
                                        data-kegiatan="Pelatihan"
                                        data-waktu="19:00"
                                        data-deskripsi="Mengikuti pelatihan internal untuk meningkatkan pemahaman, keterampilan, dan kesiapan dalam menjalankan tugas kerja."
                                        data-bukti="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                        aria-label="Lihat jurnal Penggunaan CNC">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>

                        {{-- Baris 4 --}}
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-4 py-4">Jumat, 20 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">Penggunaan CNC</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                                    alt="Bukti jurnal Penggunaan CNC" class="h-[60px] w-[88px] rounded object-cover"
                                    width="88" height="60">
                            </td>
                            <td class="px-4 py-4">Hari ini saya membuat benda kerja dengan mesin CNC...</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        data-open-jurnal-detail
                                        data-tanggal="Jum'at, 20 November 2026"
                                        data-nama="NATHAN GRISELLA"
                                        data-sekolah="SMK ANTARTIKA 1 SIDOARJO"
                                        data-kegiatan="Pelatihan"
                                        data-waktu="19:00"
                                        data-deskripsi="Mengikuti pelatihan internal untuk meningkatkan pemahaman, keterampilan, dan kesiapan dalam menjalankan tugas kerja."
                                        data-bukti="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                        aria-label="Lihat jurnal Penggunaan CNC">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>

                        {{-- Baris 5 --}}
                        <tr>
                            <td class="whitespace-nowrap px-4 py-4">Jumat, 20 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">Penggunaan CNC</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                                    alt="Bukti jurnal Penggunaan CNC" class="h-[60px] w-[88px] rounded object-cover"
                                    width="88" height="60">
                            </td>
                            <td class="px-4 py-4">Hari ini saya membuat benda kerja dengan mesin CNC...</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        data-open-jurnal-detail
                                        data-tanggal="Jum'at, 20 November 2026"
                                        data-nama="NATHAN GRISELLA"
                                        data-sekolah="SMK ANTARTIKA 1 SIDOARJO"
                                        data-kegiatan="Pelatihan"
                                        data-waktu="19:00"
                                        data-deskripsi="Mengikuti pelatihan internal untuk meningkatkan pemahaman, keterampilan, dan kesiapan dalam menjalankan tugas kerja."
                                        data-bukti="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                        aria-label="Lihat jurnal Penggunaan CNC">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
                <p class="text-sm text-[#6d798a]">1-10 dari 96 data</p>

                <div class="flex items-center gap-4 sm:ml-auto">
                    <select
                        class="h-8 rounded-lg border border-[#8897ad] bg-white py-0 pl-2.5 pr-8 text-sm text-[#3d444e] focus:border-[#2563eb] focus:ring-0"
                        aria-label="Halaman">
                        <option value="1" selected>1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                    </select>

                    <div class="flex items-center gap-2">
                        <button type="button"
                            class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] opacity-40 cursor-not-allowed"
                            disabled aria-label="Halaman sebelumnya">
                            <img src="{{ asset('assets/image/perusahaan/arrow-left.svg') }}" alt=""
                                class="size-4" width="16" height="16">
                        </button>
                        <button type="button"
                            class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 cursor-pointer"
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
    <script src="{{ asset('assets/js/jurnal.js') }}"></script>
@endpush
