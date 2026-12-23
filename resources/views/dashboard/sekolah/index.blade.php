@extends('dashboard.layouts.app')

@section('page_title', 'Dashboard')

@php
    // Skala grafik kehadiran: sumbu Y memakai kelipatan 20 sampai nilai tertinggi
    // (minimal 100, sesuai desain). Tinggi bidang gambar 268px (y 22..290).
    $tinggiBidang = 268;
    $skalaMaks = max(100, (int) ceil($grafikKehadiran['maks'] / 20) * 20);
    $tepiAtas = 22;
    $tepiBawah = 290;
    $tinggiBar = fn (int $nilai): float => max(0, ($nilai / $skalaMaks) * $tinggiBidang);

    // Posisi sumbu X: 6 hari, masing-masing 3 batang (hadir, izin, alpha).
    $xTengah = [92, 187, 282, 376, 471, 566];
    $lebarBar = 19.19;

    // Geometri diagram penempatan: lingkaran di (217, 141) radius 110.7.
    $cx = 217;
    $cy = 141;
    $radius = 110.7;
    $penempatanTotal = max(1, $penempatan['total']);

    $irisan = [
        ['kunci' => 'punya_mitra', 'warna' => '#706ee7', 'nilai' => $penempatan['punya_mitra']],
        ['kunci' => 'dalam_pengajuan', 'warna' => '#55c4ae', 'nilai' => $penempatan['dalam_pengajuan']],
        ['kunci' => 'belum_mengajukan', 'warna' => '#ff928a', 'nilai' => $penempatan['belum_mengajukan']],
    ];

    $rad = fn (float $d): float => deg2rad($d);
    $mulaiDerajat = -90;

    foreach ($irisan as $i => $item) {
        $bagian = $item['nilai'] / $penempatanTotal;
        $sudut = $bagian * 360;
        $akhirDerajat = $mulaiDerajat + $sudut;

        $x1 = $cx + $radius * cos($rad($mulaiDerajat));
        $y1 = $cy + $radius * sin($rad($mulaiDerajat));
        $x2 = $cx + $radius * cos($rad($akhirDerajat));
        $y2 = $cy + $radius * sin($rad($akhirDerajat));
        $besar = $sudut > 180 ? 1 : 0;

        // Satu irisan penuh (100%) tidak bisa digambar dengan satu busur karena
        // titik awal dan akhirnya sama — pakai dua busur setengah lingkaran.
        if ($item['nilai'] > 0 && $bagian >= 0.9999) {
            $path = sprintf(
                'M%d %d L%d %.2f A%.2f %.2f 0 1 1 %d %.2f A%.2f %.2f 0 1 1 %d %.2f Z',
                $cx,
                $cy,
                $cx,
                $cy - $radius,
                $radius,
                $radius,
                $cx,
                $cy + $radius,
                $radius,
                $radius,
                $cx,
                $cy - $radius
            );
        } elseif ($item['nilai'] > 0) {
            $path = sprintf(
                'M%d %d L%.2f %.2f A%.2f %.2f 0 %d 1 %.2f %.2f Z',
                $cx,
                $cy,
                $x1,
                $y1,
                $radius,
                $radius,
                $besar,
                $x2,
                $y2
            );
        } else {
            $path = '';
        }

        // Titik tengah irisan untuk menaruh label nilai di luar lingkaran,
        // dengan garis penunjuk pendek dari tepi lingkaran ke arah label.
        $tengahDerajat = $mulaiDerajat + $sudut / 2;
        $arahX = cos($rad($tengahDerajat));
        $arahY = sin($rad($tengahDerajat));
        $labelX = $cx + ($radius + 12) * $arahX;
        $labelY = $cy + ($radius + 12) * $arahY;

        $irisan[$i] = array_merge($item, [
            'path' => $path,
            'persen' => $bagian * 100,
            'label_x' => $labelX,
            'label_y' => $labelY,
            'garis_x1' => $cx + $radius * $arahX,
            'garis_y1' => $cy + $radius * $arahY,
            'garis_x2' => $cx + ($radius + 10) * $arahX,
            'garis_y2' => $cy + ($radius + 10) * $arahY,
        ]);

        $mulaiDerajat = $akhirDerajat;
    }

    // Label menghadap keluar: sisi kiri teks rata kanan, sisi kanan rata kiri.
    $labelAnchor = fn (array $item): string => $item['label_x'] < $cx ? 'end' : 'start';
