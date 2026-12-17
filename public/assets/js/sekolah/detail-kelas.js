/**
 * @file detail-kelas.js
 * @description Halaman Detail Kelas role sekolah.
 *
 * Halaman ini memakai satu modal per kebutuhan, semuanya dengan kontrak markup
 * yang sama (`AppShared.initModals`):
 *
 * - Detail Kelas, Detail Pembimbing, Tambah Siswa : lewat `data-modal-open`.
 * - Edit Kelas, Ganti Pembimbing, Edit Pembimbing  : lewat `data-modal-ganti`.
 * - Edit, Reset Sandi, Hapus, Detail Siswa         : dari menu aksi per baris.
 *
 * Empat aksi terakhir menyangkut **siswa yang berbeda-beda**, jadi modalnya
 * menerima alamat tujuan (`action`) dan isian awal dari baris yang diklik.
 * Form-nya tetap form biasa yang dikirim ke server — tidak ada perubahan yang
 * hanya tampil di layar.
 *
 * Pratinjau email dihitung di server (`EmailSiswa`), bukan di JavaScript, supaya
 * alamat yang tampil di form selalu sama dengan yang benar-benar tersimpan.
 */

(() => {
    'use strict';

    /** Jeda sebelum permintaan email dikirim, dalam milidetik. */
    const JEDA_EMAIL = 350;

    /**
     * Mengatur alamat tujuan dan isian awal sebuah form.
     *
     * @param {HTMLFormElement|null} form
     * @param {string} action
     * @param {Record<string, string>} [isian]
     */
    const siapkanForm = (form, action, isian = {}) => {
        if (!form) return;

        form.action = action;

        Object.entries(isian).forEach(([field, nilai]) => {
            const input = form.elements.namedItem(field);
            if (input) input.value = nilai ?? '';
        });
    };

    document.addEventListener('DOMContentLoaded', () => {
        const modalBersama = window.AppShared?.initModals?.();

        const modal = (id) => document.getElementById(id);

        // Halaman ini dimuat ulang setiap kali sebuah form tersimpan (alur
        // redirect), jadi modal selalu tertutup dengan sendirinya. Penanganan
        // di bawah hanya untuk satu kasus lain: validasi gagal, yang juga
        // memuat ulang halaman tetapi meninggalkan pesan galat per kolom.
        // Modal yang gagal dibuka kembali agar isian yang sudah diketik bisa
        // langsung diperbaiki.
        //
        // Penandanya dipasang di modal yang sesuai oleh server (`old('_form')`),
        // bukan ditebak dari ada/tidaknya pesan galat: beberapa modal memakai
        // nama kolom yang sama (mis. `nama`), sehingga cara itu akan membuka
        // modal yang salah.
        document.querySelectorAll('[role="dialog"][data-galat-isian]').forEach((dialog) => {
            modalBersama?.open(dialog);
        });

        /**
         * Popup Detail Siswa: isinya diambil dari server saat dibuka, karena
         * sebagian datanya (mitra PKL dan durasi penempatan) berubah tanpa
         * halaman ini dimuat ulang.
         */
        const bukaDetailSiswa = async (baris, url) => {
            const modalDetail = modal('detail-siswa-modal');

            const el = (field) => modalDetail?.querySelector(`[data-siswa-detail-${field}]`);
            const isi = (field, nilai) => {
                const target = el(field);
                if (target) target.textContent = nilai || '-';
            };

            // Elemen yang tampil/hilang bergantung ada tidaknya nilai.
            const tampilkan = (target, syarat) => {
                if (target) target.classList.toggle('hidden', !syarat);
            };

            // Nama dari baris ditampilkan lebih dulu supaya modalnya tidak
            // kosong selagi menunggu jawaban server.
            isi('nama', baris.dataset.nama);

            modalBersama?.open(modalDetail);

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) return;

                const data = await response.json();

                isi('nama', data.nama);
                isi('sekolah', data.sekolah);

                // Kelas tampil sebagai badge; tanpa kelas badge-nya disembunyikan.
                const badgeKelas = el('kelas');
                if (badgeKelas) {
                    badgeKelas.textContent = data.kelas ?? '';
                    tampilkan(badgeKelas, Boolean(data.kelas));
                    badgeKelas.classList.toggle('inline-flex', Boolean(data.kelas));
                }

                // Foto profil, atau inisial nama bila siswa belum mengunggahnya.
                const foto = el('avatar');
                const inisial = el('inisial');
                const adaFoto = Boolean(data.avatar);

                if (foto) {
                    if (adaFoto) foto.src = data.avatar;
                    tampilkan(foto, adaFoto);
                }
                tampilkan(inisial, !adaFoto);
                if (inisial) inisial.textContent = (data.nama ?? '').trim().charAt(0).toUpperCase();

                // Mitra PKL: seluruh bloknya disembunyikan bila siswa belum
                // ditempatkan, diganti keterangan kosong.
                const mitra = data.mitra;
                tampilkan(el('mitra'), Boolean(mitra));
                tampilkan(el('mitra-kosong'), !mitra);

                if (!mitra) return;

                const logo = el('mitra-logo');
                const adaLogo = Boolean(mitra.logo);

                if (logo) {
                    if (adaLogo) logo.src = mitra.logo;
                    logo.alt = `Logo ${mitra.nama ?? ''}`;
                    tampilkan(logo, adaLogo);
                }
                tampilkan(el('mitra-logo-kosong'), !adaLogo);

                isi('mitra-nama', mitra.nama);
                isi('mitra-industri', mitra.industri);
                isi('mitra-alamat', mitra.alamat);
                isi('mitra-kota', mitra.kota);
                isi('mitra-provinsi', mitra.provinsi);
                isi('mitra-kode-pos', mitra.kode_pos);
                isi('mitra-telepon', mitra.telepon);
                isi('mitra-tanggal-mulai', mitra.tanggal_mulai);
                isi('mitra-tanggal-selesai', mitra.tanggal_selesai);
            } catch {
                // Nama tetap tampil; sisanya dibiarkan kosong bila jaringan
                // bermasalah, bukan menampilkan nilai yang tidak diketahui.
            }
        };

        document.querySelectorAll('[data-siswa-aksi]').forEach((baris) => {
            const id = baris.dataset.userId;
            if (!id) return;

            // Alamat aksi siswa pada kelas ini, disusun dari alamat halaman
            // yang sedang dibuka (`/dashboard/sekolah/kelas/{id}`).
            const dasar = `${window.location.pathname.replace(/\/$/, '')}/siswa`;
            const url = (aksi = '') => `${dasar}/${id}${aksi}`;

            baris.querySelector('[data-pilih-trigger]')?.addEventListener('pilih', async (event) => {
                const aksi = event.detail.nilai;
                const nama = baris.dataset.nama ?? 'siswa ini';

                if (aksi === 'edit') {
                    const modalEdit = modal('edit-siswa-modal');
                    const form = modalEdit?.querySelector('[data-siswa-form]');

                    siapkanForm(form, url(), {
                        nama: baris.dataset.nama,
                        nisn: baris.dataset.nisn,
                    });

                    // Id siswa ikut dikirim supaya modal tetap mengarah ke
                    // siswa yang sama bila validasinya gagal.
                    const idSiswa = form?.querySelector('[data-siswa-id]');
                    if (idSiswa) idSiswa.value = id;

                    modalBersama?.open(modalEdit);
                    return;
                }

                if (aksi === 'hapus') {
                    const modalHapus = modal('hapus-siswa-modal');

                    siapkanForm(modalHapus?.querySelector('[data-siswa-form]'), url());

                    const keterangan = modalHapus?.querySelector('[data-siswa-hapus-nama]');
                    if (keterangan) {
                        keterangan.textContent = `Apakah Anda yakin ingin menghapus data ${nama}? ` +
                            'Data yang telah dihapus tidak dapat dikembalikan.';
                    }

                    modalBersama?.open(modalHapus);
                    return;
                }

                if (aksi === 'reset') {
                    const modalReset = modal('reset-sandi-modal');

                    siapkanForm(modalReset?.querySelector('[data-siswa-form]'), url('/reset-sandi'));

                    const keterangan = modalReset?.querySelector('[data-siswa-reset-nama]');
                    if (keterangan) {
                        keterangan.textContent = `Kata sandi akun ${nama} akan dikembalikan ke kata sandi ` +
                            'awal kelas, sehingga sandi yang sedang dipakai tidak berlaku lagi.';
                    }

                    modalBersama?.open(modalReset);
                    return;
                }

                if (aksi === 'detail') {
                    await bukaDetailSiswa(baris, url());
                }
            });
        });

        // Pratinjau email akun siswa saat namanya diketik.
        const modalTambah = document.querySelector('[data-siswa-tambah]');
        const fieldNama = modalTambah?.querySelector('[data-siswa-nama]');
        const fieldEmail = modalTambah?.querySelector('[data-siswa-email]');

        if (fieldNama && fieldEmail) {
            let jeda = null;

            fieldNama.addEventListener('input', () => {
                window.clearTimeout(jeda);

                const nama = fieldNama.value.trim();

                // Nama kosong cukup ditampilkan sebagai contoh pada placeholder.
                if (nama === '') {
                    fieldEmail.value = '';
                    return;
                }

                jeda = window.setTimeout(async () => {
                    try {
                        const url = `${modalTambah.dataset.emailUrl}?${new URLSearchParams({ nama })}`;
                        const response = await fetch(url, { headers: { Accept: 'application/json' } });
                        if (!response.ok) return;

                        const data = await response.json();

                        // Jawaban dari ketikan yang sudah tidak relevan diabaikan.
                        if (fieldNama.value.trim() !== nama) return;

                        fieldEmail.value = data.email || '';
                    } catch {
                        // Pratinjau hanyalah bantuan tampilan; bila jaringan
                        // bermasalah form tetap bisa dikirim dan emailnya
                        // dibuat server.
                        fieldEmail.value = '';
                    }
                }, JEDA_EMAIL);
            });
        }
    });
})();