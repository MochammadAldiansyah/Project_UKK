{{--
    Tabel "Siswa Kelas" pada halaman Detail Kelas.

    Gaya tabelnya sama dengan tabel pada halaman Kelola Kelas (kepala biru, garis
    pembatas kolom, hover baris) supaya keduanya terbaca sebagai satu sistem.

    Props:
    - $siswa : LengthAwarePaginator daftar siswa kelas ini
--}}
@php
    $kolom = ['No', 'Nama Siswa', 'NISN', 'Email Akun', 'Status PKL', 'Aksi'];
@endphp

<div class="mt-5 overflow-x-auto" data-tabel-gulir>
    <table class="w-full min-w-[900px] border-collapse text-left text-sm">
        <thead>
            <tr class="bg-[#2563eb] text-white">
                @foreach ($kolom as $judul)
                    <th scope="col"
                        class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                        {{ $judul }}</th>
                @endforeach
            </tr>
        </thead>

        <tbody>
            @forelse ($siswa as $baris)
                <tr class="text-[#6d798a] transition-colors hover:bg-[#f8fafd]">
                    <td class="border border-[#dadfe6] px-4 py-[9px] text-center">{{ $baris['no'] }}</td>
                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['nama'] }}</td>
                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['nisn'] ?: '-' }}</td>
                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['email'] }}</td>
                    <td class="border border-[#dadfe6] px-4 py-[9px] text-center">
                        {{-- Lebar tetap supaya kolomnya tidak bergeser antar baris. --}}
                        <span
                            class="inline-flex h-[29px] w-[140px] items-center justify-center rounded-[4px] text-[13px] font-medium {{ $baris['punya_mitra'] ? 'bg-[#e6fcee] text-[#00b242]' : 'bg-[#fff7e6] text-[#e69d00]' }}">
                            {{ $baris['punya_mitra'] ? 'Aktif' : 'Belum Punya Mitra' }}
                        </span>
                    </td>
                    <td class="border border-[#dadfe6] px-4 py-[9px]">
                        <div class="flex justify-center">
                            {{-- Menu Edit / Reset Sandi / Hapus Siswa / Detail.
                                 Isinya ditangani detail-kelas.js lewat event
                                 `pilih` yang dipancarkan pemicunya. `data-user-id`
                                 menandai siswa mana yang dituju aksinya. --}}
                            <div data-siswa-aksi data-user-id="{{ $baris['id'] }}"
                                data-nama="{{ $baris['nama'] }}" data-nisn="{{ $baris['nisn'] }}"
                                data-email="{{ $baris['email'] }}"
                                data-status="{{ $baris['punya_mitra'] ? 'Aktif' : 'Belum Punya Mitra' }}">
                                <x-dropdown-pilih id="aksi-siswa-{{ $baris['no'] }}" aksi tampil="mengambang"
                                    lebarPanel="w-[158px]" aria-label="Aksi untuk {{ $baris['nama'] }}"
                                    :options="[
                                        'edit' => 'Edit',
                                        'reset' => 'Reset Sandi',
                                        'hapus' => 'Hapus Siswa',
                                        'detail' => 'Detail',
                                    ]">
                                    <img src="{{ asset('assets/image/sekolah/icon-dots.svg') }}" alt=""
                                        class="size-4" width="16" height="16">
                                </x-dropdown-pilih>
                            </div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($kolom) }}" class="border border-[#dadfe6] px-4 py-10 text-center text-[#6d798a]">
                        Belum ada siswa pada kelas ini. Siswa akan muncul setelah akunnya dibuat dan kelasnya diisi.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-5">
    @include('dashboard.partials.pagination', [
        'rootId' => 'siswa-pagination',
        'textId' => 'siswa-pagination-text',
        'prevId' => 'siswa-prev-page',
        'nextId' => 'siswa-next-page',
        'pagination' => [
            'current_page' => $siswa->currentPage(),
            'last_page' => $siswa->lastPage(),
            'total' => $siswa->total(),
            'from' => $siswa->firstItem() ?? 0,
            'to' => $siswa->lastItem() ?? 0,
        ],
        // Tautan nyata dari paginator: paginasi tetap berfungsi tanpa JavaScript.
        'urlForPage' => fn (int $halaman): string => $siswa->url($halaman),
    ])
</div>
