@extends('dashboard.layouts.app')

@section('page_title', 'Dashboard')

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
                            <p class="text-xs font-medium tracking-[0.3px] text-[#434655] uppercase">Rabu, 25 November
                                2026</p>
                            <h2 class="text-xl leading-tight font-bold text-[#171d1c]">Aktivitas Siswa Hari ini</h2>
                        </div>
                    </div>

                    <div class="mt-3 h-px bg-[#e9eef5]"></div>

                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="flex h-[92px] flex-col justify-center gap-2 rounded-xl bg-[#e9effd] px-4">
                            <p class="text-[13px] leading-snug font-medium text-[#1c4ab0]">Siswa Sudah Punya Mitra</p>
                            <p class="flex items-baseline gap-2">
                                <span class="text-[32px] leading-none font-bold text-[#2563eb]">80</span>
                                <span class="text-[13px] text-[#6d798a]">Siswa</span>
                            </p>
                        </div>

                        <div class="flex h-[92px] flex-col justify-center gap-2 rounded-xl bg-[#e6fcee] px-4">
                            <p class="text-[13px] leading-snug font-medium text-[#00a73e]">Hadir Hari ini</p>
                            <p class="flex items-baseline gap-2">
                                <span class="text-[32px] leading-none font-bold text-[#00b242]">76</span>
                                <span class="text-[13px] text-[#6d798a]">Siswa</span>
                            </p>
                        </div>

                        <div
                            class="flex h-[92px] flex-col justify-center gap-2 rounded-xl border border-[#e1e5ec] bg-[#f3f5f7] px-4">
                            <p class="text-[13px] leading-snug font-medium text-[#6d798a]">Mengisi Jurnal Harian</p>
                            <p class="flex items-baseline gap-2">
                                <span class="text-[32px] leading-none font-bold text-[#6d798a]">23</span>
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
                            <h2 class="text-xl leading-tight font-bold text-[#171d1c]">Grafik Kehadiran PKL Minggu Ke-1
                            </h2>
                            <p class="text-xs font-medium tracking-[0.3px] text-[#6d798a] uppercase">November 2026</p>
                        </div>
                    </div>

                    <div class="mt-3 h-px bg-[#e9eef5]"></div>

                    <svg viewBox="0 0 629 360" class="mt-3 h-auto w-full" role="img"
                        aria-label="Grafik kehadiran PKL minggu ke-1 November 2026">
                        {{-- Garis bantu horizontal --}}
                        <g stroke="#d0d5dd" stroke-width="1" stroke-dasharray="2 3">
                            <line x1="41" y1="22" x2="612" y2="22" />
                            <line x1="41" y1="75.6" x2="612" y2="75.6" />
                            <line x1="41" y1="129.2" x2="612" y2="129.2" />
                            <line x1="41" y1="182.8" x2="612" y2="182.8" />
                            <line x1="41" y1="236.4" x2="612" y2="236.4" />
                            <line x1="41" y1="290" x2="612" y2="290" stroke-dasharray="none" />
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
                            <text x="29" y="31">90</text>
                            <text x="29" y="85">80</text>
                            <text x="29" y="138">60</text>
                            <text x="29" y="192">40</text>
                            <text x="29" y="245">20</text>
                            <text x="29" y="299">0</text>
                        </g>

                        {{-- Senin --}}
                        <rect x="57.97" y="101.83" width="19.19" height="187.17" fill="#33e575" />
                        <rect x="78.16" y="189.14" width="19.19" height="99.86" fill="#ffbe33" />
                        <rect x="98.34" y="287.93" width="19.19" height="1.07" fill="#f13535" />

                        {{-- Selasa --}}
                        <rect x="153.47" y="87.95" width="19.19" height="201.05" fill="#33e575" />
                        <rect x="173.66" y="247.62" width="19.19" height="41.39" fill="#ffbe33" />
                        <rect x="193.84" y="217.44" width="19.19" height="71.56" fill="#f13535" />

                        {{-- Rabu --}}
                        <rect x="248.97" y="73" width="19.19" height="216" fill="#33e575" />
                        <rect x="269.16" y="82.07" width="19.19" height="206.93" fill="#ffbe33" />
                        <rect x="289.34" y="242.54" width="19.19" height="46.46" fill="#f13535" />

                        {{-- Kamis --}}
                        <rect x="344.47" y="103.97" width="19.19" height="185.03" fill="#33e575" />
                        <rect x="364.66" y="231.33" width="19.19" height="57.67" fill="#ffbe33" />
                        <rect x="384.84" y="276.18" width="19.19" height="12.82" fill="#f13535" />

                        {{-- Jumat --}}
                        <rect x="439.97" y="56.71" width="19.19" height="232.29" fill="#33e575" />
                        <rect x="460.16" y="162.98" width="19.19" height="126.02" fill="#ffbe33" />
                        <rect x="480.34" y="285.53" width="19.19" height="3.47" fill="#f13535" />

                        {{-- Sabtu --}}
                        <rect x="535.47" y="158.44" width="19.19" height="130.56" fill="#33e575" />
                        <rect x="555.66" y="188.34" width="19.19" height="100.66" fill="#ffbe33" />
                        <rect x="575.84" y="227.86" width="19.19" height="61.14" fill="#f13535" />

                        {{-- Label sumbu X --}}
                        <g fill="#667182" font-size="12" text-anchor="middle">
                            <text x="92" y="310">Senin</text>
                            <text x="187" y="310">Selasa</text>
                            <text x="282" y="310">Rabu</text>
                            <text x="376" y="310">Kamis</text>
                            <text x="471" y="310">Jumat</text>
                            <text x="566" y="310">Sabtu</text>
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
                    <path d="M217 141 L217 30.3 A110.7 110.7 0 0 1 268.99 43.28 Z" fill="#ff928a" />
                    <path d="M217 141 L268.99 43.28 A110.7 110.7 0 1 1 194.01 32.71 Z" fill="#706ee7" />
                    <path d="M217 141 L194.01 32.71 A110.7 110.7 0 0 1 217 30.3 Z" fill="#55c4ae" />

                    {{-- Garis penunjuk label --}}
                    <polyline points="180,25 196,25 214,30" fill="none" stroke="#ff928a" stroke-width="1" />
                    <polyline points="141,44 153,44 172,34 203,31" fill="none" stroke="#55c4ae" stroke-width="1" />
                    <polyline points="256,251 266,251 271,244" fill="none" stroke="#706ee7" stroke-width="1" />

                    {{-- Label nilai --}}
                    <g font-size="13">
                        <text x="137.7" y="27" fill="#ff928a">7</text>
                        <text x="148.3" y="27" fill="#737373" font-weight="700">7.78%</text>

                        <text x="96.6" y="44.5" fill="#55c4ae">3</text>
                        <text x="108.6" y="44.5" fill="#737373" font-weight="700">3.33%</text>

                        <text x="268.6" y="253" fill="#706ee7">80</text>
                        <text x="288" y="253" fill="#737373" font-weight="700">88.89%</text>
                    </g>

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
