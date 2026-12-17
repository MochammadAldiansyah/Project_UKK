/**
 * Halaman Surat Pengantar role sekolah.
 *
 * Tombol kuning pada kartu "Pengaturan Surat" menukar ringkasan dengan
 * formulirnya di tempat yang sama — bukan modal, sesuai desain. Tombol tutup
 * pada formulir mengembalikannya ke ringkasan, dan isian yang sudah diubah
 * dikembalikan ke nilai semula supaya tampilan ringkasannya tidak pernah
 * berbeda dari data yang benar-benar tersimpan.
 */
(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const kartu = document.querySelector('[data-surat-pengaturan]');
        if (!kartu) return;

        const tampilan = kartu.querySelector('[data-surat-tampilan]');
        const form = kartu.querySelector('[data-surat-form]');

        /** Simpan nilai awal tiap isian, dipakai tombol tutup untuk memulihkan. */
        const nilaiAwal = [...form.querySelectorAll('input')]
            .filter((isian) => isian.type !== 'file')
            .map((isian) => [isian, isian.value]);

        const tukar = (tampilkanForm) => {
            tampilan.classList.toggle('hidden', tampilkanForm);
            tampilan.classList.toggle('flex', !tampilkanForm);
            form.classList.toggle('hidden', !tampilkanForm);
            form.classList.toggle('flex', tampilkanForm);

            if (tampilkanForm) {
                // Fokus dipindah ke judul form, bukan ke isian pertama, supaya
                // cincin fokus tidak muncul dan tampilannya sama dengan desain.
                form.querySelector('[data-surat-judul]')?.focus({ preventScroll: true });
                return;
            }

            nilaiAwal.forEach(([isian, nilai]) => {
                isian.value = nilai;
            });
        };

        kartu.querySelector('[data-surat-ubah]')?.addEventListener('click', () => tukar(true));
        kartu.querySelector('[data-surat-batal]')?.addEventListener('click', () => tukar(false));

        // Menu aksi per baris tabel siswa.
        // ponytail: suratnya masih gambar contoh, jadi "Unduh" membuka halaman
        // pratinjau di tab baru untuk dicetak. Sambungkan ke generator PDF
        // begitu backend surat ada.
        const pratinjau = document.querySelector('[data-surat-pratinjau]')?.dataset.suratPratinjau;
        if (!pratinjau) return;

        document.querySelectorAll('[data-surat-aksi]').forEach((baris) => {
            baris.querySelector('[data-pilih-trigger]')?.addEventListener('pilih', (event) => {
                if (event.detail.nilai === 'unduh') {
                    window.open(pratinjau, '_blank', 'noopener');
                    return;
                }

                window.location.href = pratinjau;
            });
        });
    });
})();
