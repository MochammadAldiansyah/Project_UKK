@extends('dashboard.layouts.app')

@section('page_title', 'Detail Kelas')

{{--
    Detail satu kelas: daftar siswa beserta NISN, wali kelas, dan status mitra.

    Props dari SekolahDashboardController:
    - $kelas : nama kelas
    - $siswa : LengthAwarePaginator siswa pada kelas tersebut
--}}@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Kelas ' . $kelas,
            'breadcrumb' => ['Kelola Kelas', $kelas],
        ])

        <a href="{{ route('sekolah.kelas') }}"
            class="inline-flex w-fit items-center gap-2 text-sm font-medium text-[#3d444e]">
            <img src="{{ asset('assets/image/lowongan/icon-arrow-left.svg') }}" alt="" class="size-[18px] shrink-0">
            Kembali ke Kelola Kelas
        </a>

        <section
            class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
            <h2 class="text-2xl font-medium text-[#233b56]">Daftar Siswa</h2>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="bg-[#2563eb] text-white">
                            @foreach (['No', 'Nama Siswa', 'NISN', 'Pembimbing (Wali Kelas)', 'Status Mitra'] as $judul)
                                <th scope="col"
                                    class="border border-[#2563eb] px-4 py-[9px] text-center text-[14px] font-semibold">
                                    {{ $judul }}</th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($siswa as $baris)
                            <tr class="text-[#3d444e] transition-colors hover:bg-[#f8fafd]">
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">{{ $baris['no'] }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['nama'] }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['nisn'] ?: '-' }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['pembimbing'] ?: '-' }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px] text-center">
                                    <span
                                        class="inline-flex items-center rounded-lg px-3 py-1 text-xs font-medium leading-4 {{ $baris['punya_mitra'] ? 'bg-[#e6fcee] text-[#00b242]' : 'bg-[#fde6e6] text-[#ee0202]' }}">{{ $baris['punya_mitra'] ? 'Sudah' : 'Belum' }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5"
                                    class="border border-[#dadfe6] px-4 py-10 text-center text-[#6d798a]">
                                    Belum ada siswa pada kelas ini.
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
                    'urlForPage' => fn (int $halaman): string => $siswa->url($halaman),
                ])
            </div>
        </section>
    </div>
@endsection