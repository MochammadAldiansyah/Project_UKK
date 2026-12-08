@extends('dashboard.layouts.app')

@section('page_title', 'Kelola Siswa PKL')

@php
    // Data dummy (slicing). Halaman Kelola Siswa PKL belum punya backend.
    $siswa = fn (int $jumlah) => array_fill(0, $jumlah, [
        'nama' => 'Nathan Grisella',
        'departemen' => 'Software Development',
        'sekolah' => 'SMK Antarika 1 Sidoarjo',
        'hp' => '08123456789',
    ]);

    $statistik = [
        ['label' => 'Total Siswa PKL Aktif', 'nilai' => 60, 'unit' => null, 'icon' => 'stat-total.svg', 'tile' => 'bg-[#2563eb]', 'bg' => 'bg-[#e9effd]'],
        ['label' => 'Total Siswa PKL Belum Dimulai', 'nilai' => 3, 'unit' => null, 'icon' => 'stat-aktif.svg', 'tile' => 'bg-[#eb25d7]', 'bg' => 'bg-[#ffe3fc]'],
        ['label' => 'Total Siswa PKL Selesai', 'nilai' => 3, 'unit' => 'Siswa', 'icon' => 'stat-selesai.svg', 'tile' => 'bg-[#ffae00]', 'bg' => 'bg-[#fff7e6]'],
    ];

    $tabs = [
        ['key' => 'aktif', 'label' => 'PKL Aktif', 'heading' => 'Daftar Siswa PKL Aktif', 'total' => 60, 'last_page' => 2, 'sertifikat' => false],
        ['key' => 'belum-mulai', 'label' => 'PKL Belum Mulai', 'heading' => 'Daftar Siswa PKL Belum Mulai', 'total' => 60, 'last_page' => 2, 'sertifikat' => false],
        ['key' => 'selesai', 'label' => 'PKL Selesai', 'heading' => 'Daftar Siswa PKL Selesai', 'total' => 3, 'last_page' => 1, 'sertifikat' => true],
    ];
@endphp

