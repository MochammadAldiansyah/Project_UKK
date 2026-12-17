{{--
    Tiga kartu ringkasan Dashboard pembimbing.

    Isinya sama bentuknya dengan kartu ringkasan sekolah, tetapi hanya tiga:
    Total Siswa, Sudah Punya Mitra, dan Belum Punya Mitra. Tidak ada kartu
    Jumlah Kelas karena halaman ini mengurus siswa bimbingan, bukan data kelas.

    Props:
    - $ringkasan : total_siswa, sudah_mitra, belum_mitra
--}}
@php
    $kartu = [
        [
            'label' => 'Total Siswa',
            'nilai' => $ringkasan['total_siswa'],
            'unit' => null,
            'ikon' => 'sekolah/total-siswa.svg',
            'bg' => 'bg-[#e9effd]',
            'tile' => 'bg-[#2563eb]',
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

<section class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
    @foreach ($kartu as $item)
        <x-stat-card :label="$item['label']" :nilai="$item['nilai']" :unit="$item['unit']"
            :ikon="$item['ikon']" :bg="$item['bg']" :tile="$item['tile']" />
    @endforeach
</section>