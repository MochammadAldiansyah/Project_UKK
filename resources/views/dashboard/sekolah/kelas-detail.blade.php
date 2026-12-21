@extends('dashboard.layouts.app')

@section('page_title', 'Detail Kelas')

@php
    $statistikKartu = [
        [
            'label' => 'Total Siswa',
            'nilai' => $statistik['total_siswa'],
            'ikon' => 'sekolah/total-siswa.svg',
            'bg' => 'bg-[#e9effd]',
            'tile' => 'bg-[#2563eb]',
            'bobot' => 'font-medium',
        ],
        [
            'label' => 'Sudah Punya Mitra',
            'nilai' => $statistik['sudah_mitra'],
            'ikon' => 'perusahaan/stat-hadir.svg',
            'bg' => 'bg-[#e6fcee]',
            'tile' => 'bg-[#00df52]',
            'bobot' => 'font-medium',
        ],
        [
            'label' => 'Belum Punya Mitra',
            'nilai' => $statistik['belum_mitra'],
            'ikon' => 'perusahaan/stat-alpha.svg',
            'bg' => 'bg-[#fde6e6]',
            'tile' => 'bg-[#ee0202]',
            'bobot' => 'font-medium',
        ],
    ];

    // Data pembimbing disiapkan di sini supaya modal "Detail Pembimbing" cukup
    // menerima satu array, bukan lima variabel terpisah.
    $pembimbing = [
        'nama' => $kelas->wali_nama,
        'hp' => $kelas->wali_hp,
        'email' => $kelas->wali_email,
        'sandi' => $kelas->sandiAwal(),
    ];
