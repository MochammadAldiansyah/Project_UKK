{{-- atribut pemicu edit unit --}}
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