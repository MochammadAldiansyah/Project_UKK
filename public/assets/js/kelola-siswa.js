/**
 * @file kelola-siswa.js
 * @description Tab status siswa pada halaman Kelola Siswa PKL: PKL Aktif, PKL Belum Mulai, PKL Selesai.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('kelola-siswa');
        if (!root) return;

        const tabs = root.querySelectorAll('[data-tab]');
        const panels = root.querySelectorAll('[data-panel]');
        if (!tabs.length || !panels.length) return;

        const render = (aktif) => {
            tabs.forEach((tab) => {
                const dipilih = tab.dataset.tab === aktif;
                tab.setAttribute('aria-selected', dipilih ? 'true' : 'false');
                // Inline style: dua utility arbitrary Tailwind (bg-[#2563eb] vs bg-transparent)
                // bertabrakan, pemenangnya ditentukan urutan stylesheet, bukan urutan class.
                tab.style.backgroundColor = dipilih ? '#2563eb' : '#e9effd';
                tab.style.color = dipilih ? '#ffffff' : '#2563eb';
            });

            panels.forEach((panel) => {
                panel.hidden = panel.dataset.panel !== aktif;
            });
        };

        root.addEventListener('click', (event) => {
            const tab = event.target.closest('[data-tab]');
            if (tab) render(tab.dataset.tab);
        });

        render(root.querySelector('[data-tab][aria-selected="true"]')?.dataset.tab ?? tabs[0].dataset.tab);
    });
})();