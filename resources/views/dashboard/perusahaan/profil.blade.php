@extends('dashboard.layouts.app')

@section('page_title', 'Profil Perusahaan')

{{--
    Halaman Profil Perusahaan.

    Tiga tampilan dibedakan dari status verifikasi & parameter `bagian`:

    1. Lengkapi (status Belum, tanpa `bagian`)
       Langkah 1: kartu Identitas + Kontak Dan Alamat + Penanggung Jawab PKL
       dalam satu form ("Simpan & Lanjut").
       Langkah 2: kartu Verifikasi Perusahaan (Nomor NIB, Bentuk Usaha, Dokumen).

    2. Ringkas (status Menunggu / Terverifikasi / Ditolak)
       Seluruh kartu tampil sebagai data siap baca dengan badge status; tombol
       pensil membuka card yang bersangkutan.

    3. Ubah satu kartu (`?bagian=identitas|kontak|pj`)
       Hanya kartu itu yang berubah menjadi form; kartu lain tetap ringkas.

    Props dari PerusahaanProfilController:
    - $perusahaan  : data perusahaan (CompanyProfileService::formatProfile)
    - $kelengkapan : persen + daftar bagian yang menentukan centang
    - $opsi        : pilihan bidang industri, ukuran, bentuk usaha
    - $langkah     : 1 atau 2 saat masih melengkapi
    - $bagian      : kartu yang sedang diubah, atau null
--}}
@php
    // Nama kelas lengkap dipakai langsung (tanpa `use`) karena view dikompilasi
    // Blade, bukan berkas PHP biasa.
    $status = $perusahaan['status'];
    $lengkapi = $status === \App\Enums\VerificationStatus::Belum;
    $bagianAktif = $bagian ?? null;

    // Hanya pada pengisian pertama ketiga kartu disatukan dalam satu form.
    $formGabungan = $lengkapi && $bagianAktif === null && $langkah === 1;
    $tampilkanRingkas = ! $lengkapi || $bagianAktif !== null;

    $gayaKartu = 'flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]';

    // Bagian yang sudah terpenuhi — dipakai untuk centang di judul kartu.
    $terpenuhi = collect($kelengkapan['items'])->where('complete', true)->pluck('key')->all();

    // Kartu profil yang dapat disunting, beserta judul, status centang, dan
    // partial form / ringkasannya.
    $kartu = [
        'identitas' => [
            'judul' => 'Identitas',
            'selesai' => in_array(\App\Support\CompanyProfileCompleteness::IDENTITAS, $terpenuhi, true),
            'form' => 'dashboard.perusahaan.partials.profil-identitas-form',
        ],
        'kontak' => [
            'judul' => 'Kontak Dan Alamat',
            'selesai' => in_array(\App\Support\CompanyProfileCompleteness::KONTAK, $terpenuhi, true),
            'form' => 'dashboard.perusahaan.partials.profil-kontak-form',
        ],
        'pj' => [
            'judul' => 'Penanggung Jawab PKL',
            'selesai' => in_array(\App\Support\CompanyProfileCompleteness::PENANGGUNG_JAWAB, $terpenuhi, true),
            'form' => 'dashboard.perusahaan.partials.profil-pj-form',
        ],
    ];
@endphp

