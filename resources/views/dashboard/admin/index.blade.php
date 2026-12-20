@extends('dashboard.layouts.app')

@section('page_title', 'Verifikasi Perusahaan')

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Verifikasi Perusahaan',
            'breadcrumb' => ['Verifikasi Perusahaan'],
        ])

        <!-- Summary cards -->
        <section class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
            <x-stat-card label="Menunggu Verifikasi" :nilai="11" unit="Perusahaan" ikon="sekolah/total-siswa.svg"
                bg="bg-[#e9effd]" tile="bg-[#2563eb]" />

            <x-stat-card label="Perusahaan Terverifikasi" :nilai="4" unit="Perusahaan"
                ikon="perusahaan/stat-hadir.svg" bg="bg-[#e6fcee]" tile="bg-[#00df52]" />

            <x-stat-card label="Verifikasi Ditolak" :nilai="10" unit="Siswa" ikon="perusahaan/stat-alpha.svg"
                bg="bg-[#fde6e6]" tile="bg-[#ee0202]" />
        </section>

        <div class="flex flex-col gap-6">
            <!-- Status tabs -->
            <div class="flex flex-wrap gap-4" role="tablist" aria-label="Status verifikasi">
                <button type="button" role="tab" aria-selected="true"
                    class="tab-pill h-10 cursor-pointer rounded-lg px-4 text-sm font-medium leading-4 tracking-[0.12px] transition-colors">Menunggu
                    (11)</button>
                <button type="button" role="tab" aria-selected="false"
                    class="tab-pill h-10 cursor-pointer rounded-lg px-4 text-sm font-medium leading-4 tracking-[0.12px] transition-colors">Terverifikasi
                    (4)</button>
                <button type="button" role="tab" aria-selected="false"
                    class="tab-pill h-10 cursor-pointer rounded-lg px-4 text-sm font-medium leading-4 tracking-[0.12px] transition-colors">Ditolak
                    (10)</button>
            </div>

            <!-- Search and export -->
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <label
                    class="flex h-8 items-center gap-2 rounded-lg border border-[#8897ad] bg-white px-4 focus-within:border-[#2563eb] sm:w-[345px] sm:shrink-0">
                    <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-4" width="16"
                        height="16">
                    <input type="search" placeholder="Cari nama perusahaan..."
                        class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
                </label>

                <button type="button"
                    class="inline-flex h-10 w-fit shrink-0 cursor-pointer items-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-colors hover:bg-[#ffecc7]">
                    <img src="{{ asset('assets/image/perusahaan/export.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                    Ekspor Data
                </button>
            </div>

            <!-- Company table -->
            <section
                class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
                <h2 class="text-2xl font-semibold text-[#233b56]">Daftar Perusahaan Menunggu Verifikasi</h2>

                <div class="mt-5 overflow-x-auto" data-tabel-gulir>
                    <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="bg-[#2563eb] text-white">
                                <th scope="col"
                                    class="w-[67px] border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    No</th>
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    Perusahaan</th>
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    Bentuk Usaha</th>
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    NIB</th>
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    Diajukan</th>
                                <th scope="col"
                                    class="w-[156px] border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">1</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Berhaka Jaya</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Perseroan Terbatas (PT)</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890123</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">10/11/2026</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button" data-modal-open="admin-detail-perusahaan"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Berhaka Jaya">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">2</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Berhaka Jaya</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Perseroan Terbatas (PT)</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890123</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">10/11/2026</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button" data-modal-open="admin-detail-perusahaan"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Berhaka Jaya">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">3</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Berhaka Jaya</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Perseroan Terbatas (PT)</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890123</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">10/11/2026</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button" data-modal-open="admin-detail-perusahaan"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Berhaka Jaya">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">4</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Berhaka Jaya</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Perseroan Terbatas (PT)</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890123</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">10/11/2026</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button" data-modal-open="admin-detail-perusahaan"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Berhaka Jaya">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">5</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Berhaka Jaya</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Perseroan Terbatas (PT)</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890123</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">10/11/2026</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button" data-modal-open="admin-detail-perusahaan"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Berhaka Jaya">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">6</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Berhaka Jaya</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Perseroan Terbatas (PT)</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890123</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">10/11/2026</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button" data-modal-open="admin-detail-perusahaan"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Berhaka Jaya">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">7</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Berhaka Jaya</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Perseroan Terbatas (PT)</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890123</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">10/11/2026</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button" data-modal-open="admin-detail-perusahaan"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Berhaka Jaya">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">8</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Berhaka Jaya</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Perseroan Terbatas (PT)</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890123</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">10/11/2026</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button" data-modal-open="admin-detail-perusahaan"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Berhaka Jaya">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">9</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Berhaka Jaya</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Perseroan Terbatas (PT)</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890123</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">10/11/2026</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button" data-modal-open="admin-detail-perusahaan"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Berhaka Jaya">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">10</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Berhaka Jaya</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Perseroan Terbatas (PT)</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890123</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">10/11/2026</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button" data-modal-open="admin-detail-perusahaan"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Berhaka Jaya">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-5">
                    @include('dashboard.partials.pagination', [
                        'rootId' => 'admin-pagination',
                        'textId' => 'admin-pagination-text',
                        'prevId' => 'admin-prev-page',
                        'nextId' => 'admin-next-page',
                        'pagination' => [
                            'current_page' => 1,
                            'last_page' => 2,
                            'total' => 60,
                            'from' => 1,
                            'to' => 10,
                        ],
                    ])
                </div>
            </section>
        </div>
    </div>

    @include('dashboard.admin.partials.detail-perusahaan-modal')
    @include('dashboard.admin.partials.tolak-verifikasi-modal')
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/admin/dashboard.js') }}"></script>
@endpush
