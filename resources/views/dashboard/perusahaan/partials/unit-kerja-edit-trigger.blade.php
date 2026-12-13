{{--
    Atribut data-* untuk tombol pemicu popup "Edit Unit Kerja".

    Dipisah sebagai partial karena tombol yang sama muncul lebih dari sekali pada
    halaman detail (judul unit dan bagian jam kerja). Semua nilai dibaca
    unit-kerja.js saat popup dibuka, sehingga tidak ada data contoh di markup.

    Props:
    - $unit : App\Models\WorkUnit yang akan diedit
--}}
@php
    $jadwal = $unit->formattedSchedule();
@endphp
data-modal-open="unit-kerja-edit" data-unit-id="{{ $unit->id }}"
data-unit-nama="{{ $unit->nama }}" data-unit-deskripsi="{{ $unit->deskripsi }}"
data-unit-pembimbing="{{ $unit->pembimbing_nama }}" data-unit-hp="{{ $unit->pembimbing_hp }}"
data-unit-jam-masuk="{{ $jadwal['jam_masuk_mulai'] }}"
data-unit-jam-masuk-selesai="{{ $jadwal['jam_masuk_selesai'] }}"
data-unit-jam-pulang="{{ $jadwal['jam_pulang'] }}"
data-unit-istirahat-mulai="{{ $jadwal['istirahat_mulai'] }}"
data-unit-istirahat-selesai="{{ $jadwal['istirahat_selesai'] }}"
data-unit-hari-kerja="{{ implode(',', $jadwal['hari_kerja']) }}"