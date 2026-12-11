@extends('dashboard.layouts.app')

@section('page_title', 'Mitra PKL Saya')

@php
    // Varian tampilan: siswa belum punya mitra aktif saat $mitra bernilai null.
    $mitra = $mitra ?? null;
    $belumPunyaMitra = $mitra === null;
    $pengajuanAktif = $pengajuanAktif ?? 0;
    $pengajuans = $pengajuans ?? collect();

    $badge = [
        'Diterima' => 'bg-[#e6fcee] text-[#00b242]',
        'Ditolak' => 'bg-[#fde6e6] text-[#ee0202]',
        'Dalam Proses' => 'bg-[#e9effd] text-[#2563eb]',
    ];

    $kartu = 'flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]';
    $judul = 'text-[18px] font-bold leading-[23px] text-[#172640]';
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
            <button type="button" role="tab" data-tab="aktif" aria-selected="true" aria-controls="panel-aktif"
                class="tab-pill cursor-pointer rounded-lg px-4 py-3 text-[14px] font-medium leading-4 tracking-[0.12px] transition-colors">Mitra
                Aktif</button>
            <button type="button" role="tab" data-tab="pengajuan" aria-selected="false" aria-controls="panel-pengajuan"
                class="tab-pill cursor-pointer rounded-lg px-4 py-3 text-[14px] font-medium leading-4 tracking-[0.12px] transition-colors">Dalam
                Pengajuan</button>
        </div>

        <div id="panel-aktif" data-panel="aktif" role="tabpanel">
            @if ($mitra)
                <article
                    class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                    <div class="flex flex-col gap-[14px] sm:flex-row sm:items-end">
                        <div class="flex size-[64px] shrink-0 items-center justify-center overflow-clip rounded-[11px] bg-[#eaf1ff]">
                            @if ($mitra['logo'])
                                <img src="{{ $mitra['logo'] }}" alt="Logo {{ $mitra['nama'] }}"
                                    class="size-full object-cover">
                            @else
                                <span class="text-lg font-semibold text-[#2563eb]"
                                    aria-hidden="true">{{ $mitra['inisial'] }}</span>
                            @endif
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-[3px]">
                            <p class="text-xs font-medium uppercase leading-4 tracking-[0.6px] text-[#434655]">
                                {{ $mitra['status'] }}</p>
                            <h2 class="text-[18px] font-bold leading-[23px] text-[#172640]">{{ $mitra['nama'] }}</h2>
                            <p class="text-xs leading-[17px] text-[#566984]">{{ $mitra['industri'] }}</p>
                        </div>
                        <a href="{{ route('dashboard.siswa.perusahaan.show', $mitra['perusahaan_id']) }}"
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
                @include('dashboard.siswa.partials.belum-ada-mitra', [
                    'judul' => 'Kamu belum memiliki Mitra Aktif',
                    'deskripsi' => 'Ajukan ke lowongan yang sesuai kompetensi keahlianmu. Pengajuan yang disetujui perusahaan akan menjadi mitra PKL kamu.',
                ])
            @endif
        </div>

        {{-- Panel pengajuan disembunyikan hanya bila siswa sudah punya mitra aktif
             dan tidak ada pengajuan yang sedang diproses. --}}
        <div id="panel-pengajuan" data-panel="pengajuan" role="tabpanel" class="flex flex-col gap-6"
            {{ (! $belumPunyaMitra && $pengajuanAktif === 0) ? 'hidden' : '' }}>
            {{-- Pengajuan Aktif --}}
            <section class="{{ $kartu }}">
                <h2 class="{{ $judul }}">Pengajuan Aktif</h2>
                <div class="h-px w-full bg-[#e9eef5]"></div>

                @if ($pengajuanAktif > 0)
                    <p class="text-xs font-medium leading-4 text-[#566984]">{{ $pengajuanAktif }} pengajuan sedang
                        diproses</p>
                    <div class="flex flex-col gap-[10px]">
                        @foreach ($pengajuans as $pengajuan)
                            @if ($pengajuan['status'] === 'Dalam Proses')
                                @include('dashboard.siswa.partials.mitra-pengajuan-kartu', ['kartu' => $pengajuan])
                            @endif
                        @endforeach
                    </div>
                @elseif ($mitra !== null)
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
                @else
                    <div
                        class="flex flex-col items-center gap-2 rounded-[15px] border border-[#e0e7f0] bg-white px-6 py-[38px] text-center">
                        <div class="flex size-[53px] items-center justify-center rounded-[15px] bg-[#e9effd]">
                            <img src="{{ asset('assets/image/lowongan/icon-circle-alert.svg') }}" alt=""
                                class="size-6" width="24" height="24">
                        </div>
                        <p class="text-[20px] font-bold leading-7 text-[#172640]">Belum ada pengajuan aktif</p>
                        <p class="text-sm leading-5 text-[#566984]">Ajukan ke lowongan yang sesuai kompetensi keahlianmu.
                        </p>
                        <a href="{{ route('dashboard.siswa.lowongan') }}"
                            class="mt-1 inline-flex cursor-pointer items-center self-center rounded-lg bg-[#e9effd] px-[14px] py-[9px] text-[13px] font-medium leading-[18px] text-[#2563eb] transition-colors hover:bg-[#dee8fc]">Cari
                            Lowongan</a>
                    </div>
                @endif
            </section>

            {{-- Riwayat Pengajuan --}}
            <section class="{{ $kartu }}">
                <h2 class="{{ $judul }}">Riwayat Pengajuan</h2>
                <div class="h-px w-full bg-[#e9eef5]"></div>

                @if ($pengajuans->isNotEmpty())
                    <div class="flex flex-col gap-[10px]">
                        @foreach ($pengajuans as $pengajuan)
                            @include('dashboard.siswa.partials.mitra-pengajuan-kartu', ['kartu' => $pengajuan])
                        @endforeach
                    </div>
                @else
                    <div
                        class="flex flex-col items-center gap-2 rounded-[15px] border border-[#e0e7f0] bg-white px-6 py-[38px] text-center">
                        <div class="flex size-[53px] items-center justify-center rounded-[15px] bg-[#e9effd]">
                            <img src="{{ asset('assets/image/lowongan/icon-empty-search.svg') }}" alt=""
                                class="size-[27px]" width="27" height="27">
                        </div>
                        <p class="text-[20px] font-bold leading-7 text-[#172640]">Belum ada riwayat pengajuan</p>
                        <p class="text-sm leading-5 text-[#566984]">Pengajuan PKL yang kamu kirim akan tampil di sini.</p>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection

