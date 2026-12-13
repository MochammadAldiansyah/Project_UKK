@extends('dashboard.layouts.app')

@section('page_title', 'Detail Lowongan')

@php
    $schedule = ($lowongan['tanggal_mulai'] && $lowongan['tanggal_selesai'])
        ? \Carbon\Carbon::parse($lowongan['tanggal_mulai'])->locale('id')->translatedFormat('d F Y')
            . ' – ' . \Carbon\Carbon::parse($lowongan['tanggal_selesai'])->locale('id')->translatedFormat('d F Y')
        : 'Fleksibel';

    // Nilai bawaan menjaga halaman tetap aman bila variabel tidak dikirim controller.
    $sudahPunyaMitra = $sudahPunyaMitra ?? false;
    $profilLengkap = $profilLengkap ?? true;
@endphp

@section('content')
    <div class="flex flex-col gap-4 pb-24 font-inter lg:pb-0">

        <!-- Hero section -->
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-5 py-6 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] sm:px-8 sm:py-8">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="pt-2 text-2xl font-semibold leading-tight tracking-[-0.9px] text-[#3d444e] sm:text-4xl">Detail Lowongan</h1>
                <div class="flex flex-wrap items-center gap-2 text-sm text-[#434655]">
                    <span>Dashboard</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Cari Lowongan</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Detail Lowongan</span>
                </div>
            </div>
            <div
                class="pointer-events-none absolute -top-24 -right-10 size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
            </div>
        </section>

        {{-- Kembali --}}
        <a href="{{ route('dashboard.siswa.lowongan') }}"
            class="inline-flex w-fit cursor-pointer items-center gap-2 text-sm font-medium tracking-[0.12px] text-[#3d444e]">
            <img src="{{ asset('assets/image/lowongan/icon-arrow-left.svg') }}" alt="" class="size-[18px] shrink-0">
            Kembali Ke Cari Lowongan
        </a>

        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:gap-6">

            {{-- Kolom kiri --}}
            <div class="flex flex-col gap-4 lg:flex-[790.667_1_0px] lg:min-w-0">

                {{-- Kartu utama lowongan --}}
                <article
                    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <div class="flex items-start gap-[14px]">
                        <div class="flex size-[64px] shrink-0 items-center justify-center overflow-clip rounded-[11px] bg-[#eaf1ff]">
                            @if ($lowongan['perusahaan_logo'])
                                <img src="{{ $lowongan['perusahaan_logo'] }}"
                                    alt="Logo {{ $lowongan['perusahaan_nama'] }}" class="size-full object-cover">
                            @else
                                <span class="text-lg font-semibold text-[#2563eb]"
                                    aria-hidden="true">{{ $lowongan['perusahaan_inisial'] }}</span>
                            @endif
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-[3px]">
                            <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">{{ $lowongan['posisi'] }}</h2>
                            <p class="text-[13px] font-semibold leading-[18px] text-[#34445f]">{{ $lowongan['perusahaan_nama'] }}
                            </p>
                            <p class="text-xs leading-[17px] text-[#566984]">{{ $lowongan['perusahaan_industri'] }}</p>
                        </div>
                    </div>

                    <div class="h-px w-full bg-[#e9eef5]"></div>

                    <div class="flex items-center gap-2">
                        <svg class="size-[17px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="#566984"
                            stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 21s7-4.35 7-10a7 7 0 10-14 0c0 5.65 7 10 7 10z" />
                            <circle cx="12" cy="11" r="2.6" />
                        </svg>
                        <span class="text-[13px] leading-[18px] text-[#465872]">{{ $lowongan['lokasi'] }}</span>
                    </div>
                </article>

                {{-- Deskripsi --}}
                <section
                    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    @if ($lowongan['perusahaan_deskripsi'])
                        <div class="flex flex-col gap-[6px]">
                            <h2 class="text-[16px] font-bold leading-[23px] text-[#172640]">Deskripsi Perusahaan</h2>
                            <p class="text-sm leading-[22px] text-[#465872]">{{ $lowongan['perusahaan_deskripsi'] }}</p>
                        </div>

                        <div class="h-px w-full bg-[#e9eef5]"></div>
                    @endif

                    <div class="flex flex-col gap-[6px]">
                        <h2 class="text-[16px] font-bold leading-[23px] text-[#172640]">Deskripsi Lowongan</h2>
                        <p class="text-sm leading-[22px] text-[#465872]">{{ $lowongan['deskripsi'] ?: '-' }}</p>
                    </div>
                </section>

                {{-- Tugas dan kualifikasi --}}
                <section
                    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <div class="flex flex-col gap-[6px]">
                        <h2 class="text-[16px] font-bold leading-[23px] text-[#172640]">Tugas dan Tanggung Jawab</h2>
                        @forelse ($lowongan['tugas'] as $tugas)
                            <div class="flex items-start gap-2">
                                <span class="text-sm font-semibold leading-[21px] text-[#2563eb]">•</span>
                                <p class="flex-1 text-[13px] leading-5 text-[#465872]">{{ $tugas }}</p>
                            </div>
                        @empty
                            <p class="text-[13px] leading-5 text-[#465872]">Belum ada rincian tugas.</p>
                        @endforelse
                    </div>

                    <div class="h-px w-full bg-[#e9eef5]"></div>

                    <div class="flex flex-col gap-[6px]">
                        <h2 class="text-[16px] font-bold leading-[23px] text-[#172640]">Kualifikasi Peserta</h2>
                        @forelse ($lowongan['kualifikasi'] as $kualifikasi)
                            <div class="flex items-start gap-2">
                                <span class="text-sm font-semibold leading-[21px] text-[#2563eb]">•</span>
                                <p class="flex-1 text-[13px] leading-5 text-[#465872]">{{ $kualifikasi }}</p>
                            </div>
                        @empty
                            <p class="text-[13px] leading-5 text-[#465872]">Belum ada kualifikasi khusus.</p>
                        @endforelse
                    </div>

                    <div class="h-px w-full bg-[#e9eef5]"></div>

                    <div class="flex flex-col gap-[6px]">
                        <h2 class="text-[16px] font-bold leading-[23px] text-[#172640]">Kompetensi Keahlian yang Dibutuhkan</h2>
                        <div class="flex flex-wrap gap-2">
                            @forelse ($lowongan['kompetensi'] as $kompetensi)
                                <span
                                    class="w-fit rounded-lg bg-[#e9effd] px-[10px] py-[5px] text-xs font-semibold leading-[18px] text-[#1d4ed8]">{{ $kompetensi }}</span>
                            @empty
                                <span
                                    class="w-fit rounded-lg bg-[#e9effd] px-[10px] py-[5px] text-xs font-semibold leading-[18px] text-[#1d4ed8]">{{ $lowongan['divisi'] }}</span>
                            @endforelse
                        </div>
                    </div>
                </section>

                {{-- Dokumen dan periode --}}
                <section
                    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <div class="flex flex-col gap-[6px]">
                        <h2 class="text-[16px] font-bold leading-[23px] text-[#172640]">Dokumen Persyaratan</h2>
                        @forelse ($lowongan['dokumen'] as $dokumen)
                            <div class="flex items-start gap-2">
                                <span class="text-sm font-semibold leading-[21px] text-[#2563eb]">•</span>
                                <p class="flex-1 text-[13px] leading-5 text-[#465872]">{{ $dokumen }}</p>
                            </div>
                        @empty
                            <p class="text-[13px] leading-5 text-[#465872]">Tidak ada dokumen khusus yang dipersyaratkan.</p>
                        @endforelse
                    </div>

                    <div class="h-px w-full bg-[#e9eef5]"></div>

                    <div class="flex flex-col gap-[6px]">
                        <h2 class="text-[16px] font-bold leading-[23px] text-[#172640]">Periode Pelaksanaan PKL</h2>
                        <p class="text-sm font-medium leading-[22px] text-[#172640]">{{ $schedule }}</p>
                    </div>
                </section>
            </div>

            {{-- Kolom kanan --}}
            <div class="flex flex-col gap-6 lg:flex-[383.333_1_0px] lg:min-w-0">

                {{-- Ringkasan --}}
                <aside
                    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <h2 class="text-[18px] font-bold leading-[23px] text-[#30353d]">Ringkasan Lowongan</h2>

                    <div class="h-px w-full bg-[#e9eef5]"></div>

                    <dl class="flex flex-col gap-[10px]">
                        @foreach ([
                            'Posisi PKL' => $lowongan['posisi'],
                            'Tempat Kerja' => $lowongan['mode_kerja'],
                            'Lokasi PKL' => $lowongan['lokasi'],
                            'Jam Kerja' => $lowongan['jam_masuk_mulai'] . ' - ' . $lowongan['jam_pulang'] . ' WIB',
                            'Kuota' => $lowongan['kuota'] . ' Siswa (' . $lowongan['sisa_kuota'] . ' tersisa)',
                            'Kompetensi Keahlian' => ! empty($lowongan['kompetensi']) ? implode(', ', $lowongan['kompetensi']) : $lowongan['divisi'],
                        ] as $label => $nilai)
                            <div class="flex flex-col gap-[2px]">
                                <dt class="text-xs font-medium leading-4 text-[#566984]">{{ $label }}</dt>
                                <dd class="text-[13px] font-semibold leading-[19px] text-[#172640]">{{ $nilai }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    {{-- Di mobile jadi action bar nempel bawah biar CTA nggak terkubur di ujung halaman; di desktop balik ke dalam kartu --}}
                    <div
                        class="fixed inset-x-0 bottom-0 z-40 flex gap-2 border-t border-[#e0e7f0] bg-white px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] lg:static lg:z-auto lg:flex-col lg:gap-2 lg:border-0 lg:bg-transparent lg:p-0">
                        @if ($sudahMengajukan)
                            <button type="button" disabled
                                class="inline-flex h-[42px] flex-1 cursor-not-allowed items-center justify-center gap-2 rounded-lg bg-[#e9effd] text-[13px] font-medium tracking-[0.12px] text-[#2563eb] opacity-70 lg:flex-none">
                                Sudah Diajukan
                            </button>
                        @elseif ($lowongan['sisa_kuota'] <= 0)
                            <button type="button" disabled
                                class="inline-flex h-[42px] flex-1 cursor-not-allowed items-center justify-center gap-2 rounded-lg bg-[#f1f5f9] text-[13px] font-medium tracking-[0.12px] text-[#667182] lg:flex-none">
                                Kuota Penuh
                            </button>
                        @else
                            {{-- Pengajuan ditahan bila siswa sudah punya mitra aktif atau
                                 profilnya belum lengkap. Link tetap dirender (bukan
                                 <button>) supaya tanpa JS tetap membuka form; JS
                                 mencegatnya untuk menampilkan popup yang sesuai. --}}
                            @php
                                $blokirPengajuan = match (true) {
                                    $sudahPunyaMitra => 'mitra-aktif-modal',
                                    ! $profilLengkap => 'profil-belum-lengkap-modal',
                                    default => null,
                                };
                            @endphp

                            <a href="{{ route('dashboard.siswa.lowongan.pengajuan', $lowongan['id']) }}"
                                @if ($blokirPengajuan) data-ajukan-blocked="{{ $blokirPengajuan }}" @endif
                                class="inline-flex h-[42px] flex-1 cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#2563eb] text-[13px] font-medium tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc] lg:flex-none">
                                Ajukan PKL
                                <img src="{{ asset('assets/image/lowongan/icon-arrow-right-blue.svg') }}" alt=""
                                    class="size-4" width="16" height="16">
                            </a>
                        @endif
                    </div>
                </aside>

                {{-- Lokasi perusahaan --}}
                <aside class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <h2 class="text-[16px] font-bold leading-[23px] text-[#172640]">Lokasi Perusahaan</h2>
                    <img src="{{ asset('assets/image/lowongan/map-jemursari.png') }}"
                        alt="Peta lokasi {{ $lowongan['perusahaan_nama'] }}"
                        class="aspect-[688/328] w-full rounded-lg object-cover" width="688" height="328">
                    <div class="flex items-start gap-[9px]">
                        <img src="{{ asset('assets/image/lowongan/icon-pin.svg') }}" alt="" class="size-[18px] shrink-0"
                            width="18" height="18">
                        <p class="flex-1 text-[13px] font-medium leading-5 text-[#465872]">{{ $lowongan['perusahaan_alamat'] }}
                        </p>
                    </div>
                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($lowongan['perusahaan_alamat']) }}"
                        target="_blank" rel="noopener"
                        class="inline-flex w-fit cursor-pointer items-center gap-1.5 text-[13px] font-semibold leading-[18px] text-[#2563eb]">
                        Lihat di peta
                        <img src="{{ asset('assets/image/lowongan/icon-external.svg') }}" alt="" class="size-[14px]"
                            width="14" height="14">
                    </a>
                </aside>
            </div>
        </div>
    </div>

    @include('dashboard.siswa.partials.ajukan-blocked-modal', [
        'id' => 'mitra-aktif-modal',
        'judul' => 'Kamu sudah memiliki Mitra Aktif',
        'deskripsi' => 'Kamu tidak dapat mengajukan lowongan PKL baru karena sudah memiliki mitra PKL aktif. Silakan tuntaskan kegiatan PKL bersama mitra yang sedang berlangsung.',
    ])

    {{-- Profil belum lengkap: tombolnya mengarah ke halaman Profil Siswa. --}}
    @include('dashboard.siswa.partials.ajukan-blocked-modal', [
        'id' => 'profil-belum-lengkap-modal',
        'judul' => 'Lengkapi Profilmu Terlebih Dahulu',
        'deskripsi' => 'Profil kamu belum lengkap. Lengkapi informasi pribadi, akademik, dan dokumen pendukung sebelum mengajukan lowongan PKL.',
        'aksiLabel' => 'Lengkapi Profil',
        'aksiUrl' => route('dashboard.siswa.profil'),
    ])
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/lowongan/ajukan-blocked-modal.js') }}"></script>
@endpush