@endphp

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Detail Kelas',
            'breadcrumb' => ['Kelola Kelas', $kelas->nama],
        ])

        @if (session('berhasil'))
            <p role="status"
                class="rounded-lg border border-[#c7ecd4] bg-[#e6fcee] px-4 py-3 text-sm font-medium text-[#15803d]">
                {{ session('berhasil') }}
            </p>
        @endif

        @if (session('galat'))
            <p role="alert"
                class="rounded-lg border border-[#f5c2c2] bg-[#fde6e6] px-4 py-3 text-sm font-medium text-[#b91c1c]">
                {{ session('galat') }}
            </p>
        @endif

        @if ($errors->any())
            <p role="alert"
                class="rounded-lg border border-[#f5c2c2] bg-[#fde6e6] px-4 py-3 text-sm font-medium text-[#b91c1c]">
                {{ $errors->first() }}
            </p>
        @endif

        <a href="{{ route('sekolah.kelas') }}"
            class="inline-flex w-fit items-center gap-2 text-sm font-normal text-[#3d444e]">
            <img src="{{ asset('assets/image/lowongan/icon-arrow-left.svg') }}" alt="" class="size-[18px] shrink-0">
            Kembali ke Kelola Kelas
        </a>

        {{-- Kartu informasi kelas --}}
        <section class="rounded-[1px] border border-[#edf0f5] bg-white p-5 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)]">
            <div class="flex items-start justify-between gap-4">
                <div class="flex flex-col gap-2">
                    <h2 class="text-2xl font-semibold text-[#233b56]">{{ $kelas->nama }}</h2>
                    <p class="text-sm font-normal text-[#6d798a]">
                        {{ $kelas->deskripsi ?: 'Belum ada deskripsi untuk kelas ini.' }}</p>
                </div>

                <button type="button" data-modal-open="detail-kelas-modal"
                    class="shrink-0 cursor-pointer text-sm font-medium text-[#2563eb] underline underline-offset-4">
                    Lihat Detail &amp; Sandi Awal
                </button>
            </div>

            {{-- Kartu pembimbing (wali kelas). Tautan detailnya diletakkan di
                 bawah nama, bukan di sisi kanan kartu, sesuai desain. --}}
            <div class="mt-5 flex flex-col gap-2 rounded-lg border border-[#3d444e] bg-white px-5 py-[18px]">
                <p class="text-base font-semibold text-[#233b56]">Pembimbing (Wali Kelas)</p>
                <p class="text-sm font-normal text-[#6d798a]">
                    {{ $pembimbing['nama'] }}
                    @if ($pembimbing['hp'])
                        &bull; {{ $pembimbing['hp'] }}
                    @endif
                    @if ($pembimbing['email'])
                        &bull; {{ $pembimbing['email'] }}
                    @endif
                </p>

                <button type="button" data-modal-open="detail-pembimbing-modal"
                    class="w-fit cursor-pointer text-sm font-medium text-[#2563eb]">
                    Lihat Detail
                </button>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-6 sm:grid-cols-3">
                @foreach ($statistikKartu as $item)
                    <x-stat-card :label="$item['label']" :nilai="$item['nilai']" unit="Siswa"
                        :ikon="$item['ikon']" :bg="$item['bg']" :tile="$item['tile']" :bobot="$item['bobot']"
                        bobotLabel="font-medium" />
                @endforeach
            </div>
        </section>

        {{-- Pencarian, filter status, dan aksi --}}
        <form method="GET" action="{{ route('sekolah.kelas.detail', $kelas) }}" data-kelas-filter
            class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <label
                    class="flex h-8 items-center gap-2 rounded-lg border border-[#8897ad] bg-white px-4 focus-within:border-[#2563eb] sm:w-[345px] sm:shrink-0">
                    <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-4" width="16"
                        height="16">
                    <input type="search" name="cari" value="{{ $filter['cari'] }}" placeholder="Cari Nama Siswa..."
                        class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
                </label>

                <div class="relative w-fit shrink-0 ">
                    <select name="status" id="siswa-filter-status"
                        class="h-[32px] w-full cursor-pointer appearance-none rounded-lg border border-[#8897ad] bg-white pr-8 py-0 pl-3 text-sm text-[#3d444e] focus:border-[#2563eb] focus:outline-none">
                        <option value="">Semua Status</option>
                        <option value="aktif" {{ $filter['status'] === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="belum" {{ $filter['status'] === 'belum' ? 'selected' : '' }}>Belum Punya Mitra</option>
                    </select>
                    <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                        class="pointer-events-none absolute right-3 size-4 inset-y-0 my-auto " width="16"
                        height="16">
                </div>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <button type="button"
                    class="inline-flex h-10 w-fit shrink-0 cursor-pointer items-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-colors hover:bg-[#ffecc7]">
                    <img src="{{ asset('assets/image/perusahaan/export.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                    Ekspor Rekap
                </button>

                <button type="button" data-modal-open="tambah-siswa-modal"
                    class="inline-flex h-10 w-fit shrink-0 cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                    <img src="{{ asset('assets/image/perusahaan/icon-plus.svg') }}" alt="" class="size-5" width="22"
                        height="22">
                    Tambah Siswa
                </button>

                {{-- Tombol ini langsung membuka dialog berkas bawaan browser: input filenya
                     tersembunyi, label inilah yang diklik. Setelah berkas dipilih, form
                     terkirim otomatis — tanpa popup perantara. Hasil pemeriksaan dan
                     siswa yang berhasil dibuat tampil di bawah tabel. --}}
                <label for="import-siswa-berkas"
                    class="inline-flex h-10 w-fit shrink-0 cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                    <img src="{{ asset('assets/image/sekolah/icon-file-plus.svg') }}" alt="" class="size-5"
                        width="22" height="22">
                    Tambah Siswa (File Excel)
                </label>
            </div>
        </form>

        {{-- Tabel siswa --}}
        <section class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
            <h2 class="text-2xl font-semibold text-[#233b56]">Siswa Kelas</h2>

            @include('dashboard.sekolah.partials.detail-kelas-tabel', ['siswa' => $siswa])
        </section>

        {{-- Form import: input berkasnya tersembunyi dan terkirim otomatis saat
             berkas dipilih. Area hasil di bawahnya menampilkan baris yang gagal
             beserta alasannya, atau jumlah siswa yang berhasil dibuat. --}}
        <form method="POST" action="{{ route('sekolah.siswa.import', $kelas) }}" enctype="multipart/form-data"
            data-import-siswa class="hidden">
            @csrf
            <input id="import-siswa-berkas" name="berkas" type="file" accept=".csv,.xlsx" class="sr-only">
        </form>

        @if (session('import_hasil'))
            @php($hasilImport = session('import_hasil'))
            <section class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6"
                role="status">
                <h2 class="text-2xl font-semibold text-[#233b56]">Hasil Import Siswa</h2>
                <p class="mt-2 text-sm text-[#3d444e]">
                    {{ $hasilImport['berhasil'] }} siswa berhasil ditambahkan
                    @if (($hasilImport['tidak_valid'] ?? 0) > 0)
                        &bull; {{ $hasilImport['tidak_valid'] }} baris tidak valid dan tidak disimpan
                    @endif
                </p>

                @if (! empty($hasilImport['gagal']))
                    <div class="mt-4 max-h-[280px] overflow-y-auto rounded-lg border border-[#e0e7f0]">
                        <table class="w-full border-collapse text-left text-sm">
                            <thead>
                                <tr class="bg-[#2563eb] text-white">
                                    <th class="border border-[#2563eb] px-3 py-[6px] text-center text-[13px] font-semibold">
                                        No</th>
                                    <th class="border border-[#2563eb] px-3 py-[6px] text-[13px] font-semibold">Nama
                                    </th>
                                    <th class="border border-[#2563eb] px-3 py-[6px] text-[13px] font-semibold">NISN
                                    </th>
                                    <th class="border border-[#2563eb] px-3 py-[6px] text-[13px] font-semibold">
                                        Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($hasilImport['gagal'] as $gagal)
                                    <tr class="text-[#3d444e]">
                                        <td class="border border-[#dadfe6] px-3 py-[6px] text-center">
                                            {{ $gagal['nomor'] }}</td>
                                        <td class="border border-[#dadfe6] px-3 py-[6px]">
                                            {{ $gagal['nama'] ?: '-' }}</td>
                                        <td class="border border-[#dadfe6] px-3 py-[6px]">
                                            {{ $gagal['nisn'] ?: '-' }}</td>
                                        <td class="border border-[#dadfe6] px-3 py-[6px] text-[#ee0202]">
                                            {{ $gagal['alasan'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </div>

    @include('dashboard.sekolah.partials.detail-kelas-modal', ['kelas' => $kelas, 'pembimbing' => $pembimbing])
    @include('dashboard.sekolah.partials.pembimbing-form-modal', ['kelas' => $kelas])
    @include('dashboard.sekolah.partials.tambah-siswa-modal', ['kelas' => $kelas])
    @include('dashboard.sekolah.partials.edit-kelas-modal', ['kelas' => $kelas])
    @include('dashboard.sekolah.partials.edit-siswa-modal', ['kelas' => $kelas])
    @include('dashboard.sekolah.partials.hapus-siswa-modal')
    @include('dashboard.sekolah.partials.reset-sandi-modal')
    @include('dashboard.sekolah.partials.detail-siswa-modal')
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/sekolah/detail-kelas.js') }}"></script>
    <script src="{{ asset('assets/js/sekolah/import-siswa.js') }}"></script>
@endpush
