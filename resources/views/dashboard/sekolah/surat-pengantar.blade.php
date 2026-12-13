@extends('dashboard.layouts.app')

@section('page_title', 'Surat Pengantar')

{{--
    Surat Pengantar: siswa yang sudah punya mitra PKL beserta perusahaannya.

    Surat pengantar ditujukan untuk siswa yang sudah ditempatkan, jadi tabelnya
    hanya memuat siswa dengan `perusahaan_id` terisi — bukan seluruh siswa.

    Props dari SekolahDashboardController:
    - $siswa : LengthAwarePaginator siswa siap surat
--}}
@section('content')
    <div class="flex flex-col gap-8 font-inter">

        @include('dashboard.partials.page-header', [
            'judul' => 'Surat Pengantar',
            'breadcrumb' => ['Surat Pengantar'],
        ])

        <section
            class="rounded-2xl border border-[#edf0f5] bg-white p-4 shadow-[0px_8px_24px_0px_rgba(26,51,89,0.04)] sm:p-6">
            <h2 class="text-2xl font-medium text-[#233b56]">Siswa Siap Diberi Surat Pengantar</h2>
            <p class="mt-1 text-sm text-[#6d798a]">Daftar siswa yang sudah memiliki mitra PKL.</p>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="bg-[#2563eb] text-white">
                            @foreach (['No', 'Nama Siswa', 'NISN', 'Kelas', 'Perusahaan', 'Periode PKL'] as $judul)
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
                                <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['kelas'] ?: '-' }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['perusahaan'] }}</td>
                                <td class="border border-[#dadfe6] px-4 py-[9px]">{{ $baris['periode'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    class="border border-[#dadfe6] px-4 py-10 text-center text-[#6d798a]">
                                    Belum ada siswa yang memiliki mitra PKL.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-5">
                @include('dashboard.partials.pagination', [
                    'rootId' => 'surat-pagination',
                    'textId' => 'surat-pagination-text',
                    'prevId' => 'surat-prev-page',
                    'nextId' => 'surat-next-page',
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