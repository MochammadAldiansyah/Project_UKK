@extends('dashboard.layouts.app')

@section('page_title', 'Jurnal')

@section('content')
    <div class="flex flex-col gap-6 font-inter">

        {{-- Aksi Jurnal --}}
        <div class="flex items-center justify-end gap-4">
            <button type="button"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#fff7e6] px-3 py-2.5 text-xs font-medium text-[#e69d00] transition-all duration-200 hover:bg-[#ffecc7] sm:px-4 sm:py-2.5 sm:text-sm">
                <img src="{{ asset('assets/image/jurnal/icon-export-check.svg') }}" alt="" class="size-6" width="24"
                    height="24">
                Ekspor Jurnal
            </button>
            <button type="button"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#2563eb] px-3 py-2.5 text-xs font-medium text-white transition-all duration-200 hover:bg-[#1e4fbc] sm:px-4 sm:py-2.5 sm:text-sm">
                <img src="{{ asset('assets/image/jurnal/icon-plus.svg') }}" alt="" class="size-[22px]" width="22"
                    height="22">
                Buat Laporan
            </button>
        </div>

        {{-- Riwayat Jurnal --}}
        <section
            class="overflow-hidden rounded-[10px] border border-[#edf0f5] bg-white shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)]">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-[#e7edf5] text-[#667182]">
                            <th class="w-[240px] px-6 py-6 font-medium">Tanggal</th>
                            <th class="w-[213px] px-4 py-6 font-medium">Judul</th>
                            <th class="w-[164px] px-4 py-6 font-medium">Bukti</th>
                            <th class="px-4 py-6 font-medium">Kegiatan</th>
                            <th class="w-[110px] px-4 py-6 text-center font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-[#667182]">
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-6 py-2">Rabu, 25 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-2">Bubut</td>
                            <td class="px-4 py-2">
                                <img src="{{ asset('assets/image/jurnal/bukti-1.png') }}" alt="Bukti jurnal Bubut"
                                    class="h-[60px] w-[88px] rounded object-cover" width="88" height="60">
                            </td>
                            <td class="max-w-[420px] truncate px-4 py-2">Proses membubut permukaan benda kerja agar halus dan presisi sesuai ukuran.</td>
                            <td class="px-4 py-2">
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
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-6 py-2">Selasa, 24 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-2">Penggunaan CNC</td>
                            <td class="px-4 py-2">
                                <img src="{{ asset('assets/image/jurnal/bukti-2.png') }}" alt="Bukti jurnal Penggunaan CNC"
                                    class="h-[60px] w-[88px] rounded object-cover" width="88" height="60">
                            </td>
                            <td class="max-w-[420px] truncate px-4 py-2">Hari ini saya membuat benda kerja dengan mesin CNC.</td>
                            <td class="px-4 py-2">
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
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-6 py-2">Senin, 23 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-2">Penggunaan CNC</td>
                            <td class="px-4 py-2">
                                <img src="{{ asset('assets/image/jurnal/bukti-3.png') }}" alt="Bukti jurnal Penggunaan CNC"
                                    class="h-[60px] w-[88px] rounded object-cover" width="88" height="60">
                            </td>
                            <td class="max-w-[420px] truncate px-4 py-2">Hari ini saya membuat benda kerja dengan mesin CNC.</td>
                            <td class="px-4 py-2">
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
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-6 py-2">Jumat, 20 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-2">Penggunaan CNC</td>
                            <td class="px-4 py-2">
                                <img src="{{ asset('assets/image/jurnal/bukti-4.png') }}" alt="Bukti jurnal Penggunaan CNC"
                                    class="h-[60px] w-[88px] rounded object-cover" width="88" height="60">
                            </td>
                            <td class="max-w-[420px] truncate px-4 py-2">Hari ini saya membuat benda kerja dengan mesin CNC.</td>
                            <td class="px-4 py-2">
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
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-6 py-2">Jumat, 20 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-2">Penggunaan CNC</td>
                            <td class="px-4 py-2">
                                <img src="{{ asset('assets/image/jurnal/bukti-4.png') }}" alt="Bukti jurnal Penggunaan CNC"
                                    class="h-[60px] w-[88px] rounded object-cover" width="88" height="60">
                            </td>
                            <td class="max-w-[420px] truncate px-4 py-2">Hari ini saya membuat benda kerja dengan mesin CNC.</td>
                            <td class="px-4 py-2">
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
                        <tr class="border-b border-[#e7edf5]">
                            <td class="whitespace-nowrap px-6 py-2">Jumat, 20 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-2">Penggunaan CNC</td>
                            <td class="px-4 py-2">
                                <img src="{{ asset('assets/image/jurnal/bukti-4.png') }}" alt="Bukti jurnal Penggunaan CNC"
                                    class="h-[60px] w-[88px] rounded object-cover" width="88" height="60">
                            </td>
                            <td class="max-w-[420px] truncate px-4 py-2">Hari ini saya membuat benda kerja dengan mesin CNC.</td>
                            <td class="px-4 py-2">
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
                        <tr>
                            <td class="whitespace-nowrap px-6 py-2">Jumat, 20 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-2">Penggunaan CNC</td>
                            <td class="px-4 py-2">
                                <img src="{{ asset('assets/image/jurnal/bukti-4.png') }}" alt="Bukti jurnal Penggunaan CNC"
                                    class="h-[60px] w-[88px] rounded object-cover" width="88" height="60">
                            </td>
                            <td class="max-w-[420px] truncate px-4 py-2">Hari ini saya membuat benda kerja dengan mesin CNC.</td>
                            <td class="px-4 py-2">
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