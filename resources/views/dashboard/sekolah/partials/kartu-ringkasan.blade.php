{{--
    Empat kartu ringkasan role Sekolah.

    Dipakai Dashboard dan Kelola Kelas supaya label, warna, dan ikonnya tidak
    pernah berbeda antar halaman — sebelumnya markup ini ditulis di kedua file.

    Props:
    - $ringkasan : total_siswa, jumlah_kelas, sudah_mitra, belum_mitra
--}}
@php
    $kartu = [
        [
            'label' => 'Total Siswa',
            'nilai' => $ringkasan['total_siswa'],
            'unit' => 'Siswa',
            'ikon' => 'sekolah/total-siswa.svg',
            'bg' => 'bg-[#e9effd]',
            'tile' => 'bg-[#2563eb]',
        ],
        [
            'label' => 'Jumlah Kelas',
            'nilai' => $ringkasan['jumlah_kelas'],
            'unit' => 'Kelas',
            'ikon' => 'sekolah/jumlah-kelas.svg',
            'bg' => 'bg-[#ffe3fc]',
            'tile' => 'bg-[#eb25d7]',
        ],
        [
            'label' => 'Sudah Punya Mitra',
            'nilai' => $ringkasan['sudah_mitra'],
            'unit' => 'Siswa',
            'ikon' => 'perusahaan/stat-hadir.svg',
            'bg' => 'bg-[#e6fcee]',
            'tile' => 'bg-[#00df52]',
        ],
        [
            'label' => 'Belum Punya Mitra',
            'nilai' => $ringkasan['belum_mitra'],
            'unit' => 'Siswa',
            'ikon' => 'perusahaan/stat-alpha.svg',
            'bg' => 'bg-[#fde6e6]',
            'tile' => 'bg-[#ee0202]',
        ],
    ];
@endphp

<section class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($kartu as $item)
        <x-stat-card :label="$item['label']" :nilai="$item['nilai']" :unit="$item['unit']"
            :ikon="$item['ikon']" :bg="$item['bg']" :tile="$item['tile']" />
    @endforeach
</section>
