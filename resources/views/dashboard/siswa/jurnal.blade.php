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
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-all duration-200 hover:bg-[#ffecc7] cursor-pointer">
                    <img src="{{ asset('assets/image/jurnal/icon-export-check.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                    Ekspor Jurnal
                </button>
                <button id="btn-open-jurnal-modal" type="button"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#2563EB] px-4 text-sm font-medium text-white transition-all duration-200 hover:bg-[#1d4ed8] cursor-pointer">
                    <img src="{{ asset('assets/image/jurnal/icon-plus.svg') }}" alt="" class="size-[22px]"
                        width="22" height="22">
                    Buat Laporan
                </button>
            </div>
        </div>

        <!-- Daftar jurnal harian -->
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
                        <!-- Baris 1 -->
                        <tr class="divide-x divide-[#e7edf5]">
                            <td class="px-4 py-4">1</td>
                            <td class="whitespace-nowrap px-4 py-4">Rabu, 25 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">17:23</td>
                            <td class="whitespace-nowrap px-4 py-4">Praktik Kerja</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-1.png') }}" alt="Bukti jurnal Praktik Kerja"
                                    class="h-[60px] w-[88px] rounded object-cover" width="88" height="60">
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        data-open-jurnal-detail
                                        data-tanggal="Rabu, 25 November 2026"
                                        data-nama="NATHAN GRISELLA"
                                        data-sekolah="SMK ANTARTIKA 1 SIDOARJO"
                                        data-kegiatan="Praktik Kerja"
                                        data-waktu="17:23"
                                        data-deskripsi="Melakukan praktik kerja di bengkel produksi sesuai prosedur operasional standar."
                                        data-bukti="{{ asset('assets/image/jurnal/bukti-1.png') }}"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                        aria-label="Lihat jurnal Praktik Kerja">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Baris 2 -->
                        <tr class="divide-x divide-[#e7edf5]">
                            <td class="px-4 py-4">2</td>
                            <td class="whitespace-nowrap px-4 py-4">Selasa, 24 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">16:56</td>
                            <td class="whitespace-nowrap px-4 py-4">Pengerjaan Proyek/Tugas</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-2.png') }}"
                                    alt="Bukti jurnal Pengerjaan Proyek/Tugas" class="h-[60px] w-[88px] rounded object-cover"
                                    width="88" height="60">
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        data-open-jurnal-detail
                                        data-tanggal="Selasa, 24 November 2026"
                                        data-nama="NATHAN GRISELLA"
                                        data-sekolah="SMK ANTARTIKA 1 SIDOARJO"
                                        data-kegiatan="Pengerjaan Proyek/Tugas"
                                        data-waktu="16:56"
                                        data-deskripsi="Mengerjakan proyek komponen presisi menggunakan mesin CNC bersama tim."
                                        data-bukti="{{ asset('assets/image/jurnal/bukti-2.png') }}"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                        aria-label="Lihat jurnal Pengerjaan Proyek/Tugas">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Baris 3 -->
                        <tr class="divide-x divide-[#e7edf5]">
                            <td class="px-4 py-4">3</td>
                            <td class="whitespace-nowrap px-4 py-4">Senin, 23 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">22:11</td>
                            <td class="whitespace-nowrap px-4 py-4">Pelatihan</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-3.png') }}"
                                    alt="Bukti jurnal Pelatihan" class="h-[60px] w-[88px] rounded object-cover"
                                    width="88" height="60">
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        data-open-jurnal-detail
                                        data-tanggal="Senin, 23 November 2026"
                                        data-nama="NATHAN GRISELLA"
                                        data-sekolah="SMK ANTARTIKA 1 SIDOARJO"
                                        data-kegiatan="Pelatihan"
                                        data-waktu="22:11"
                                        data-deskripsi="Mengikuti pelatihan internal pengoperasian dan perawatan mesin industri."
                                        data-bukti="{{ asset('assets/image/jurnal/bukti-3.png') }}"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                        aria-label="Lihat jurnal Pelatihan">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Baris 4 -->
                        <tr class="divide-x divide-[#e7edf5]">
                            <td class="px-4 py-4">4</td>
                            <td class="whitespace-nowrap px-4 py-4">Jumat, 20 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">22:46</td>
                            <td class="whitespace-nowrap px-4 py-4">Pelatihan</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                                    alt="Bukti jurnal Pelatihan" class="h-[60px] w-[88px] rounded object-cover"
                                    width="88" height="60">
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        data-open-jurnal-detail
                                        data-tanggal="Jumat, 20 November 2026"
                                        data-nama="NATHAN GRISELLA"
                                        data-sekolah="SMK ANTARTIKA 1 SIDOARJO"
                                        data-kegiatan="Pelatihan"
                                        data-waktu="22:46"
                                        data-deskripsi="Mengikuti pelatihan internal untuk meningkatkan pemahaman, keterampilan, dan kesiapan dalam menjalankan tugas kerja."
                                        data-bukti="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                        aria-label="Lihat jurnal Pelatihan">
                                        <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                            class="h-5 w-[22px]" width="22" height="20">
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Baris 5 -->
                        <tr class="divide-x divide-[#e7edf5]">
                            <td class="px-4 py-4">5</td>
                            <td class="whitespace-nowrap px-4 py-4">Jumat, 20 November 2026</td>
                            <td class="whitespace-nowrap px-4 py-4">19:00</td>
                            <td class="whitespace-nowrap px-4 py-4">Pelatihan</td>
                            <td class="px-4 py-4">
                                <img src="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                                    alt="Bukti jurnal Pelatihan" class="h-[60px] w-[88px] rounded object-cover"
                                    width="88" height="60">
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex justify-center">
                                    <button type="button"
                                        data-open-jurnal-detail
                                        data-tanggal="Jumat, 20 November 2026"
                                        data-nama="NATHAN GRISELLA"
                                        data-sekolah="SMK ANTARTIKA 1 SIDOARJO"
                                        data-kegiatan="Pelatihan"
                                        data-waktu="19:00"
                                        data-deskripsi="Mengikuti pelatihan internal untuk meningkatkan pemahaman, keterampilan, dan kesiapan dalam menjalankan tugas kerja."
                                        data-bukti="{{ asset('assets/image/jurnal/bukti-4.png') }}"
                                        class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                        aria-label="Lihat jurnal Pelatihan">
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

    {{-- Modal Buat Laporan Harian PKL --}}
    <div id="jurnal-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
        <div class="w-full max-w-[440px] rounded-2xl bg-white p-6 shadow-xl">
            <div class="mb-5">
                <h3 class="text-xl font-medium text-[#233b56]">Buat Laporan Harian PKL</h3>
                <p class="mt-1 text-xs text-[#667182]">Jumat, 20 November 2026</p>
            </div>

            <form id="jurnal-form" class="space-y-4">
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
                    <textarea id="jurnal-deskripsi" name="deskripsi" rows="4" required maxlength="500"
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
                        class="flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-[#c7d0dd] bg-white px-4 py-6 text-center transition-colors hover:border-[#4F11F0] hover:bg-slate-50/50">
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
    <script src="{{ asset('assets/js/jurnal.js') }}"></script>
@endpush
