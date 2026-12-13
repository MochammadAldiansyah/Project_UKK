@extends('dashboard.layouts.app')

@section('page_title', 'Profil Siswa')

{{--
    Halaman Profil Siswa.

    Struktur mengikuti desain: kolom kiri berisi kartu foto, data dari sekolah,
    kontak & alamat, serta dokumen; kolom kanan berisi kartu "Kelengkapan Profil".
    Seluruh nilai berasal dari database — tidak ada data contoh di markup.

    Props dari SiswaProfilController:
    - $siswa       : data akun & profil siswa
    - $kelengkapan : persen + daftar bagian yang menentukan centang
    - $kartu       : status centang judul kartu Kontak Dan Alamat / Dokumen
--}}
@php
    // Gaya kartu diseragamkan dengan kartu dashboard lain agar tidak ada gaya baru.
    $gayaKartu = 'flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]';
    $gayaJudul = 'text-[18px] font-bold leading-[23px] text-[#172640]';
    $gayaLabel = 'text-[14px] font-medium leading-[18px] text-[#3d444e]';
    $gayaNilai = 'text-[15px] leading-[20px] text-[#667182]';
    $gayaInput = 'h-[36px] w-full rounded-[6px] border border-[#8897ad] bg-white px-3 text-[14px] leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none';

    // Nilai yang ditampilkan: masukan lama bila validasi gagal, selain itu data tersimpan.
    $nilaiNoHp = old('no_hp', $siswa['no_hp']);
    $nilaiEmail = old('email', $siswa['email']);
    $nilaiAlamat = old('alamat', $siswa['alamat']);
    $nilaiPortofolio = old('portofolio', $siswa['portofolio']);
@endphp

