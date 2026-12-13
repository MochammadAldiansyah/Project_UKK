@extends('dashboard.layouts.app')

@php
    // Two modes share this form: creating a vacancy, and editing an existing one.
    // In edit mode the vacancies that already have applicants lock the fields an
    // applicant relied on; the rest stay editable.
    $modeHalaman = $modeHalaman ?? 'buat';
    $lowongan = $lowongan ?? null;
    $adaPelamar = $adaPelamar ?? false;
    // Unit kerja milik perusahaan, dipakai mengisi dropdown Departemen.
    $units = $units ?? collect();

    $judulHalaman = $modeHalaman === 'edit' ? 'Edit Lowongan PKL' : 'Buat Lowongan PKL';
    $breadcrumb = $modeHalaman === 'edit'
        ? ['Lowongan PKL', 'Edit Lowongan']
        : ['Lowongan PKL', 'Buat Lowongan'];

    // Kelas bersama untuk seluruh isian form.
    $inputBase =
        'w-full rounded-lg border border-[#8897ad] bg-white px-3 text-sm text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none';
    $inputClass = $inputBase . ' h-[42px]';
    $labelClass = 'text-base leading-[19px] text-[#3d444e]';

    // Pilihan kompetensi keahlian dan dokumen persyaratan yang tersedia.
    $daftarKompetensi = ['RPL/PPLG', 'DKV', 'Teknik Pemesinan', 'T. Komputer Jaringan', 'AKL', 'Logistik'];
    $daftarDokumen = ['CV', 'Portofolio'];

    // Nilai form: diambil dari lowongan saat mode edit, atau bawaan saat membuat baru.
    $posisi = $lowongan?->posisi ?? '';
    $deskripsi = $lowongan?->deskripsi ?? '';
    $kuota = $lowongan?->kuota ?? '';
    $modeKerja = $lowongan?->mode_kerja ?? 'WFO';
    $workUnitTerpilih = $lowongan?->work_unit_id ?? '';
    $kompetensiTerpilih = $lowongan?->kompetensi ?? ['RPL/PPLG'];
    $dokumenTerpilih = $lowongan?->dokumen ?? ['CV'];

    // Nilai tersimpan yang tidak ada di daftar tetap ditampilkan agar tidak hilang
    // dan tidak dianggap berubah saat form disimpan kembali.
    $opsiKompetensi = array_values(array_unique([...$daftarKompetensi, ...$kompetensiTerpilih]));
    $opsiDokumen = array_values(array_unique([...$daftarDokumen, ...$dokumenTerpilih]));

    // Dua baris kosong agar HRD bisa langsung mengetik pada lowongan baru.
    $barisTugas = ! empty($lowongan?->tugas) ? array_values($lowongan->tugas) : ['', ''];
    $barisKualifikasi = ! empty($lowongan?->kualifikasi) ? array_values($lowongan->kualifikasi) : ['', ''];
    $barisFasilitas = ! empty($lowongan?->fasilitas) ? array_values($lowongan->fasilitas) : ['', ''];

    // Kartu pertanyaan: satu pilihan ganda wajib dan satu isian sebagai bawaan.
    $kartuPertanyaan = ! empty($lowongan?->pertanyaan)
        ? array_values($lowongan->pertanyaan)
        : [
            ['pertanyaan' => '', 'tipe' => 'pilihan_ganda', 'opsi' => ['', '']],
            ['pertanyaan' => '', 'tipe' => 'esai', 'opsi' => []],
        ];

    $tanggalMulai = $lowongan?->tanggal_mulai?->format('d/m/Y') ?? '';
    $tanggalSelesai = $lowongan?->tanggal_selesai?->format('d/m/Y') ?? '';
    $nilaiTanggalMulai = $lowongan?->tanggal_mulai?->toDateString() ?? '';
    $nilaiTanggalSelesai = $lowongan?->tanggal_selesai?->toDateString() ?? '';
    // Lokasi kosong berarti lowongan memakai alamat perusahaan.
    $lokasiSamaPerusahaan = $lowongan === null || empty($lowongan->lokasi);
@endphp

@section('page_title', $judulHalaman)