@section('content')
    <div id="profil-perusahaan" class="flex flex-col gap-6 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Profil Perusahaan',
            'breadcrumb' => ['Profil Perusahaan'],
        ])

        @if (session('status'))
            <p role="status" class="rounded-[10px] border border-[#bbf7d0] bg-[#f0fdf4] px-4 py-3 text-sm text-[#15803d]">
                {{ session('status') }}
            </p>
        @endif

        @if (session('error'))
            <p role="alert" class="rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-4 py-3 text-sm text-[#b91c1c]">
                {{ session('error') }}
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

        {{-- Penunjuk langkah berada di kolom kiri, sejajar dengan kartu
             kelengkapan di kanan — sama seperti desain. --}}
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,790fr)_minmax(0,384fr)]">

            {{-- Kolom kiri --}}
            <div class="flex min-w-0 flex-col gap-6">

                @if ($lengkapi)
                    @include('dashboard.perusahaan.partials.profil-langkah', ['aktif' => $langkah])
                @endif

                {{-- ============ Langkah 2: Verifikasi Perusahaan ============ --}}
                @if ($lengkapi && $langkah === 2 && $bagianAktif === null)
                    <x-profil-kartu judul="Verifikasi Perusahaan"
                        :selesai="in_array(\App\Support\CompanyProfileCompleteness::VERIFIKASI, $terpenuhi, true)"
                        :status="$status">
                        <p class="text-[13px] leading-[18px] text-[#667182]">{{ $status->keterangan() }}</p>

                        @include('dashboard.perusahaan.partials.profil-verifikasi-form', [
                            'suffix' => 'langkah',
                            'tombolLabel' => 'Ajukan Verifikasi',
                        ])
                    </x-profil-kartu>

                    <a href="{{ route('perusahaan.profil', ['langkah' => 1]) }}"
                        class="inline-flex w-fit items-center gap-2 text-sm font-medium text-[#3d444e]">
                        <img src="{{ asset('assets/image/lowongan/icon-arrow-left.svg') }}" alt=""
                            class="size-[18px] shrink-0"> Kembali ke Data Profil
                    </a>
                @else
                    {{-- ============ Ringkasan verifikasi ============ --}}
                    @if (! $lengkapi)
                        @include('dashboard.perusahaan.partials.profil-kartu-verifikasi')
                    @endif

                    {{-- ============ Kartu profil ============ --}}
                    @if ($formGabungan)
                        <form method="POST" action="{{ route('perusahaan.profil.update') }}" enctype="multipart/form-data"
                            class="flex flex-col gap-6">
                            @csrf
                            <input type="hidden" name="bagian" value="profil">
                    @endif

                    @foreach ($kartu as $key => $info)
                        @php
                            $sedangDiubah = $bagianAktif === $key && ! $formGabungan;
                            $tampilForm = $sedangDiubah || $formGabungan;
                        @endphp

                        @if ($sedangDiubah)
                            <form method="POST" action="{{ route('perusahaan.profil.update') }}"
                                enctype="multipart/form-data" class="flex flex-col gap-6">
                                @csrf
                                <input type="hidden" name="bagian" value="{{ $key }}">
                        @endif

                        <x-profil-kartu :judul="$info['judul']" :selesai="$info['selesai']"
                            :bisaEdit="$tampilkanRingkas && ! $sedangDiubah" :bagian="$key">
                            @if ($tampilForm)
                                @include($info['form'])
                            @else
                                @include('dashboard.perusahaan.partials.profil-ringkas-' . $key)
                            @endif
                        </x-profil-kartu>

                        @if ($sedangDiubah)
                            <div class="flex items-center justify-end gap-[10px]">
                                <a href="{{ route('perusahaan.profil') }}"
                                    class="inline-flex h-[36px] items-center justify-center rounded-[6px] bg-[#e9effd] px-[18px] text-[13px] font-medium leading-4 text-[#2563eb] transition-colors hover:bg-[#dee8fc]">Batal</a>
                                <button type="submit"
                                    class="inline-flex h-[36px] cursor-pointer items-center justify-center rounded-[6px] bg-[#2563eb] px-[18px] text-[13px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">Simpan</button>
                            </div>
                            </form>
                        @endif
                    @endforeach

                    @if ($formGabungan)
                        <div class="flex items-center justify-end gap-[10px]">
                            <button type="reset"
                                class="inline-flex h-[36px] cursor-pointer items-center justify-center rounded-[6px] bg-[#e9effd] px-[18px] text-[13px] font-medium leading-4 text-[#2563eb] transition-colors hover:bg-[#dee8fc]">Batal</button>
                            <button type="submit"
                                class="inline-flex h-[36px] cursor-pointer items-center justify-center rounded-[6px] bg-[#2563eb] px-[18px] text-[13px] font-medium leading-4 text-white transition-colors hover:bg-[#1e4fbc]">Simpan
                                &amp; Lanjut</button>
                        </div>
                        </form>
                    @endif
                @endif
            </div>

            {{-- Kolom kanan: Kelengkapan Profil Perusahaan --}}
            <section class="{{ $gayaKartu }} h-fit lg:mt-[6px]">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">Kelengkapan Profil Perusahaan</h2>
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

                <p class="text-[11px] leading-4 text-[#8897ad]">Profil harus lengkap dan terverifikasi sebelum lowongan
                    tayang ke siswa.</p>
            </section>
        </div>
    </div>

    {{-- Modal ajukan ulang verifikasi (hanya saat status Ditolak). --}}
    @if (! $lengkapi && $status === \App\Enums\VerificationStatus::Ditolak)
        @include('dashboard.perusahaan.partials.profil-verifikasi-modal')
    @endif
@endsection

@push('styles')
    {{-- Leaflet dari CDN: pustaka peta ringan tanpa kunci API. --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('assets/js/perusahaan/profil.js') }}"></script>
@endpush