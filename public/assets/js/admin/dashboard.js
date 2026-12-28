/**
 * @file dashboard.js
 * @description Interaksi halaman admin Verifikasi Perusahaan: modal detail
 * perusahaan (diisi dari server) dan modal alasan penolakan verifikasi.
 *
 * Kedua modal memakai kontrak bersama AppShared.initModals: pemicu memakai
 * `data-modal-open`, perpindahan antar modal memakai `data-modal-ganti`,
 * penutup memakai `data-modal-close`, dan Escape/klik area gelap ditangani
 * engine-nya.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        window.AppShared?.initModals?.();

        const modalDetail = document.querySelector('[data-admin-detail-modal]');
        const modalTolak = document.getElementById('admin-tolak-verifikasi');

        if (!modalDetail) return;

        const field = (nama) => modalDetail.querySelector(`[data-detail="${nama}"]`);

        const isi = (nama, nilai) => {
            const target = field(nama);
            if (target) target.textContent = nilai || '-';
        };

        const tampilkan = (nama, syarat) => {
            const target = field(nama);
            if (target) target.classList.toggle('hidden', !syarat);
        };

        const isiDetail = (data) => {
            const logo = field('logo');
            const adaLogo = Boolean(data.logo);
            if (logo) {
                if (adaLogo) logo.src = data.logo;
                logo.alt = `Logo ${data.nama ?? ''}`;
            }
            tampilkan('logo', adaLogo);
            tampilkan('logo-kosong', !adaLogo);

            ['nama', 'industri', 'deskripsi', 'didirikan', 'ukuran', 'nib', 'bentuk_usaha',
                'alamat_lengkap', 'kota', 'provinsi', 'kode_pos', 'telepon', 'email',
                'pj_nama', 'pj_jabatan', 'pj_hp', 'pj_email'].forEach((nama) => isi(nama, data[nama]));

            const dokumen = field('dokumen_nib');
            const adaDokumen = Boolean(data.dokumen_nib_url);
            if (dokumen && adaDokumen) dokumen.href = data.dokumen_nib_url;
            tampilkan('dokumen_nib', adaDokumen);
            tampilkan('dokumen_nib-kosong', !adaDokumen);

            const situs = field('situs');
            const adaSitus = Boolean(data.situs);
            if (situs && adaSitus) {
                situs.href = data.situs;
                situs.textContent = data.situs;
            }
            tampilkan('situs', adaSitus);
            tampilkan('situs-kosong', !adaSitus);

            const peta = field('peta');
            const adaKoordinat = data.latitude !== null && data.longitude !== null;
            if (peta) {
                if (adaKoordinat) {
                    const bbox = [
                        data.longitude - 0.004,
                        data.latitude - 0.002,
                        data.longitude + 0.004,
                        data.latitude + 0.002,
                    ].join(',');
                    peta.src = `https://www.openstreetmap.org/export/embed.html?bbox=${bbox}&layer=mapnik`
                        + `&marker=${data.latitude},${data.longitude}`;
                }
                peta.classList.toggle('hidden', !adaKoordinat);
            }
            tampilkan('peta-kosong', !adaKoordinat);

            // Tombol keputusan hanya untuk pengajuan yang masih menunggu.
            const aksi = modalDetail.querySelector('[data-detail-aksi]');
            if (aksi) aksi.classList.toggle('hidden', data.status !== 'menunggu');
        };

        const bukaDetail = async (tombol) => {
            const modalBersama = window.AppShared?.initModals?.();
            modalBersama?.open(modalDetail, tombol);

            isi('nama', tombol.dataset.nama);

            // Form keputusan selalu diarahkan ke perusahaan yang sedang dibuka.
            const terima = modalDetail.querySelector('[data-detail-terima-form]');
            if (terima) terima.action = tombol.dataset.terimaUrl;
            const tolak = modalDetail.querySelector('[data-detail-tolak]');
            if (tolak) tolak.dataset.tolakUrl = tombol.dataset.tolakUrl;
            if (tolak) tolak.dataset.nama = tombol.dataset.nama;

            try {
                const response = await fetch(tombol.dataset.detailUrl, { headers: { Accept: 'application/json' } });
                if (!response.ok) return;

                isiDetail(await response.json());
            } catch {
                // Detail gagal dimuat: modal tetap terbuka dengan nama perusahaan.
            }
        };

        document.addEventListener('click', (event) => {
            const tombol = event.target.closest('[data-admin-detail]');
            if (tombol) bukaDetail(tombol);
        });

        // Simpan tujuan form tolak saat modal tolak dibuka dari detail.
        if (modalTolak) {
            const formTolak = modalTolak.querySelector('[data-tolak-form]');
            const tolakAsal = modalDetail.querySelector('[data-detail-tolak]');

            tolakAsal?.addEventListener('click', () => {
                if (formTolak && tolakAsal.dataset.tolakUrl) {
                    formTolak.action = tolakAsal.dataset.tolakUrl;
                }
            });
        }
    });
})();