@section('content')
    <div id="kelola-siswa" class="flex flex-col gap-8 font-inter">

        <!-- Hero section -->
        <section
            class="relative overflow-clip rounded-2xl border border-[#dadfe6] bg-[#e9effd] px-6 py-8 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] sm:px-8">
            <div class="relative z-10 flex flex-col gap-2">
                <h1 class="pt-2 text-2xl font-semibold leading-tight tracking-[-0.9px] text-[#3d444e] sm:text-4xl">
                    Kelola Siswa PKL</h1>
                <div class="flex items-center gap-2 text-sm text-[#434655]">
                    <span>Dashboard</span>
                    <span class="size-1.5 rounded-full bg-[#c3c6d7]"></span>
                    <span>Kelola Siswa PKL</span>
                </div>
            </div>
            <div
                class="pointer-events-none absolute -top-24 -right-10 size-[323px] rounded-full bg-[linear-gradient(10.6deg,rgba(0,74,198,0.014)_10.66%,rgba(0,74,198,0.082)_74.09%)] blur-[64px]">
            </div>
        </section>

        <!-- Ringkasan siswa -->
        <section class="grid grid-cols-1 gap-6 sm:grid-cols-3">
            @foreach ($statistik as $stat)
                <div
                    class="relative h-[125px] overflow-clip rounded-xl {{ $stat['bg'] }} shadow-[0px_8px_20px_0px_rgba(26,51,89,0.05)]">
                    <span
                        class="absolute left-6 top-4 flex size-[38px] items-center justify-center rounded-lg {{ $stat['tile'] }}">
                        <img src="{{ asset('assets/image/perusahaan/' . $stat['icon']) }}" alt="" class="size-6"
                            width="24" height="24">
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

        <!-- Tab status PKL -->
        <div class="flex flex-wrap items-center gap-4" role="tablist" aria-label="Status siswa PKL">
            @foreach ($tabs as $index => $tab)
                <button type="button" role="tab" data-tab="{{ $tab['key'] }}"
                    aria-selected="{{ $index === 0 ? 'true' : 'false' }}" aria-controls="panel-{{ $tab['key'] }}"
                    class="h-10 cursor-pointer rounded-lg px-4 text-sm font-medium leading-4 tracking-[0.12px] transition-colors">{{ $tab['label'] }}</button>
            @endforeach
        </div>

        <!-- Pencarian & ekspor -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <label
                class="flex h-8 items-center gap-2 rounded-lg border border-[#8897ad] px-4 focus-within:border-[#2563eb] sm:w-[348px] sm:shrink-0">
                <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-4" width="16"
                    height="16">
                <input type="search" placeholder="Cari nama siswa..."
                    class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
            </label>

            {{-- ponytail: ekspor dummy, arahkan ke route export begitu backend-nya ada --}}
            <button type="button"
                class="inline-flex h-10 w-fit shrink-0 items-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-colors hover:bg-[#ffecc7]">
                <img src="{{ asset('assets/image/perusahaan/export.svg') }}" alt="" class="size-6" width="24"
                    height="24">
                Ekspor Data
            </button>
        </div>

        <!-- Panel per status -->
        @foreach ($tabs as $index => $tab)
            @php
                $rows = $siswa($tab['total'] === 60 ? 10 : $tab['total']);
                $pagination = [
                    'current_page' => 1,
                    'last_page' => $tab['last_page'],
                    'total' => $tab['total'],
                    'from' => 1,
                    'to' => count($rows),
                ];
            @endphp

            <section id="panel-{{ $tab['key'] }}" data-panel="{{ $tab['key'] }}" role="tabpanel"
                @if ($index !== 0) hidden @endif
                class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
                <h2 class="text-2xl font-medium text-[#233b56]">{{ $tab['heading'] }}</h2>

                <div class="mt-5 overflow-x-auto">
                    <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                        <thead class="text-[#667182]">
                            <tr>
                                <th class="w-[6%] border border-[#dadfe6] px-4 py-[7px] font-medium">No</th>
                                <th class="w-[21%] border border-[#dadfe6] px-4 py-[7px] font-medium">Nama</th>
                                <th class="w-[17%] border border-[#dadfe6] px-4 py-[7px] font-medium">Departemen</th>
                                <th class="w-[21%] border border-[#dadfe6] px-4 py-[7px] font-medium">Sekolah</th>
                                <th class="w-[15%] border border-[#dadfe6] px-4 py-[7px] font-medium">Nomor HP</th>
                                <th class="border border-[#dadfe6] px-4 py-[7px] text-center font-medium">Aksi</th>
                            </tr>
                        </thead>

                        <tbody class="text-[#667182]">
                            @foreach ($rows as $nomor => $row)
                                <tr>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $nomor + 1 }}</td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $row['nama'] }}</td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $row['departemen'] }}</td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $row['sekolah'] }}</td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $row['hp'] }}</td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">
                                        <div class="flex justify-center gap-2">
                                            <button type="button"
                                                class="flex items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc] cursor-pointer"
                                                aria-label="Lihat detail {{ $row['nama'] }}">
                                                <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                    class="h-5 w-[22px]" width="22" height="20">
                                            </button>

                                            @if ($tab['sertifikat'])
                                                <button type="button"
                                                    class="flex items-center gap-2 rounded-lg bg-[#e6fcee] px-2 text-[13px] font-medium leading-[35px] text-[#00b242] transition-all duration-200 hover:bg-[#d6f8e4]">
                                                    <img src="{{ asset('assets/image/perusahaan/sertifikat.svg') }}"
                                                        alt="" class="size-4" width="16" height="16">
                                                    Kirim Sertifikat
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-5">
                    @include('dashboard.partials.pagination', [
                        'rootId' => 'kelola-pagination-' . $tab['key'],
                        'textId' => 'kelola-pagination-text-' . $tab['key'],
                        'prevId' => 'kelola-prev-page-' . $tab['key'],
                        'nextId' => 'kelola-next-page-' . $tab['key'],
                        'pagination' => $pagination,
                    ])
                </div>
            </section>
        @endforeach
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/kelola-siswa.js') }}"></script>
@endpush