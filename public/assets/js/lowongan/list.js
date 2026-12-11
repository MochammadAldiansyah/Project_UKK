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

        const updateUrl = (id) => root.dataset.updateUrlTemplate?.replace('__ID__', id) || '';
        const deleteUrl = (id) => root.dataset.deleteUrlTemplate?.replace('__ID__', id) || '';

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
            button.addEventListener('click', async () => {
                const id = button.dataset.hapusLowongan;
                if (!id || !window.confirm('Hapus lowongan ini? Tindakan ini tidak dapat dibatalkan.')) return;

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

        root.querySelectorAll('[data-edit-lowongan]').forEach((button) => {
            button.addEventListener('click', async () => {
                const id = button.dataset.editLowongan;
                if (!id) return;

                const current = button.dataset.kuota || '';
                const input = window.prompt('Jumlah kuota siswa untuk lowongan ini:', current);
                if (input === null) return;

                const kuota = Number(input);
                if (!Number.isInteger(kuota) || kuota < 1) {
                    window.alert('Kuota harus berupa angka bulat minimal 1.');
                    return;
                }

                button.disabled = true;

                try {
                    const response = await send(updateUrl(id), 'PUT', { kuota });

                    if (!response.ok) {
                        const data = await response.json().catch(() => ({}));
                        window.alert(data?.message || 'Gagal memperbarui lowongan.');
                        button.disabled = false;
                        return;
                    }

                    window.location.reload();
                } catch {
                    window.alert('Terjadi gangguan jaringan saat memperbarui lowongan.');
                    button.disabled = false;
                }
            });
        });
    });
})();