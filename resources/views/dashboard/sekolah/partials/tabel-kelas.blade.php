{{--
    Tabel "Ringkasan Kelas".

    Dipakai Dashboard dan Kelola Kelas supaya kolom, gaya, serta paginasinya
    tidak pernah berbeda antar halaman.

    Props:
    - $kelas        : LengthAwarePaginator ringkasan per kelas
    - $paginationIds: array id elemen paginasi (rootId, textId, prevId, nextId)
--}}
@php
    $kolom = [
        'No',
        'Kelas',
        'Pembimbing (Wali Kelas)',
        'Jumlah Siswa',
        'Sudah Punya Mitra',
        'Belum Punya Mitra',
        'Aksi',
    ];
@endphp

<div class="mt-5 overflow-x-auto" data-tabel-gulir>
    <table class="w-full min-w-[900px] border-collapse text-left text-sm">
        <thead>
            <tr class="bg-[#2563eb] text-white">
                @foreach ($kolom as $judul)
                    <th scope="col" class="border border-[#2563EB] px-4 py-[9px] text-center text-[14px] font-semibold">
                        {{ $judul }}
                    </th>
                @endforeach
            </tr>
        </thead>

        <tbody>
            @forelse ($kelas as $baris)
                <tr class="text-[#3d444e] transition-colors hover:bg-[#f8fafd]">
                    <td class="border border-[#dadfe6] px-4 py-[9px] text-center">{{ $baris['no'] }}</td>
                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['kelas'] }}</td>
                    <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['pembimbing'] ?: '-' }}</td>
                    <td class="border border-[#dadfe6] px-4 py-[9px] text-center">{{ $baris['jumlah_siswa'] }}</td>
                    <td class="border border-[#dadfe6] px-4 py-[9px] text-center">{{ $baris['sudah_mitra'] }}</td>
                    <td class="border border-[#dadfe6] px-4 py-[9px] text-center">{{ $baris['belum_mitra'] }}</td>
                    <td class="border border-[#dadfe6] px-4 py-[9px]">
                        <div class="flex justify-center">
                            {{-- Ikon mata memakai aset yang sudah dipakai halaman
                                 perusahaan, bukan aset baru. Detail dibuka lewat
                                 id kelas supaya nama kelas yang berisi spasi atau
                                 garis miring tidak perlu di-encode di URL. --}}
                            <a href="{{ route('sekolah.kelas.detail', $baris['id']) }}"
                                class="flex cursor-pointer items-center justify-center rounded-lg bg-[#e9effd] p-2 transition-all duration-200 hover:bg-[#dee8fc]"
                                aria-label="Lihat detail kelas {{ $baris['kelas'] }}">
                                <img src="{{ asset('assets/image/jurnal/icon-eye.svg') }}" alt="" class="h-5 w-[22px]"
                                    width="22" height="20">
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($kolom) }}"
                        class="border border-[#dadfe6] px-4 py-10 text-center text-[#6d798a]">
                        Belum ada data kelas. Tambahkan kelas lewat tombol "Tambah Kelas" agar siswanya dapat
                        dikelompokkan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-5">
    {{-- Data paginasi ditaruh lebih dulu, lalu id dari pemanggil, supaya id
         yang dikirim pemanggil benar-benar dipakai oleh partial. --}}
    @include('dashboard.partials.pagination', array_merge([
        'pagination' => [
            'current_page' => $kelas->currentPage(),
            'last_page' => $kelas->lastPage(),
            'total' => $kelas->total(),
            'from' => $kelas->firstItem() ?? 0,
            'to' => $kelas->lastItem() ?? 0,
        ],
        // Tautan nyata dari paginator: paginasi tetap berfungsi tanpa JavaScript.
        'urlForPage' => fn (int $halaman): string => $kelas->url($halaman),
    ], $paginationIds))
</div>
