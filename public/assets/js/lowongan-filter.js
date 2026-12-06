/**
 * @file lowongan-filter.js
 * @description Interaksi dropdown filter (Kompetensi keahlian & Tempat Kerja) pada halaman Cari Lowongan PKL.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const dropdowns = document.querySelectorAll('[data-filter-dropdown]');
        if (dropdowns.length === 0) return;

        const ACTIVE_CLASSES = ['bg-[#2563eb]', 'border-[#2563eb]', 'text-white'];
        const INACTIVE_CLASSES = ['bg-white', 'border-[#dadfe6]', 'text-[#667182]'];

        const setDropdownState = (dropdown, isOpen) => {
            const trigger = dropdown.querySelector('[data-filter-trigger]');
            const menu = dropdown.querySelector('[data-filter-menu]');
            const chevron = dropdown.querySelector('[data-filter-chevron]');

            if (!trigger || !menu) return;

            menu.classList.toggle('hidden', !isOpen);
            trigger.setAttribute('aria-expanded', String(isOpen));
            chevron?.classList.toggle('rotate-180', isOpen);

            ACTIVE_CLASSES.forEach((cls) => trigger.classList.toggle(cls, isOpen));
            INACTIVE_CLASSES.forEach((cls) => trigger.classList.toggle(cls, !isOpen));
        };

        const closeAll = (except = null) => {
            dropdowns.forEach((dropdown) => {
                if (dropdown !== except) {
                    setDropdownState(dropdown, false);
                }
            });
        };

        dropdowns.forEach((dropdown) => {
            const trigger = dropdown.querySelector('[data-filter-trigger]');
            const menu = dropdown.querySelector('[data-filter-menu]');
            if (!trigger || !menu) return;

            trigger.addEventListener('click', (event) => {
                event.stopPropagation();
                const isOpening = menu.classList.contains('hidden');
                closeAll(dropdown);
                setDropdownState(dropdown, isOpening);
            });
        });

        document.addEventListener('click', (event) => {
            if (!event.target.closest('[data-filter-dropdown]')) {
                closeAll();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeAll();
            }
        });
    });
})();
