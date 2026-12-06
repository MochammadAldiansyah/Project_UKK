/**
 * @file mitra-pkl.js
 * @description Tab status mitra pada halaman Mitra PKL Saya: tukar antara "Mitra Aktif" dan "Dalam Pengajuan".
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('mitra-pkl');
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

        root.addEventListener('click', (e) => {
            const tab = e.target.closest('[data-tab]');
            if (tab) render(tab.dataset.tab);
        });

        render(root.querySelector('[data-tab][aria-selected="true"]')?.dataset.tab ?? tabs[0].dataset.tab);
    });
})();