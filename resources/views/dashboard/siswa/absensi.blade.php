@extends('dashboard.layouts.app')

@section('page_title', 'Absensi')

@section('content')
    <div class="flex flex-col gap-6 font-inter">

        {{-- Ringkasan Absensi --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

            {{-- Total Absensi --}}
            <div class="relative h-[143px] overflow-clip rounded-xl bg-[#e9effd] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#2563eb]">
                    <img src="{{ asset('assets/image/icon/stat-total-absensi.svg') }}" alt="" class="size-[26px]"
                        width="26" height="26">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Absensi</p>
                <p class="absolute left-6 top-[86px] text-[26px] leading-none text-[#233b56]">60 Kali</p>
                <p class="absolute right-6 top-[97px] text-[13px] text-[#667182]">Absensi</p>
            </div>

            {{-- Total Kehadiran --}}
            <div class="relative h-[143px] overflow-clip rounded-xl bg-[#e6fcee] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#00df52]">
                    <img src="{{ asset('assets/image/icon/stat-kehadiran.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Kehadiran</p>
                <p class="absolute left-6 top-[86px] text-[26px] leading-none text-[#233b56]">48 Kali</p>
                <p class="absolute right-6 top-[97px] text-[13px] text-[#667182]">Absensi</p>
            </div>

            {{-- Total Izin & Sakit --}}
            <div class="relative h-[143px] overflow-clip rounded-xl bg-[#fff7e6] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#ffae00]">
                    <img src="{{ asset('assets/image/icon/stat-izin-sakit.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Izin &amp; Sakit</p>
                <p class="absolute left-6 top-[86px] text-[26px] leading-none text-[#233b56]">12 Kali</p>
                <p class="absolute right-6 top-[97px] text-[13px] text-[#667182]">Absensi</p>
            </div>

            {{-- Total Alpha --}}
            <div class="relative h-[143px] overflow-clip rounded-xl bg-[#fde6e6] shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                <span class="absolute left-6 top-6 flex size-[38px] items-center justify-center rounded-lg bg-[#ee0202]">
                    <img src="{{ asset('assets/image/icon/stat-alpha.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                </span>
                <p class="absolute left-[70px] top-[35px] text-base text-[#233b56]">Total Alpha</p>
                <p class="absolute left-6 top-[86px] text-[26px] leading-none text-[#233b56]">0 Kali</p>
                <p class="absolute right-6 top-[97px] text-[13px] text-[#667182]">Absensi</p>
            </div>
        </section>

        {{-- Aksi Absensi --}}
        <div class="flex items-center justify-end gap-2 sm:gap-4">
            <button type="button"
                class="inline-flex items-center justify-center whitespace-nowrap rounded-lg bg-[#00df52] px-3 py-2.5 text-xs font-medium text-white transition-all duration-200 hover:brightness-95 sm:px-4 sm:py-3 sm:text-sm">
                Absen
            </button>
            <button type="button"
                class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-[#fff7e6] px-3 py-2.5 text-xs font-medium text-[#e69d00] transition-all duration-200 hover:bg-[#ffecc7] sm:px-4 sm:py-3 sm:text-sm">
                <img src="{{ asset('assets/image/icon/export.svg') }}" alt="" class="size-6" width="24"
                    height="24">
                Ekspor Absensi
            </button>
            <button type="button"
                class="inline-flex items-center justify-center whitespace-nowrap rounded-lg bg-[#2563eb] px-3 py-2.5 text-xs font-medium text-white transition-all duration-200 hover:bg-[#1e4fbc] sm:px-4 sm:py-3 sm:text-sm">
                Buat Izin
            </button>
        </div>

        {{-- Riwayat Absensi --}}
        <section class="overflow-hidden rounded-[10px] border border-[#edf0f5] bg-white shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)]">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-[#e7edf5] text-[#667182]">
                            <th class="px-6 py-6 font-medium">Nama</th>
                            <th class="px-4 py-6 font-medium">Tanggal</th>
                            <th class="px-4 py-6 font-medium">Status</th>
                            <th class="px-4 py-6 font-medium">Masuk</th>
                            <th class="px-4 py-6 font-medium">Pulang</th>
                            <th class="px-4 py-6 font-medium">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="text-[#667182]">
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-6 py-6">NOVITA HERAWATI LIONO</td>
                            <td class="whitespace-nowrap px-4 py-6">Rabu, 25 November 2026</td>
                            <td class="px-4 py-6">
                                <span class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-4 py-2 text-[#004e1d]">Hadir</span>
                            </td>
                            <td class="px-4 py-6">
                                <span class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-2 text-[#004e1d]">07:51</span>
                            </td>
                            <td class="px-4 py-6">
                                <span class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-2 text-[#004e1d]">15:03</span>
                            </td>
                            <td class="px-4 py-6"></td>
                        </tr>
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-6 py-6">NOVITA HERAWATI LIONO</td>
                            <td class="whitespace-nowrap px-4 py-6">Selasa, 24 November 2026</td>
                            <td class="px-4 py-6">
                                <span class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-4 py-2 text-[#004e1d]">Hadir</span>
                            </td>
                            <td class="px-4 py-6">
                                <span class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-2 text-[#004e1d]">06:38</span>
                            </td>
                            <td class="px-4 py-6">
                                <span class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-2 text-[#004e1d]">15:14</span>
                            </td>
                            <td class="px-4 py-6"></td>
                        </tr>
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-6 py-6">NOVITA HERAWATI LIONO</td>
                            <td class="whitespace-nowrap px-4 py-6">Senin, 23 November 2026</td>
                            <td class="px-4 py-6">
                                <span class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-4 py-2 text-[#004e1d]">Hadir</span>
                            </td>
                            <td class="px-4 py-6">
                                <span class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-2 text-[#004e1d]">07:17</span>
                            </td>
                            <td class="px-4 py-6">
                                <span class="inline-flex w-[84px] justify-center rounded bg-[#e6fcee] px-3.5 py-2 text-[#004e1d]">15:22</span>
                            </td>
                            <td class="px-4 py-6"></td>
                        </tr>
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-6 py-6">NOVITA HERAWATI LIONO</td>
                            <td class="whitespace-nowrap px-4 py-6">Jumat, 20 November 2026</td>
                            <td class="px-4 py-6">
                                <span class="inline-flex w-[84px] justify-center rounded bg-[#fff0d3] px-4 py-2 text-[#a66300]">Izin</span>
                            </td>
                            <td class="px-4 py-6"></td>
                            <td class="px-4 py-6"></td>
                            <td class="px-4 py-6"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection