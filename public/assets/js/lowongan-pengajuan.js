/**
 * @file lowongan-pengajuan.js
 * @description Wizard 3 langkah pada halaman Pengajuan PKL: ganti panel, tandai langkah aktif,
 *              dan ubah garis penghubung dari putus-putus jadi lurus untuk langkah yang sudah dilewati.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('pengajuan');
        if (!root) return;

        const panels = root.querySelectorAll('[data-panel]');
        const circles = root.querySelectorAll('[data-circle]');
        const labels = root.querySelectorAll('[data-label]');
        const lines = root.querySelectorAll('[data-line]');

        const render = (step) => {
            root.dataset.step = step;

            panels.forEach((el) => {
                el.style.display = Number(el.dataset.panel) === step ? 'flex' : 'none';
            });

            // Warna di-set lewat inline style: dua utility arbitrary Tailwind (bg-[#2563eb] vs
            // bg-[#e9effd]) bertabrakan, pemenangnya ditentukan urutan stylesheet, bukan urutan class.
            circles.forEach((el) => {
                const aktif = Number(el.dataset.circle) === step;
                el.style.backgroundColor = aktif ? '#2563eb' : '#e9effd';
                el.style.color = aktif ? '#ffffff' : '#2563eb';
            });

            labels.forEach((el) => {
                el.style.fontWeight = Number(el.dataset.label) === step ? '500' : '400';
            });

            lines.forEach((el) => {
                el.style.borderStyle = Number(el.dataset.line) < step ? 'solid' : 'dashed';
            });
        };

        root.addEventListener('click', (e) => {
            const next = e.target.closest('[data-next]');
            const back = e.target.closest('[data-back]');

            if (next) render(Number(next.dataset.next));
            if (back) render(Number(back.dataset.back));
        });

        render(Number(root.dataset.step));
    });
})();