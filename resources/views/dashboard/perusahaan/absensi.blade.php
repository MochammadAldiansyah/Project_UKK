@extends('dashboard.layouts.app')

@section('page_title', 'Absensi')

@section('content')
    <div class="flex flex-col gap-6 font-inter">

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
                <p class="font-inter absolute left-6 top-[86px] text-[32px] font-semibold leading-none text-[#233b56]">60</p>
                <p class="absolute right-6 top-[103px] text-[13px] text-[#667182]">Siswa</p>
            </div>

            <!-- Total kehadiran -->
            <div
                class="relative h-[143px] overflow-clip rounded-xl bg-[#e6fcee] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#00df52]">
                    <img src="{{ asset('assets/image/perusahaan/stat-hadir.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Kehadiran</p>
                <p class="font-inter absolute left-6 top-[86px] text-[32px] font-semibold leading-none text-[#233b56]">43</p>
                <p class="absolute right-6 top-[103px] text-[13px] text-[#667182]">Siswa</p>
            </div>

            <!-- Belum absen -->
            <div
                class="relative h-[143px] overflow-clip rounded-xl bg-[#ffe3fc] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#eb25d7]">
                    <img src="{{ asset('assets/image/perusahaan/stat-belum.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Belum Absen</p>
                <p class="font-inter absolute left-6 top-[86px] text-[32px] font-semibold leading-none text-[#233b56]">5</p>
                <p class="absolute right-6 top-[103px] text-[13px] text-[#667182]">Siswa</p>
            </div>

            <!-- Total izin & sakit -->
            <div
                class="relative h-[143px] overflow-clip rounded-xl bg-[#fff7e6] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#ffae00]">
                    <img src="{{ asset('assets/image/perusahaan/stat-izin.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Izin &amp; Sakit</p>
                <p class="font-inter absolute left-6 top-[86px] text-[32px] font-semibold leading-none text-[#233b56]">12</p>
                <p class="absolute right-6 top-[103px] text-[13px] text-[#667182]">Siswa</p>
            </div>

            <!-- Total alpha -->
            <div
                class="relative h-[143px] overflow-clip rounded-xl bg-[#fde6e6] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#ee0202]">
                    <img src="{{ asset('assets/image/perusahaan/stat-alpha.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Alpha</p>
                <p class="font-inter absolute left-6 top-[86px] text-[32px] font-semibold leading-none text-[#233b56]">0</p>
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
                <input type="search" placeholder="Cari nama siswa..."
                    class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0">
            </label>

            <!-- Filter divisi -->
            <div class="relative lg:w-[168px] lg:shrink-0">
                <select
                    class="w-full appearance-none rounded-lg border border-[#8897ad] bg-none bg-white px-4 py-2 pr-9 text-sm text-[#3d444e] focus:border-[#2563eb] focus:ring-0">
                    <option>Semua Divisi</option>
                    <option>Rekayasa Perangkat Lunak</option>
                    <option>Multimedia</option>
                </select>
                <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                    class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2" width="16"
                    height="16">
            </div>

            <!-- Filter status -->
            <div class="relative lg:w-[168px] lg:shrink-0">
                <select
                    class="w-full appearance-none rounded-lg border border-[#8897ad] bg-none bg-white px-4 py-2 pr-9 text-sm text-[#3d444e] focus:border-[#2563eb] focus:ring-0">
                    <option>Semua Status</option>
                    <option>Hadir</option>
                    <option>Izin</option>
                    <option>Belum Absen</option>
                    <option>Alpha</option>
                </select>
                <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                    class="pointer-events-none absolute right-4 top-1/2 size-4 -translate-y-1/2" width="16"
                    height="16">
            </div>

            <div class="flex flex-wrap items-center gap-3 lg:ml-auto lg:shrink-0">
                <!-- Navigasi tanggal -->
                <div class="flex items-center gap-2">
                    <button type="button"
                        class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 active:translate-y-0"
                        aria-label="Tanggal sebelumnya">
                        <img src="{{ asset('assets/image/perusahaan/arrow-left.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                    </button>

                    <button type="button"
                        class="flex h-8 items-center gap-2 rounded-lg border border-[#8897ad] px-4 text-sm font-medium text-[#3d444e] transition-all duration-200 hover:bg-slate-50">
                        <img src="{{ asset('assets/image/perusahaan/calendar.svg') }}" alt="" class="size-5"
                            width="20" height="20">
                        25/11/2026
                    </button>

                    <button type="button"
                        class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 active:translate-y-0"
                        aria-label="Tanggal berikutnya">
                        <img src="{{ asset('assets/image/perusahaan/arrow-right.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                    </button>
                </div>

                <button type="button"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-all duration-200 hover:bg-[#ffecc7]">
                    <img src="{{ asset('assets/image/perusahaan/export.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                    Ekspor Rekap
                </button>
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
                            <th class="rounded-l-lg border-y border-l border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">
                                NO</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Nama</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Tanggal</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 text-center font-medium text-[#667182]">Status
                            </th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Masuk</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Pulang</th>
                            <th
                                class="rounded-r-lg border-y border-r border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">
                                Keterangan</th>
                        </tr>
                    </thead>

                    <tbody class="text-[#667182]">
                        <!-- Baris 1 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="px-4 py-4">1</td>
                            <td class="px-4 py-4">NOVITA HERAWATI LIONO</td>
                            <td class="px-4 py-4">Rabu, 25 November 2026</td>
                            <td class="px-4 py-4 text-center">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">Hadir</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">07:51</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">15:03</span>
                            </td>
                            <td class="px-4 py-4"></td>
                        </tr>

                        <!-- Baris 2 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="px-4 py-4">2</td>
                            <td class="px-4 py-4">GABRIELA KATSEYE</td>
                            <td class="px-4 py-4">Rabu, 25 November 2026</td>
                            <td class="px-4 py-4 text-center">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">Hadir</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">07:51</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">15:03</span>
                            </td>
                            <td class="px-4 py-4"></td>
                        </tr>

                        <!-- Baris 3 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="px-4 py-4">3</td>
                            <td class="px-4 py-4">BIMA LALA LELE</td>
                            <td class="px-4 py-4">Rabu, 25 November 2026</td>
                            <td class="px-4 py-4 text-center">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#fff7e6] px-3.5 py-1.5 text-[#cc8b00]">Izin</span>
                            </td>
                            <td class="px-4 py-4"></td>
                            <td class="px-4 py-4"></td>
                            <td class="px-4 py-4"></td>
                        </tr>

                        <!-- Baris 4 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="px-4 py-4">4</td>
                            <td class="px-4 py-4">JEKLI</td>
                            <td class="px-4 py-4">Rabu, 25 November 2026</td>
                            <td class="px-4 py-4 text-center">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">Hadir</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#fde6e6] px-3.5 py-1.5 text-[#6b0101]">08:02</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">15:03</span>
                            </td>
                            <td class="px-4 py-4"></td>
                        </tr>

                        <!-- Baris 5 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="px-4 py-4">5</td>
                            <td class="px-4 py-4">NOVITA HERAWATI LIONO</td>
                            <td class="px-4 py-4">Rabu, 25 November 2026</td>
                            <td class="px-4 py-4 text-center">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">Hadir</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">07:51</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">15:03</span>
                            </td>
                            <td class="px-4 py-4"></td>
                        </tr>

                        <!-- Baris 6 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="px-4 py-4">6</td>
                            <td class="px-4 py-4">NOVITA HERAWATI LIONO</td>
                            <td class="px-4 py-4">Rabu, 25 November 2026</td>
                            <td class="px-4 py-4 text-center">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">Hadir</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">07:51</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">15:03</span>
                            </td>
                            <td class="px-4 py-4"></td>
                        </tr>

                        <!-- Baris 7 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="px-4 py-4">7</td>
                            <td class="px-4 py-4">NOVITA HERAWATI LIONO</td>
                            <td class="px-4 py-4">Rabu, 25 November 2026</td>
                            <td class="px-4 py-4 text-center">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">Hadir</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">07:51</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">15:03</span>
                            </td>
                            <td class="px-4 py-4"></td>
                        </tr>

                        <!-- Baris 8 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="px-4 py-4">8</td>
                            <td class="px-4 py-4">NOVITA HERAWATI LIONO</td>
                            <td class="px-4 py-4">Rabu, 25 November 2026</td>
                            <td class="px-4 py-4 text-center">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">Hadir</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">07:51</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">15:03</span>
                            </td>
                            <td class="px-4 py-4"></td>
                        </tr>

                        <!-- Baris 9 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="px-4 py-4">9</td>
                            <td class="px-4 py-4">NOVITA HERAWATI LIONO</td>
                            <td class="px-4 py-4">Rabu, 25 November 2026</td>
                            <td class="px-4 py-4 text-center">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">Hadir</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">07:51</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">15:03</span>
                            </td>
                            <td class="px-4 py-4"></td>
                        </tr>

                        <!-- Baris 10 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="px-4 py-4">10</td>
                            <td class="px-4 py-4">NOVITA HERAWATI LIONO</td>
                            <td class="px-4 py-4">Rabu, 25 November 2026</td>
                            <td class="px-4 py-4 text-center">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">Hadir</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">07:51</span>
                            </td>
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-1.5 text-[#004e1d]">15:03</span>
                            </td>
                            <td class="px-4 py-4"></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center">
                <p class="text-sm text-[#6d798a]">1-10 dari 56 data</p>

                <div class="flex items-center gap-4 sm:ml-auto">
                    <div class="relative">
                        <select
                            class="appearance-none rounded-lg border border-[#8897ad] bg-none bg-white py-2 pl-3 pr-8 text-sm text-[#3d444e] focus:border-[#2563eb] focus:ring-0"
                            aria-label="Halaman">
                            <option>1</option>
                            <option>2</option>
                            <option>3</option>
                        </select>
                        <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                            class="pointer-events-none absolute right-2 top-1/2 size-4 -translate-y-1/2" width="16"
                            height="16">
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button"
                            class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 active:translate-y-0"
                            aria-label="Halaman sebelumnya">
                            <img src="{{ asset('assets/image/perusahaan/arrow-left.svg') }}" alt="" class="size-4"
                                width="16" height="16">
                        </button>
                        <button type="button"
                            class="flex size-8 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 active:translate-y-0"
                            aria-label="Halaman berikutnya">
                            <img src="{{ asset('assets/image/perusahaan/arrow-right.svg') }}" alt="" class="size-4"
                                width="16" height="16">
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
