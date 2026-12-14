@extends('dashboard.layouts.app')

@section('page_title', 'Dashboard Perusahaan')

@php
    $perusahaan = auth()->user()?->perusahaan;
    $terverifikasi = $perusahaan?->statusVerifikasi() === \App\Enums\VerificationStatus::Terverifikasi;

    // Placeholder data, replaced once the dashboard controller feeds this view.
    $statistik = [
        [
            'bg' => 'bg-[#e9effd]',
            'tile' => 'bg-[#2563eb]',
            'icon' => 'icon-total-siswa.svg',
            'iconSize' => 'size-[26px]',
            'label' => 'Total Siswa PKL',
            'nilai' => $terverifikasi ? 60 : 0,
            'unit' => 'Siswa',
        ],
        [
            'bg' => 'bg-[#e6fcee]',
            'tile' => 'bg-[#00df52]',
            'icon' => 'icon-briefcase-putih.svg',
            'iconSize' => 'size-[23px]',
            'label' => 'Lowongan Dibuka',
            'nilai' => $terverifikasi ? 43 : 0,
            'unit' => 'Lowongan',
        ],
        [
            'bg' => 'bg-[#ffe3fc]',
            'tile' => 'bg-[#eb25d7]',
            'icon' => 'icon-question-putih.svg',
            'iconSize' => 'size-6',
            'label' => 'Pengajuan Menunggu Keputusan',
            'nilai' => $terverifikasi ? 5 : 0,
            'unit' => 'Pengajuan',
        ],
    ];

    $jurnal = ['sudah' => 55, 'belum' => 2];
    $absensi = [
        ['label' => 'Hadir', 'nilai' => 56, 'bg' => 'bg-[#e6fcee]', 'text' => 'text-[#00b242]'],
        ['label' => 'Izin', 'nilai' => 3, 'bg' => 'bg-[#fff7e6]', 'text' => 'text-[#cc8b00]'],
        ['label' => 'Belum Absen', 'nilai' => 3, 'bg' => 'bg-[#fde6e6]', 'text' => 'text-[#be0202]'],
    ];

    $lowonganDibuka = [
        ['judul' => 'Software Developer', 'pelamar' => 3, 'tutup' => '23 Desember 2026', 'terisi' => 1, 'kuota' => 3],
        ['judul' => 'Desain Grafis', 'pelamar' => 3, 'tutup' => '23 Desember 2026', 'terisi' => 1, 'kuota' => 3],
    ];

    $izinMasuk = ['GABRIELA KATSEYE', 'BIMA LALA LELE'];
    $izinKuota = 60;

    $tanggalHariIni = now()->locale('id')->translatedFormat('l, d F Y');

    // Same helper the profile page uses, so both cards report the same number.
    $kelengkapan = $perusahaan ? \App\Support\CompanyProfileCompleteness::percent($perusahaan) : 0;
@endphp

