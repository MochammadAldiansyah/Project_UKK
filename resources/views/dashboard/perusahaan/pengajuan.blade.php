@extends('dashboard.layouts.app')

@section('page_title', 'Pengajuan PKL')

@section('content')
    <div id="pengajuan-perusahaan" class="flex flex-col font-inter"
        data-process-url-template="{{ route('perusahaan.pengajuan.process', ['pengajuan' => '__ID__']) }}"
        data-list-url="{{ route('perusahaan.pengajuan', array_filter(['lowongan' => $lowongan?->id])) }}">

        <!-- Hero section -->
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-6 py-8 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] sm:px-8">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="pt-2 text-2xl font-semibold leading-tight tracking-[-0.9px] text-[#3d444e] sm:text-4xl">
                    Pengajuan PKL</h1>
                <div class="flex items-center gap-2 text-sm text-[#434655]">
                    <span>Dashboard</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Lowongan PKL</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Pengajuan PKL</span>
                </div>
            </div>
            <div
                class="pointer-events-none absolute -top-24 -right-10 size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
            </div>
        </section>

        <!-- Kembali -->
        <a href="{{ route('perusahaan.lowongan') }}"
            class="mt-[27px] inline-flex w-fit items-center gap-2.5 text-sm text-[#3d444e] transition-colors hover:text-[#2563eb]">
            <img src="{{ asset('assets/image/perusahaan/arrow-left.svg') }}" alt="" class="size-[15px]" width="16"
                height="16">
            Kembali ke Lowongan PKL
        </a>

        @if ($lowongan)
            <!-- Lowongan yang dilamar -->
            <article class="mt-[22px] rounded-xl border border-[#e0e7f0] bg-white px-6 pt-[18px] pb-[19px]">
                <div class="flex items-center gap-4">
                    @if ($lowongan->perusahaan?->logoUrl())
                        <img src="{{ $lowongan->perusahaan->logoUrl() }}" alt="" width="64" height="64"
                            class="size-16 shrink-0 rounded-full object-cover">
                    @else
                        <span
                            class="flex size-16 shrink-0 items-center justify-center rounded-full bg-[#eaf1ff] text-xl font-semibold text-[#2563eb]"
                            aria-hidden="true">{{ $lowongan->perusahaan?->inisial() ?? 'P' }}</span>
                    @endif
                    <div class="flex flex-col">
                        <h2 class="text-xl font-semibold leading-[25px] text-[#172640]">{{ $lowongan->posisi }}</h2>
                        <p class="text-sm font-medium leading-5 text-[#34445f]">{{ $lowongan->perusahaan?->nama ?? '-' }}</p>
                        <p class="text-sm leading-5 text-[#959fb0]">{{ $lowongan->perusahaan?->industri ?? $lowongan->divisi }}</p>
                    </div>
                </div>

                {{-- div bergaris ini pengganti <hr>: preflight Tailwind memaksa margin elemen
                     hr & p jadi 0, jadi jarak diatur lewat mt pada div dan pt pada p. --}}
                <div class="mt-[14px] border-t border-[#e9eef5]"></div>

                <p class="pt-[15px] flex items-center gap-2.5 text-sm leading-5 text-[#6d798a]">
                    <img src="{{ asset('assets/image/perusahaan/pin.svg') }}" alt="" class="size-[15px] shrink-0"
                        width="16" height="16">
                    {{ $lowongan->lokasi ?? $lowongan->perusahaan?->alamat ?? '-' }}
                </p>
            </article>
        @endif

        <!-- Ringkasan pengajuan -->
        <section class="mt-[21px] grid grid-cols-1 gap-6 sm:grid-cols-2">
            @foreach ($statistik as $stat)
                <div
                    class="relative h-[125px] overflow-clip rounded-xl {{ $stat['bg'] }} shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                    <span
                        class="absolute left-6 top-4 flex size-[38px] items-center justify-center rounded-lg {{ $stat['tile'] }}">
                        <img src="{{ asset('assets/image/perusahaan/' . $stat['icon']) }}" alt="" class="size-5"
                            width="20" height="20">
                    </span>
                    <p class="absolute left-[79px] top-[26px] text-sm leading-5 text-[#233b56]">{{ $stat['label'] }}
                    </p>
                    <p class="absolute left-6 top-[74px] flex items-baseline gap-7 text-[#233b56]">
                        <span data-stat="{{ $stat['label'] === 'Total Pengajuan Masuk' ? 'total-masuk' : 'menunggu' }}"
                            class="text-[28px] font-semibold leading-none">{{ $stat['nilai'] }}</span>
                        @if ($stat['unit'])
                            <span class="text-[13px] leading-[18px] text-[#667182]">{{ $stat['unit'] }}</span>
                        @endif
                    </p>
                </div>
            @endforeach
        </section>

        <!-- Pencarian, filter status, ekspor -->
        <div class="mt-[18px] flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <label
                    class="flex h-[33px] items-center gap-2 rounded-lg border border-[#8897ad] bg-white px-3 focus-within:border-[#2563eb] sm:w-[335px]">
                    <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-[15px] shrink-0"
                        width="16" height="16">
                    <input type="search" id="filter-kandidat-search" placeholder="Cari nama kandidat..."
                        class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
                </label>

                {{-- bg-none wajib: plugin @tailwindcss/forms menaruh chevron lewat background-image --}}
                <div class="relative sm:w-[92px]">
                    <select id="filter-status"
                        class="h-[33px] w-full cursor-pointer appearance-none rounded-lg border border-[#8897ad] bg-white bg-none pl-3 pr-9 text-sm text-[#3d444e] focus:border-[#2563eb] focus:ring-0 focus:outline-none">
                        <option value="semua">Semua</option>
                        <option value="diterima">Diterima</option>
                        <option value="pending">Menunggu</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center">
                        <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                    </span>
                </div>
            </div>

            <a href="{{ route('perusahaan.pengajuan', array_filter(['lowongan' => $lowongan?->id, 'status' => 'semua', 'export' => 1])) }}"
                class="inline-flex h-10 w-fit shrink-0 items-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-colors hover:bg-[#ffecc7]">
                <img src="{{ asset('assets/image/perusahaan/export.svg') }}" alt="" class="size-5" width="20"
                    height="20">
                Ekspor Data
            </a>
        </div>

        <!-- Daftar kandidat -->
        <section class="mt-[27px] rounded-xl border border-[#e0e7f0] bg-white px-6 pt-[23px] pb-[23px]">
            <h2 class="text-xl font-medium leading-[25px] text-[#233b56]">Daftar Kandidat PKL</h2>

            <div class="mt-[29px] overflow-x-auto">
                <table class="w-full min-w-[1000px] border-collapse text-left text-sm">
                    <thead class="text-[#667182]">
                        <tr>
                            <th class="w-[6%] border border-[#dadfe6] px-4 py-[7px] font-medium">No</th>
                            <th class="w-[21%] border border-[#dadfe6] px-4 py-[7px] font-medium">Nama</th>
                            <th class="w-[16%] border border-[#dadfe6] px-4 py-[7px] font-medium">Mengajukan di</th>
                            <th class="w-[22%] border border-[#dadfe6] px-4 py-[7px] font-medium">Sekolah</th>
                            <th class="w-[15%] border border-[#dadfe6] px-4 py-[7px] font-medium">Nomor HP</th>
                            <th class="w-[10%] border border-[#dadfe6] px-4 py-[7px] text-center font-medium">Aksi</th>
                            <th class="w-[10%] border border-[#dadfe6] px-4 py-[7px] text-center font-medium">Keterangan
                            </th>
                        </tr>
                    </thead>

                    <tbody id="pengajuan-kandidat-tbody" class="text-[#667182]">
                        @forelse ($kandidat as $index => $row)
                            <tr data-kandidat-row data-nama="{{ strtolower($row['nama']) }}"
                                data-status="{{ $row['status_key'] }}">
                                <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $index + 1 }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-[#3d444e]">{{ $row['nama'] }}
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[9px] whitespace-nowrap">{{ $row['posisi'] }}
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $row['sekolah'] }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $row['hp'] }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button" data-kandidat-detail
                                            data-pengajuan-id="{{ $row['id'] }}"
                                            class="flex size-9 cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] transition-colors hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail {{ $row['nama'] }}">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        @if ($row['status'] === 'Diterima')
                                            <span
                                                class="rounded-lg bg-[#dcfce7] px-[15px] py-[7px] text-sm font-medium leading-[22px] text-[#00b242]">{{ $row['status'] }}</span>
                                        @elseif ($row['status'] === 'Ditolak')
                                            <span
                                                class="rounded-lg bg-[#fde6e6] px-[15px] py-[7px] text-sm font-medium leading-[22px] text-[#ee0202]">{{ $row['status'] }}</span>
                                        @else
                                            <span
                                                class="flex size-9 items-center justify-center rounded-lg bg-[#f1f5f9] text-[#667182]"
                                                aria-label="Belum diproses">&ndash;</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr data-kandidat-empty>
                                <td colspan="7" class="border border-[#dadfe6] px-4 py-8 text-center text-[#667182]">
                                    Belum ada pengajuan yang masuk untuk lowongan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-[33px]">
                @include('dashboard.partials.pagination', [
                    'rootId' => 'pengajuan-pagination',
                    'textId' => 'pengajuan-pagination-text',
                    'prevId' => 'pengajuan-prev-page',
                    'nextId' => 'pengajuan-next-page',
                    'pagination' => $pagination,
                ])
            </div>
        </section>
    </div>

    @include('dashboard.perusahaan.partials.kandidat-detail-modal')
@endsection

@push('scripts')
    {{-- JSON_HEX_* mencegah nama siswa yang mengandung karakter khusus keluar dari tag script. --}}
    <script id="pengajuan-kandidat-data" type="application/json">{!! json_encode($kandidat, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <script src="{{ asset('assets/js/lowongan/pengajuan-list.js') }}"></script>
@endpush
