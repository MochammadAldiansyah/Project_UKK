@extends('dashboard.layouts.app')

@section('page_title', 'Kelola Kelas')

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Kelola Kelas',
            'breadcrumb' => ['Kelola Kelas'],
        ])

        @include('dashboard.pembimbing.partials.kartu-ringkasan', [
            'ringkasan' => [
                'total_siswa' => 45,
                'sudah_mitra' => 40,
                'belum_mitra' => 5,
            ],
        ])

        <div class="flex flex-col gap-5">
            <!-- Filter and actions -->
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <label
                        class="flex h-8 items-center gap-2 rounded-lg border border-[#8897ad] bg-white px-4 focus-within:border-[#2563eb] sm:w-[345px] sm:shrink-0">
                        <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                        <input type="search" placeholder="Cari Nama Siswa..."
                            class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
                    </label>

                    <div class="relative w-fit shrink-0">
                        <select id="kelas-filter-status"
                            class="h-[32px] w-full bg-none cursor-pointer appearance-none rounded-lg border border-[#8897ad] bg-white py-0 pr-8 pl-3 text-sm text-[#3d444e] focus:border-[#2563eb] focus:outline-none">
                            <option value="">Semua Status</option>
                            <option value="aktif">Aktif</option>
                            <option value="belum">Belum Punya Mitra</option>
                        </select>
                        <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                            class="pointer-events-none absolute right-3 size-4 inset-y-0 my-auto" width="16"
                            height="16">
                    </div>
                </div>

                <button type="button"
                    class="inline-flex h-10 w-fit shrink-0 cursor-pointer items-center gap-2 rounded-lg bg-[#fff7e6] px-4 text-sm font-medium text-[#e69d00] transition-colors hover:bg-[#ffecc7]">
                    <img src="{{ asset('assets/image/perusahaan/export.svg') }}" alt="" class="size-6" width="24"
                        height="24">
                    Ekspor Rekap
                </button>
            </div>

            <!-- Siswa kelas table -->
            <section
                class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
                <h2 class="text-2xl font-semibold text-[#233b56]">Siswa Kelas</h2>

                <div class="mt-5 overflow-x-auto" data-tabel-gulir>
                    <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="bg-[#2563eb] text-white">
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    No</th>
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    Nama Siswa</th>
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    NISN</th>
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    Email Akun</th>
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    Status PKL</th>
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">1</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Nathan Grisella</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">nathangrisella@smkantartika1pkl.com</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">
                                    <span class="inline-flex h-[29px] min-w-[84px] items-center justify-center rounded-[4px] bg-[#e6fcee] px-3 text-[13px] font-medium text-[#00b242]">Aktif</span>
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button"
                                            data-modal-open="pembimbing-detail-siswa"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Nathan Grisella">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">2</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Nathan Grisella</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">nathangrisella@smkantartika1pkl.com</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">
                                    <span class="inline-flex h-[29px] min-w-[84px] items-center justify-center rounded-[4px] bg-[#e6fcee] px-3 text-[13px] font-medium text-[#00b242]">Aktif</span>
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button"
                                            data-modal-open="pembimbing-detail-siswa"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Nathan Grisella">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">3</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Jekli lala lele</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">nathangrisella@smkantartika1pkl.com</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">
                                    <span class="inline-flex h-[29px] min-w-[84px] items-center justify-center rounded-[4px] bg-[#fff7e6] px-3 text-[13px] font-medium text-[#e69d00]">Belum Punya Mitra</span>
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button"
                                            data-modal-open="pembimbing-detail-siswa"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Jekli lala lele">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">4</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Nathan Grisella</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">nathangrisella@smkantartika1pkl.com</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">
                                    <span class="inline-flex h-[29px] min-w-[84px] items-center justify-center rounded-[4px] bg-[#e6fcee] px-3 text-[13px] font-medium text-[#00b242]">Aktif</span>
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button"
                                            data-modal-open="pembimbing-detail-siswa"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Nathan Grisella">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">5</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Nathan Grisella</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">nathangrisella@smkantartika1pkl.com</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">
                                    <span class="inline-flex h-[29px] min-w-[84px] items-center justify-center rounded-[4px] bg-[#e6fcee] px-3 text-[13px] font-medium text-[#00b242]">Aktif</span>
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button"
                                            data-modal-open="pembimbing-detail-siswa"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Nathan Grisella">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">6</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Nathan Grisella</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">nathangrisella@smkantartika1pkl.com</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">
                                    <span class="inline-flex h-[29px] min-w-[84px] items-center justify-center rounded-[4px] bg-[#e6fcee] px-3 text-[13px] font-medium text-[#00b242]">Aktif</span>
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button"
                                            data-modal-open="pembimbing-detail-siswa"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Nathan Grisella">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">7</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Nathan Grisella</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">nathangrisella@smkantartika1pkl.com</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">
                                    <span class="inline-flex h-[29px] min-w-[84px] items-center justify-center rounded-[4px] bg-[#e6fcee] px-3 text-[13px] font-medium text-[#00b242]">Aktif</span>
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button"
                                            data-modal-open="pembimbing-detail-siswa"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Nathan Grisella">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">8</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Nathan Grisella</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">nathangrisella@smkantartika1pkl.com</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">
                                    <span class="inline-flex h-[29px] min-w-[84px] items-center justify-center rounded-[4px] bg-[#e6fcee] px-3 text-[13px] font-medium text-[#00b242]">Aktif</span>
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button"
                                            data-modal-open="pembimbing-detail-siswa"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Nathan Grisella">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">9</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Nathan Grisella</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">nathangrisella@smkantartika1pkl.com</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">
                                    <span class="inline-flex h-[29px] min-w-[84px] items-center justify-center rounded-[4px] bg-[#e6fcee] px-3 text-[13px] font-medium text-[#00b242]">Aktif</span>
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button"
                                            data-modal-open="pembimbing-detail-siswa"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Nathan Grisella">
                                            <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                class="h-5 w-[22px]" width="22" height="20">
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">10</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">Nathan Grisella</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">1234567890</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">nathangrisella@smkantartika1pkl.com</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">
                                    <span class="inline-flex h-[29px] min-w-[84px] items-center justify-center rounded-[4px] bg-[#e6fcee] px-3 text-[13px] font-medium text-[#00b242]">Aktif</span>
                                </td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">
                                    <div class="flex justify-center">
                                        <button type="button"
                                            data-modal-open="pembimbing-detail-siswa"
                                            class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                            aria-label="Lihat detail Nathan Grisella">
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
                        'rootId' => 'kelas-pagination',
                        'textId' => 'kelas-pagination-text',
                        'prevId' => 'kelas-prev-page',
                        'nextId' => 'kelas-next-page',
                        'pagination' => [
                            'current_page' => 1,
                            'last_page' => 2,
                            'total' => 45,
                            'from' => 1,
                            'to' => 10,
                        ],
                    ])
                </div>
            </section>
        </div>

        @include('dashboard.pembimbing.partials.detail-siswa-modal')
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/pembimbing/kelas.js') }}"></script>
@endpush