@section('content')
    <div class="flex flex-col gap-6 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Profil Siswa',
            'breadcrumb' => ['Profil Siswa'],
        ])

        {{-- Pesan hasil simpan / galat validasi, tampil hanya bila ada. --}}
        @if (session('status'))
            <p role="status" class="rounded-[10px] border border-[#bbf7d0] bg-[#f0fdf4] px-4 py-3 text-sm text-[#15803d]">
                {{ session('status') }}
            </p>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-4 py-3 text-sm text-[#b91c1c]">
                <ul class="flex list-inside list-disc flex-col gap-1">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('dashboard.siswa.profil.update') }}" enctype="multipart/form-data"
            class="flex flex-col gap-6" id="profil-siswa" data-initial-foto="{{ $siswa['foto'] ?? '' }}"
            data-initial-cv="{{ $siswa['cv_url'] ? '1' : '0' }}">
            @csrf

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,790fr)_minmax(0,384fr)]">

                {{-- Kolom kiri --}}
                <div class="flex min-w-0 flex-col gap-6">

                    {{-- Kartu foto profil --}}
                    <section class="flex flex-col gap-5 rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)] sm:flex-row sm:items-center">
                        <div class="shrink-0">
                            @if ($siswa['foto'])
                                <img data-foto-preview src="{{ $siswa['foto'] }}" alt="Foto {{ $siswa['nama'] }}"
                                    class="size-[100px] rounded-full object-cover" width="100" height="100">
                            @else
                                <span data-foto-preview
                                    class="flex size-[100px] items-center justify-center rounded-full bg-[#eaf1ff] text-[28px] font-semibold text-[#2563eb]"
                                    aria-hidden="true">{{ $siswa['inisial'] }}</span>
                            @endif
                        </div>

                        <div class="flex min-w-0 flex-1 flex-col gap-[6px]">
                            <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">{{ $siswa['nama'] }}</h2>
                            <p class="text-[13px] leading-[18px] text-[#667182]">{{ $siswa['sekolah'] ?? '-' }}</p>

                            {{-- Kelas dan kompetensi hanya ditampilkan bila sekolah mengisinya. --}}
                            @if ($siswa['kelas'] || $siswa['kompetensi'])
                                <div class="flex flex-wrap items-center gap-2 text-[13px] leading-[18px] text-[#667182]">
                                    @if ($siswa['kelas'])
                                        <span>{{ $siswa['kelas'] }}</span>
                                    @endif
                                    @if ($siswa['kelas'] && $siswa['kompetensi'])
                                        <span class="size-[4px] rounded-full bg-[#c3c6d7]"></span>
                                    @endif
                                    @if ($siswa['kompetensi'])
                                        <span>{{ $siswa['kompetensi'] }}</span>
                                    @endif
                                </div>
                            @endif

                            {{-- Tombol memicu input berkas tersembunyi di bawah. --}}
                            <label for="foto"
                                class="mt-[6px] inline-flex h-[28px] w-fit cursor-pointer items-center justify-center rounded-[6px] bg-[#2563eb] px-[14px] text-[12px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">
                                <span data-foto-label>{{ $siswa['foto'] ? 'Ganti Profil' : 'Ubah Foto Profil' }}</span>
                            </label>
                            <input type="file" id="foto" name="foto" accept="image/png,image/jpeg,image/webp"
                                class="sr-only">
                            <p data-foto-nama class="hidden text-[12px] leading-4 text-[#667182]"></p>
                        </div>
                    </section>

                    {{-- Data dari sekolah (hanya-baca) --}}
                    <section class="{{ $gayaKartu }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex flex-col gap-[4px]">
                                <div class="flex items-center gap-2">
                                    <h2 class="{{ $gayaJudul }}">Data dari sekolah</h2>
                                    <img src="{{ asset('assets/image/lowongan/icon-circle-check.svg') }}" alt=""
                                        class="size-[19px] shrink-0" width="19" height="19">
                                </div>
                                <p class="text-[12px] leading-[16px] text-[#8897ad]">Data ini tidak bisa diubah di
                                    sini. Hubungi sekolah jika ada kesalahan.</p>
                            </div>

                            {{-- Penanda bahwa bagian ini tidak dapat diedit siswa. --}}
                            <span class="inline-flex shrink-0 items-center gap-[5px] rounded-[12px] bg-[#e9effd] px-[8px] py-[4px] text-[12px] font-medium leading-4 text-[#2563eb]">
                                <img src="{{ asset('assets/image/perusahaan/lock.svg') }}" alt=""
                                    class="size-[13px] shrink-0" width="13" height="13">
                                Terkunci
                            </span>
                        </div>

                        <div class="h-px w-full bg-[#e9eef5]"></div>

                        {{-- Dua kolom mengikuti desain: identitas di kiri, akademik di kanan. --}}
                        <div class="grid grid-cols-1 gap-x-[40px] gap-y-[14px] sm:grid-cols-2">
                            <div class="flex flex-col">
                                <div class="flex flex-col gap-[4px]">
                                    <span class="{{ $gayaLabel }}">Nama Lengkap</span>
                                    <span class="{{ $gayaNilai }}">{{ $siswa['nama'] ?: '-' }}</span>
                                </div>

                                <div class="my-[12px] h-px w-full bg-[#e9eef5]"></div>

                                <div class="flex flex-col gap-[4px]">
                                    <span class="{{ $gayaLabel }}">Kelas</span>
                                    <span class="{{ $gayaNilai }}">{{ $siswa['kelas'] ?? '-' }}</span>
                                </div>

                                <div class="mt-[12px] flex flex-col gap-[4px]">
                                    <span class="{{ $gayaLabel }}">Kompetensi Keahlian</span>
                                    <span class="{{ $gayaNilai }}">{{ $siswa['kompetensi'] ?? '-' }}</span>
                                </div>
                            </div>

                            <div class="flex flex-col gap-[12px]">
                                <div class="flex flex-col gap-[4px]">
                                    <span class="{{ $gayaLabel }}">NISN</span>
                                    <span class="{{ $gayaNilai }}">{{ $siswa['nisn'] ?? '-' }}</span>
                                </div>

                                <div class="flex flex-col gap-[4px]">
                                    <span class="{{ $gayaLabel }}">Sekolah</span>
                                    <span class="{{ $gayaNilai }}">{{ $siswa['sekolah'] ?? '-' }}</span>
                                </div>

                                <div class="flex flex-col gap-[4px]">
                                    <span class="{{ $gayaLabel }}">Pembimbing Sekolah</span>
                                    <span class="{{ $gayaNilai }}">
                                        @if ($siswa['pembimbing_sekolah'])
                                            {{ $siswa['pembimbing_sekolah'] }}
                                            @if ($siswa['pembimbing_sekolah_hp'])
                                                <span
                                                    class="mx-[6px] inline-block size-[5px] rounded-full bg-[#c3c6d7] align-middle"></span>{{ $siswa['pembimbing_sekolah_hp'] }}
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Kontak Dan Alamat --}}
                    <section class="{{ $gayaKartu }}">
                        <div class="flex items-center gap-2">
                            <h2 class="{{ $gayaJudul }}">Kontak Dan Alamat</h2>
                            @if ($kartu['kontak'])
                                <img src="{{ asset('assets/image/lowongan/icon-circle-check.svg') }}"
                                    alt="Kontak dan alamat sudah lengkap" class="size-[19px] shrink-0" width="19"
                                    height="19">
                            @else
                                <img src="{{ asset('assets/image/lowongan/icon-circle-outline.svg') }}"
                                    alt="Kontak dan alamat belum lengkap" class="size-[17px] shrink-0" width="17"
                                    height="17">
                            @endif
                        </div>

                        <div class="h-px w-full bg-[#e9eef5]"></div>

                        <div class="grid grid-cols-1 gap-x-5 gap-y-[14px] sm:grid-cols-2">
                            <div class="flex flex-col gap-[6px]">
                                <label for="no_hp" class="text-[13px] font-medium leading-[17px] text-[#3d444e]">Nomor
                                    HP</label>
                                <input type="tel" id="no_hp" name="no_hp" inputmode="numeric" pattern="[0-9+\-() ]*"
                                    maxlength="20" autocomplete="tel" data-hanya-angka
                                    value="{{ $nilaiNoHp }}" placeholder="Tulis Nomor HP"
                                    class="{{ $gayaInput }}">
                            </div>

                            <div class="flex flex-col gap-[6px]">
                                <label for="email" class="text-[13px] font-medium leading-[17px] text-[#3d444e]">Email</label>
                                <input type="email" id="email" name="email" value="{{ $nilaiEmail }}"
                                    placeholder="Tulis Email" class="{{ $gayaInput }}">
                            </div>

                            <div class="flex flex-col gap-[6px] sm:col-span-2">
                                <label for="alamat"
                                    class="text-[13px] font-medium leading-[17px] text-[#3d444e]">Alamat</label>
                                <textarea id="alamat" name="alamat" rows="4" placeholder="Tulis alamat"
                                    class="w-full resize-none rounded-[6px] border border-[#8897ad] bg-white px-3 py-2 text-[14px] leading-5 text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:outline-none">{{ $nilaiAlamat }}</textarea>
                            </div>
                        </div>
                    </section>

                    {{-- Dokumen --}}
                    <section class="{{ $gayaKartu }}">
                        <div class="flex items-center gap-2">
                            <h2 class="{{ $gayaJudul }}">Dokumen</h2>
                            @if ($kartu['dokumen'])
                                <img src="{{ asset('assets/image/lowongan/icon-circle-check.svg') }}"
                                    alt="Dokumen sudah lengkap" class="size-[19px] shrink-0" width="19" height="19">
                            @else
                                <img src="{{ asset('assets/image/lowongan/icon-circle-outline.svg') }}"
                                    alt="Dokumen belum lengkap" class="size-[17px] shrink-0" width="17"
                                    height="17">
                            @endif
                        </div>

                        <div class="h-px w-full bg-[#e9eef5]"></div>

                        <p class="text-[13px] font-medium leading-[17px] text-[#3d444e]">CV</p>

                        {{-- Berkas sudah ada: tampilkan tautan lihat + tombol ganti. --}}
                        <div data-cv-tersimpan
                            class="{{ $siswa['cv_url'] ? 'flex' : 'hidden' }} items-center justify-between gap-3 rounded-[8px] border border-[#e0e7f0] px-[14px] py-[10px]">
                            <a href="{{ $siswa['cv_url'] }}" target="_blank" rel="noopener"
                                class="min-w-0 truncate text-[13px] leading-[18px] text-[#2563eb] underline">
                                {{ $siswa['cv_nama'] ?? 'Lihat CV' }}
                            </a>
                            <label for="cv"
                                class="inline-flex h-[28px] shrink-0 cursor-pointer items-center justify-center rounded-[6px] bg-[#2563eb] px-[14px] text-[12px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">Ganti</label>
                        </div>

                        {{-- Belum ada berkas: tampilkan area unggah putus-putus. --}}
                        <label for="cv" data-cv-kosong
                            class="{{ $siswa['cv_url'] ? 'hidden' : 'flex' }} cursor-pointer flex-col items-center justify-center gap-[6px] rounded-[8px] border border-dashed border-[#c3c6d7] bg-white px-4 py-[22px] text-center transition-colors hover:border-[#2563eb]">
                            <img src="{{ asset('assets/image/icon/upload_image.svg') }}" alt=""
                                class="h-[24px] w-[36px]" width="36" height="24">
                            <span class="text-[13px] leading-[18px] text-[#3d444e]">Seret file Anda atau
                                <span class="text-[#2563eb]">browse</span></span>
                            <span class="text-[11px] leading-4 text-[#8897ad]">Ukuran maksimal file 10 MB</span>
                        </label>

                        <input type="file" id="cv" name="cv" accept=".pdf,.doc,.docx" class="sr-only">
                        <p data-cv-nama class="hidden text-[12px] leading-4 text-[#2563eb]"></p>

                        <div class="flex flex-col gap-[6px]">
                            <label for="portofolio" class="text-[13px] font-medium leading-[17px] text-[#3d444e]">Tautan
                                Portofolio (Opsional)</label>
                            <input type="url" id="portofolio" name="portofolio"
                                value="{{ $nilaiPortofolio }}" placeholder="https://"
                                class="{{ $gayaInput }}">
                        </div>
                    </section>
                </div>

                {{-- Kolom kanan: Kelengkapan Profil --}}
                <section class="{{ $gayaKartu }} h-fit">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="{{ $gayaJudul }}">Kelengkapan Profil</h2>
                        <p class="text-[14px] font-bold leading-[18px] text-[#172640]">{{ $kelengkapan['persen'] }}%</p>
                    </div>

                    <span class="h-[7px] w-full overflow-hidden rounded-full bg-[#e9effd]">
                        <span class="block h-[7px] rounded-full bg-[#2563eb]"
                            style="width: {{ $kelengkapan['persen'] }}%"></span>
                    </span>

                    <div class="flex flex-col gap-[10px]">
                        @foreach ($kelengkapan['items'] as $item)
                            <div class="flex items-center gap-[10px]">
                                <span
                                    class="flex size-[18px] shrink-0 items-center justify-center rounded-[4px] {{ $item['complete'] ? 'bg-[#2563eb]' : 'border border-[#ccd0e5] bg-white' }}">
                                    @if ($item['complete'])
                                        <img src="{{ asset('assets/image/lowongan/icon-check.svg') }}" alt=""
                                            class="size-[12px]" width="12" height="12">
                                    @endif
                                </span>
                                <span
                                    class="text-[13px] leading-[18px] {{ $item['complete'] ? 'text-[#172640]' : 'text-[#667182]' }}">{{ $item['label'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    <p class="text-[11px] leading-4 text-[#8897ad]">Profil harus lengkap sebelum kamu bisa mengajukan
                        PKL.</p>
                </section>
            </div>

            {{-- Aksi halaman --}}
            <div class="flex items-center justify-end gap-[10px]">
                <button type="reset"
                    class="inline-flex h-[36px] cursor-pointer items-center justify-center rounded-[6px] bg-[#e9effd] px-[18px] text-[13px] font-medium leading-4 text-[#2563eb] transition-colors hover:bg-[#dee8fc]">Batal</button>
                <button type="submit"
                    class="inline-flex h-[36px] cursor-pointer items-center justify-center rounded-[6px] bg-[#2563eb] px-[18px] text-[13px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">Simpan</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/siswa/profil.js') }}"></script>
@endpush