@extends('dashboard.layouts.app')

@section('page_title', 'Jurnal')

@section('content')
    <div class="flex flex-col gap-6 font-inter">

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
                <p class="font-inter absolute bottom-4 left-6 text-[32px] font-semibold leading-none text-[#233b56]">22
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
                    19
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
                    3
                    <span class="text-[13px] font-normal text-[#667182]">Kali</span>
                </p>
            </div>
        </section>


        <!-- Aksi jurnal -->
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">

            <!-- Periode bulan -->
            <button type="button"
                class="inline-flex h-10 items-center justify-center rounded-lg border border-[#8897ad] px-4 text-sm text-[#3d444e] transition-all duration-200 hover:bg-slate-50">
                November 2026
            </button>

            <!-- Navigasi minggu -->
            <div class="flex items-center gap-2">
                <button type="button"
                    class="flex size-10 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 active:translate-y-0"
                    aria-label="Minggu sebelumnya">
                    <img src="{{ asset('assets/image/icon/arrow-left.svg') }}" alt="" class="size-4" width="16"
                        height="16">
                </button>

                <button type="button"
                    class="inline-flex h-10 items-center gap-2 rounded-lg border border-[#8897ad] px-4 text-sm text-[#3d444e] transition-all duration-200 hover:bg-slate-50">
                    <img src="{{ asset('assets/image/icon/calendar-days-muted.svg') }}" alt="" class="size-5"
                        width="20" height="20">
                    Minggu Ke 1
                </button>

                <button type="button"
                    class="flex size-10 items-center justify-center rounded-lg border border-[#8897ad] transition-all duration-200 hover:bg-slate-50 active:translate-y-0"
                    aria-label="Minggu berikutnya">
                    <img src="{{ asset('assets/image/icon/arrow-right.svg') }}" alt="" class="size-4" width="16"
                        height="16">
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-3 lg:ml-auto lg:shrink-0">
                <button type="button"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-all duration-200 hover:bg-[#ffecc7]">
                    <img src="{{ asset('assets/image/jurnal/icon-export-check.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                    Ekspor Jurnal
                </button>
                <button type="button"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-all duration-200 hover:bg-[#1e4fbc]">
                    <img src="{{ asset('assets/image/jurnal/icon-plus.svg') }}" alt="" class="size-[22px]"
                        width="22" height="22">
                    Buat Laporan
                </button>
            </div>
        </div>

        <!-- Riwayat jurnal -->
        <section
            class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
            <h2 class="mb-4 text-2xl font-medium text-[#233b56]">Riwayat Jurnal</h2>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                    <thead>
                        <tr>
                            <th
                                class="rounded-l-lg border-y border-l border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">
                                Tanggal</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Judul</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Bukti</th>
                            <th class="border-y border-[#dadfe6] px-4 py-2 font-medium text-[#667182]">Kegiatan</th>
                            <th
                                class="rounded-r-lg border-y border-r border-[#dadfe6] px-4 py-2 text-center font-medium text-[#667182]">
                                Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="text-[#667182]">
                        <!-- Baris 1 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-4 py-4">Rabu, 25 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">Bubut</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-1.png') }}" alt="Bukti jurnal Bubut"
                                    class="h-[60px] w-[88px] rounded object-cover" width="88" height="60">
                            </td>
                            <td class="px-4 py-4">Proses membubut permukaan benda kerja agar halus dan presisi sesuai
                                ukuran.</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                        aria-label="Lihat jurnal Bubut">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Baris 2 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-4 py-4">Selasa, 24 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">Penggunaan CNC</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-2.png') }}"
                                    alt="Bukti jurnal Penggunaan CNC" class="h-[60px] w-[88px] rounded object-cover"
                                    width="88" height="60">
                            </td>
                            <td class="px-4 py-4">Hari ini saya membuat benda kerja dengan mesin CNC.</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                        aria-label="Lihat jurnal Penggunaan CNC">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Baris 3 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-4 py-4">Senin, 23 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">Penggunaan CNC</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-3.png') }}"
                                    alt="Bukti jurnal Penggunaan CNC" class="h-[60px] w-[88px] rounded object-cover"
                                    width="88" height="60">
                            </td>
                            <td class="px-4 py-4">Hari ini saya membuat benda kerja dengan mesin CNC.</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                        aria-label="Lihat jurnal Penggunaan CNC">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Baris 4 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-4 py-4">Jumat, 20 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">Penggunaan CNC</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                                    alt="Bukti jurnal Penggunaan CNC" class="h-[60px] w-[88px] rounded object-cover"
                                    width="88" height="60">
                            </td>
                            <td class="px-4 py-4">Hari ini saya membuat benda kerja dengan mesin CNC.</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                        aria-label="Lihat jurnal Penggunaan CNC">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Baris 5 -->
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-4 py-4">Kamis, 19 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">Penggunaan CNC</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                                    alt="Bukti jurnal Penggunaan CNC" class="h-[60px] w-[88px] rounded object-cover"
                                    width="88" height="60">
                            </td>
                            <td class="px-4 py-4">Hari ini saya membuat benda kerja dengan mesin CNC.</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                        aria-label="Lihat jurnal Penggunaan CNC">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Baris 6 -->
                        <tr>
                            <td class="whitespace-nowrap px-4 py-4">Rabu, 18 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">Penggunaan CNC</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                                    alt="Bukti jurnal Penggunaan CNC" class="h-[60px] w-[88px] rounded object-cover"
                                    width="88" height="60">
                            </td>
                            <td class="px-4 py-4">Hari ini saya membuat benda kerja dengan mesin CNC.</td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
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
        </section>
    </div>
@endsection
