// modal admin logic
(() => {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const modalDetail = document.querySelector('[data-admin-detail-modal]');
        if (!modalDetail) return;

        const shared = window.AppShared?.initModals?.({
            onOpen: (modal, pemicu) => {
                if (modal !== modalDetail) return;
                const status = pemicu?.dataset.status || 'menunggu';
                modalDetail.querySelectorAll('[data-detail-state]').forEach((el) => {
                    el.classList.toggle('hidden', el.dataset.detailState !== status);
                });
            },
        });
        if (!shared) return;

        document.addEventListener('click', (event) => {
            const tombol = event.target.closest('[data-admin-detail]');
            if (tombol) shared.open(modalDetail, tombol);
        });
    });
})();
