{{--
    Modal formulir pembimbing: "Ganti Pembimbing" dan "Edit Detail Pembimbing".

    Keduanya dibuka dari modal detail pembimbing. Karena modal tidak boleh
    bertumpuk, pemicunya memakai `data-modal-ganti`: modal detail ditutup lebih
    dulu, baru formulirnya dibuka (lihat AppShared.initModals).

    Kedua form mengirim isian yang sama ke alamat yang sama, jadi keduanya
    cukup memakai satu request validasi (`UpdatePembimbingRequest`). Yang
    berbeda hanya judul dan ada/tidaknya pratinjau email — pada "Edit" emailnya
    sudah diketahui, sehingga tidak perlu ditampilkan lagi.

    Ukuran mengikuti desain 461x348 / 461x480: padding 24px menyisakan area
    isian 413px, dua tombol 199px dengan jarak 15px.
--}}
@php
    $kartu = 'flex w-full max-w-[461px] flex-col rounded-2xl bg-white p-6 font-inter shadow-xl';
    $judul = 'text-2xl leading-[29px] font-medium text-[#3d444e]';
    $label = 'text-base font-medium leading-[19px] text-[#3d444e]';
    $isian = 'h-10 rounded-lg border border-[#8897ad] px-3 text-sm tracking-[0.14px] text-[#3d444e] placeholder:text-[#8897ad] focus:border-[#2563eb] focus:ring-0 focus:outline-none';
    // Email akun dibuat sistem: biru + latar terang menandakan tidak bisa diketik.
    // Warnanya ditulis ulang penuh (bukan menumpuk $isian) karena dua kelas
    // border dengan kekhususan sama membuat pemenangnya bergantung urutan CSS.
    $emailOtomatis = 'h-10 rounded-lg border border-[#2563eb] bg-[#e9effd] px-3 text-sm tracking-[0.14px] text-[#3d444e] placeholder:text-[#6d798a] cursor-default focus:ring-0 focus:outline-none';
    $tombol = 'h-8 w-full max-w-[199px] cursor-pointer rounded-lg text-xs font-medium tracking-[0.12px] transition-colors';
    $tombolSekunder = $tombol . ' border border-[#8897ad] text-[#667182] hover:bg-[#f4f7fb]';
    $tombolUtama = $tombol . ' bg-[#2563eb] text-white hover:bg-[#1e4fbc]';
@endphp

<div id="ganti-pembimbing-modal" role="dialog" aria-modal="true" aria-labelledby="ganti-pembimbing-judul"
    @if (old('_form') === 'ganti-pembimbing') data-galat-isian @endif
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <form method="POST" action="{{ route('sekolah.pembimbing.update', $kelas) }}" tabindex="-1"
        class="{{ $kartu }} gap-6 focus:outline-none">
        @csrf
        @method('PUT')
        <input type="hidden" name="_form" value="ganti-pembimbing">

        <div class="relative flex flex-col gap-4">
            <p id="ganti-pembimbing-judul" class="{{ $judul }}">Ganti Pembimbing</p>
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
                <label for="ganti-pembimbing-nama" class="{{ $label }}">Nama Pembimbing/Wali Kelas Baru</label>
                <input id="ganti-pembimbing-nama" name="wali_nama" type="text" value="{{ old('wali_nama') }}"
                    placeholder="Tulis Nama Pembimbing" autocomplete="off" class="{{ $isian }}">
                @error('wali_nama')
                    <p class="text-xs font-medium text-[#ee0202]">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-4">
                <label for="ganti-pembimbing-hp" class="{{ $label }}">Nomor HP Pembimbing Baru</label>
                <input id="ganti-pembimbing-hp" name="wali_hp" type="tel" inputmode="numeric"
                    pattern="[0-9+\-() ]*" maxlength="20" value="{{ old('wali_hp') }}"
                    placeholder="08XXXXXXXXX" autocomplete="tel" class="{{ $isian }}">
                @error('wali_hp')
                    <p class="text-xs font-medium text-[#ee0202]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Email tidak bisa diketik: alamat akun guru sudah dibuat sistem saat
                 kelas dibuat dan tidak diubah, supaya guru tetap bisa login. --}}
            <div class="flex flex-col gap-4">
                <label for="ganti-pembimbing-email" class="{{ $label }}">Email akun Guru Pembimbing (Dibuat
                    otomatis)</label>
                <input id="ganti-pembimbing-email" type="email" readonly tabindex="-1"
                    value="{{ $kelas->wali_email }}" placeholder="{{ \App\Support\EmailPembimbing::CONTOH }}"
                    class="{{ $emailOtomatis }}">
                <p class="text-xs text-[#6d798a]">Email akun guru tidak berubah saat nama diperbarui.</p>
            </div>
        </div>

        <div class="flex w-full items-center justify-center gap-[15px]">
            <button type="button" data-modal-close class="{{ $tombolSekunder }}">Batal</button>
            <button type="submit" class="{{ $tombolUtama }}">Simpan Perubahan</button>
        </div>
    </form>
</div>

<div id="edit-pembimbing-modal" role="dialog" aria-modal="true" aria-labelledby="edit-pembimbing-judul"
    @if (old('_form') === 'edit-pembimbing') data-galat-isian @endif
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <form method="POST" action="{{ route('sekolah.pembimbing.update', $kelas) }}" tabindex="-1"
        class="{{ $kartu }} gap-6 focus:outline-none">
        @csrf
        @method('PUT')
        <input type="hidden" name="_form" value="edit-pembimbing">

        <div class="relative flex flex-col gap-4">
            <p id="edit-pembimbing-judul" class="{{ $judul }}">Edit Detail Pembimbing</p>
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
                <label for="edit-pembimbing-nama" class="{{ $label }}">Nama Pembimbing/Wali Kelas</label>
                <input id="edit-pembimbing-nama" name="wali_nama" type="text"
                    value="{{ old('wali_nama', $kelas->wali_nama) }}" placeholder="Tulis Nama Pembimbing"
                    autocomplete="off" class="{{ $isian }}">
                @error('wali_nama')
                    <p class="text-xs font-medium text-[#ee0202]">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-4">
                <label for="edit-pembimbing-hp" class="{{ $label }}">Nomor HP Pembimbing</label>
                <input id="edit-pembimbing-hp" name="wali_hp" type="tel" inputmode="numeric"
                    pattern="[0-9+\-() ]*" maxlength="20"
                    value="{{ old('wali_hp', $kelas->wali_hp) }}" placeholder="08XXXXXXXXX" autocomplete="tel"
                    class="{{ $isian }}">
                @error('wali_hp')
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