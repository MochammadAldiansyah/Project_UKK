@extends('dashboard.layouts.app')

@section('page_title', 'Daftar Perusahaan')

@section('content')
    <div class="flex flex-col gap-6 font-inter">

        <!-- Hero section -->
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-5 py-6 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] sm:px-8 sm:py-8">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="pt-2 text-2xl font-semibold leading-tight tracking-[-0.9px] text-[#3d444e] sm:text-4xl">Daftar
                    Perusahaan</h1>
                <div class="flex items-center gap-2 text-sm text-[#434655]">
                    <span>Dashboard</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Daftar Perusahaan</span>
                </div>
            </div>
            <div
                class="pointer-events-none absolute -top-24 -right-10 size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
            </div>
        </section>

        {{-- Pencarian --}}
        <form method="GET"
            class="rounded-2xl border border-[#e0e7f0] bg-white p-4 shadow-[0px_4px_14px_0px_rgba(15,38,82,0.05)]">
            <div class="flex flex-col gap-3 lg:flex-row">
                <label
                    class="flex flex-1 items-center gap-2.5 rounded-[10px] border border-[#dde6f1] bg-[#f8fafd] px-[13px] py-3">
                    <img src="{{ asset('assets/image/lowongan/icon-search.svg') }}" alt="" class="size-[18px] shrink-0"
                        width="18" height="18">
                    <input type="search" name="search" value="{{ request('search') }}"
                        placeholder="Cari nama perusahaan"
                        class="w-full border-none bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#667182] focus-visible:ring-0">
                </label>

                <label
                    class="flex flex-1 items-center gap-2.5 rounded-[10px] border border-[#dde6f1] bg-[#f8fafd] px-[13px] py-3 lg:w-[300px] lg:flex-none">
                    <img src="{{ asset('assets/image/lowongan/icon-location.svg') }}" alt=""
                        class="size-[19px] shrink-0" width="19" height="19">
                    <input type="text" name="lokasi" value="{{ request('lokasi') }}"
                        placeholder="Masukkan Kota atau Wilayah"
                        class="w-full border-none bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#667182] focus-visible:ring-0">
                </label>

                <button type="submit"
                    class="inline-flex h-[46px] w-[78px] shrink-0 cursor-pointer items-center justify-center rounded-lg bg-[#2563eb] px-6 text-sm font-semibold tracking-[0.12px] text-white transition-colors hover:bg-[#1e4fbc]">
                    Cari
                </button>
            </div>
        </form>

        {{-- Judul + grid --}}
        <div class="flex flex-col gap-[14px]">
            <div class="flex flex-col gap-[3px]">
                <h2 id="perusahaan-judul" class="text-[22px] font-bold leading-[28px] text-[#172640]">{{ $lokasi !== '' ? 'Perusahaan di "' . $lokasi . '"' : 'Semua Perusahaan' }}</h2>
                <p id="perusahaan-jumlah" class="text-[13px] leading-[19px] text-[#566984]">{{ count($perusahaans) }}
                    Perusahaan ditemukan</p>
            </div>

            <div id="perusahaan-grid" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($perusahaans as $item)
                    <article data-search="{{ strtolower($item['nama'] . ' ' . $item['industri'] . ' ' . $item['lokasi']) }}"
                        class="flex flex-col gap-[14px] overflow-clip rounded-[15px] border border-[#e0e7f0] bg-white p-[18px] shadow-[0px_3px_12px_0px_rgba(15,38,82,0.05)]">
                        <div class="flex items-center gap-[14px]">
                            <div class="flex size-[46px] shrink-0 items-center justify-center overflow-clip rounded-[11px] bg-[#eaf1ff]">
                                @if ($item['logo'])
                                    <img src="{{ $item['logo'] }}" alt="Logo {{ $item['nama'] }}"
                                        class="size-full object-cover">
                                @else
                                    <span class="text-sm font-semibold text-[#2563eb]"
                                        aria-hidden="true">{{ $item['inisial'] }}</span>
                                @endif
                            </div>
                            <div class="flex min-w-0 flex-1 flex-col gap-[2px]">
                                <h3 class="text-[16px] font-semibold leading-[21px] text-[#172640]">{{ $item['nama'] }}
                                </h3>
                                <p class="text-xs leading-[17px] text-[#566984]">{{ $item['industri'] }}</p>
                            </div>
                        </div>

                        <div class="h-px w-full bg-[#e9eef5]"></div>

                        <div class="flex flex-col gap-[7px]">
                            <div class="flex items-start gap-2">
                                <img src="{{ asset('assets/image/lowongan/icon-pin.svg') }}" alt=""
                                    class="mt-px size-[17px] shrink-0" width="17" height="17">
                                <span class="min-w-0 flex-1 text-[13px] leading-[18px] text-[#465872]">{{ $item['lokasi'] }}</span>
                            </div>
                            <div class="flex items-start gap-2">
                                <svg class="mt-px size-[17px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="#566984"
                                    stroke-width="1.7">
                                    <rect x="3" y="7" width="18" height="13" rx="2" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 7V5.5A1.5 1.5 0 0110.5 4h3A1.5 1.5 0 0115 5.5V7" />
                                </svg>
                                @if ($item['lowongan'])
                                    <span class="min-w-0 flex-1 text-[13px] font-medium leading-[18px] text-[#2563eb]">{{ $item['lowongan'] }}
                                        Lowongan</span>
                                @else
                                    <span class="min-w-0 flex-1 text-[13px] leading-[18px] text-[#566984]">Belum ada lowongan</span>
                                @endif
                            </div>
                        </div>

                        <a href="{{ route('dashboard.siswa.perusahaan.show', $item['id']) }}"
                            class="inline-flex h-[38px] w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#e9effd] px-4 text-xs font-medium leading-[16px] tracking-[0.12px] text-[#2563eb] transition-colors hover:bg-[#dee8fc]">
                            Lihat Detail
                            <img src="{{ asset('assets/image/lowongan/icon-arrow-right.svg') }}" alt="" class="size-4"
                                width="16" height="16">
                        </a>
                    </article>
                @endforeach
            </div>

            {{-- Empty state --}}
            <div id="perusahaan-kosong"
                class="{{ count($perusahaans) === 0 ? 'flex' : 'hidden' }} flex-col gap-2 rounded-[15px] border border-[#e0e7f0] bg-white px-6 py-[38px] text-center">
                <div class="flex size-[53px] shrink-0 items-center justify-center self-center rounded-[15px] bg-[#e9effd]">
                    <img src="{{ asset('assets/image/lowongan/icon-empty-search.svg') }}" alt=""
                        class="size-[27px]">
                </div>
                <p class="text-[20px] font-bold leading-[28px] text-[#172640]">Perusahaan tidak ditemukan</p>
                <p class="text-sm leading-5 text-[#566984]">Coba kata kunci lain atau masukkan kota yang berbeda.</p>
                <a href="{{ route('dashboard.siswa.perusahaan') }}"
                    class="mt-1 inline-flex cursor-pointer items-center self-center rounded-lg bg-[#e9effd] px-[14px] py-[9px] text-[13px] font-semibold leading-[18px] text-[#2563eb]">Reset
                    pencarian</a>
            </div>
        </div>
    </div>
@endsection