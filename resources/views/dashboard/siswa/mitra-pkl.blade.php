@extends('dashboard.layouts.app')

@section('page_title', 'Mitra PKL Saya')

@php
    // Data dummy (slicing). Kosongkan $mitra supaya tampil versi "belum punya mitra".
    $mitra = [
        'status' => 'Mitra PKL Aktif',
        'nama' => 'PT Arunika Digital Nusantara',
        'industri' => 'Teknologi Informasi',
        'logo' => 'arunika.png',
        'ringkasan' => [
            [
                ['label' => 'Periode PKL', 'nilai' => '20/11/2026 - 25/5/2027'],
                ['label' => 'Pembimbing Sekolah', 'nilai' => 'Pak Rizal', 'kedua' => '08111111111'],
            ],
            [
                ['label' => 'Posisi PKL', 'nilai' => 'Software Development'],
                ['label' => 'Tempat Kerja', 'nilai' => 'WFO'],
            ],
            [
                ['label' => 'Pembimbing Industri', 'nilai' => 'Pak Ilham', 'kedua' => '08222222222'],
                ['label' => 'Lokasi PKL', 'nilai' => 'Jl. Bendul Merisi, Kec. Wonocolo, Surabaya, Jawa Timur'],
            ],
        ],
        'jadwal' => [
            ['hari' => 'Senin', 'sesi' => 'Sesi 1', 'jam' => 'Jam 07:00 - 15:00 WIB'],
            ['hari' => 'Selasa', 'sesi' => 'Sesi 1', 'jam' => 'Jam 07:00 - 15:00 WIB'],
            ['hari' => 'Rabu', 'sesi' => 'Sesi 1', 'jam' => 'Jam 07:00 - 15:00 WIB', 'aktif' => true],
            ['hari' => 'Kamis', 'sesi' => 'Sesi 1', 'jam' => 'Jam 07:00 - 15:00 WIB'],
            ['hari' => "Jum'at", 'sesi' => 'Sesi 1', 'jam' => 'Jam 07:00 - 15:00 WIB'],
            ['hari' => 'Sabtu', 'sesi' => 'Sesi 1', 'jam' => 'Jam 07:00 - 15:00 WIB'],
            ['hari' => 'Minggu', 'sesi' => 'Sesi 1', 'jam' => 'Jam 07:00 - 15:00 WIB'],
        ],
    ];
@endphp

