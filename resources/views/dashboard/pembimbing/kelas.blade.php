@extends('dashboard.layouts.app')

@section('page_title', 'Kelola Kelas')

@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Kelola Kelas',
            'breadcrumb' => ['Kelola Kelas'],
        ])

        @include('dashboard.pembimbing.partials.kartu-ringkasan', ['ringkasan' => $ringkasan])

        <div class="flex flex-col gap-5">
            <!-- Filter and actions -->
            <form method="GET" action="{{ route('pembimbing.kelas') }}" data-kelas-filter
                class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <label
                        class="flex h-8 items-center gap-2 rounded-lg border border-[#8897ad] bg-white px-4 focus-within:border-[#2563eb] sm:w-[345px] sm:shrink-0">
                        <img src="{{ asset('assets/image/perusahaan/search.svg') }}" alt="" class="size-4"
                            width="16" height="16">
                        <input type="search" name="cari" value="{{ $filter['cari'] }}" placeholder="Cari Nama Siswa..."
                            class="w-full border-0 bg-transparent p-0 text-sm text-[#3d444e] placeholder:text-[#6d798a] focus:ring-0 focus:outline-none">
                    </label>

                    {{-- Ukuran kotak tetap seperti desain (32px, selebar isinya). Teks duduk
                         agak ke atas karena `line-height` 30px membuat baris lebih tinggi
                         dari glyph-nya; `pt-0.5` (2px) menurunkannya ke tengah tanpa
                         mengubah tinggi maupun lebar kotak. --}}
                    <div class="relative w-fit shrink-0">
                        <select id="kelas-filter-status" name="status"
                            class="h-[32px] w-full cursor-pointer appearance-none rounded-lg border border-[#8897ad] bg-white pt-0.5 pb-0 pr-8 pl-3 text-sm leading-[30px] text-[#3d444e] focus:border-[#2563eb] focus:outline-none">
                            <option value="">Semua Status</option>
                            <option value="aktif" @selected($filter['status'] === 'aktif')>Aktif</option>
                            <option value="belum" @selected($filter['status'] === 'belum')>Belum Punya Mitra</option>
                        </select>
                        <img src="{{ asset('assets/image/perusahaan/chevron-down.svg') }}" alt=""
                            class="pointer-events-none absolute right-3 size-4 inset-y-0 my-auto" width="16"
                            height="16">
                    </div>
                </div>
            </form>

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
                            @forelse ($siswa as $baris)
                                <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                                    <td class="border border-[#dadfe6] px-4 py-[9px] text-center">{{ $baris['no'] }}
                                    </td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['nama'] }}</td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['nisn'] ?: '-' }}</td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['email'] }}</td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px] text-center">
                                        {{-- Status mengikuti kolom kemitraan sebenarnya, bukan status
                                             pengajuan: belum diterima = belum punya mitra. --}}
                                        <span
                                            class="inline-flex h-[29px] min-w-[84px] items-center justify-center rounded-[4px] px-3 text-[13px] font-medium {{ $baris['punya_mitra'] ? 'bg-[#e6fcee] text-[#00b242]' : 'bg-[#fff7e6] text-[#e69d00]' }}">
                                            {{ $baris['punya_mitra'] ? 'Aktif' : 'Belum Punya Mitra' }}
                                        </span>
                                    </td>
                                    <td class="border border-[#dadfe6] px-4 py-[9px]">
                                        <div class="flex justify-center">
                                            <button type="button" data-siswa-detail
                                                data-detail-url="{{ route('pembimbing.kelas.siswa', $baris['id']) }}"
                                                class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                                aria-label="Lihat detail {{ $baris['nama'] }}">
                                                <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt=""
                                                    class="h-5 w-[22px]" width="22" height="20">
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6"
                                        class="border border-[#dadfe6] px-4 py-10 text-center text-[#6d798a]">
                                        @if ($kelas === null)
                                            Anda belum ditugaskan sebagai pembimbing pada kelas mana pun.
                                        @else
                                            Belum ada siswa pada kelas ini. Siswa akan muncul setelah akunnya dibuat
                                            dan kelasnya diisi oleh pihak sekolah.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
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
                            'current_page' => $siswa->currentPage(),
                            'last_page' => $siswa->lastPage(),
                            'total' => $siswa->total(),
                            'from' => $siswa->firstItem() ?? 0,
                            'to' => $siswa->lastItem() ?? 0,
                        ],
                        'urlForPage' => fn (int $halaman): string => $siswa->url($halaman),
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