@section('content')
    <div id="dashboard-perusahaan" class="flex flex-col font-inter">

        <!-- Hero -->
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-6 py-8 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] sm:px-8">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="pt-2 text-2xl leading-tight font-bold tracking-[-0.9px] text-[#30353d] sm:text-4xl">
                    Selamat Datang, <span class="text-[#2563eb]">{{ $perusahaan?->nama ?? $navUserName }}! 👋</span>
                </h1>
                <p class="text-sm text-[#434655]">Pantau dan kelola seluruh aktivitas siswa PKL di perusahaan Anda.</p>
                <div class="flex flex-wrap items-center gap-y-2 py-2">
                    <span @class([
                        'rounded-full px-2.5 py-1 text-xs font-medium tracking-[0.12px] text-white',
                        'bg-[#ee0202]' => !$terverifikasi,
                        'bg-[#2563eb]' => $terverifikasi,
                    ])>
                        {{ $terverifikasi ? '• Perusahaan Terverifikasi' : '• Perusahaan Belum Terverifikasi' }}
                    </span>
                </div>
            </div>

            <div
                class="pointer-events-none absolute -top-24 -right-[42px] size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
            </div>

            <div class="pointer-events-none absolute -top-[103px] -right-[97px] hidden h-[387px] w-[505px] lg:block"
                aria-hidden="true">
                <div class="absolute inset-[35.38%_1.34%_6.93%_40.4%]">
                    <img src="{{ asset('assets/image/perusahaan/ring-kanan.svg') }}" alt="" class="size-full">
                </div>
                <div class="absolute inset-[19.01%_77.86%_59.07%_0]">
                    <img src="{{ asset('assets/image/perusahaan/ring-kiri.svg') }}" alt="" class="size-full">
                </div>
                <div class="absolute inset-[45.03%_18.12%_52.48%_79.98%]">
                    <img src="{{ asset('assets/image/perusahaan/dot1.svg') }}" alt="" class="size-full">
                </div>
                <div class="absolute inset-[31.87%_19.34%_66.96%_79.76%]">
                    <img src="{{ asset('assets/image/perusahaan/dot2.svg') }}" alt="" class="size-full">
                </div>
                <img src="{{ asset('assets/image/perusahaan/dokumen.svg') }}" alt=""
                    class="absolute top-[116px] left-[97px] h-[117px] w-[200px]">
                <img src="{{ asset('assets/image/perusahaan/briefcase.png') }}" alt=""
                    class="absolute top-[103px] left-[77px] h-[187px] w-[300px] object-contain">
            </div>
        </section>

        <!-- Ringkasan perusahaan -->
        <section class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($statistik as $stat)
                <div
                    class="relative h-[143px] overflow-clip rounded-xl {{ $stat['bg'] }} shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                    <span
                        class="absolute top-6 left-6 flex size-[38px] items-center justify-center rounded-lg {{ $stat['tile'] }}">
                        <img src="{{ asset('assets/image/perusahaan/' . $stat['icon']) }}" alt=""
                            class="{{ $stat['iconSize'] }}">
                    </span>
                    <p class="absolute top-[35px] left-[70px] text-base leading-[19px] text-[#233b56]">
                        {{ $stat['label'] }}</p>
                    <p class="absolute top-[86px] left-6 text-[32px] leading-none font-medium text-[#233b56]">
                        {{ $stat['nilai'] }}</p>
                    <p class="absolute top-[103px] left-[89px] text-[13px] text-[#667182]">{{ $stat['unit'] }}</p>
                </div>
            @endforeach
        </section>

        @if ($terverifikasi)
            <!-- Rekap harian -->
            <section class="mt-6 grid grid-cols-1 gap-[18px] lg:grid-cols-2">
                <div class="overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px]">
                    <div class="flex items-center gap-3">
                        <span class="flex size-[38px] shrink-0 items-center justify-center rounded-[10px] bg-[#e9effd]">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.8"
                                stroke-linecap="round" stroke-linejoin="round" class="size-5" aria-hidden="true">
                                <path d="M13.5 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9" />
                                <path d="m17 2.5 3.5 3.5-7 7H10v-3.5z" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-lg leading-6 font-bold text-[#172640]">Pengisian Jurnal Hari Ini</h2>
                            <p class="text-xs tracking-[0.24px] text-[#667182] uppercase">{{ $tanggalHariIni }}</p>
                        </div>
                    </div>

                    <hr class="mt-[13px] mb-[13px] border-t border-[#e9eef5]">

                    <div class="grid grid-cols-2 gap-[17px]">
                        <div class="rounded-[12px] bg-[#e9effd] p-[18px]">
                            <p class="text-[13px] leading-[19px] font-medium text-[#1e4fbc]">Sudah Mengisi</p>
                            <p class="mt-3 flex items-baseline gap-2">
                                <span class="text-[40px] leading-none font-bold text-[#1e4fbc]">{{ $jurnal['sudah'] }}</span>
                                <span class="text-[13px] text-[#667182]">Siswa</span>
                            </p>
                        </div>
                        <div class="rounded-[12px] border border-[#e6ebf2] bg-[#f3f5f7] p-[18px]">
                            <p class="text-[13px] leading-[19px] font-medium text-[#6d798a]">Belum Mengisi</p>
                            <p class="mt-3 flex items-baseline gap-2">
                                <span class="text-[40px] leading-none font-bold text-[#667182]">{{ $jurnal['belum'] }}</span>
                                <span class="text-[13px] text-[#667182]">Siswa</span>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px]">
                    <div class="flex items-center gap-3">
                        <span class="flex size-[38px] shrink-0 items-center justify-center rounded-[10px] bg-[#e9effd]">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.8"
                                stroke-linecap="round" stroke-linejoin="round" class="size-5" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="16" rx="2" />
                                <path d="M8 3v4M16 3v4M3 10h18M9 15l2 2 4-4" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-lg leading-6 font-bold text-[#172640]">Absensi Hari Ini</h2>
                            <p class="text-xs tracking-[0.24px] text-[#667182] uppercase">{{ $tanggalHariIni }}</p>
                        </div>
                    </div>

                    <hr class="mt-[13px] mb-[13px] border-t border-[#e9eef5]">

                    <div class="grid grid-cols-3 gap-[19px]">
                        @foreach ($absensi as $absen)
                            <div class="rounded-[12px] p-[18px] {{ $absen['bg'] }}">
                                <p class="text-[13px] leading-[19px] font-medium {{ $absen['text'] }}">{{ $absen['label'] }}</p>
                                <p class="mt-3 flex items-baseline gap-2">
                                    <span class="text-[40px] leading-none font-bold {{ $absen['text'] }}">{{ $absen['nilai'] }}</span>
                                    <span class="text-[13px] text-[#667182]">Siswa</span>
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- Lowongan dibuka & izin masuk -->
            <section class="mt-6 grid grid-cols-1 items-start gap-[25px] lg:grid-cols-[2fr_1fr]">
                <div class="overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white px-[18px] py-4">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-bold text-[#172640]">Lowongan Dibuka</h2>
                        <a href="{{ route('perusahaan.lowongan') }}"
                            class="text-[13px] text-[#2563eb] underline underline-offset-2">Kelola Lowongan</a>
                    </div>

                    <hr class="mt-4 mb-4 border-t border-[#e9eef5]">

                    <ul class="flex flex-col gap-[15px]">
                        @foreach ($lowonganDibuka as $lowongan)
                            <li
                                class="flex items-center justify-between gap-4 rounded-[10px] border border-[#d5dbe4] px-[14px] py-2">
                                <div class="min-w-0">
                                    <p class="text-base leading-6 font-bold text-[#172640]">{{ $lowongan['judul'] }}</p>
                                    <p class="text-xs leading-[18px] text-[#566984]">
                                        {{ $lowongan['pelamar'] }} Pelamar
                                        <span class="px-1 text-[#c0c7d1]">•</span>
                                        Tutup {{ $lowongan['tutup'] }}
                                    </p>
                                </div>
                                <p class="shrink-0">
                                    <span class="text-2xl leading-none font-bold text-[#004ac6]">{{ $lowongan['terisi'] }}/{{ $lowongan['kuota'] }}</span>
                                    <span class="ml-1.5 text-xs text-[#4e5769]">Kuota</span>
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="flex flex-col overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-bold text-[#172640]">Izin Ketidakhadiran Masuk</h2>
                        <p class="text-base font-bold text-[#2563eb]">{{ count($izinMasuk) }}/{{ $izinKuota }}</p>
                    </div>

                    <div class="mt-3 h-2.5 w-full overflow-clip rounded-full bg-[#e9effd]" role="progressbar"
                        aria-valuenow="{{ count($izinMasuk) }}" aria-valuemin="0" aria-valuemax="{{ $izinKuota }}"
                        aria-label="Izin ketidakhadiran masuk">
                        <div class="h-2.5 rounded-full bg-[#2563eb]"
                            style="width: {{ count($izinMasuk) / $izinKuota * 100 }}%"></div>
                    </div>

                    <ul class="mt-1 flex flex-col">
                        @foreach (array_pad($izinMasuk, 5, null) as $izin)
                            <li class="flex h-9 items-center border-b border-[#e9eef5] text-sm text-[#667182]">
                                @if ($izin)
                                    {{ $loop->iteration }}. {{ $izin }}
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    <a href="{{ route('perusahaan.absensi') }}"
                        class="mt-auto pt-8 text-[13px] text-[#2563eb] underline underline-offset-2">Lihat detail</a>
                </div>
            </section>
        @else
            <!-- Perusahaan belum boleh menerbitkan lowongan -->
            <section
                class="mt-8 flex flex-col items-center gap-2 overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-6">
                <span class="flex size-[53px] shrink-0 items-center justify-center rounded-[15px] bg-[#e9effd]">
                    <img src="{{ asset('assets/image/perusahaan/icon-circle-alert.svg') }}" alt="" class="size-6"
                        width="24" height="24">
                </span>
                <h2 class="text-center text-[20px] font-bold leading-[28px] text-[#172640]">
                    Perusahaan Belum Dapat Menerbitkan Lowongan</h2>
                <p class="text-center text-sm leading-5 text-[#566984]">Lengkapi profil perusahaan dan lakukan verifikasi
                    terlebih dahulu agar Anda dapat membuka lowongan PKL.</p>

                <a href="{{ route('perusahaan.profil') }}"
                    class="mt-2 rounded-lg bg-[#2563eb] px-[14px] py-2 text-[13px] leading-[18px] font-medium text-white transition-colors hover:bg-[#1e4fbc]">
                    Lengkapi Profil Perusahaan
                </a>

                <div class="flex w-full flex-col py-2">
                    <hr class="border-t border-[#e9eef5]">
                </div>

                <div class="flex w-full flex-col gap-2">
                    <div class="flex items-center justify-between leading-5 text-[#171f26]">
                        <p class="text-[13px] font-medium">Kelengkapan Profil</p>
                        <p class="text-sm font-bold">{{ $kelengkapan }}%</p>
                    </div>
                    <div class="h-3 w-full overflow-clip rounded-[6px] bg-[#e9effd]" role="progressbar"
                        aria-valuenow="{{ $kelengkapan }}" aria-valuemin="0" aria-valuemax="100"
                        aria-label="Kelengkapan profil perusahaan">
                        <div class="h-3 rounded-[6px] bg-[#2563eb]" style="width: {{ $kelengkapan }}%"></div>
                    </div>
                </div>
            </section>
        @endif
    </div>
@endsection