@endphp

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Dashboard',
            'breadcrumb' => ['Dashboard'],
        ])

        @include('dashboard.sekolah.partials.kartu-ringkasan', ['ringkasan' => $ringkasan])

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,677fr)_minmax(0,497fr)]">

            <div class="flex flex-col gap-6">

                {{-- Aktivitas siswa hari ini --}}
                <section
                    class="rounded-2xl border border-[#dadfe6] bg-white p-6 shadow-[0px_3px_12px_0px_#0f26520d]">
                    <div class="flex items-center gap-3">
                        <span class="flex size-[38px] shrink-0 items-center justify-center rounded-lg bg-[#e9effd]">
                            <img src="{{ asset('assets/image/icon/activity.svg') }}" alt="" class="size-5"
                                width="20" height="20">
                        </span>
                        <div class="flex flex-col gap-0.5">
                            <p class="text-xs font-medium tracking-[0.3px] text-[#434655] uppercase">
                                {{ $aktivitas['tanggal'] }}</p>
                            <h2 class="text-xl leading-tight font-bold text-[#171d1c]">Aktivitas Siswa Hari ini</h2>
                        </div>
                    </div>

                    <div class="mt-3 h-px bg-[#e9eef5]"></div>

                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="flex h-[92px] flex-col justify-center gap-2 rounded-xl bg-[#e9effd] px-4">
                            <p class="text-[13px] leading-snug font-medium text-[#1c4ab0]">Siswa Sudah Punya Mitra</p>
                            <p class="flex items-baseline gap-2">
                                <span class="text-[32px] leading-none font-bold text-[#2563eb]">{{ $ringkasan['sudah_mitra'] }}</span>
                                <span class="text-[13px] text-[#6d798a]">Siswa</span>
                            </p>
                        </div>

                        <div class="flex h-[92px] flex-col justify-center gap-2 rounded-xl bg-[#e6fcee] px-4">
                            <p class="text-[13px] leading-snug font-medium text-[#00a73e]">Hadir Hari ini</p>
                            <p class="flex items-baseline gap-2">
                                <span class="text-[32px] leading-none font-bold text-[#00b242]">{{ $aktivitas['hadir'] }}</span>
                                <span class="text-[13px] text-[#6d798a]">Siswa</span>
                            </p>
                        </div>

                        <div
                            class="flex h-[92px] flex-col justify-center gap-2 rounded-xl border border-[#e1e5ec] bg-[#f3f5f7] px-4">
                            <p class="text-[13px] leading-snug font-medium text-[#6d798a]">Mengisi Jurnal Harian</p>
                            <p class="flex items-baseline gap-2">
                                <span class="text-[32px] leading-none font-bold text-[#6d798a]">{{ $aktivitas['jurnal'] }}</span>
                                <span class="text-[13px] text-[#6d798a]">Siswa</span>
                            </p>
                        </div>
                    </div>
                </section>

                {{-- Grafik kehadiran PKL --}}
                <section
                    class="rounded-2xl border border-[#dadfe6] bg-white p-6 shadow-[0px_3px_12px_0px_#0f26520d]">
                    <div class="flex items-center gap-3">
                        <span class="flex size-[38px] shrink-0 items-center justify-center rounded-lg bg-[#e9effd]">
                            <img src="{{ asset('assets/image/icon/activity.svg') }}" alt="" class="size-5"
                                width="20" height="20">
                        </span>
                        <div class="flex flex-col gap-0.5">
                            <h2 class="text-xl leading-tight font-bold text-[#171d1c]">Grafik Kehadiran PKL Minggu Ke-{{ $grafikKehadiran['minggu'] }}
                            </h2>
                            <p class="text-xs font-medium tracking-[0.3px] text-[#6d798a] uppercase">{{ $grafikKehadiran['bulan'] }}</p>
                        </div>
                    </div>

                    <div class="mt-3 h-px bg-[#e9eef5]"></div>

                    <svg viewBox="0 0 629 360" class="mt-3 h-auto w-full" role="img"
                        aria-label="Grafik kehadiran PKL minggu ke-{{ $grafikKehadiran['minggu'] }} {{ $grafikKehadiran['bulan'] }}">
                        {{-- Garis bantu horizontal --}}
                        <g stroke="#d0d5dd" stroke-width="1" stroke-dasharray="2 3">
                            @for ($i = 0; $i < 6; $i++)
                                @php($yGaris = $tepiAtas + ($tinggiBidang / 5) * $i)
                                <line x1="41" y1="{{ $yGaris }}" x2="612" y2="{{ $yGaris }}"
                                    @if ($i === 5) stroke-dasharray="none" @endif />
                            @endfor
                        </g>

                        {{-- Garis bantu vertikal --}}
                        <g stroke="#d0d5dd" stroke-width="1" stroke-dasharray="2 3">
                            <line x1="41" y1="22" x2="41" y2="290" />
                            <line x1="136.2" y1="22" x2="136.2" y2="290" />
                            <line x1="231.4" y1="22" x2="231.4" y2="290" />
                            <line x1="326.5" y1="22" x2="326.5" y2="290" />
                            <line x1="421.6" y1="22" x2="421.6" y2="290" />
                            <line x1="516.8" y1="22" x2="516.8" y2="290" />
                            <line x1="612" y1="22" x2="612" y2="290" />
                        </g>

                        {{-- Label sumbu Y --}}
                        <g fill="#4c4c4c" font-size="11" text-anchor="end">
                            @for ($i = 0; $i < 6; $i++)
                                @php($labelY = $tepiAtas + ($tinggiBidang / 5) * $i)
                                <text x="29" y="{{ $labelY + 9 }}">{{ $skalaMaks - ($skalaMaks / 5) * $i }}</text>
                            @endfor
                        </g>

                        {{-- Batang per hari: hadir, izin, alpha --}}
                        @foreach ($grafikKehadiran['hari'] as $indeks => $hari)
                            @php($x0 = $xTengah[$indeks] - 34.0)
                            <rect x="{{ $x0 }}" y="{{ $tepiBawah - $tinggiBar($hari['hadir']) }}" width="{{ $lebarBar }}"
                                height="{{ $tinggiBar($hari['hadir']) }}" fill="#33e575" />
                            <rect x="{{ $x0 + $lebarBar + 1 }}" y="{{ $tepiBawah - $tinggiBar($hari['izin']) }}"
                                width="{{ $lebarBar }}" height="{{ $tinggiBar($hari['izin']) }}" fill="#ffbe33" />
                            <rect x="{{ $x0 + ($lebarBar + 1) * 2 }}"
                                y="{{ $tepiBawah - $tinggiBar($hari['alpha']) }}" width="{{ $lebarBar }}"
                                height="{{ $tinggiBar($hari['alpha']) }}" fill="#f13535" />
                        @endforeach

                        {{-- Label sumbu X --}}
                        <g fill="#667182" font-size="12" text-anchor="middle">
                            @foreach ($grafikKehadiran['hari'] as $indeks => $hari)
                                <text x="{{ $xTengah[$indeks] }}" y="310">{{ $hari['label'] }}</text>
                            @endforeach
                        </g>

                        {{-- Legenda --}}
                        <g font-size="12" fill="#737373">
                            <rect x="232.5" y="326.5" width="12" height="12" fill="#33e575" />
                            <text x="250" y="337">Hadir</text>

                            <rect x="295.5" y="326.5" width="12" height="12" fill="#ffbe33" />
                            <text x="313" y="337">Izin</text>

                            <rect x="347.5" y="326.5" width="12" height="12" fill="#f13535" />
                            <text x="365" y="337">Alpha</text>
                        </g>
                    </svg>
                </section>
            </div>

            {{-- Penempatan PKL siswa --}}
            <section class="h-fit rounded-2xl border border-[#dadfe6] bg-white p-6 shadow-[0px_3px_12px_0px_#0f26520d]">
                <h2 class="text-xl leading-tight font-bold text-[#171d1c]">Penempatan PKL Siswa</h2>

                <div class="mt-3 h-px bg-[#e9eef5]"></div>

                <svg viewBox="0 0 450 320" class="mt-3 h-auto w-full" role="img"
                    aria-label="Diagram penempatan PKL siswa">
                    {{-- Irisan diagram: satu path per kelompok --}}
                    @foreach ($irisan as $item)
                        @if ($item['path'] !== '')
                            <path d="{{ $item['path'] }}" fill="{{ $item['warna'] }}" />
                        @endif
                    @endforeach

                    {{-- Garis penunjuk label --}}
                    @foreach ($irisan as $item)
                        @if ($item['nilai'] > 0)
                            <line x1="{{ $item['garis_x1'] }}" y1="{{ $item['garis_y1'] }}"
                                x2="{{ $item['garis_x2'] }}" y2="{{ $item['garis_y2'] }}"
                                stroke="{{ $item['warna'] }}" stroke-width="1" />
                        @endif
                    @endforeach

                    {{-- Label nilai di luar lingkaran --}}
                    @foreach ($irisan as $item)
                        @if ($item['nilai'] > 0)
                            <text x="{{ $item['label_x'] }}" y="{{ $item['label_y'] }}"
                                text-anchor="{{ $labelAnchor($item) }}" font-size="13">
                                <tspan fill="{{ $item['warna'] }}">{{ $item['nilai'] }}</tspan>
                                <tspan fill="#737373" font-weight="700">{{ number_format($item['persen'], 2, '.', '') }}%</tspan>
                            </text>
                        @endif
                    @endforeach

                    {{-- Legenda --}}
                    <g font-size="12" fill="#737373">
                        <circle cx="52.2" cy="305" r="6" fill="#706ee7" />
                        <text x="63.2" y="309">Punya Mitra</text>

                        <circle cx="146.4" cy="305" r="6" fill="#55c4ae" />
                        <text x="157.4" y="309">Dalam Pengajuan</text>

                        <circle cx="271.5" cy="305" r="6" fill="#ff928a" />
                        <text x="282.5" y="309">Belum Mengajukan</text>
                    </g>
                </svg>
            </section>
        </div>
    </div>
@endsection