@section('content')
    <div class="flex flex-col gap-6 font-inter" id="mitra-pkl">

        <!-- Hero section -->
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-5 py-6 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] sm:px-8 sm:py-8">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="pt-2 text-2xl font-semibold leading-tight tracking-[-0.9px] text-[#3d444e] sm:text-4xl">Mitra
                    PKL Saya</h1>
                <div class="flex items-center gap-2 text-sm text-[#434655]">
                    <span>Dashboard</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Mitra PKL saya</span>
                </div>
            </div>
            <div
                class="pointer-events-none absolute -top-24 -right-10 size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
            </div>
        </section>

        {{-- Tab status mitra --}}
        <div class="flex items-center gap-4" role="tablist" aria-label="Status mitra PKL">
            <button type="button" role="tab" data-tab="aktif" aria-selected="false" aria-controls="panel-aktif"
                class="cursor-pointer rounded-lg px-4 py-3 text-[14px] font-medium leading-4 tracking-[0.12px] transition-colors">Mitra
                Aktif</button>
            <button type="button" role="tab" data-tab="pengajuan" aria-selected="true" aria-controls="panel-pengajuan"
                class="cursor-pointer rounded-lg px-4 py-3 text-[14px] font-medium leading-4 tracking-[0.12px] transition-colors">Dalam
                Pengajuan</button>
        </div>

        <div id="panel-aktif" data-panel="aktif" role="tabpanel" hidden>
            @if ($mitra)
                <article
                    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <div class="flex flex-col gap-[14px] sm:flex-row sm:items-end">
                        <div class="flex size-[64px] shrink-0 items-center justify-center overflow-clip rounded-[11px]"
                            style="background-color: #eaf1ff">
                            <img src="{{ asset('assets/image/lowongan/' . $mitra['logo']) }}"
                                alt="Logo {{ $mitra['nama'] }}" class="size-full object-cover">
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-[3px]">
                            <p class="text-xs font-medium uppercase leading-4 tracking-[0.6px] text-[#434655]">
                                {{ $mitra['status'] }}</p>
                            <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">{{ $mitra['nama'] }}</h2>
                            <p class="text-xs leading-[17px] text-[#566984]">{{ $mitra['industri'] }}</p>
                        </div>
                        {{-- ponytail: halaman profil perusahaan belum ada; arahkan ke route-nya begitu dibuat --}}
                        <a href="#"
                            class="inline-flex shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#2563eb] px-4 py-2 text-xs font-medium leading-4 tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc]">Lihat
                            Profil</a>
                    </div>

                    <div class="h-px w-full bg-[#e9eef5]"></div>

                    <div class="grid grid-cols-1 gap-[14px] sm:grid-cols-3">
                        @foreach ($mitra['ringkasan'] as $kolom)
                            <div class="flex flex-col gap-[10px]">
                                @foreach ($kolom as $item)
                                    <div class="flex flex-col gap-[2px]">
                                        <dt class="text-xs font-medium leading-4 text-[#566984]">{{ $item['label'] }}</dt>
                                        <dd class="flex flex-wrap items-center gap-2 text-[13px] font-semibold leading-[19px] text-[#172640]">
                                            <span>{{ $item['nilai'] }}</span>
                                            @isset($item['kedua'])
                                                <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                                                <span>{{ $item['kedua'] }}</span>
                                            @endisset
                                        </dd>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    <div class="h-px w-full bg-[#e9eef5]"></div>

                    <p class="text-xs font-medium leading-4 text-[#566984]">Jadwal &amp; Jam Kerja</p>

                    <div class="grid grid-cols-2 gap-[10px] md:grid-cols-4 xl:grid-cols-7">
                        @foreach ($mitra['jadwal'] as $hari)
                            <div
                                class="flex min-h-[150px] flex-col gap-2 overflow-clip rounded-lg border border-[#e0e7f0] p-4 {{ ($hari['aktif'] ?? false) ? 'bg-[#2563eb]' : 'bg-white' }}">
                                <div class="flex items-center gap-2">
                                    <p
                                        class="text-[16px] font-bold leading-[23px] {{ ($hari['aktif'] ?? false) ? 'text-white' : 'text-[#172640]' }}">
                                        {{ $hari['hari'] }}</p>
                                    @if ($hari['aktif'] ?? false)
                                        <img src="{{ asset('assets/image/lowongan/icon-circle-check-fill.svg') }}"
                                            alt="" class="size-[19px] shrink-0" width="19" height="19">
                                    @endif
                                </div>
                                <div class="h-px w-full bg-[#e9eef5]"></div>
                                <p
                                    class="text-xs font-medium leading-4 {{ ($hari['aktif'] ?? false) ? 'text-white' : 'text-[#566984]' }}">
                                    {{ $hari['sesi'] }}</p>
                                <p
                                    class="text-[14px] font-medium leading-5 {{ ($hari['aktif'] ?? false) ? 'text-white' : 'text-[#3d444e]' }}">
                                    {{ $hari['jam'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </article>
            @else
                {{-- Versi cadangan: siswa belum punya mitra aktif --}}
                <div
                    class="flex flex-col gap-2 overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white px-6 py-[38px] text-center">
                    <div class="flex size-[53px] shrink-0 items-center justify-center self-center rounded-[15px] bg-[#e9effd]">
                        <img src="{{ asset('assets/image/lowongan/icon-empty-search.svg') }}" alt=""
                            class="size-[27px]" width="27" height="27">
                    </div>
                    <p class="text-[20px] font-bold leading-[28px] text-[#172640]">Kamu belum memiliki Mitra Aktif</p>
                    <p class="text-sm leading-5 text-[#566984]">Ajukan ke lowongan yang sesuai kompetensi keahlianmu.
                        Pengajuan yang disetujui perusahaan akan menjadi mitra PKL kamu.</p>
                    <a href="{{ route('dashboard.siswa.lowongan') }}"
                        class="mt-1 inline-flex cursor-pointer items-center self-center rounded-lg bg-[#e9effd] px-[14px] py-[9px] text-[13px] font-medium leading-[18px] text-[#2563eb]">Cari
                        Mitra PKL</a>
                </div>
            @endif
        </div>

        {{-- ponytail: dua versi tab "Dalam Pengajuan". Set $sedangMengajukan = true untuk tampil versi pengajuan berjalan; default versi "sudah punya mitra aktif". --}}
        @php
            $sedangMengajukan = false;

            $dalamProses = [
                'posisi' => 'Software Development',
                'perusahaan' => 'PT Arunika Digital Nusantara',
                'industri' => 'Teknologi Informasi',
                'logo' => 'arunika.png',
                'mode' => 'WFO',
                'lokasi' => 'Surabaya, Jawa Timur',
                'jurusan' => 'Rekayasa Perangkat Lunak (RPL)',
                'tanggal' => '20/11/2026',
                'status' => 'Dalam Proses',
            ];
            $diterima = array_merge($dalamProses, ['status' => 'Diterima']);
            $ditolak = [
                [
                    'posisi' => 'Graphic Designer',
                    'perusahaan' => 'PT Nailong lucu',
                    'industri' => 'Industri Kreatif',
                    'logo' => 'nailong.png',
                    'mode' => 'WFO',
                    'lokasi' => 'Surabaya, Jawa Timur',
                    'jurusan' => 'Rekayasa Perangkat Lunak (RPL)',
                    'tanggal' => '19/11/2026',
                    'status' => 'Ditolak',
                ],
                [
                    'posisi' => 'Graphic Designer',
                    'perusahaan' => 'CV Developer OTC',
                    'industri' => 'Industri Kreatif',
                    'logo' => 'otc.png',
                    'mode' => 'WFO',
                    'lokasi' => 'Surabaya, Jawa Timur',
                    'jurusan' => 'Rekayasa Perangkat Lunak (RPL)',
                    'tanggal' => '19/11/2026',
                    'status' => 'Ditolak',
                ],
            ];

            $kartu = 'flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]';
            $judul = 'text-[18px] font-bold leading-[23px] text-[#172640]';
            $slot = 'flex min-h-[199px] flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-[#2563eb] bg-white p-6';
        @endphp

        <div id="panel-pengajuan" data-panel="pengajuan" role="tabpanel" class="flex flex-col gap-6" hidden>
            {{-- Pengajuan Aktif --}}
            <section class="{{ $kartu }}">
                <h2 class="{{ $judul }}">Pengajuan Aktif</h2>
                <div class="h-px w-full bg-[#e9eef5]"></div>

                @if ($sedangMengajukan)
                    <p class="text-xs font-medium leading-4 text-[#566984]">2/3 Terpenuhi</p>
                    <div class="flex flex-col gap-[10px]">
                        @include('dashboard.siswa.partials.mitra-pengajuan-kartu', ['kartu' => $dalamProses])
                        @for ($i = 0; $i < 2; $i++)
                            <div class="{{ $slot }}">
                                <img src="{{ asset('assets/image/lowongan/icon-slot-plus.svg') }}" alt=""
                                    class="size-6" width="24" height="24">
                                <p class="text-center text-sm leading-5 text-[#0b0b0b]">Slot Belum Terisi</p>
                                <p class="text-center text-sm leading-5 text-[#566984]">Ajukan ke lowongan yang sesuai
                                    kompetensi keahlianmu.</p>
                            </div>
                        @endfor
                    </div>
                @else
                    <div
                        class="flex flex-col items-center gap-2 rounded-[15px] border border-[#e0e7f0] bg-white px-6 py-[38px] text-center">
                        <div class="flex size-[53px] items-center justify-center rounded-[15px] bg-[#e9effd]">
                            <img src="{{ asset('assets/image/lowongan/icon-circle-alert.svg') }}" alt=""
                                class="size-6" width="24" height="24">
                        </div>
                        <p class="text-[20px] font-bold leading-7 text-[#172640]">Kamu sudah memiliki Mitra Aktif</p>
                        <p class="text-sm leading-5 text-[#566984]">Pengajuan lowongan baru tidak dapat dilakukan selama
                            masa penempatan berlangsung.</p>
                    </div>
                @endif
            </section>

            {{-- Riwayat Pengajuan --}}
            <section class="{{ $kartu }}">
                <h2 class="{{ $judul }}">Riwayat Pengajuan</h2>
                <div class="h-px w-full bg-[#e9eef5]"></div>
                <div class="flex flex-col gap-[10px]">
                    @foreach ($sedangMengajukan ? $ditolak : [$diterima, ...$ditolak] as $riwayat)
                        @include('dashboard.siswa.partials.mitra-pengajuan-kartu', ['kartu' => $riwayat])
                    @endforeach
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/mitra-pkl.js') }}"></script>
@endpush
