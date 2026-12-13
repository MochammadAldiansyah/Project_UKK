/**
 * @file profil.js
 * @description Interaksi halaman Profil Siswa: pratinjau foto sebelum disimpan,
 * label tombol foto yang mengikuti keadaan, tampilan nama berkas CV yang dipilih,
 * dan tombol Batal yang memulihkan isian ke keadaan tersimpan.
 *
 * Tidak ada pengiriman AJAX: halaman memakai submit form biasa dengan unggahan
 * berkas, sehingga validasi backend tetap menjadi penentu tunggal.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('profil-siswa');
        if (!form) return;

        const fotoInput = form.querySelector('#foto');
        const fotoLabel = form.querySelector('[data-foto-label]');
        const fotoNama = form.querySelector('[data-foto-nama]');

        const cvInput = form.querySelector('#cv');
        const cvNama = form.querySelector('[data-cv-nama]');
        const cvTersimpan = form.querySelector('[data-cv-tersimpan]');
        const cvKosong = form.querySelector('[data-cv-kosong]');

        // Simpulan awal pratinjau foto (gambar atau inisial) supaya Batal dapat
        // memulihkannya utuh, termasuk ketika sebelumnya masih berupa inisial.
        const wadahFoto = form.querySelector('[data-foto-preview]')?.parentElement;
        const fotoAwal = form.querySelector('[data-foto-preview]')?.cloneNode(true);

        /** Elemen pratinjau yang sedang aktif di DOM. */
        const pratinjauSekarang = () => wadahFoto?.querySelector('[data-foto-preview]') ?? null;

        /** Mengganti elemen pratinjau, termasuk saat bentuknya berubah. */
        const gantiPratinjau = (elemenBaru) => {
            const lama = pratinjauSekarang();
            if (!wadahFoto) return;

            if (lama) {
                lama.replaceWith(elemenBaru);
            } else {
                wadahFoto.append(elemenBaru);
            }
        };

        /** Mengembalikan foto pratinjau ke keadaan tersimpan. */
        const pulihkanFoto = () => {
            if (fotoAwal) {
                gantiPratinjau(fotoAwal.cloneNode(true));
            }

            if (fotoLabel) {
                fotoLabel.textContent = form.dataset.initialFoto ? 'Ganti Profil' : 'Ubah Foto Profil';
            }

            if (fotoNama) {
                fotoNama.classList.add('hidden');
                fotoNama.textContent = '';
            }
        };

        /** Mengembalikan tampilan kartu dokumen ke keadaan tersimpan. */
        const pulihkanDokumen = () => {
            const adaCv = form.dataset.initialCv === '1';

            cvTersimpan?.classList.toggle('hidden', !adaCv);
            cvKosong?.classList.toggle('hidden', adaCv);

            if (cvNama) {
                cvNama.classList.add('hidden');
                cvNama.textContent = '';
            }
        };

        fotoInput?.addEventListener('change', () => {
            const berkas = fotoInput.files?.[0];

            if (!berkas) {
                pulihkanFoto();
                return;
            }

            const url = URL.createObjectURL(berkas);
            const gambar = document.createElement('img');

            gambar.src = url;
            gambar.alt = 'Pratinjau foto profil';
            gambar.setAttribute('data-foto-preview', '');
            gambar.className = 'size-[100px] rounded-full object-cover';
            gambar.width = 100;
            gambar.height = 100;

            // Object URL dilepas setelah gambar selesai dimuat, bukan langsung,
            // agar pratinjau tidak gagal tampil di sebagian browser.
            gambar.addEventListener('load', () => URL.revokeObjectURL(url), { once: true });

            gantiPratinjau(gambar);

            if (fotoLabel) {
                fotoLabel.textContent = 'Ganti Profil';
            }

            if (fotoNama) {
                fotoNama.textContent = berkas.name;
                fotoNama.classList.remove('hidden');
            }
        });

        cvInput?.addEventListener('change', () => {
            const berkas = cvInput.files?.[0];

            if (!berkas) {
                pulihkanDokumen();
                return;
            }

            // Area unggah dan kartu CV tersimpan diganti keterangan berkas baru.
            cvKosong?.classList.add('hidden');
            cvTersimpan?.classList.add('hidden');

            if (cvNama) {
                cvNama.textContent = `Berkas dipilih: ${berkas.name} — disimpan saat menekan Simpan.`;
                cvNama.classList.remove('hidden');
            }
        });

        // Reset bawaan browser sudah mengembalikan nilai input & textarea; yang
        // perlu diurus hanya pratinjau foto, nama berkas, dan tampilan dokumen.
        form.addEventListener('reset', () => {
            window.setTimeout(() => {
                pulihkanFoto();
                pulihkanDokumen();
            }, 0);
        });
    });
})();