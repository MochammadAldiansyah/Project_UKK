{{--
    Modal "Edit Detail Kelas" (desain 461x400), dibuka dari tombol Edit pada
    modal Detail Kelas. Memakai `data-modal-ganti` supaya modal detail ditutup
    lebih dulu — modal tidak boleh bertumpuk.

    Hanya nama dan deskripsi yang dapat diubah. Tingkat tidak ada pada desain
    modal ini dan mengubahnya akan memutus kaitan siswa ke kelasnya, sedangkan
    kata sandi awal dipakai akun siswa yang sudah ada.
--}}
@php
    $kartu = 'flex w-full max-w-[461px] flex-col rounded-2xl bg-white p-6 font-inter shadow-xl';
    $judul = 'text-2xl leading-[29px] font-medium text-[#3d444e]';
    $label = 'text-base font-medium leading-[19px] text-[#3d444e]';
    $isian = 'h-10 rounded-lg border border-[#8897ad] px-3 text-sm tracking-[0.14px] text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none';
    $tombol = 'h-8 w-full max-w-[199px] cursor-pointer rounded-lg text-xs font-medium tracking-[0.12px] transition-colors';
    $tombolSekunder = $tombol . ' border border-[#8897ad] text-[#667182] hover:bg-[#f4f7fb]';
    $tombolUtama = $tombol . ' bg-[#2563eb] text-white hover:bg-[#1e4fbc]';
@endphp

<div id="edit-kelas-modal" role="dialog" aria-modal="true" aria-labelledby="edit-kelas-judul"
    @if (old('_form') === 'edit-kelas') data-galat-isian @endif
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <form method="POST" action="{{ route('sekolah.kelas.update', $kelas) }}" tabindex="-1"
        class="{{ $kartu }} gap-6 focus:outline-none">
        @csrf
        @method('PUT')

        <div class="relative flex flex-col gap-4">
            <p id="edit-kelas-judul" class="{{ $judul }}">Edit Detail Kelas</p>
            <button type="button" data-modal-close
                class="absolute -top-1 -right-1.5 flex size-6 cursor-pointer items-center justify-center"
                aria-label="Tutup dialog">
                <img src="{{ asset('assets/image/perusahaan/icon-close.svg') }}" alt="" class="size-6" width="24"
                    height="24">
            </button>
            <hr class="border-t border-[#dadfe6]">
        </div>

        <div class="flex flex-col gap-6">
            <div class="flex flex-col gap-4">
                <label for="edit-kelas-nama" class="{{ $label }}">Nama Kelas</label>
                <input id="edit-kelas-nama" name="nama" type="text" value="{{ old('nama', $kelas->nama) }}"
                    placeholder="Tulis nama kelas" autocomplete="off" class="{{ $isian }}">
                @error('nama')
                    <p class="text-xs font-medium text-[#ee0202]">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-4">
                <label for="edit-kelas-deskripsi" class="{{ $label }}">Deskripsi</label>
                <textarea id="edit-kelas-deskripsi" name="deskripsi" rows="4" placeholder="Kelas jurusan..."
                    class="h-[92px] resize-none rounded-lg border border-[#8897ad] px-3 py-2 text-sm tracking-[0.14px] text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none">{{ old('deskripsi', $kelas->deskripsi) }}</textarea>
                @error('deskripsi')
                    <p class="text-xs font-medium text-[#ee0202]">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex w-full items-center justify-center gap-[15px]">
            <button type="button" data-modal-close class="{{ $tombolSekunder }}">Batal</button>
            <button type="submit" class="{{ $tombolUtama }}">Simpan Perubahan</button>
        </div>
    </form>
</div>