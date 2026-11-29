/**
 * @file dashboard.js
 * @description Dashboard layout interactions: mobile sidebar drawer and profile dropdown.
 */

(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        initSidebarDrawer();
        initProfileDropdown();
    });

    /** Initialize mobile sidebar open/close drawer behavior. */
    function initSidebarDrawer() {
        const sidebar = document.getElementById('dashboard-sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        const openButton = document.getElementById('sidebar-open-btn');
        const closeButton = document.getElementById('sidebar-close-btn');

        if (!sidebar || !overlay) return;

        const openSidebar = () => {
            sidebar.classList.remove('-translate-x-full');
            sidebar.classList.add('translate-x-0');
            overlay.classList.remove('hidden');
            openButton?.setAttribute('aria-expanded', 'true');
            document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
        };

        const closeSidebar = () => {
            sidebar.classList.add('-translate-x-full');
            sidebar.classList.remove('translate-x-0');
            overlay.classList.add('hidden');
            openButton?.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
        };

        openButton?.addEventListener('click', openSidebar);
        closeButton?.addEventListener('click', closeSidebar);
        overlay.addEventListener('click', closeSidebar);

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !overlay.classList.contains('hidden')) {
                closeSidebar();
            }
        });
    }

    /** Initialize navbar user profile dropdown toggle and outside-click dismissal. */
    function initProfileDropdown() {
        const wrapper = document.getElementById('profile-menu-wrapper');
        const toggleButton = document.getElementById('profile-menu-btn');
        const dropdown = document.getElementById('profile-menu-dropdown');

        if (!wrapper || !toggleButton || !dropdown) return;

        const setDropdownState = (isOpen) => {
            dropdown.classList.toggle('hidden', !isOpen);
            toggleButton.setAttribute('aria-expanded', String(isOpen));
        };

        toggleButton.addEventListener('click', (event) => {
            event.stopPropagation();
            const isCurrentlyHidden = dropdown.classList.contains('hidden');
            setDropdownState(isCurrentlyHidden);
        });

        document.addEventListener('click', (event) => {
            if (!wrapper.contains(event.target)) {
                setDropdownState(false);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !dropdown.classList.contains('hidden')) {
                setDropdownState(false);
            }
        });
    }
})();
