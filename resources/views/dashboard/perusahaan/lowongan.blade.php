@extends('dashboard.layouts.app')

@section('page_title', 'Lowongan PKL')

@section('content')
    <div id="lowongan-perusahaan" class="flex flex-col font-inter"
        data-update-url-template="{{ route('perusahaan.lowongan.update', ['lowongan' => '__ID__']) }}"
        data-edit-url-template="{{ route('perusahaan.lowongan.edit', ['lowongan' => '__ID__']) }}"
        data-delete-url-template="{{ route('perusahaan.lowongan.destroy', ['lowongan' => '__ID__']) }}">

        @include('dashboard.perusahaan.partials.page-header', [
            'judul' => 'Lowongan PKL',
            'breadcrumb' => ['Lowongan PKL'],
        ])

        <!-- Ringkasan lowongan -->
        <section class="mt-[25px] grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($statistik as $stat)
                <div
                    class="relative h-[125px] overflow-clip rounded-xl {{ $stat['bg'] }} shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                    <span
                        class="absolute left-6 top-4 flex size-[38px] items-center justify-center rounded-lg {{ $stat['tile'] }}">
                        <img src="{{ asset('assets/image/perusahaan/' . $stat['icon']) }}" alt="" class="size-5"
                            width="20" height="20">
                    </span>
                    <p class="absolute left-[78px] top-[25px] text-base text-[#233b56]">{{ $stat['label'] }}</p>
                    <p class="absolute left-6 top-[72px] flex items-baseline gap-7 text-[#233b56]">
                        <span class="text-[32px] font-semibold leading-none">{{ $stat['nilai'] }}</span>
                        @if ($stat['unit'])
                            <span class="text-[13px] text-[#667182]">{{ $stat['unit'] }}</span>
                        @endif
                    </p>
                </div>
            @endforeach
        </section>

        <!-- Tab status + aksi buat lowongan -->
        <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-4" role="tablist" aria-label="Status lowongan">
                @foreach ($tabs as $tab)
                    <button type="button" role="tab" data-tab="{{ $tab['key'] }}"
                        aria-selected="{{ ($activeTab ?? 'dibuka') === $tab['key'] ? 'true' : 'false' }}" aria-controls="panel-{{ $tab['key'] }}"
                        class="tab-pill h-10 cursor-pointer rounded-lg px-4 text-sm font-medium leading-4 tracking-[0.12px] transition-colors">{{ $tab['label'] }}</button>
                @endforeach
            </div>

            <a href="{{ route('perusahaan.lowongan.buat') }}"
                class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                <span aria-hidden="true" class="text-lg leading-none font-normal">+</span>
                Buat Lowongan
            </a>
        </div>

        <!-- Panel per status -->
        @foreach ($tabs as $tab)
            <section id="panel-{{ $tab['key'] }}" data-panel="{{ $tab['key'] }}" role="tabpanel"
                @if (($activeTab ?? 'dibuka') !== $tab['key']) hidden @endif class="mt-[25px] flex flex-col gap-4">
                @forelse ($lowongan[$tab['key']] as $item)
                    <article class="relative rounded-xl border border-[#e0e7f0] bg-white px-5 py-5">
                        <span
                            class="absolute right-5 top-5 rounded-full bg-[#e9effd] px-3 py-[3px] text-[13px] font-medium leading-[19px] text-[#1e4fbc]">{{ $item['mode'] }}</span>

                        <h3 class="text-xl font-semibold leading-[26px] text-[#172640]">{{ $item['judul'] }}</h3>
                        <p class="text-[13px] leading-5 text-[#34445f]">{{ $item['perusahaan'] }}</p>
                        <p class="text-[13px] leading-5 text-[#566984]">{{ $item['divisi'] }}</p>

                        <hr class="mt-3 border-t border-[#e9eef5]">

                        <div class="mt-3 grid grid-cols-1 gap-3 text-[13px] leading-5 text-[#52627b] sm:grid-cols-3">
                            <p class="flex items-center gap-2.5">
                                <img src="{{ asset('assets/image/perusahaan/icon-jurusan.svg') }}" alt=""
                                    class="size-4 shrink-0" width="16" height="16">
                                {{ $item['jurusan'] }}
                            </p>
                            <p class="flex items-center gap-2.5">
                                <img src="{{ asset('assets/image/perusahaan/calendar.svg') }}" alt=""
                                    class="h-[15px] w-[14px] shrink-0" width="14" height="15">
                                {{ $item['periode'] }}
                            </p>
                            <p class="flex items-center gap-2.5">
                                <img src="{{ asset('assets/image/perusahaan/icon-kuota.svg') }}" alt=""
                                    class="size-4 shrink-0" width="16" height="16">
                                {{ $item['kuota'] }} Kuota Terpenuhi
                            </p>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center gap-4">
                            <a href="{{ route('perusahaan.pengajuan', ['lowongan' => $item['id']]) }}"
                                class="inline-flex h-10 items-center rounded-lg bg-[#2563eb] px-4 text-sm font-medium text-white transition-colors hover:bg-[#1d4ed8]">
                                Lihat Pengajuan ({{ $item['pengajuan'] }})
                            </a>
                            <button type="button" data-edit-lowongan="{{ $item['id'] }}"
                                class="h-10 cursor-pointer rounded-lg bg-[#e9effd] px-4 text-sm font-medium text-[#2563eb] transition-colors hover:bg-[#dee8fc]">
                                Edit
                            </button>
                            <button type="button" data-hapus-lowongan="{{ $item['id'] }}"
                                data-konfirmasi-judul="Tutup Lowongan {{ $item['judul'] }}?"
                                data-konfirmasi-deskripsi="Lowongan tidak lagi tampil di Cari Lowongan dan tidak menerima pengajuan baru."
                                data-konfirmasi-label="Tutup Lowongan"
                                class="flex size-10 cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] transition-colors hover:bg-[#d10000]"
                                aria-label="Hapus lowongan {{ $item['judul'] }}">
                                <img src="{{ asset('assets/image/perusahaan/hapus.svg') }}" alt="" class="size-5"
                                    width="20" height="20">
                            </button>
                        </div>
                    </article>
                @empty
                    <div class="flex flex-col items-center gap-[9px] rounded-xl border border-[#e0e7f0] bg-white px-6 py-[39px] text-center">
                        <span class="flex size-[52px] items-center justify-center rounded-[15px] bg-[#e9effd]">
                            <img src="{{ asset('assets/image/perusahaan/icon-circle-alert.svg') }}" alt="" class="size-6"
                                width="24" height="24">
                        </span>
                        <div class="flex flex-col gap-2">
                            <h3 class="text-xl leading-[26px] font-bold text-[#172640]">Belum ada Lowongan PKL</h3>
                            <p class="text-sm leading-5 text-[#566984]">Perusahaan Anda belum memiliki lowongan PKL yang
                                tersedia. Mulai buka kesempatan bagi siswa untuk bergabung dan belajar di perusahaan Anda.
                            </p>
                        </div>
                    </div>
                @endforelse
            </section>
        @endforeach
    </div>

    @include('dashboard.perusahaan.partials.konfirmasi-modal')
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/perusahaan/konfirmasi-modal.js') }}"></script>
    <script src="{{ asset('assets/js/lowongan/list.js') }}"></script>
@endpush