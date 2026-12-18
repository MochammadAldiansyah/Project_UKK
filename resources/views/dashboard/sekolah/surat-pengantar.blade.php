@extends('dashboard.layouts.app')

@section('page_title', 'Surat Pengantar')

@php
    // ponytail: isi kartu Pengaturan Surat masih teks tetap (slicing). Angkat ke
    // kolom/konfigurasi sekolah begitu backend pengaturan surat ada.
    $penandatanganan = 'Tirta Mandira S.Si, Mpd';
    $formatNomor = 'Teknologi Informasi';
    $nomorSurat = [
        'Nomor Urut' => '01',
        'Kode Surat' => 'SP-PKL',
        'Kode Sekolah' => 'SMK-ANT1',
        'Bulan (Romawi)' => 'XII',
        'Tahun' => '2026',
    ];
    // Isian formulir memakai kotak 42px dengan sudut 8px, sesuai desain.
    $isianSurat = 'h-[42px] rounded-lg border border-[#8897ad] px-4 text-sm text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none';
@endphp

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Surat Pengantar',
            'breadcrumb' => ['Surat Pengantar'],
        ])

        {{-- Pengaturan Surat: dua keadaan pada kartu yang sama — ringkasan
             (bawaan) dan formulirnya. Tombol kuning menukar keduanya di tempat,
             bukan membuka modal, sesuai desain. --}}
        <section
            class="rounded-[15px] border border-[#e0e7f0] bg-white shadow-[0px_3px_12px_0px_#0f26520d]"
            data-surat-pengaturan>
            <div class="flex flex-col gap-[14px] p-[18px]" data-surat-tampilan>
                <div class="flex items-start gap-[14px]">
                    <div class="flex flex-1 items-center gap-2 overflow-hidden">
                        <h2 class="text-[18px] leading-[23px] font-bold text-[#172640]">Pengaturan Surat</h2>
                        <img src="{{ asset('assets/image/lowongan/icon-circle-check-fill.svg') }}" alt=""
                            class="size-5 shrink-0" width="20" height="20">
                    </div>

                    <button type="button" data-surat-ubah
                        class="flex shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ffae00] p-2 transition-colors hover:bg-[#e69d00]"
                        aria-label="Ubah pengaturan surat">
                        <img src="{{ asset('assets/image/perusahaan/icon-edit.svg') }}" alt="" class="size-6"
                            width="24" height="24">
                    </button>
                </div>

                <div class="h-px w-full bg-[#e9eef5]"></div>

                {{-- Ringkasan hanya menampilkan dua kolom; rincian nomor surat
                     ada di formulirnya. Kolom kanan mulai di tengah kartu. --}}
                <div class="flex flex-wrap gap-[14px]">
                    <div class="flex min-w-[140px] flex-col gap-1.5 text-[16px] leading-[19px] sm:w-[calc(50%-7px)]">
                        <p class="font-medium text-[#3d444e]">Penandatanganan</p>
                        <p class="tracking-[0.16px] text-[#667182]">{{ $penandatanganan }}</p>
                    </div>
                    <div class="flex min-w-[140px] flex-col gap-1.5 text-[16px] leading-[19px] sm:w-[calc(50%-7px)]">
                        <p class="font-medium text-[#3d444e]">Format Nomor</p>
                        <p class="tracking-[0.16px] text-[#667182]">{{ $formatNomor }}</p>
                    </div>
                </div>

                <p class="text-[16px] leading-[19px] font-medium text-[#3d444e]">Preview Kop Surat</p>

                {{-- Kop diberi jeda 20px kiri-kanan supaya lebarnya 1113px,
                     sama dengan desain. --}}
                <a href="{{ route('sekolah.surat-pengantar.preview') }}"
                    class="mt-5 block w-full px-5 pb-6"
                    aria-label="Pratinjau kop surat sekolah">
                    <img src="{{ asset('assets/image/sekolah/kop-surat.png') }}"
                        alt="Kop surat sekolah" class="w-full" width="891" height="135">
                </a>
            </div>

            {{-- Formulir pengaturan surat (desain 1198x576). Isian 42px, jarak
                 antar-baris 14px, padding 18px, kolom nomor berjarak 22px.
                 Belum ada endpoint penyimpanannya, jadi "Simpan" belum
                 mengirim apa pun. --}}
            <div class="hidden flex-col gap-[14px] p-[18px]" data-surat-form>
                <div class="flex items-start gap-[14px]">
                    <div class="flex flex-1 items-center gap-2 overflow-hidden">
                        <h2 data-surat-judul tabindex="-1"
                            class="text-[18px] leading-[23px] font-bold text-[#172640] focus:outline-none">Atur Pengaturan Surat Pengantar
                        </h2>
                        <img src="{{ asset('assets/image/lowongan/icon-circle-outline.svg') }}" alt=""
                            class="size-5 shrink-0" width="20" height="20">
                    </div>

                    <button type="button" data-surat-batal
                        class="flex size-6 shrink-0 cursor-pointer items-center justify-center"
                        aria-label="Tutup pengaturan surat">
                        <img src="{{ asset('assets/image/perusahaan/icon-close.svg') }}" alt="" class="size-6"
                            width="24" height="24">
                    </button>
                </div>

                <div class="-mx-[18px] h-px bg-[#e9eef5]"></div>

                <div class="flex flex-col gap-[14px] text-base leading-[19px]">
                    <label for="surat-penandatanganan" class="font-medium text-[#3d444e]">Penandatanganan</label>
                    <input id="surat-penandatanganan" name="penandatanganan" type="text"
                        value="{{ $penandatanganan }}" placeholder="Tulis Nama" class="{{ $isianSurat }}">
                </div>

                <div class="flex flex-wrap gap-[22px]">
                    @foreach ($nomorSurat as $label => $nilai)
                        @php($slug = Str::slug($label))
                        <div class="flex min-w-[140px] flex-1 flex-col gap-[14px] text-base leading-[19px]">
                            <label for="surat-{{ $slug }}" class="font-medium text-[#3d444e]">{{ $label }}</label>
                            <input id="surat-{{ $slug }}" name="{{ $slug }}" type="text"
                                value="{{ $nilai }}" placeholder="Contoh : {{ $nilai }}"
                                class="{{ $isianSurat }}">
                        </div>
                    @endforeach
                </div>

                <p class="text-[13px] leading-[17px] text-[#566984]">Nomor urut surat akan bertambah secara otomatis
                    pada setiap surat baru yang diterbitkan.</p>

                <p class="text-base leading-[19px] font-medium text-[#3d444e]">Kop Surat Sekolah</p>

                <label for="surat-kop"
                    class="flex min-h-[130px] cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-[#2563eb] px-4 py-6 text-center">
                    <img src="{{ asset('assets/image/icon/upload_image.svg') }}" alt="" class="h-6 w-9" width="36"
                        height="24">
                    <span class="text-sm text-[#3d444e]">Seret file Anda atau <span
                            class="font-medium text-[#2563eb] underline">browse</span></span>
                    <span class="text-sm text-[#6d798a]">Ukuran maksimal file 10 MB</span>
                    <input id="surat-kop" name="kop" type="file" accept="image/jpeg,image/png" class="sr-only">
                </label>

                <div class="flex flex-col gap-[14px] text-[13px] leading-[17px] text-[#566984]">
                    <p>Unggah kop surat sekolah dalam format persegi panjang (horizontal/landscape). Pastikan seluruh
                        tulisan dan logo terlihat jelas serta tidak terpotong.</p>
                    <p>Format: JPG, JPEG, PNG. Disarankan rasio 3:1.</p>
                </div>

                <div class="flex justify-end">
                    <button type="button"
                        class="h-10 shrink-0 cursor-pointer rounded-lg bg-[#2563eb] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#1d4ed8]">Simpan</button>
                </div>
            </div>
        </section>

        {{-- Filter & unduh --}}
        <section class="flex flex-col gap-3 rounded-2xl border border-[#e0e7f0] bg-white p-4 shadow-[0px_4px_14px_0px_#0f26520d]">
            {{-- Label dan isian memakai satu grid, jadi posisi label selalu
                 sejajar dengan dropdown di bawahnya berapa pun lebar tombol
                 Unduh. --}}
            <div
                class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_181px_172px_auto] sm:items-center">
                <p class="text-[16px] font-medium text-[#3d444e]">Cari Siswa</p>
                <p class="hidden text-[16px] font-medium text-[#3d444e] sm:block">Tingkat Kelas</p>
                <p class="hidden text-[16px] font-medium text-[#3d444e] sm:block">Kelas</p>
                <span class="hidden sm:block" aria-hidden="true"></span>

                <label
                    class="flex h-[46px] items-center gap-2 rounded-lg border border-[#dde6f1] bg-[#f8fafd] px-4 focus-within:border-[#2563eb]">
                    <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-4" width="16"
                        height="16">
                    <input id="surat-cari-siswa" type="search" placeholder="Cari Nama Siswa atau Perusahaan..."
                        class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
                </label>

                <div class="relative min-w-0">
                    <select id="surat-tingkat" aria-label="Tingkat Kelas"
                        class="h-[46px] w-full cursor-pointer appearance-none rounded-lg border border-[#dde6f1] bg-[#f8fafd] pr-9 pl-4 text-sm text-[#3d444e] focus:border-[#2563eb] focus:outline-none">
                        <option>Tingkat XII</option>
                        <option>Tingkat XI</option>
                        <option>Tingkat X</option>
                    </select>
                    <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                        class="pointer-events-none absolute inset-y-0 right-3 my-auto size-4" width="16" height="16">
                </div>

                <div class="relative min-w-0">
                    <select id="surat-kelas" aria-label="Kelas"
                        class="h-[46px] w-full cursor-pointer appearance-none rounded-lg border border-[#dde6f1] bg-[#f8fafd] pr-9 pl-4 text-sm text-[#3d444e] focus:border-[#2563eb] focus:outline-none">
                        <option>Semua Kelas</option>
                    </select>
                    <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                        class="pointer-events-none absolute inset-y-0 right-3 my-auto size-4" width="16" height="16">
                </div>

                <button type="button"
                    class="inline-flex h-[46px] cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#2563eb] px-6 text-sm font-semibold text-white transition-colors hover:bg-[#1d4ed8]">
                    <img src="{{ asset('assets/image/sekolah/icon-download.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                    Unduh (Pdf)
                </button>
            </div>
        </section>

        {{-- Tabel siswa: di desain tabel tidak dibungkus kartu, langsung di bawah filter --}}
        <div>
            {{-- `data-tabel-gulir` melepas overflow tabel selama menu aksi
                 terbuka supaya panelnya tidak terpotong (lihat base.css).
                 Alamat pratinjau dibaca surat-pengantar.js dari sini. --}}
            <div class="overflow-x-auto" data-tabel-gulir
                data-surat-pratinjau="{{ route('sekolah.surat-pengantar.preview') }}">
                {{-- Lebar kolom mengikuti design (rasio 68/244/186/291/213/195 dari 1197px) --}}
                <table class="w-full min-w-[900px] table-fixed border-collapse text-left text-sm">
                    <thead>
                        <tr class="bg-[#2563eb] text-white">
                            <th scope="col" class="w-[5.7%] border border-[#2563eb] px-4 py-[5px]">
                                <span class="sr-only">Pilih</span>
                            </th>
                            @foreach (['Nama Siswa' => 'w-[20.4%]', 'Kelas' => 'w-[15.5%]', 'Tempat PKL' => 'w-[24.3%]', 'Periode' => 'w-[17.8%]', 'Aksi' => 'w-[16.3%]'] as $judul => $lebar)
                                <th scope="col"
                                    class="{{ $lebar }} border border-[#2563eb] px-4 py-[5px] text-center text-[14px] font-semibold">
                                    {{ $judul }}</th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($siswa as $baris)
                            <tr class="text-[#3d444e] transition-colors hover:bg-[#f8fafd]"
                                data-nama="{{ $baris['nama'] }}" data-perusahaan="{{ $baris['perusahaan'] }}">
                                <td class="border border-[#dadfe6] px-4 py-[8.5px] text-center">
                                    <input type="checkbox" aria-label="Pilih {{ $baris['nama'] }}"
                                        class="size-4 cursor-pointer rounded-[3px] border-[#8897ad] accent-[#2563eb]">
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[8.5px]">{{ $baris['nama'] }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[8.5px]">{{ $baris['kelas'] ?: '-' }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[8.5px]">{{ $baris['perusahaan'] }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[8.5px]">{{ $baris['periode'] }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[8.5px]">
                                    <div class="flex justify-center">
                                        {{-- Menu Lihat Detail / Unduh. Isinya ditangani
                                             surat-pengantar.js lewat event `pilih`
                                             yang dipancarkan pemicunya. --}}
                                        <div data-surat-aksi data-nama="{{ $baris['nama'] }}">
                                            <x-dropdown-pilih id="aksi-surat-{{ $baris['no'] }}" aksi
                                                tampil="mengambang" lebarPanel="w-[158px]"
                                                aria-label="Aksi untuk {{ $baris['nama'] }}"
                                                :options="[
                                                    'detail' => 'Lihat Detail',
                                                    'unduh' => 'Unduh',
                                                ]">
                                                <img src="{{ asset('assets/image/sekolah/icon-dots.svg') }}" alt=""
                                                    class="size-4" width="16" height="16">
                                            </x-dropdown-pilih>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    class="border border-[#dadfe6] px-4 py-10 text-center text-[#6d798a]">
                                    Belum ada siswa yang memiliki mitra PKL.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-5">
                @include('dashboard.partials.pagination', [
                    'rootId' => 'surat-pagination',
                    'textId' => 'surat-pagination-text',
                    'prevId' => 'surat-prev-page',
                    'nextId' => 'surat-next-page',
                    'pagination' => [
                        'current_page' => $siswa->currentPage(),
                        'last_page' => $siswa->lastPage(),
                        'total' => $siswa->total(),
                        'from' => $siswa->firstItem() ?? 0,
                        'to' => $siswa->lastItem() ?? 0,
                    ],
                    'urlForPage' => fn (int $halaman): string => $siswa->url($halaman),
                ])
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/sekolah/surat-pengantar.js') }}"></script>
@endpush