@section('content')
    {{-- Both modes post JSON to their own endpoint. Field inti yang dibekukan
         dibungkus `inert`, sehingga nilainya tetap sama dengan yang tersimpan;
         backend adalah penentu akhir apakah perubahan boleh diterapkan. --}}
    <div id="lowongan-buat" data-mode="{{ $modeHalaman }}" data-ada-pelamar="{{ $adaPelamar ? '1' : '0' }}"
        data-store-url="{{ route('perusahaan.lowongan.store') }}"
        @if ($lowongan) data-update-url="{{ route('perusahaan.lowongan.update', $lowongan) }}" @endif
        data-redirect-url="{{ route('perusahaan.lowongan', ['tab' => $lowongan?->status?->value ?? 'dibuka']) }}"
        data-hapus-icon="{{ asset('assets/image/perusahaan/hapus.svg') }}" class="flex flex-col font-inter">

        @include('dashboard.perusahaan.partials.page-header', [
            'judul' => $judulHalaman,
            'breadcrumb' => $breadcrumb,
        ])

        <!-- Kembali -->
        <a href="{{ route('perusahaan.lowongan') }}"
            class="mt-7 inline-flex w-fit items-center gap-2.5 text-sm text-[#3d444e] transition-colors hover:text-[#2563eb]">
            <img src="{{ asset('assets/image/perusahaan/arrow-left.svg') }}" alt="" class="size-4" width="16"
                height="16">
            Kembali ke Lowongan PKL
        </a>

        <div class="mt-[26px] flex flex-col gap-6">

            {{-- 1. Informasi Dasar --}}
            <section class="rounded-xl border border-[#e0e7f0] bg-white px-5 py-5">
                @include('dashboard.perusahaan.partials.lowongan-section-heading', [
                    'nomor' => 1,
                    'judul' => 'Informasi Dasar',
                    'terkunci' => false,
                    'adaPelamar' => $adaPelamar,
                ])

                <div class="mt-3 flex flex-col gap-3">
                    <div class="flex flex-col gap-4" @if ($adaPelamar) inert @endif>
                        @include('dashboard.perusahaan.partials.lowongan-field-label', [
                            'teks' => 'Posisi PKL',
                            'untuk' => 'posisi',
                            'terkunci' => $adaPelamar,
                        ])
                        <input id="posisi" type="text" placeholder="Tulis Posisi PKL"
                            value="{{ $posisi }}" class="{{ $inputClass }}">
                    </div>

                    <div class="flex flex-col gap-4" @if ($adaPelamar) inert @endif>
                        @include('dashboard.perusahaan.partials.lowongan-field-label', [
                            'teks' => 'Departemen',
                            'untuk' => 'departemen',
                            'terkunci' => $adaPelamar,
                        ])
                        <div class="relative">
                            {{-- bg-none wajib: plugin @tailwindcss/forms menaruh chevron lewat background-image,
                                 yang tidak ikut hilang oleh appearance-none --}}
                            {{-- Opsi berasal dari unit kerja milik perusahaan; ID unit dipakai backend
                                 dan jadwal lowongan otomatis mengikuti jadwal unit tersebut. --}}
                            <select id="departemen" name="work_unit_id"
                                class="{{ $inputClass }} cursor-pointer appearance-none bg-none pr-10 {{ $workUnitTerpilih === '' ? 'text-[#8897ad]' : 'text-[#3d444e]' }}"
                               >
                                <option value="">Pilih Departemen</option>
                                @forelse ($units as $unit)
                                    <option value="{{ $unit->id }}" @selected((string) $workUnitTerpilih === (string) $unit->id)>{{ $unit->nama }}</option>
                                @empty
                                    {{-- Belum ada unit: arahkan HRD membuat unit lebih dulu. --}}
                                    <option value="" disabled>Belum ada unit kerja</option>
                                @endforelse
                            </select>
                            {{-- wrapper flex: img inline + top-1/2 -translate-y-1/2 naik setengah tinggi ikon --}}
                            <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center">
                                <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                                    class="size-4" width="16" height="16">
                            </span>
                        </div>
                        @if ($units->isEmpty())
                            <p class="text-xs text-[#667182]">
                                Buat unit kerja terlebih dahulu di halaman
                                <a href="{{ route('perusahaan.unit-kerja') }}" class="text-[#2563eb] underline">Unit &amp; Jam Kerja</a>.
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="deskripsi" class="{{ $labelClass }}">Deskripsi Lowongan</label>
                        <textarea id="deskripsi" rows="4" placeholder="Tulis Deskripsi Terkait Lowongan"
                            class="{{ $inputBase }} h-[94px] resize-y py-2.5">{{ $deskripsi }}</textarea>
                    </div>
                </div>
            </section>

            {{-- 2. Tugas dan Kualifikasi --}}
            <section class="rounded-xl border border-[#e0e7f0] bg-white px-5 py-5" @if ($adaPelamar) inert @endif>
                @include('dashboard.perusahaan.partials.lowongan-section-heading', [
                    'nomor' => 2,
                    'judul' => 'Tugas dan Kualifikasi',
                    'terkunci' => $adaPelamar,
                    'adaPelamar' => $adaPelamar,
                ])

                <div class="mt-3 flex flex-col gap-3">
                    <div data-list-container="tugas" data-item-label="Tugas" class="flex flex-col gap-4">
                        <p class="{{ $labelClass }}">Tugas dan Tanggung Jawab</p>
                        @foreach ($barisTugas as $nomor => $nilai)
                            <div data-list-row class="flex items-center gap-2.5">
                                <input type="text" data-list-input placeholder="Tugas {{ $nomor + 1 }}"
                                    value="{{ $nilai }}" class="{{ $inputClass }}">
                                <button type="button" data-list-remove
                                    class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] transition-colors hover:bg-[#d10000]"
                                    aria-label="Hapus tugas {{ $nomor + 1 }}">
                                    <img src="{{ asset('assets/image/perusahaan/hapus.svg') }}" alt=""
                                        class="size-5" width="20" height="20">
                                </button>
                            </div>
                        @endforeach

                        <button type="button" data-list-add="tugas"
                            class="inline-flex h-10 w-fit cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                            <span aria-hidden="true" class="text-lg leading-none font-normal">+</span>
                            Tambah Tugas
                        </button>
                    </div>

                    <div data-list-container="kualifikasi" data-item-label="Kualifikasi" class="flex flex-col gap-4">
                        <p class="{{ $labelClass }}">Kualifikasi</p>
                        @foreach ($barisKualifikasi as $nomor => $nilai)
                            <div data-list-row class="flex items-center gap-2.5">
                                <input type="text" data-list-input placeholder="Kualifikasi {{ $nomor + 1 }}"
                                    value="{{ $nilai }}" class="{{ $inputClass }}">
                                <button type="button" data-list-remove
                                    class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] transition-colors hover:bg-[#d10000]"
                                    aria-label="Hapus kualifikasi {{ $nomor + 1 }}">
                                    <img src="{{ asset('assets/image/perusahaan/hapus.svg') }}" alt=""
                                        class="size-5" width="20" height="20">
                                </button>
                            </div>
                        @endforeach

                        <button type="button" data-list-add="kualifikasi"
                            class="inline-flex h-10 w-fit cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                            <span aria-hidden="true" class="text-lg leading-none font-normal">+</span>
                            Tambah Kualifikasi
                        </button>
                    </div>
                </div>
            </section>

            {{-- 3. Kompetensi/Jurusan --}}
            <section class="rounded-xl border border-[#e0e7f0] bg-white px-5 py-5" @if ($adaPelamar) inert @endif>
                @include('dashboard.perusahaan.partials.lowongan-section-heading', [
                    'nomor' => 3,
                    'judul' => 'Kompetensi/Jurusan yang dibutuhkan',
                    'terkunci' => $adaPelamar,
                    'adaPelamar' => $adaPelamar,
                ])

                <div class="mt-4 grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($opsiKompetensi as $nama)
                        <label class="flex cursor-pointer items-center gap-2.5 select-none">
                            <input type="checkbox" name="kompetensi[]" value="{{ $nama }}" class="peer sr-only"
                                @checked(in_array($nama, $kompetensiTerpilih, true))>
                            <span
                                class="flex size-[26px] shrink-0 items-center justify-center rounded-[7px] border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#306bff] peer-checked:bg-[#306bff]">
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <span class="text-sm text-[#3d444e]">{{ $nama }}</span>
                        </label>
                    @endforeach
                </div>

                <button type="button"
                    class="mt-4 w-fit cursor-pointer text-sm leading-5 text-[#1e4fbc] underline transition-colors hover:text-[#2563eb]">
                    Lihat semua kompetensi
                </button>
            </section>

            {{-- 4. Pelaksanaan (tempat kerja, lokasi, periode, kuota) --}}
            <section class="rounded-xl border border-[#e0e7f0] bg-white px-5 py-5">
                @include('dashboard.perusahaan.partials.lowongan-section-heading', [
                    'nomor' => 4,
                    'judul' => 'Pelaksanaan',
                    'terkunci' => false,
                    'adaPelamar' => $adaPelamar,
                ])

                <div class="mt-3 flex flex-col gap-3">
                    <fieldset @if ($adaPelamar) inert @endif>
                        @include('dashboard.perusahaan.partials.lowongan-field-label', [
                            'teks' => 'Tempat Kerja',
                            'terkunci' => $adaPelamar,
                        ])
                        <div class="mt-4 grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach (['WFO', 'WFH', 'HYBRID'] as $mode)
                                <label class="flex cursor-pointer items-center gap-2.5 select-none">
                                    <input type="radio" name="tempat_kerja" value="{{ $mode }}"
                                        class="peer sr-only"
                                        @checked(strtoupper($modeKerja) === $mode)>
                                    <span
                                        class="flex size-5 shrink-0 items-center justify-center rounded-full border border-[#8897ad] transition-colors peer-checked:border-[5px] peer-checked:border-[#2563eb]"></span>
                                    <span class="text-sm text-[#3d444e]">{{ $mode }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="flex flex-col gap-4" @if ($adaPelamar) inert @endif>
                        @include('dashboard.perusahaan.partials.lowongan-field-label', [
                            'teks' => 'Lokasi PKL',
                            'terkunci' => $adaPelamar,
                        ])
                        <label class="flex cursor-pointer items-center gap-2.5 select-none">
                            <input type="checkbox" name="lokasi_sama" class="peer sr-only"
                                @checked($lokasiSamaPerusahaan)>
                            <span
                                class="flex size-[26px] shrink-0 items-center justify-center rounded-[7px] border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#306bff] peer-checked:bg-[#306bff]">
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <span class="text-sm text-[#3d444e]">Lokasi sama dengan alamat perusahaan</span>
                        </label>

                        <div class="relative">
                            <input id="lokasi-custom" data-lokasi-custom type="text"
                                placeholder="Tulis disini jika alamat berbeda"
                                value="{{ $lokasiSamaPerusahaan ? '' : $lowongan?->lokasi }}"
                                class="{{ $inputClass }} pr-10">
                            <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center">
                                <img src="{{ asset('assets/image/perusahaan/pin.svg') }}" alt="" class="size-4"
                                    width="16" height="16">
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-4">
                        <p class="{{ $labelClass }}">Pendaftaran Dibuka</p>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            @foreach ([['mulai', 'Tanggal Mulai :', $tanggalMulai, $nilaiTanggalMulai], ['selesai', 'Tanggal Selesai :', $tanggalSelesai, $nilaiTanggalSelesai]] as [$key, $teks, $teksNilai, $nilaiTersimpan])
                                <div class="flex flex-col gap-2">
                                    <label for="tanggal-{{ $key }}"
                                        class="text-xs text-[#3d444e]">{{ $teks }}</label>

                                    {{-- input date asli = pemegang nilai terstruktur (YYYY-MM-DD), disembunyikan.
                                             Ikon memanggil showPicker() padanya; HRD juga bisa ketik angka
                                             di input teks bertopeng yang otomatis jadi dd/mm/yyyy. --}}
                                    <div
                                        class="flex h-9 items-center rounded-lg border border-[#8897ad] bg-white pl-5 transition-colors focus-within:border-[#2563eb]">
                                        <button type="button" data-date-trigger="tanggal-{{ $key }}"
                                            class="cursor-pointer p-0" aria-label="Pilih {{ $teks }}">
                                            <img src="{{ asset('assets/image/perusahaan/calendar.svg') }}" alt=""
                                                class="h-[24px] w-[28px] shrink-0" width="18" height="19">
                                        </button>
                                        <input type="date" data-date-value="tanggal-{{ $key }}"
                                            value="{{ $nilaiTersimpan }}" tabindex="-1" class="sr-only">

                                        <input id="tanggal-{{ $key }}"
                                            data-date-text="tanggal-{{ $key }}" type="text"
                                            inputmode="numeric" maxlength="10" autocomplete="off"
                                            placeholder="dd/mm/yyyy" value="{{ $teksNilai }}"
                                            class=" w-full border-none bg-transparent text-sm text-[#3d444e] placeholder:text-[#8897ad] focus:ring-0 focus:outline-none"
                                           >
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-col gap-4">
                        <label for="kuota" class="{{ $labelClass }}">Kuota</label>
                        <input id="kuota" type="number" min="1" placeholder="Jumlah Siswa"
                            value="{{ $kuota }}" class="{{ $inputClass }}">
                    </div>
                </div>
            </section>

            {{-- 5. Persyaratan (dokumen & fasilitas) --}}
            <section class="rounded-xl border border-[#e0e7f0] bg-white px-5 py-5" @if ($adaPelamar) inert @endif>
                @include('dashboard.perusahaan.partials.lowongan-section-heading', [
                    'nomor' => 5,
                    'judul' => 'Persyaratan',
                    'terkunci' => $adaPelamar,
                    'adaPelamar' => $adaPelamar,
                ])

                <div class="mt-3 flex flex-col gap-3">
                    <fieldset>
                        <legend class="{{ $labelClass }}">Dokumen Persyaratan</legend>
                        <div class="mt-4 grid grid-cols-1 gap-x-4 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($opsiDokumen as $dokumen)
                                <label class="flex cursor-pointer items-center gap-2.5 select-none">
                                    <input type="checkbox" name="dokumen[]" value="{{ $dokumen }}"
                                        class="peer sr-only" @checked(in_array($dokumen, $dokumenTerpilih, true))>
                                    <span
                                        class="flex size-[26px] shrink-0 items-center justify-center rounded-[7px] border border-[#dadfe6] bg-white text-white transition-colors peer-checked:border-[#306bff] peer-checked:bg-[#306bff]">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </span>
                                    <span class="text-sm text-[#3d444e]">{{ $dokumen }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div data-list-container="fasilitas" data-item-label="Fasilitas" class="flex flex-col gap-4">
                        <p class="{{ $labelClass }}">Fasilitas (Opsional)</p>
                        @foreach ($barisFasilitas as $nomor => $nilai)
                            <div data-list-row class="flex items-center gap-2.5">
                                <input type="text" data-list-input placeholder="Fasilitas {{ $nomor + 1 }}"
                                    value="{{ $nilai }}" class="{{ $inputClass }}">
                                <button type="button" data-list-remove
                                    class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] transition-colors hover:bg-[#d10000]"
                                    aria-label="Hapus fasilitas {{ $nomor + 1 }}">
                                    <img src="{{ asset('assets/image/perusahaan/hapus.svg') }}" alt=""
                                        class="size-5" width="20" height="20">
                                </button>
                            </div>
                        @endforeach

                        <button type="button" data-list-add="fasilitas"
                            class="inline-flex h-10 w-fit cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                            <span aria-hidden="true" class="text-lg leading-none font-normal">+</span>
                            Tambah Fasilitas
                        </button>
                    </div>
                </div>
            </section>

            {{-- 6. Pertanyaan Untuk Lowongan --}}
            <section class="rounded-xl border border-[#e0e7f0] bg-white px-5 py-5" @if ($adaPelamar) inert @endif>
                @include('dashboard.perusahaan.partials.lowongan-section-heading', [
                    'nomor' => 6,
                    'judul' => 'Pertanyaan Untuk Lowongan',
                    'terkunci' => $adaPelamar,
                    'adaPelamar' => $adaPelamar,
                ])

                <div data-question-list class="mt-3 flex flex-col gap-4">

                    @foreach ($kartuPertanyaan as $index => $kartu)
                        @php
                            // Kartu pertama wajib dan tidak dapat dihapus, sesuai aturan minimal 1 pertanyaan.
                            $wajib = $index === 0;
                            $tipe = $kartu['tipe'] ?? 'esai';
                            $adalahPilihanGanda = $tipe === 'pilihan_ganda';
                            $opsiKartu = ! empty($kartu['opsi']) ? array_values($kartu['opsi']) : ['', ''];
                        @endphp

                        <div data-question-card data-question-type="{{ $tipe }}"
                            @if ($wajib) data-question-required="true" @endif
                            class="rounded-lg border border-[#dadfe6] bg-white p-3">
                            <div class="flex items-center justify-between gap-3">
                                <p data-question-title class="{{ $labelClass }}">Pertanyaan {{ $index + 1 }}</p>
                                <button type="button" data-question-type-toggle title="Klik untuk ganti tipe pertanyaan"
                                    class="cursor-pointer rounded-md bg-[#e9effd] px-2 py-0.5 text-xs text-[#1e4fbc]">{{ $adalahPilihanGanda ? 'Pilihan Ganda' : 'Isian' }}</button>
                            </div>

                            <input type="text" data-question-input placeholder="Tulis Pertanyaan"
                                value="{{ $kartu['pertanyaan'] ?? '' }}" class="{{ $inputClass }} mt-4">

                            <div data-options-wrapper
                                class="mt-4 flex flex-col gap-3 {{ $adalahPilihanGanda ? '' : 'hidden' }}">
                                {{-- Input pilihan lebih pendek, tombol hapus menempel di kanannya. --}}
                                @foreach ($opsiKartu as $nomor => $nilai)
                                    <div data-option-row class="flex items-center gap-2">
                                        <input type="text" data-option-input
                                            placeholder="Pilihan {{ $nomor + 1 }}" value="{{ $nilai }}"
                                            class="{{ $inputClass }} max-w-[346px]">
                                        <button type="button" data-option-remove
                                            class="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] transition-colors hover:bg-[#d10000]"
                                            aria-label="Hapus pilihan {{ $nomor + 1 }}">
                                            <img src="{{ asset('assets/image/perusahaan/hapus.svg') }}" alt=""
                                                class="size-5" width="20" height="20">
                                        </button>
                                    </div>
                                @endforeach

                                <button type="button" data-option-add
                                    class="inline-flex h-10 w-fit cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                                    <span aria-hidden="true" class="text-lg leading-none font-normal">+</span>
                                    Tambah Pilihan
                                </button>
                            </div>

                            @unless ($wajib)
                                <button type="button" data-question-remove
                                    class="mt-3 inline-flex h-10 w-fit cursor-pointer items-center gap-2 rounded-lg bg-[#ee0202] px-4 text-sm font-medium text-white transition-colors hover:bg-[#d10000]">
                                    <img src="{{ asset('assets/image/perusahaan/hapus.svg') }}" alt="" class="size-5"
                                        width="20" height="20">
                                    <span>Hapus Pertanyaan {{ $index + 1 }}</span>
                                </button>
                            @endunless
                        </div>
                    @endforeach

                    <div data-question-actions class="flex flex-wrap items-center gap-4">
                        <button type="button" data-add-question="esai"
                            class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                            <span aria-hidden="true" class="text-lg leading-none font-normal">+</span>
                            Tambah Isian
                        </button>
                        <button type="button" data-add-question="pilihan_ganda"
                            class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                            <span aria-hidden="true" class="text-lg leading-none font-normal">+</span>
                            Tambah Pilihan Ganda
                        </button>
                    </div>
                </div>
            </section>
        </div>

        <!-- Pesan validasi / galat submit -->
        <div id="lowongan-form-error" role="alert"
            class="mt-6 hidden rounded-xl border border-[#fecaca] bg-[#fef2f2] px-4 py-3 text-sm text-[#b91c1c]"></div>

        <!-- Aksi simpan -->
        @if ($modeHalaman === 'edit')
            <div class="mt-8 flex items-center justify-end gap-4">
                <a href="{{ route('perusahaan.lowongan') }}"
                    class="rounded-lg bg-[#e9effd] px-4 py-3 text-sm font-medium leading-4 tracking-[0.12px] text-[#2563eb] transition-colors hover:bg-[#dee8fc]">
                    Batal
                </a>
                {{-- Status asli dipertahankan agar menyimpan perubahan tidak diam-diam
                     mengubah draf menjadi terbit tanpa aksi HRD. --}}
                <button type="button" data-submit-status="{{ $lowongan?->status?->value ?? 'dibuka' }}"
                    class="cursor-pointer rounded-lg bg-[#2563eb] px-4 py-3 text-sm font-medium leading-4 tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc]">
                    Perbarui
                </button>
            </div>
        @else
            <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('perusahaan.lowongan') }}"
                    class="inline-flex h-10 items-center rounded-lg bg-[#ee0202] px-4 text-sm font-medium text-white transition-colors hover:bg-[#d10000]">
                    Batal
                </a>

                <div class="flex flex-wrap items-center gap-4">
                    <button type="button" data-submit-status="draf"
                        class="tab-pill h-10 cursor-pointer rounded-lg px-4 text-sm font-medium transition-colors">
                        Simpan Sebagai Draf
                    </button>
                    <button type="button" data-submit-status="dibuka"
                        class="h-10 cursor-pointer rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                        Terbitkan Lowongan
                    </button>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/lowongan/date-picker.js') }}"></script>
    <script src="{{ asset('assets/js/lowongan/create.js') }}"></script>
@endpush
