/**
 * @file lowongan/list.js
 * @description Aksi pada kartu lowongan perusahaan: ubah kuota lowongan (Edit) dan
 * hapus lowongan. Memakai endpoint JSON yang sudah tersedia pada route perusahaan.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('lowongan-perusahaan');
        if (!root) return;

        const deleteUrl = (id) => root.dataset.deleteUrlTemplate?.replace('__ID__', id) || '';
        const editUrl = (id) => root.dataset.editUrlTemplate?.replace('__ID__', id) || '';

        /**
         * Mengirim permintaan JSON dengan token CSRF.
         *
         * @param {string} url
         * @param {string} method
         * @param {Object|null} body
         * @returns {Promise<Response>}
         */
        const send = (url, method, body = null) =>
            fetch(url, {
                method,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': window.AppShared.csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: body ? JSON.stringify(body) : null,
            });

        root.querySelectorAll('[data-hapus-lowongan]').forEach((button) => {
            button.addEventListener('click', () => {
                const id = button.dataset.hapusLowongan;
                if (!id) return;

                window.AppShared?.konfirmasi?.(button, async () => {
                    button.disabled = true;

                    try {
                        const response = await send(deleteUrl(id), 'DELETE');

                        if (!response.ok) {
                            window.alert('Gagal menghapus lowongan.');
                            button.disabled = false;
                            return;
                        }

                        window.location.reload();
                    } catch {
                        window.alert('Terjadi gangguan jaringan saat menghapus lowongan.');
                        button.disabled = false;
                    }
                });
            });
        });

        root.querySelectorAll('[data-edit-lowongan]').forEach((button) => {
            button.addEventListener('click', () => {
                const id = button.dataset.editLowongan;
                if (!id) return;

                // Edit opens the form page; the lock state follows from whether the
                // vacancy already has applicants, which the button carries.
                const adaPelamar = button.dataset.adaPelamar === '1' ? '?ada_pelamar=1' : '';
                window.location.href = `${editUrl(id)}${adaPelamar}`;
            });
        });
    });
})();