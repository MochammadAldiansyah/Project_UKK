{{-- modal detail perusahaan --}}
@php
    $kartu = 'flex flex-col gap-[14px] rounded-[15px] border border-[#e0e7f0] bg-white p-[18px]';
    $label = 'text-sm font-medium leading-[18px] text-[#3d444e]';
    $nilai = 'text-sm font-normal leading-[18px] break-words text-[#6d798a]';
@endphp

<div id="admin-detail-perusahaan" role="dialog" aria-modal="true" aria-labelledby="admin-detail-perusahaan-judul"
    data-admin-detail-modal
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div tabindex="-1"
        class="no-scrollbar flex max-h-[calc(100vh-2rem)] w-full max-w-[800px] flex-col gap-5 overflow-y-auto rounded-2xl bg-white p-6 font-inter shadow-xl focus:outline-none">

        <div class="relative flex flex-col gap-4">
            <p id="admin-detail-perusahaan-judul" class="text-2xl leading-[29px] font-medium text-[#3d444e]">Detail
                Perusahaan</p>
            <button type="button" data-modal-close
                class="absolute -top-1 -right-1.5 flex size-8 cursor-pointer items-center justify-center"
                aria-label="Tutup dialog">
                <img src="{{ asset('assets/image/perusahaan/icon-close.svg') }}" alt="" class="size-6" width="24"
                    height="24">
            </button>
            <hr class="border-t border-[#dadfe6]">
        </div>

        <section class="{{ $kartu }}">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Identitas</p>
            <hr class="border-t border-[#e9eef5]">

            <img data-detail="logo" src="" alt=""
                class="hidden size-[100px] shrink-0 rounded-full border border-[#e9eef5] object-cover" width="100"
                height="100">
            <span data-detail="logo-kosong" aria-hidden="true"
                class="flex size-[100px] shrink-0 items-center justify-center rounded-full bg-[#eaf1ff]">
                <img src="{{ asset('assets/image/perusahaan/icon-building.svg') }}" alt="" class="size-[42px]"
                    width="42" height="42">
            </span>

            <div class="grid grid-cols-1 gap-x-6 gap-y-[10px] sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Nama Perusahaan</p>
                    <p data-detail="nama" class="{{ $nilai }}">-</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Bidang Industri</p>
                    <p data-detail="industri" class="{{ $nilai }}">-</p>
                </div>

                <div class="flex flex-col gap-1 sm:col-span-2">
                    <p class="{{ $label }}">Deskripsi Perusahaan</p>
                    <p data-detail="deskripsi" class="{{ $nilai }}">-</p>
                </div>

                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Tahun Didirikan</p>
                    <p data-detail="didirikan" class="{{ $nilai }}">-</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Ukuran Perusahaan</p>
                    <p data-detail="ukuran" class="{{ $nilai }}">-</p>
                </div>
            </div>
        </section>

        <section class="{{ $kartu }}">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Verifikasi Perusahaan</p>
            <hr class="border-t border-[#e9eef5]">

            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Nomor NIB</p>
                <p data-detail="nib" class="{{ $nilai }}">-</p>
            </div>
            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Bentuk Usaha</p>
                <p data-detail="bentuk_usaha" class="{{ $nilai }}">-</p>
            </div>

            <div class="flex items-center justify-between gap-4">
                <p class="{{ $label }}">Dokumen NIB</p>
                <a data-detail="dokumen_nib" href="#" target="_blank" rel="noopener"
                    class="hidden cursor-pointer text-sm font-normal text-[#2563eb] underline underline-offset-2">Lihat</a>
                <span data-detail="dokumen_nib-kosong" class="text-sm text-[#8897ad]">Belum diunggah</span>
            </div>
        </section>

        <!-- Kontak Dan Alamat -->
        <section class="{{ $kartu }}">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Kontak Dan Alamat</p>
            <hr class="border-t border-[#e9eef5]">

            <div class="flex flex-col gap-1">
                <p class="{{ $label }}">Alamat Lengkap Perusahaan</p>
                <p data-detail="alamat_lengkap" class="{{ $nilai }}">-</p>
            </div>

            <div class="flex flex-col gap-[6px]">
                <p class="{{ $label }}">Titik Perusahaan</p>
                <div class="overflow-clip rounded-lg border border-[#e0e7f0]">
                    <iframe data-detail="peta" src="" title="Peta lokasi perusahaan"
                        class="hidden h-[180px] w-full border-0" width="688" height="180" loading="lazy"></iframe>
                    <p data-detail="peta-kosong"
                        class="flex h-[120px] items-center justify-center px-4 text-center text-[13px] text-[#566984]">
                        Titik perusahaan belum diatur.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-x-6 gap-y-[10px] sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Kota</p>
                    <p data-detail="kota" class="{{ $nilai }}">-</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Provinsi</p>
                    <p data-detail="provinsi" class="{{ $nilai }}">-</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Kode Pos</p>
                    <p data-detail="kode_pos" class="{{ $nilai }}">-</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Nomor Telepon</p>
                    <p data-detail="telepon" class="{{ $nilai }}">-</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Email Perusahaan</p>
                    <p data-detail="email" class="{{ $nilai }}">-</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Link Situs Website</p>
                    <a data-detail="situs" href="#" target="_blank" rel="noopener"
                        class="hidden text-sm font-normal leading-[18px] text-[#2563eb] underline underline-offset-2"></a>
                    <span data-detail="situs-kosong" class="{{ $nilai }}">-</span>
                </div>
            </div>
        </section>

        <section class="{{ $kartu }}">
            <p class="text-base leading-[19px] font-bold text-[#172640]">Penanggung Jawab PKL</p>
            <hr class="border-t border-[#e9eef5]">

            <div class="grid grid-cols-1 gap-x-6 gap-y-[10px] sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Nama</p>
                    <p data-detail="pj_nama" class="{{ $nilai }}">-</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Jabatan</p>
                    <p data-detail="pj_jabatan" class="{{ $nilai }}">-</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Nomor HP</p>
                    <p data-detail="pj_hp" class="{{ $nilai }}">-</p>
                </div>
                <div class="flex flex-col gap-1">
                    <p class="{{ $label }}">Email</p>
                    <p data-detail="pj_email" class="{{ $nilai }}">-</p>
                </div>
            </div>
        </section>

        <!-- Footer actions -->
        <div data-detail-aksi class="flex flex-wrap items-center justify-end gap-[10px]">
            <button type="button" data-modal-ganti="admin-tolak-verifikasi" data-detail-tolak
                class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-[#ee0202] px-[18px] text-sm font-medium leading-4 text-white transition-colors hover:bg-[#c70000]">Tolak
                Verifikasi</button>
            <form method="POST" data-detail-terima-form>
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ \App\Enums\VerificationStatus::Terverifikasi->value }}">
                <button type="submit"
                    class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg bg-[#00df52] px-[18px] text-sm font-medium leading-4 text-white transition-colors hover:bg-[#00c948]">Terima
                    Verifikasi</button>
            </form>
        </div>
    </div>
</div>
