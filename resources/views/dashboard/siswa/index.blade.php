@extends('dashboard.layouts.app')

@section('page_title', 'Dashboard')

@section('content')
    @php
        $profile = $student->siswaProfile;
        $jamMasukToday = $todayAttendance?->formattedJamMasuk();
        $jamPulangToday = $todayAttendance?->formattedJamPulang();
        $completedSteps = ($jamMasukToday ? 1 : 0) + ($jamPulangToday ? 1 : 0) + ($hasTodayJournal ? 1 : 0);
    @endphp

    <div class="flex flex-col gap-6 font-inter">

        {{-- Hero Welcome Card --}}
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] p-5 shadow-sm sm:p-7 lg:p-8">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="text-2xl font-bold leading-tight tracking-[-0.9px] text-[#171d1c] sm:text-[32px] lg:text-[36px] lg:leading-[45px]">
                    Halo, <span class="text-[#2563eb]">{{ auth()->user()->name }}!</span> 👋
                </h1>

                <div class="flex flex-wrap items-center gap-2 text-sm text-[#434655]">
                    <span class="font-semibold">{{ $profile?->kelas ?? '-' }}</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>NISN: {{ $profile?->nisn ?? '-' }}</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>{{ $profile?->sekolah ?? '-' }}</span>
                </div>

                {{-- Bubble status ditempatkan di kiri bawah kartu; merah saat belum
                     punya mitra, biru saat PKL aktif. Ukuran mengikuti desain
                     (tinggi 24px, sudut penuh). --}}
                <div class="pt-2">
                    <span @class([
                        'inline-flex h-6 items-center rounded-full px-3 text-xs font-medium leading-4',
                        'bg-[#ee0202] text-white' => ! $placementActive,
                        'bg-[#2563eb] text-white' => $placementActive,
                    ])>{{ $placementLabel }}</span>
                </div>
            </div>

            @include('dashboard.partials.hero-illustration')
        </section>

        @if (! $placementActive)
            {{-- Siswa belum punya mitra: kartu ajakan + pengajuan terbaru. --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,745fr)_minmax(0,397fr)]">
                @include('dashboard.siswa.partials.dashboard-cari-mitra', [
                    'profileCompleteness' => $profileCompleteness,
                ])
                @include('dashboard.siswa.partials.dashboard-pengajuan-saya', [
                    'pengajuans' => $pengajuans,
                ])
            </div>
        @else
            {{-- Mitra PKL & Aktivitas Hari Ini --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,745fr)_minmax(0,397fr)]">

                {{-- Mitra PKL Saya --}}
                <section class="rounded-2xl border border-[#dadfe6] bg-white p-6 shadow-sm">
                    <div class="flex flex-col gap-3 pb-3">
                        <div class="flex items-center gap-3">
                            @if ($company->logoUrl())
                                <img src="{{ $company->logoUrl() }}" alt="Logo {{ $company->nama }}"
                                    class="size-[70px] shrink-0 rounded-full object-cover" width="70" height="70">
                            @else
                                <span
                                    class="flex size-[70px] shrink-0 items-center justify-center rounded-full bg-[#eaf1ff] text-xl font-semibold text-[#2563eb]"
                                    aria-hidden="true">{{ $company->inisial() }}</span>
                            @endif

                            <div class="min-w-0">
                                <p class="text-xs font-medium uppercase tracking-[0.6px] text-[#434655]">Mitra PKL Saya</p>
                                <h2 class="text-lg font-semibold leading-snug text-[#171d1c] sm:text-xl">
                                    {{ $company->nama }}
                                </h2>
                                <div class="mt-1 flex flex-wrap gap-2">
                                    <span class="rounded-full bg-[#f3f5f7] px-2.5 py-1 text-xs text-[#3d444e]">Divisi
                                        {{ $profile?->divisi ?? '-' }}</span>
                                    <span class="rounded-full bg-[#f3f5f7] px-2.5 py-1 text-xs text-[#3d444e]">{{ $placementMode }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <dl class="flex flex-col gap-2 pt-3">
                        <div class="flex items-center justify-between gap-3 py-1">
                            <dt class="flex items-center gap-2 text-sm text-[#171d1c]">
                                <img src="{{ asset('assets/image/icon/calendar-days.svg') }}" alt="" class="size-6 shrink-0"
                                    width="24" height="24">
                                <span class="w-[114px]">Hari Kerja</span>
                                <span>: {{ $workDaysLabel }}</span>
                            </dt>
                            <dd class="text-[11px] text-[#434655]">{{ $jamMasukToday ? "{$jamMasukToday} WIB" : '-' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-1">
                            <dt class="flex items-center gap-2 text-sm text-[#171d1c]">
                                <img src="{{ asset('assets/image/icon/clock.svg') }}" alt="" class="size-6 shrink-0"
                                    width="24" height="24">
                                <span class="w-[114px]">Sesi / Jam Kerja</span>
                                <span>: Sesi 1 / Jam {{ $jamKerjaLabel }} WIB</span>
                            </dt>
                            <dd class="text-[11px] text-[#434655]">{{ $jamPulangToday ? "{$jamPulangToday} WIB" : '-' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-1">
                            <dt class="flex items-center gap-2 text-sm text-[#171d1c]">
                                <img src="{{ asset('assets/image/icon/location.svg') }}" alt="" class="size-6 shrink-0"
                                    width="24" height="24">
                                <span class="w-[115px]">Lokasi</span>
                                <span>: {{ $placementLocation }}</span>
                            </dt>
                            <dd class="text-[11px] text-[#434655]">-</dd>
                        </div>
                    </dl>
                </section>

                {{-- Aktivitas Hari Ini --}}
                <section class="flex flex-col justify-between gap-6 rounded-2xl border border-[#dadfe6] bg-white p-6 shadow-sm">
                    <div class="flex flex-col gap-3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <span class="flex size-[38px] shrink-0 items-center justify-center rounded-lg bg-[#e9effd]">
                                    <img src="{{ asset('assets/image/icon/activity.svg') }}" alt="" class="size-5"
                                        width="20" height="20">
                                </span>
                                <div>
                                    <p class="text-xs font-medium uppercase tracking-[0.6px] text-[#434655]">{{ $todayLabel }}</p>
                                    <h2 class="text-lg font-semibold text-[#171d1c]">Aktivitas Hari ini</h2>
                                </div>
                            </div>
                            <p class="text-2xl font-bold text-[#004ac6]">{{ $completedSteps }}/3</p>
                        </div>

                        <ul class="flex flex-col gap-2">
                            <li class="flex items-center justify-between gap-2 py-1">
                                <span class="flex items-center gap-2 text-sm text-[#171d1c]">
                                    <img src="{{ asset('assets/image/icon/check-circle.svg') }}" alt=""
                                        class="size-[15px] shrink-0" width="15" height="15">
                                    Absen Masuk
                                </span>
                                <span class="text-[11px] text-[#434655]">
                                    {{ $jamMasukToday ? "{$jamMasukToday} WIB" : ($todayAttendance ? $todayAttendance->status->label() : 'Belum absen') }}
                                </span>
                            </li>
                            <li class="flex items-center justify-between gap-2 py-1">
                                <span class="flex items-center gap-2 text-sm text-[#171d1c]">
                                    <img src="{{ asset('assets/image/icon/check-circle.svg') }}" alt=""
                                        class="size-[15px] shrink-0" width="15" height="15">
                                    Absen Pulang
                                </span>
                                <span class="text-[11px] text-[#434655]">{{ $jamPulangToday ? "{$jamPulangToday} WIB" : 'Belum absen' }}</span>
                            </li>
                            <li class="flex items-center justify-between gap-2 py-1">
                                <span class="flex items-center gap-2 text-sm text-[#171d1c]">
                                    <img src="{{ asset('assets/image/icon/check-circle.svg') }}" alt=""
                                        class="size-[15px] shrink-0" width="15" height="15">
                                    Laporan Harian
                                </span>
                                <span class="text-[11px] text-[#434655]">{{ $hasTodayJournal ? 'Diunggah' : 'Belum diunggah' }}</span>
                            </li>
                        </ul>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <a href="{{ route('dashboard.siswa.absensi') }}"
                            class="flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-[#2563eb] px-4 py-2 text-xs font-medium text-white transition-all duration-200 hover:bg-[#1e4fbc]">
                            Absen
                            <img src="{{ asset('assets/image/icon/arrow-right-white.svg') }}" alt="" class="size-4"
                                width="16" height="16">
                        </a>
                        <a href="{{ route('dashboard.siswa.jurnal') }}"
                            class="flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-[#e9effd] px-4 py-2 text-xs font-medium text-[#2563eb] transition-all duration-200 hover:bg-[#dadfe6]">
                            Unggah Laporan
                            <img src="{{ asset('assets/image/icon/arrow-right-blue.svg') }}" alt="" class="size-4"
                                width="16" height="16">
                        </a>
                    </div>
                </section>
            </div>

            {{-- Rekapitulasi hanya ditampilkan saat siswa menjalani PKL, karena
                 tanpa penempatan tidak ada absensi/jurnal yang bisa direkap. --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

            {{-- Rekapitulasi Absensi --}}
            <section class="rounded-2xl border border-[#dadfe6] bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3 pb-3">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="flex size-[38px] shrink-0 items-center justify-center rounded-lg bg-[#e9effd]">
                            <img src="{{ asset('assets/image/icon/calendar-check.svg') }}" alt="" class="size-6"
                                width="24" height="24">
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-medium uppercase tracking-[0.6px] text-[#434655]">{{ $monthlyRecap['month_label'] }}</p>
                            <h2 class="text-lg font-semibold text-[#171d1c]">Rekapitulasi Absensi</h2>
                        </div>
                    </div>
                    <p class="shrink-0 whitespace-nowrap text-xl font-bold text-[#1c4ab0]">{{ $monthlyRecap['total'] }} hari</p>
                </div>

                <dl class="flex flex-col gap-5 pt-4">
                    <div class="flex items-center gap-3">
                        <dt class="w-[136px] shrink-0 text-[13px] text-[#171f26]">Izin</dt>
                        <dd class="flex flex-1 items-center gap-3">
                            <span class="h-3 flex-1 overflow-hidden rounded-full bg-[#e9effd]">
                                <span class="block h-3 rounded-full bg-[#ffae00]" style="width: {{ $monthlyRecap['izin_sakit_percent'] }}%"></span>
                            </span>
                            <span class="w-[49px] shrink-0 text-right text-xs font-semibold text-[#171f26]">{{ $monthlyRecap['izin_sakit'] }} hari</span>
                        </dd>
                    </div>
                    <div class="flex items-center gap-3">
                        <dt class="w-[136px] shrink-0 text-[13px] text-[#171f26]">Masuk</dt>
                        <dd class="flex flex-1 items-center gap-3">
                            <span class="h-3 flex-1 overflow-hidden rounded-full bg-[#e9effd]">
                                <span class="block h-3 rounded-full bg-[#00a73e]" style="width: {{ $monthlyRecap['hadir_percent'] }}%"></span>
                            </span>
                            <span class="w-[49px] shrink-0 text-right text-xs font-semibold text-[#171f26]">{{ $monthlyRecap['hadir'] }} hari</span>
                        </dd>
                    </div>
                    <div class="flex items-center gap-3">
                        <dt class="w-[136px] shrink-0 text-[13px] text-[#171f26]">Tanpa Keterangan</dt>
                        <dd class="flex flex-1 items-center gap-3">
                            <span class="h-3 flex-1 overflow-hidden rounded-full bg-[#e9effd]">
                                <span class="block h-3 rounded-full bg-[#ee0202]" style="width: {{ $monthlyRecap['alpha_percent'] }}%"></span>
                            </span>
                            <span class="w-[49px] shrink-0 text-right text-xs font-semibold text-[#171f26]">{{ $monthlyRecap['alpha'] }} hari</span>
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- Rekapitulasi Jurnal Harian --}}
            <section class="rounded-2xl border border-[#dadfe6] bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between gap-3 pb-3">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="flex size-[38px] shrink-0 items-center justify-center rounded-lg bg-[#e9effd]">
                            <img src="{{ asset('assets/image/icon/calendar-check.svg') }}" alt="" class="size-6"
                                width="24" height="24">
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-medium uppercase tracking-[0.6px] text-[#434655]">{{ mb_strtoupper($journalSummary['month_label']) }}</p>
                            <h2 class="text-lg font-semibold text-[#171d1c]">Rekapitulasi Jurnal Harian</h2>
                        </div>
                    </div>
                    <p class="shrink-0 whitespace-nowrap text-xl font-bold text-[#1c4ab0]">{{ $journalSummary['day_number'] }} hari</p>
                </div>

                <div class="grid grid-cols-1 gap-3 pt-4 sm:grid-cols-2">
                    <div class="rounded-[10px] bg-[#e9effd] px-4 py-3">
                        <p class="text-[13px] font-medium text-[#1c4ab0]">Mengisi</p>
                        <p class="flex items-baseline gap-1">
                            <span class="text-[29px] font-bold leading-[34px] text-[#2563eb]">{{ $journalSummary['total_filled'] }}</span>
                            <span class="text-xs text-[#4e5769]">hari</span>
                        </p>
                        <p class="text-[11px] text-[#4e5769]">Jurnal sudah dikumpulkan</p>
                    </div>
                    <div class="rounded-[10px] border border-[#e1e5ec] bg-[#f8f9fb] px-4 py-3">
                        <p class="text-[13px] font-medium text-[#be0202]">Tidak Mengisi</p>
                        <p class="flex items-baseline gap-1">
                            <span class="text-[29px] font-bold leading-[34px] text-[#be0202]">{{ $journalSummary['total_missed'] }}</span>
                            <span class="text-xs text-[#4e5769]">hari</span>
                        </p>
                        <p class="text-[11px] text-[#4e5769]">Jurnal belum dikumpulkan</p>
                    </div>
                </div>
            </section>
        </div>
        @endif
    </div>
@endsection
