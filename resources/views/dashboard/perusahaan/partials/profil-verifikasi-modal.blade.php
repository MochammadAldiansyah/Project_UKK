{{--
    Modal "Ajukan Ulang Verifikasi Perusahaan" (image 23).

    Muncul dari tombol "Ajukan Ulang" pada kartu Verifikasi saat status Ditolak.
    Isinya memakai partial form yang sama dengan langkah 2, sehingga aturan,
    nama field, dan tampilannya tidak pernah berbeda dari pengajuan pertama.

    Dibuka/ditutup oleh public/assets/js/perusahaan/profil.js.
--}}
<div id="verifikasi-ulang-modal" role="dialog" aria-modal="true" aria-labelledby="verifikasi-ulang-judul"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs">
    <div data-verifikasi-panel tabindex="-1"
        class="max-h-[calc(100vh-2rem)] w-full max-w-[712px] overflow-y-auto rounded-[15px] border border-[#e0e7f0] bg-white p-6 shadow-xl focus:outline-none">
        <div class="mb-[18px] flex flex-col gap-[2px]">
            <div class="flex items-start justify-between gap-3">
                <h2 id="verifikasi-ulang-judul" class="text-[20px] font-bold leading-[28px] text-[#172640]">Ajukan Ulang
                    Verifikasi Perusahaan</h2>

                <button type="button" data-verifikasi-tutup
                    class="flex size-[28px] shrink-0 cursor-pointer items-center justify-center rounded-[6px] text-[#667182] transition-colors hover:bg-[#f1f5f9]"
                    aria-label="Tutup">
                    <img src="{{ asset('assets/image/perusahaan/icon-close.svg') }}" alt="" class="size-[14px]"
                        width="14" height="14">
                </button>
            </div>

            <p class="text-[13px] leading-[18px] text-[#667182]">Lowongan baru tampil ke siswa setelah verifikasi. Kamu
                tetap bisa membuat draf.</p>
        </div>

        <div class="h-px w-full bg-[#e9eef5]"></div>

        <div class="mt-[18px]">
            @include('dashboard.perusahaan.partials.profil-verifikasi-form', [
                'suffix' => 'ulang',
                'tombolLabel' => 'Ajukan Verifikasi Ulang',
            ])
        </div>
    </div>
</div>